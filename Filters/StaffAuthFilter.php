<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * StaffAuthFilter — Guards all /staff/* routes
 *
 * Mirrors the pattern of ParentAuthFilter and StudentAuthFilter exactly.
 *
 * Rules:
 *  1. staff/login (GET + POST) is always public.
 *  2. All other /staff/* routes require:
 *     - session logged_in = true
 *     - session role      = 'staff'
 *     - session portal_staff_id is set
 *     - valid DB user_sessions record (anti-hijack check, 4-hour window)
 *  3. Any other role (admin, parent, student) is rejected — even with a
 *     valid staff session they are bounced back to staff/login.
 *
 * REGISTRATION — add to app/Config/Filters.php:
 *   $aliases['staffauth'] = \App\Filters\StaffAuthFilter::class;
 *
 * REGISTRATION — add to AuthFilter PUBLIC_ROUTES array:
 *   'staff/login',
 *
 * REGISTRATION — add to Routes.php:
 *   $routes->get('staff/login',  'StaffAuthCont::Login');
 *   $routes->post('staff/login', 'StaffAuthCont::DoLogin');
 *   $routes->group('staff', ['filter' => 'staffauth'], function ($routes) { ... });
 *
 * File: app/Filters/StaffAuthFilter.php
 */
class StaffAuthFilter implements FilterInterface
{
    private const LOGIN_URL   = 'staff/login';
    private const PORTAL_ROLE = 'staff';

    public function before(RequestInterface $request, $arguments = null)
    {
        $uri     = service('uri');
        $current = implode('/', $uri->getSegments());
        $session = session();

        // ── 1. Public routes ──────────────────────────────────────────────────
        if ($current === self::LOGIN_URL || str_starts_with($current, self::LOGIN_URL . '/')) {
            return null;
        }

        // ── 2. Must be logged in ──────────────────────────────────────────────
        if (! $session->get('logged_in') || ! $session->get('user_id')) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['status' => false, 'message' => 'Session expired. Please sign in again.']);
            }
            $session->setFlashdata('intended_url', current_url());
            return redirect()->to(base_url(self::LOGIN_URL))->with('error', 'Please sign in to continue.');
        }

        // ── 3. Must have staff role ───────────────────────────────────────────
        if ($session->get('role') !== self::PORTAL_ROLE) {
            $session->destroy();
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['status' => false, 'message' => 'This portal is for staff only.']);
            }
            return redirect()->to(base_url(self::LOGIN_URL))->with('error', 'This portal is for staff only.');
        }

        // ── 4. Must have a linked staff record ────────────────────────────────
        if (! $session->get('portal_staff_id')) {
            $session->destroy();
            return redirect()->to(base_url(self::LOGIN_URL))
                ->with('error', 'No staff record linked. Contact administration.');
        }

        // ── 5. Validate DB session (prevents session fixation / hijacking) ────
        $db           = Database::connect();
        $sid          = session_id();
        $userId       = $session->get('user_id');
        $validSession = $db->query(
            "SELECT session_id FROM user_sessions
             WHERE session_id   = ?
               AND user_id      = ?
               AND is_valid     = 1
               AND last_activity > DATE_SUB(NOW(), INTERVAL 4 HOUR)
             LIMIT 1",
            [$sid, $userId]
        )->getRow();

        if (! $validSession) {
            // CI4 may have rotated the session_id — check by user_id instead.
            $anySession = $db->query(
                "SELECT session_id FROM user_sessions
                 WHERE user_id      = ?
                   AND is_valid     = 1
                   AND last_activity > DATE_SUB(NOW(), INTERVAL 4 HOUR)
                 LIMIT 1",
                [$userId]
            )->getRow();

            if ($anySession) {
                $db->query(
                    "UPDATE user_sessions SET session_id = ?, last_activity = NOW() WHERE user_id = ? AND is_valid = 1",
                    [$sid, $userId]
                );
            } else {
                $session->destroy();
                if ($request->isAJAX()) {
                    return service('response')
                        ->setStatusCode(401)
                        ->setJSON(['status' => false, 'message' => 'Session expired. Please sign in again.']);
                }
                return redirect()->to(base_url(self::LOGIN_URL))
                    ->with('error', 'Your session has expired. Please sign in again.');
            }
        } else {
            $db->query(
                "UPDATE user_sessions SET last_activity = NOW() WHERE session_id = ?",
                [$sid]
            );
        }

        return null; // ✅ Allow
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void {}
}