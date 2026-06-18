<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\RbacConfig;

/**
 * PermissionFilter — RBAC enforcement filter
 *
 * Runs AFTER AuthFilter (which confirms the user is logged in).
 * Checks the current URI prefix against RbacConfig::$permissions.
 *
 * Flow:
 *  1. Developer role → always passes.
 *  2. URI not in permission map → passes (public to all authenticated users).
 *  3. URI in map → user's role must be in the allowed array.
 *  4. POST/DELETE on a write-protected route → checked against writePermissions too.
 *  5. Denied → AJAX gets 403 JSON, browser gets redirect to dashboard with flash error.
 *
 * Registration: added to Filters.php globals.before[] AFTER 'auth'.
 */
class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        // Not logged in — AuthFilter handles this, but be safe
        if (! $session->get('logged_in')) {
            return null;
        }

        $role = (string) ($session->get('role') ?? '');

        // Developer bypasses every permission check
        if ($session->get('is_developer') || $role === 'developer') {
            return null;
        }

        $uri     = service('uri');
        $current = implode('/', $uri->getSegments());
		if (str_starts_with($current, 'api/')) {
			return null;
		}
        $rbac    = new RbacConfig();

        // ── Find the most specific matching prefix ────────────────────────────
        $matchedPrefix    = null;
        $matchedAllowed   = null;
        $longestMatch     = 0;

        foreach ($rbac->permissions as $prefix => $allowed) {
            if (
                ($current === $prefix || str_starts_with($current, $prefix . '/'))
                && strlen($prefix) > $longestMatch
            ) {
                $longestMatch  = strlen($prefix);
                $matchedPrefix = $prefix;
                $matchedAllowed = $allowed;
            }
        }

        // Route not in map → allow all authenticated users
        if ($matchedPrefix === null) {
            return null;
        }

        // ── Check role is in allowed list ─────────────────────────────────────
        if (! in_array($role, $matchedAllowed, true)) {
            return $this->deny($request, $role, $matchedPrefix);
        }

        // ── Check write permissions for POST / DELETE ─────────────────────────
        $method = strtoupper($request->getMethod());
        if (in_array($method, ['POST', 'DELETE', 'PUT', 'PATCH'], true)) {
            foreach ($rbac->writePermissions as $prefix => $writeAllowed) {
                if (
                    ($current === $prefix || str_starts_with($current, $prefix . '/'))
                    && ! in_array($role, $writeAllowed, true)
                ) {
                    return $this->deny($request, $role, $prefix, true);
                }
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function deny(RequestInterface $request, string $role, string $route, bool $writeOnly = false): mixed
    {
        $message = $writeOnly
            ? "Your role ({$role}) can view this section but cannot make changes."
            : "Access denied. Your role ({$role}) does not have permission to access this section.";

        // Log the access attempt
        log_message('warning',
            "[RBAC] DENIED | user_id={$_SESSION['user_id']} role={$role} "
            . "route={$route} ip=" . service('request')->getIPAddress()
        );

        if ($request->isAJAX()) {
            return service('response')
                ->setStatusCode(403)
                ->setJSON([
                    'status'  => false,
                    'code'    => 403,

                    'message' => $message,
                ]);
        }

        return redirect()
            ->to(base_url('mws-dashboard'))
            ->with('rbac_error', $message);
    }
}