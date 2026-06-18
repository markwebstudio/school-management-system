<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * ParentAuthFilter — Guards all /parent/* routes
 *
 * Rules:
 *  1. parent/login and parent/login (POST) are always public.
 *  2. All other /parent/* routes require:
 *     - session logged_in = true
 *     - session role      = 'parent'
 *     - valid DB session record (same anti-hijack check as AuthFilter)
 *  3. Staff who accidentally land on /parent/* are rejected
 *     even if they have a valid staff session.
 *
 * Registration in Filters.php:
 *   $aliases['parentauth'] = \App\Filters\ParentAuthFilter::class;
 *
 *   // Add to Routes.php group:
 *   $routes->group('parent', ['filter' => 'parentauth'], function($routes) { ... });
 *
 * File: app/Filters/ParentAuthFilter.php
 */
class ParentAuthFilter implements FilterInterface
{
    private const LOGIN_URL    = 'parent/login';
    private const PORTAL_ROOT  = 'parent';

    /** Routes under /parent/* that are publicly accessible */
    private const PUBLIC_ROUTES = [
        'parent/login',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        $uri        = service('uri');
        $currentUrl = implode('/', $uri->getSegments());
        $session    = session();

        // ── 1. Public routes ──────────────────────────────────────────────────
        foreach (self::PUBLIC_ROUTES as $pub) {
            if ($currentUrl === $pub || str_starts_with($currentUrl, $pub . '/')) {
                return null;
            }
        }

        // ── 2. Must be logged in ──────────────────────────────────────────────
        if (! $session->get('logged_in') || ! $session->get('user_id')) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['status' => false, 'message' => 'Session expired. Please log in again.']);
            }
            $session->setFlashdata('intended_url', current_url());
            return redirect()->to(base_url(self::LOGIN_URL))->with('error', 'Please sign in to continue.');
        }

        // ── 3. Must be a parent — not a staff member ──────────────────────────
        if ($session->get('role') !== 'parent') {
            $session->destroy();
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['status' => false, 'message' => 'This portal is for parents only.']);
            }
            return redirect()->to(base_url(self::LOGIN_URL))->with('error', 'This portal is for parents only.');
        }

        // ── 4. Validate DB session (prevents session fixation / hijacking) ─────
        $db           = Database::connect();
        $sid          = session_id();
        $userId       = $session->get('user_id');

        $validSession = $db->query(
            "SELECT session_id FROM user_sessions
             WHERE session_id    = ?
               AND user_id       = ?
               AND is_valid      = 1
               AND last_activity > DATE_SUB(NOW(), INTERVAL 4 HOUR)
             LIMIT 1",
            [$sid, $userId]
        )->getRow();

        if (! $validSession) {
            // CI4 may have rotated the session_id — check by user_id instead.
            $anySession = $db->query(
                "SELECT session_id FROM user_sessions
                 WHERE user_id       = ?
                   AND is_valid      = 1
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
                        ->setJSON(['status' => false, 'message' => 'Session expired. Please log in again.']);
                }
                return redirect()->to(base_url(self::LOGIN_URL))->with('error', 'Your session has expired. Please sign in again.');
            }
        } else {
            // Refresh last_activity
            $db->query(
                "UPDATE user_sessions SET last_activity = NOW() WHERE session_id = ?",
                [$sid]
            );
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}