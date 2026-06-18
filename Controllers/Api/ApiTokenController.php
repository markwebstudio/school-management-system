<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Services\AuditLogger;
use Config\Database;

/**
 * ApiTokenController — Manage API tokens from the web UI.
 *
 * CHANGED: Expanded ALLOWED_SCOPES to include:
 *   - homework:read, homework:write
 *   - portal:read   (read-only portal data: student, parent, staff endpoints)
 *   - reports:read  (reserved for reporting endpoints)
 *
 * File: app/Controllers/Api/ApiTokenController.php
 */
class ApiTokenController extends BaseController
{
    private const ALLOWED_SCOPES = [
        // Existing
        'students:read',
        'fees:read',
        'attendance:read',
        'attendance:write',
        // ← NEW scopes
        'homework:read',
        'homework:write',
        'portal:read',
        'reports:read',
        // Superscope
        'admin',
    ];

    public function __construct()
    {
        if (! in_array(session()->get('role'), ['superadmin', 'developer'], true)) {
            redirect()->to(base_url('mws-dashboard'))->with('error', 'Access denied.')->send();
            exit;
        }
    }

    // ── Manage page ───────────────────────────────────────────────────────────

    public function Manage()
    {
        return view('api/manage_api_tokens', [
            'title'  => 'API Token Management',
            'scopes' => self::ALLOWED_SCOPES,
        ]);
    }

    // ── Get all tokens (AJAX) ─────────────────────────────────────────────────

    public function GetTokens()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId = (int) session()->get('tenant_id');
        $db       = Database::connect();

        $tokens = $db->query(
            "SELECT t.token_id, t.token_name, t.token_prefix, t.scopes,
                    t.is_active, t.last_used_at, t.last_used_ip,
                    t.expires_at, t.created_at,
                    u.full_name AS created_by_name
             FROM api_tokens t
             LEFT JOIN users u ON u.user_id = t.created_by
             WHERE t.tenant_id = ?
             ORDER BY t.created_at DESC",
            [$tenantId]
        )->getResultArray();

        foreach ($tokens as &$t) {
            $t['scopes']        = json_decode($t['scopes'] ?? '[]', true) ?: [];
            $t['display_token'] = $t['token_prefix'] . '••••••••••••••••';
        }

        return $this->response->setJSON(['status' => true, 'data' => $tokens]);
    }

    // ── Generate a new token (AJAX) ───────────────────────────────────────────

    public function Generate()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId  = (int) session()->get('tenant_id');
        $userId    = (int) session()->get('user_id');
        $name      = trim($this->request->getPost('token_name') ?? '');
        $scopes    = $this->request->getPost('scopes') ?? [];
        $expiresAt = trim($this->request->getPost('expires_at') ?? '');

        if (empty($name))   return $this->jsonError('Token name is required.');
        if (empty($scopes)) return $this->jsonError('At least one scope must be selected.');

        $scopes = array_intersect((array) $scopes, self::ALLOWED_SCOPES);
        if (empty($scopes)) return $this->jsonError('No valid scopes selected.');

        $db    = Database::connect();
        $count = $db->table('api_tokens')
            ->where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->countAllResults();

        if ($count >= 20) {
            return $this->jsonError('Maximum 20 active tokens per tenant. Revoke unused tokens first.');
        }

        $rawToken  = bin2hex(random_bytes(48));
        $tokenHash = hash('sha256', $rawToken);
        $prefix    = substr($rawToken, 0, 8);

        $db->table('api_tokens')->insert([
            'tenant_id'    => $tenantId,
            'user_id'      => $userId,
            'token_name'   => $name,
            'token_hash'   => $tokenHash,
            'token_prefix' => $prefix,
            'scopes'       => json_encode(array_values($scopes)),
            'expires_at'   => ($expiresAt && strtotime($expiresAt)) ? $expiresAt : null,
            'is_active'    => 1,
            'created_by'   => $userId,
        ]);

        AuditLogger::log('Settings', 'api_token_generated', $db->insertID(), $name,
            'API token generated for tenant #' . $tenantId . ' | Scopes: ' . implode(', ', $scopes));

        return $this->response->setJSON([
            'status'    => true,
            'message'   => 'Token generated. Copy it now — it will not be shown again.',
            'raw_token' => $rawToken,
            'prefix'    => $prefix,
            'scopes'    => $scopes,
        ]);
    }

    // ── Revoke a token (AJAX) ─────────────────────────────────────────────────

    public function Revoke()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId = (int) session()->get('tenant_id');
        $tokenId  = (int) $this->request->getPost('token_id');
        $db       = Database::connect();

        $token = $db->table('api_tokens')
            ->where('token_id',  $tokenId)
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();

        if (! $token) return $this->jsonError('Token not found.');

        $db->table('api_tokens')->where('token_id', $tokenId)->update(['is_active' => 0]);

        AuditLogger::log('Settings', 'api_token_revoked', $tokenId, $token['token_name'],
            'API token revoked by ' . session()->get('username'));

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Token '{$token['token_name']}' has been revoked.",
        ]);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}