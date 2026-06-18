<?php

namespace App\Models;

/**
 * UserModel — Phase 3 migrated version + Phase 4 addition
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  DESIGN DECISION — Selective scoping, not blanket TenantModel       │
 * │                                                                     │
 * │  The users table has a tenant_id column, but UserModel cannot       │
 * │  simply extend TenantModel and auto-scope everything because:       │
 * │                                                                     │
 * │  1. findByIdentifier() runs at LOGIN TIME — no session yet.        │
 * │     Auto-scoping would inject WHERE tenant_id = 0, matching no     │
 * │     user, breaking login entirely.                                  │
 * │                                                                     │
 * │  2. usernameExists() / emailExists() must be cross-tenant.         │
 * │     Usernames and emails must be globally unique so a user from     │
 * │     tenant 2 cannot take the same login as a user on tenant 1.     │
 * │                                                                     │
 * │  3. SuperAdminCont::getAllUsers() must see all tenants — that is    │
 * │     its entire purpose.                                             │
 * │                                                                     │
 * │  4. updateLastLogin() / find($userId) — user_id is the correct     │
 * │     isolation key here. A logged-in user always belongs to the      │
 * │     right tenant; adding tenant_id is redundant.                   │
 * │                                                                     │
 * │  SOLUTION: Extend TenantModel to get getTenantId() available,      │
 * │  but scope ONLY the two methods that need it:                       │
 * │    - getUsersByTenant()  → new explicit method, scoped              │
 * │    - insertUser()        → always adds tenant_id to the data        │
 * │                                                                     │
 * │  All other methods stay cross-tenant intentionally.                │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * Changes vs original (Phase 3):
 *  1. extends Model  →  extends TenantModel
 *  2. 'tenant_id' added to $allowedFields
 *  3. getUsersByTenant() added — tenant-scoped user list for normal admin
 *  4. getAllUsers() kept unscoped — used by SuperAdminCont across all tenants
 *  5. insertUser() now always stamps tenant_id from session if not supplied
 *  6. updateLastLogin() simplified — removes the self-referencing sub-query
 *     (was: login_count = SELECT login_count + 1 ... which races on rapid login)
 *     Now uses db->query with atomic SQL increment
 *  7. No changes to method signatures — all callers work without modification
 *
 * Phase 4 addition:
 *  8. getParentByFamilyId() — replaces the inline Database::connect() raw query
 *     that was embedded in StudentCont::CreateParentAccount().
 *
 * File: app/Models/UserModel.php
 */
class UserModel extends TenantModel
{
    protected $table      = 'users';
    protected $primaryKey = 'user_id';

    protected $allowedFields = [
        'tenant_id',          // ← ADDED for Phase 3
        'campus_id', 'username', 'email', 'password_hash', 'full_name',
        'phone', 'profile_pic', 'role', 'is_developer', 'is_active',
        'must_change_pwd', 'last_login', 'last_login_ip', 'login_count',
        'token_2fa', 'pwd_reset_token', 'pwd_reset_exp', 'created_by',
        'parent_family_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // =========================================================================
    //  READ — unscoped (cross-tenant by design — see header)
    // =========================================================================

    /**
     * Return ALL users across all tenants.
     *
     * Used by SuperAdminCont only. Do not add tenant scoping here.
     */
    public function getAllUsers(): array
    {
        return $this->withoutTenantScope()
                    ->orderBy('role',      'ASC')
                    ->orderBy('full_name', 'ASC')
                    ->findAll();
    }

    /**
     * Return users for the current tenant only.
     *
     * Use this everywhere except SuperAdminCont.
     * Replaces the old getAllUsers() for non-superadmin callers.
     */
    public function getUsersByTenant(): array
    {
        return $this->where('tenant_id', $this->getTenantId())
                    ->orderBy('role',      'ASC')
                    ->orderBy('full_name', 'ASC')
                    ->findAll();
    }

    /**
     * Find a user by username or email — cross-tenant.
     *
     * Must NOT be tenant-scoped: runs at login time before any session exists.
     * If scoped, WHERE tenant_id = 0 would match nobody.
     */
    public function findByIdentifier(string $identifier): ?array
    {
        return $this->withoutTenantScope()
                    ->groupStart()
                        ->where('username', $identifier)
                        ->orWhere('email',  $identifier)
                    ->groupEnd()
                    ->where('is_active', 1)
                    ->first();
    }

    // =========================================================================
    //  READ — tenant-scoped portal helpers
    // =========================================================================

    /**
     * Return the parent user account for a given family, scoped to tenant.
     *
     * Used by: StudentCont::CreateParentAccount()
     *
     * Replaces the inline Database::connect() raw query that previously lived
     * in the controller. Returns null when no parent account exists yet, which
     * is the expected state before first-time portal setup.
     *
     * Intentionally scoped to $tenantId parameter (not session) so it can be
     * called safely during provisioning flows where the session tenant may
     * differ from the target tenant.
     */
    public function getParentByFamilyId(int $familyId, int $tenantId): ?array
    {
        return $this->db->query(
            "SELECT user_id, username, full_name
             FROM users
             WHERE parent_family_id = ?
               AND role             = 'parent'
               AND tenant_id        = ?
             LIMIT 1",
            [$familyId, $tenantId]
        )->getRowArray() ?: null;
    }

    // =========================================================================
    //  DUPLICATE CHECKS — unscoped (usernames/emails must be globally unique)
    // =========================================================================

    public function emailExists(string $email, int $excludeId = 0): bool
    {
        $query = $this->withoutTenantScope()->where('email', $email);
        if ($excludeId) $query = $query->where('user_id !=', $excludeId);
        return $query->countAllResults() > 0;
    }

    public function usernameExists(string $username, int $excludeId = 0): bool
    {
        $query = $this->withoutTenantScope()->where('username', $username);
        if ($excludeId) $query = $query->where('user_id !=', $excludeId);
        return $query->countAllResults() > 0;
    }

    /**
     * Only one developer user allowed across the entire deployment.
     * Must be cross-tenant — developer is a global role.
     */
    public function developerExists(int $excludeId = 0): bool
    {
        $query = $this->withoutTenantScope()->where('is_developer', 1);
        if ($excludeId) $query = $query->where('user_id !=', $excludeId);
        return $query->countAllResults() > 0;
    }

    // =========================================================================
    //  WRITE — last login update
    // =========================================================================

    /**
     * Atomically update last_login, last_login_ip, and increment login_count.
     *
     * FIXED: original used a self-referencing sub-query for login_count:
     *   'login_count' => $this->db->query("SELECT login_count ... WHERE user_id = ?")
     *                             ->getRow()->login_count + 1
     *
     * This is a read-then-write race condition: if two logins happen within
     * the same millisecond (e.g. double-click or parallel requests) both reads
     * see the same value and one increment is lost.
     *
     * Fixed with an atomic SQL increment: login_count = login_count + 1
     * which the DB executes as a single locked operation.
     */
    public function updateLastLogin(int $userId, string $ip): void
    {
        $this->db->query(
            "UPDATE users
             SET last_login    = NOW(),
                 last_login_ip = ?,
                 login_count   = login_count + 1
             WHERE user_id = ?",
            [$ip, $userId]
        );
    }

    // =========================================================================
    //  CRUD HELPERS
    // =========================================================================

    /**
     * Insert a new user row.
     *
     * Stamps tenant_id from session if the caller hasn't set it,
     * so callers that pre-date the tenant_id column don't need to change.
     */
    public function insertUser(array $data)
    {
        if (empty($data['tenant_id'])) {
            $data['tenant_id'] = $this->getTenantId();
        }
        return $this->insert($data);
    }

    public function updateUser(int $id, array $data)
    {
        return $this->where('user_id', $id)->set($data)->update();
    }
}