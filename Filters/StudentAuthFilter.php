<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * StudentAuthFilter — Guards all /student/* routes
 * SAVE TO: app/Filters/StudentAuthFilter.php
 *
 * Register in Filters.php:
 *   $aliases['studentauth'] = \App\Filters\StudentAuthFilter::class;
 *
 * Add to AuthFilter PUBLIC_ROUTES:
 *   'student/login',
 */
class StudentAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $uri     = service('uri');
        $current = implode('/', $uri->getSegments());
        $session = session();

        // Public routes
        if ($current === 'student/login' || str_starts_with($current, 'student/login/')) {
            return null;
        }

        // Must be logged in
        if (! $session->get('logged_in') || ! $session->get('user_id')) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(401)
                    ->setJSON(['status'=>false,'message'=>'Session expired. Please log in again.']);
            }
            return redirect()->to(base_url('student/login'))->with('error', 'Please sign in to continue.');
        }

        // Must be student role
        if ($session->get('role') !== 'student') {
            $session->destroy();
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(403)
                    ->setJSON(['status'=>false,'message'=>'This portal is for students only.']);
            }
            return redirect()->to(base_url('student/login'))->with('error', 'This portal is for students only.');
        }

        // Must have a linked student record
        if (! $session->get('portal_student_id')) {
            $session->destroy();
            return redirect()->to(base_url('student/login'))->with('error', 'No student record linked. Contact administration.');
        }

        // Validate DB session
        $db           = Database::connect();
        $sid          = session_id();
        $userId       = $session->get('user_id');
        $validSession = $db->query(
            "SELECT session_id FROM user_sessions
             WHERE session_id=? AND user_id=? AND is_valid=1
               AND last_activity > DATE_SUB(NOW(), INTERVAL 4 HOUR) LIMIT 1",
            [$sid, $userId]
        )->getRow();

        if (! $validSession) {
            // CI4 may have rotated the session_id — check by user_id instead.
            $anySession = $db->query(
                "SELECT session_id FROM user_sessions
                 WHERE user_id=? AND is_valid=1
                   AND last_activity > DATE_SUB(NOW(), INTERVAL 4 HOUR) LIMIT 1",
                [$userId]
            )->getRow();

            if ($anySession) {
                $db->query(
                    "UPDATE user_sessions SET session_id=?, last_activity=NOW() WHERE user_id=? AND is_valid=1",
                    [$sid, $userId]
                );
            } else {
                $session->destroy();
                if ($request->isAJAX()) {
                    return service('response')->setStatusCode(401)
                        ->setJSON(['status'=>false,'message'=>'Session expired. Please log in again.']);
                }
                return redirect()->to(base_url('student/login'))->with('error', 'Your session has expired. Please sign in again.');
            }
        } else {
            $db->query("UPDATE user_sessions SET last_activity=NOW() WHERE session_id=?", [$sid]);
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}