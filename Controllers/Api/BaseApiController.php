<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

/**
 * BaseApiController — Shared foundation for all REST API controllers.
 *
 * Key differences from the web BaseController:
 *  - NEVER reads $_SESSION — tenant context comes from ApiAuthFilter via $request properties.
 *  - All responses are JSON (success envelope or error envelope).
 *  - Provides pagination helpers used by list endpoints.
 *  - Logs every mutating action via AuditLogger with api_ prefix so API actions
 *    are distinguishable from web UI actions in the audit log.
 *
 * File: app/Controllers/Api/BaseApiController.php
 */
abstract class BaseApiController extends BaseController
{
    // ── Tenant context (set by ApiAuthFilter, read here) ─────────────────────

    protected function tenantId(): int
    {
        return (int) ($this->request->apiTenantId ?? 0);
    }

    protected function apiUserId(): int
    {
        return (int) ($this->request->apiUserId ?? 0);
    }

    protected function hasScope(string $scope): bool
    {
        $scopes = $this->request->apiScopes ?? [];
        return in_array($scope, $scopes, true) || in_array('admin', $scopes, true);
    }

    // ── Success envelope ──────────────────────────────────────────────────────

    /**
     * 200 OK with data payload.
     */
    protected function ok(array $data, array $meta = []): \CodeIgniter\HTTP\Response
    {
        $body = ['success' => true, 'data' => $data];
        if (! empty($meta)) $body['meta'] = $meta;
        return $this->response->setStatusCode(200)->setJSON($body);
    }

    /**
     * 201 Created — for POST endpoints that create a resource.
     */
    protected function created(array $data, string $message = 'Resource created.'): \CodeIgniter\HTTP\Response
    {
        return $this->response->setStatusCode(201)->setJSON([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ]);
    }

    // ── Error envelopes ───────────────────────────────────────────────────────

    protected function badRequest(string $message, array $errors = []): \CodeIgniter\HTTP\Response
    {
        $body = ['success' => false, 'error' => ['code' => 400, 'message' => $message]];
        if (! empty($errors)) $body['error']['details'] = $errors;
        return $this->response->setStatusCode(400)->setJSON($body);
    }

    protected function notFound(string $message = 'Resource not found.'): \CodeIgniter\HTTP\Response
    {
        return $this->response->setStatusCode(404)->setJSON([
            'success' => false,
            'error'   => ['code' => 404, 'message' => $message],
        ]);
    }

    protected function serverError(string $message = 'An unexpected error occurred.'): \CodeIgniter\HTTP\Response
    {
        return $this->response->setStatusCode(500)->setJSON([
            'success' => false,
            'error'   => ['code' => 500, 'message' => $message],
        ]);
    }

    // ── Pagination helper ─────────────────────────────────────────────────────

    /**
     * Returns [limit, offset, page] from query string.
     * Defaults: page=1, per_page=25, max per_page=100.
     */
    protected function paginate(): array
    {
        $page    = max(1, (int) ($this->request->getGet('page')     ?? 1));
        $perPage = min(100, max(1, (int) ($this->request->getGet('per_page') ?? 25)));
        $offset  = ($page - 1) * $perPage;
        return [$perPage, $offset, $page];
    }

    /**
     * Build a meta pagination block for list responses.
     */
    protected function paginationMeta(int $total, int $page, int $perPage): array
    {
        $totalPages = (int) ceil($total / max($perPage, 1));
        return [
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
            'has_next'    => $page < $totalPages,
            'has_prev'    => $page > 1,
        ];
    }

    // ── Date validation ───────────────────────────────────────────────────────

    protected function isValidDate(string $date): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            && strtotime($date) !== false;
    }

    protected function isValidMonth(string $month): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}$/', $month);
    }
}