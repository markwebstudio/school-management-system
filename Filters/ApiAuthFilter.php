<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * ApiAuthFilter — Bearer Token Authentication + Rate Limiting for REST API
 *
 * Runs before every request under api/v1/*.
 * Session cookies are never checked here — the API is stateless.
 *
 * Phase 6 addition — API Rate Limiting:
 *
 *   After the token is validated (steps 1–5 unchanged), step 6 checks the
 *   rate_limit_log table to enforce a sliding-window request limit.
 *
 *   ALGORITHM (sliding window):
 *     1. Count rows in rate_limit_log WHERE token_id = ? AND requested_at > (NOW - window)
 *     2. If count >= limit → return 429 Too Many Requests
 *     3. Otherwise → INSERT a new row and allow the request through
 *     4. Prune rows older than the window to keep the table small
 *
 *   SETTINGS (read from system_settings, both configurable by superadmin):
 *     api_rate_limit_requests  — max requests per token per window  (default 60)
 *     api_rate_limit_window    — window length in seconds           (default 60)
 *
 *   RESPONSE on rate limit hit:
 *     HTTP 429 with JSON body and standard Retry-After header.
 *     The header value is the number of seconds until the oldest request in
 *     the current window expires (i.e. when the next slot opens).
 *
 *   DESIGN CHOICES:
 *     - Rate limiting is per token_id, not per IP. This is correct because
 *       legitimate API users (mobile apps, third-party integrators) may share
 *       an IP via NAT. The token IS the identity.
 *     - The prune query (DELETE ... WHERE requested_at < window boundary) runs
 *       every request but only touches rows older than the window — it is fast
 *       and keeps the table from growing unbounded.
 *     - The INSERT and COUNT are not atomic, so under extreme concurrency a
 *       token could briefly exceed the limit by a small amount. For an EduERP
 *       system this is acceptable. A Redis-based limiter would be needed for
 *       strict enforcement at scale.
 *
 * File: app/Filters/ApiAuthFilter.php
 */
class ApiAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // ── 1. Extract raw Bearer token ───────────────────────────────────────
        $authHeader = $request->getHeaderLine('Authorization');

        if (empty($authHeader) || ! str_starts_with($authHeader, 'Bearer ')) {
            return $this->deny('Missing or malformed Authorization header. Expected: Bearer <token>');
        }

        $rawToken = trim(substr($authHeader, 7));

        if (strlen($rawToken) < 32) {
            return $this->deny('Invalid token format.');
        }

        // ── 2. Hash and look up in DB ─────────────────────────────────────────
        $tokenHash = hash('sha256', $rawToken);
        $db        = Database::connect();

        $token = $db->query(
            "SELECT t.*, u.username, u.role, u.is_active AS user_active
             FROM api_tokens t
             JOIN users u ON u.user_id = t.user_id
             WHERE t.token_hash = ? AND t.is_active = 1
             LIMIT 1",
            [$tokenHash]
        )->getRowArray();

        if (! $token) {
            return $this->deny('Invalid or revoked token.');
        }

        // ── 3. Expiry check ───────────────────────────────────────────────────
        if (! empty($token['expires_at']) && strtotime($token['expires_at']) < time()) {
            return $this->deny('Token has expired.');
        }

        // ── 4. User still active ──────────────────────────────────────────────
        if (! $token['user_active']) {
            return $this->deny('Associated user account is inactive.');
        }

        // ── 5. Scope check ────────────────────────────────────────────────────
        if (! empty($arguments)) {
            $requiredScope = implode(':', $arguments);
            $grantedScopes = json_decode($token['scopes'] ?? '[]', true) ?: [];

            $hasAccess = in_array($requiredScope, $grantedScopes, true)
                      || in_array('admin', $grantedScopes, true);

            if (! $hasAccess) {
                return $this->deny(
                    "Token does not have required scope: '{$requiredScope}'.",
                    403
                );
            }
        }

        // ── 6. Rate limiting (Phase 6) ────────────────────────────────────────
        $rateLimitResult = $this->checkRateLimit($db, (int) $token['token_id'], $request->getIPAddress());

        if ($rateLimitResult !== null) {
            return $rateLimitResult; // 429 response
        }

        // ── 7. Inject identity into request globals (no session writes) ───────
        $request->apiTenantId = (int) $token['tenant_id'];
        $request->apiUserId   = (int) $token['user_id'];
        $request->apiUsername = $token['username'];
        $request->apiScopes   = json_decode($token['scopes'] ?? '[]', true) ?: [];

        // ── 8. Update last_used (fire-and-forget) ─────────────────────────────
        try {
            $db->query(
                "UPDATE api_tokens SET last_used_at = NOW(), last_used_ip = ? WHERE token_id = ?",
                [$request->getIPAddress(), $token['token_id']]
            );
        } catch (\Throwable $e) {
            log_message('error', '[ApiAuthFilter] Failed to update last_used: ' . $e->getMessage());
        }

        return null; // Allow through
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    // =========================================================================
    //  RATE LIMITING (Phase 6)
    // =========================================================================

    /**
     * Sliding-window rate limiter.
     *
     * Returns null when the request is within limits (allow).
     * Returns a 429 ResponseInterface when the limit is exceeded (deny).
     *
     * @param object $db       Active DB connection
     * @param int    $tokenId  The validated api_tokens.token_id
     * @param string $ip       Caller IP (logged but not used for limiting here)
     */
    private function checkRateLimit(object $db, int $tokenId, string $ip): ?ResponseInterface
    {
        // ── Read limits from system_settings ──────────────────────────────────
        // Two queries, but both are single-row primary-key-like reads and are
        // fast. Cached at the method level (no cross-request caching needed —
        // admin changes should take effect immediately).
        $limitRow  = $db->query(
            "SELECT ss_value FROM system_settings WHERE ss_key = 'api_rate_limit_requests' LIMIT 1"
        )->getRow();
        $windowRow = $db->query(
            "SELECT ss_value FROM system_settings WHERE ss_key = 'api_rate_limit_window' LIMIT 1"
        )->getRow();

        $maxRequests  = (int) ($limitRow?->ss_value  ?? 60);
        $windowSec    = (int) ($windowRow?->ss_value ?? 60);

        // ── Prune stale rows first (keeps table small) ────────────────────────
        // Any row older than the window can never affect the current count,
        // so it is safe to delete. Runs before the COUNT so the count is accurate.
        try {
            $db->query(
                "DELETE FROM rate_limit_log
                 WHERE token_id = ? AND requested_at < DATE_SUB(NOW(), INTERVAL ? SECOND)",
                [$tokenId, $windowSec]
            );
        } catch (\Throwable $e) {
            // If the table doesn't exist yet (migration not run), skip limiting.
            log_message('warning', '[ApiAuthFilter] rate_limit_log prune failed: ' . $e->getMessage());
            return null;
        }

        // ── Count requests in the current window ──────────────────────────────
        $countRow = $db->query(
            "SELECT COUNT(*) AS cnt FROM rate_limit_log
             WHERE token_id = ? AND requested_at > DATE_SUB(NOW(), INTERVAL ? SECOND)",
            [$tokenId, $windowSec]
        )->getRow();

        $currentCount = (int) ($countRow->cnt ?? 0);

        if ($currentCount >= $maxRequests) {
            // ── Compute Retry-After (seconds until oldest slot expires) ───────
            $oldestRow = $db->query(
                "SELECT MIN(requested_at) AS oldest FROM rate_limit_log WHERE token_id = ?",
                [$tokenId]
            )->getRow();

            $retryAfter = $windowSec; // safe default
            if (! empty($oldestRow->oldest)) {
                $oldestTs   = strtotime($oldestRow->oldest);
                $retryAfter = max(1, ($oldestTs + $windowSec) - time());
            }

            log_message('info', "[ApiAuthFilter] Rate limit hit: token_id={$tokenId} ip={$ip} count={$currentCount}/{$maxRequests}");

            return service('response')
                ->setStatusCode(429)
                ->setHeader('Retry-After', (string) $retryAfter)
                ->setHeader('X-RateLimit-Limit',     (string) $maxRequests)
                ->setHeader('X-RateLimit-Remaining', '0')
                ->setHeader('X-RateLimit-Reset',     (string) (time() + $retryAfter))
                ->setContentType('application/json')
                ->setJSON([
                    'success' => false,
                    'error'   => [
                        'code'        => 429,
                        'message'     => "Rate limit exceeded. Maximum {$maxRequests} requests per {$windowSec} seconds.",
                        'retry_after' => $retryAfter,
                    ],
                ]);
        }

        // ── Log this request ──────────────────────────────────────────────────
        try {
            $db->query(
                "INSERT INTO rate_limit_log (token_id, ip_address, endpoint, requested_at)
                 VALUES (?, ?, ?, NOW())",
                [$tokenId, $ip, service('uri')->getPath()]
            );
        } catch (\Throwable $e) {
            log_message('warning', '[ApiAuthFilter] rate_limit_log insert failed: ' . $e->getMessage());
        }

        return null; // Within limits — allow through
    }

    // =========================================================================
    //  HELPERS
    // =========================================================================

    private function deny(string $message, int $statusCode = 401): ResponseInterface
    {
        return service('response')
            ->setStatusCode($statusCode)
            ->setContentType('application/json')
            ->setJSON([
                'success' => false,
                'error'   => [
                    'code'    => $statusCode,
                    'message' => $message,
                ],
            ]);
    }
}