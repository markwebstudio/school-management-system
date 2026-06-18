<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * AuthFilter
 *
 * Runs before every authenticated request.
 * Checks:
 *  1. Is this a public route? → allow
 *  2. Is the user logged in (session)? → if not, redirect to login
 *  3. Is the DB session record still valid? → prevents session fixation / hijack
 *  4. Is this a developer-only route? → check role
 *  5. Is maintenance mode on? → block non-developer/superadmin
 *
 * Phase 6 change:
 *   Step 3 previously hardcoded `INTERVAL 2 HOUR` for session expiry.
 *   This is now read from system_settings.session_lifetime (value in seconds).
 *   Default fallback is 7200 seconds (2 hours) — identical to the old behaviour
 *   so existing deployments are unaffected until a superadmin changes the setting.
 *
 *   Implementation detail: the setting is read with a single lightweight query
 *   that runs once per request (same request already hits the DB for the session
 *   validity check). The result is NOT cached across requests because a superadmin
 *   changing the session timeout should take effect immediately without a cache
 *   flush.
 *
 * File: app/Filters/AuthFilter.php
 */
class AuthFilter implements FilterInterface
{
    private const LOGIN_URL = 'mws-secure-access-portal';

    private const PUBLIC_ROUTES = [
        'mws-secure-access-portal',
        'mws-secure-access-portal/login',
        'mws-secure-access-portal/logout',
        'mws-forgot-password',
        'mws-send-reset-otp',
        'mws-verify-reset',
        'mws-change-password',
        'mws-maintenance',
        'api',
        'parent/login',
        'student/login',
        'staff/login',    // staff self-service portal login
        'apply',          // public online admissions form
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        $uri        = service('uri');
        $currentUrl = implode('/', $uri->getSegments());
        $session    = session();

        // ── 1. Public routes always pass ──────────────────────────────────────
        foreach (self::PUBLIC_ROUTES as $pub) {
            if ($currentUrl === $pub || str_starts_with($currentUrl, $pub)) {
                return null;
            }
        }

        // ── 2. Must be logged in ──────────────────────────────────────────────
        if (! $session->get('logged_in') || ! $session->get('user_id')) {
            if (! $request->isAJAX()) {
                $session->setFlashdata('intended_url', current_url());
            }
            return $request->isAJAX()
                ? service('response')
                    ->setStatusCode(401)
                    ->setJSON(['status' => false, 'message' => 'Session expired. Please log in again.'])
                : redirect()->to(base_url(self::LOGIN_URL))
                    ->with('error', 'Please sign in to continue.');
        }

        // ── 3. Validate DB session ────────────────────────────────────────────
        // Phase 6: session lifetime is read from system_settings instead of
        // being hardcoded as INTERVAL 2 HOUR.
        $db      = Database::connect();
        $sid     = session_id();
        $userId  = $session->get('user_id');

        // Read session_lifetime once per request (seconds → used in INTERVAL ? SECOND).
        // Default 7200 = 2 hours, matching the previous hardcoded value exactly.
        $lifetimeRow = $db->query(
            "SELECT ss_value FROM system_settings WHERE ss_key = 'session_lifetime' LIMIT 1"
        )->getRow();
        $sessionLifetimeSec = (int) ($lifetimeRow?->ss_value ?? 7200);

        $validSession = $db->query("
            SELECT session_id FROM user_sessions
            WHERE session_id    = ?
              AND user_id       = ?
              AND is_valid      = 1
              AND last_activity > DATE_SUB(NOW(), INTERVAL ? SECOND)
            LIMIT 1
        ", [$sid, $userId, $sessionLifetimeSec])->getRow();

        if (! $validSession) {
            // Session ID may have been rotated by CI4 (timeToUpdate).
            // Check if the user has ANY valid session before destroying.
            $anySession = $db->query("
                SELECT session_id FROM user_sessions
                WHERE user_id       = ?
                  AND is_valid      = 1
                  AND last_activity > DATE_SUB(NOW(), INTERVAL ? SECOND)
                LIMIT 1
            ", [$userId, $sessionLifetimeSec])->getRow();

            if ($anySession) {
                // CI4 rotated the session ID — update the DB record to match.
                // First, delete any stale row that already has this session_id
                // to prevent "Duplicate entry for PRIMARY key" errors.
                $db->query("DELETE FROM user_sessions WHERE session_id = ? AND is_valid = 0", [$sid]);
                try {
                    $db->query(
                        "UPDATE user_sessions SET session_id = ?, last_activity = NOW() WHERE user_id = ? AND is_valid = 1",
                        [$sid, $userId]
                    );
                } catch (\Exception $e) {
                    // If update still fails (race condition), delete old and insert fresh
                    $db->query("DELETE FROM user_sessions WHERE user_id = ? AND is_valid = 1", [$userId]);
                    $db->query(
                        "INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent, is_valid, last_activity, created_at) VALUES (?, ?, ?, ?, 1, NOW(), NOW())",
                        [$sid, $userId, $request->getIPAddress(), (string) $request->getUserAgent()]
                    );
                }
            } else {
                $session->destroy();
                return $request->isAJAX()
                    ? service('response')
                        ->setStatusCode(401)
                        ->setJSON(['status' => false, 'message' => 'Session expired. Please log in again.'])
                    : redirect()->to(base_url(self::LOGIN_URL))
                        ->with('error', 'Your session has expired. Please sign in again.');
            }
        } else {
            // Keep session alive on activity
            $db->query(
                "UPDATE user_sessions SET last_activity = NOW() WHERE session_id = ?",
                [$sid]
            );
        }

        // ── 4. Developer-only routes ──────────────────────────────────────────
        if (str_starts_with($currentUrl, 'mws-developer-mode')) {
            if (! $session->get('is_developer')) {
                return redirect()->to(base_url('mws-dashboard'))
                    ->with('error', 'Access denied. Developer only.');
            }
        }

        // ── 5. Maintenance mode ───────────────────────────────────────────────
        $maintenance = $db->query(
            "SELECT ss_value FROM system_settings WHERE ss_key = 'maintenance_mode' LIMIT 1"
        )->getRow();

        if ($maintenance && $maintenance->ss_value == '1') {
            if (! in_array($session->get('role'), ['developer', 'superadmin'])) {
                return redirect()->to(base_url('mws-maintenance'));
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}