<?php

namespace App\Models;

use CodeIgniter\Model;
use Config\Database;

/**
 * TenantModel — Base Model with automatic tenant + campus scoping
 *
 * Phase 5 additions (campus_id support):
 *
 *  1. $campusColumn property — the column name used for campus filtering.
 *     Defaults to 'campus_id'. Child models can override if needed.
 *
 *  2. $campusScopeEnabled flag — mirrors $tenantScopeEnabled. Starts true.
 *     Automatically disabled when the session has no campus_id set (i.e.
 *     the user is not filtered to a specific campus — they see all campuses).
 *
 *  3. currentCampusId() — reads campus_id from session.
 *     Returns 0 when not set, which disables campus scoping.
 *
 *  4. shouldScopeByCampus() — true only when ALL of:
 *       - $campusScopeEnabled is true
 *       - The child model declares $hasCampusId = true (opt-in)
 *       - The session has a campus_id > 0
 *       - The user is not a developer/superadmin (they see all campuses)
 *
 *  5. withoutCampusScope() / withCampusScope() — manual override methods,
 *     matching the existing tenant scope API.
 *
 *  6. getCampusId() — public helper, same pattern as getTenantId().
 *
 *  7. All six CI4 Model overrides (findAll, find, first, insert, update,
 *     delete, countAllResults) now also apply campus scoping after tenant
 *     scoping when shouldScopeByCampus() is true.
 *
 * DESIGN DECISION — Opt-in campus scoping via $hasCampusId
 * ─────────────────────────────────────────────────────────
 * Not every table has campus_id yet (master tables like fee_type, sections,
 * city_namedata never will). Adding campus_id blindly to every WHERE clause
 * would break those models with "Unknown column" errors.
 *
 * Solution: child models that have campus_id set:
 *   protected bool $hasCampusId = true;
 *
 * Models without campus_id leave this at the default (false) and are
 * completely unaffected by this change.
 *
 * WHEN CAMPUS SCOPING IS ACTIVE
 * ─────────────────────────────
 * Session must have campus_id set AND > 0. This happens at login:
 *   - Regular staff → campus_id from hr_staff row
 *   - Superadmin / developer → no campus_id in session → sees all campuses
 *   - Single-campus deployments → campus_id = 1 always → no visible change
 *
 * File: app/Models/TenantModel.php
 */
class TenantModel extends Model
{
    // ── Tenant scope ──────────────────────────────────────────────────────────
    protected string $tenantColumn      = 'tenant_id';
    private bool     $tenantScopeEnabled = true;

    // ── Campus scope (Phase 5) ────────────────────────────────────────────────

    /**
     * Column name for campus filtering. Override in child if different.
     */
    protected string $campusColumn = 'campus_id';

    /**
     * Opt-in flag. Set to TRUE in any child model that has campus_id.
     * Leave as FALSE (default) for master/config tables that never will.
     *
     * @example
     *   class studentModel extends TenantModel {
     *       protected bool $hasCampusId = true;
     *   }
     */
    protected bool $hasCampusId = false;

    /**
     * Runtime toggle — mirrors $tenantScopeEnabled.
     */
    private bool $campusScopeEnabled = true;

    // =========================================================================
    //  TENANT RESOLUTION
    // =========================================================================

    protected function currentTenantId(): int
    {
        $tenantId = session()->get('tenant_id');
        if (! $tenantId) {
            $userId = session()->get('user_id');
            if ($userId) {
                $row = $this->db->query(
                    "SELECT tenant_id FROM users WHERE user_id = ? LIMIT 1", [$userId]
                )->getRowArray();
                $tenantId = $row['tenant_id'] ?? 1;
                session()->set('tenant_id', $tenantId);
            }
        }
        return (int) ($tenantId ?? 1);
    }

    protected function shouldScope(): bool
    {
        if (! $this->tenantScopeEnabled) return false;
        if (session()->get('is_developer') && ! $this->tenantScopeEnabled) return false;
        return true;
    }

    // =========================================================================
    //  CAMPUS RESOLUTION (Phase 5)
    // =========================================================================

    /**
     * Return the campus_id from the current session.
     * Returns 0 when not set (means "all campuses" — no campus filter applied).
     */
    protected function currentCampusId(): int
    {
        return (int) (session()->get('campus_id') ?? 0);
    }

    /**
     * True when all conditions for campus filtering are met:
     *  1. This model has opted in ($hasCampusId = true)
     *  2. Campus scope is not explicitly disabled
     *  3. The session has a specific campus_id > 0
     *  4. The user is not a developer or superadmin (they see all campuses)
     */
    protected function shouldScopeByCampus(): bool
    {
        if (! $this->hasCampusId)        return false;
        if (! $this->campusScopeEnabled) return false;
        if ($this->currentCampusId() === 0) return false;

        // Developers and superadmins always see all campuses
        if (session()->get('is_developer'))                    return false;
        if (session()->get('role') === 'superadmin')           return false;

        return true;
    }

    // =========================================================================
    //  CAMPUS SCOPE CONTROL (Phase 5)
    // =========================================================================

    /**
     * Temporarily disable campus scoping for the next query.
     * Chainable: $this->model->withoutCampusScope()->findAll()
     */
    public function withoutCampusScope(): static
    {
        $this->campusScopeEnabled = false;
        return $this;
    }

    /**
     * Re-enable campus scoping (it is on by default).
     */
    public function withCampusScope(): static
    {
        $this->campusScopeEnabled = true;
        return $this;
    }

    /**
     * Public helper — same pattern as getTenantId().
     */
    public function getCampusId(): int
    {
        return $this->currentCampusId();
    }

    // =========================================================================
    //  TENANT SCOPE CONTROL
    // =========================================================================

    public function withoutTenantScope(): static
    {
        if (! session()->get('is_developer') && session()->get('role') !== 'superadmin') {
            log_message('warning', '[TenantModel] withoutTenantScope() called by non-developer user_id=' . session()->get('user_id'));
            return $this;
        }
        $this->tenantScopeEnabled = false;
        return $this;
    }

    public function withTenantScope(): static
    {
        $this->tenantScopeEnabled = true;
        return $this;
    }

    // =========================================================================
    //  CI4 MODEL OVERRIDES — tenant + campus scoping applied here
    // =========================================================================

    public function findAll(?int $limit = null, int $offset = 0): array
    {
        if ($this->shouldScope())          $this->where($this->tenantColumn, $this->currentTenantId());
        if ($this->shouldScopeByCampus())  $this->where($this->campusColumn, $this->currentCampusId());
        $this->tenantScopeEnabled = true;
        $this->campusScopeEnabled = true;
        return parent::findAll($limit, $offset);
    }

    public function find($id = null)
    {
        if ($this->shouldScope())          $this->where($this->tenantColumn, $this->currentTenantId());
        if ($this->shouldScopeByCampus())  $this->where($this->campusColumn, $this->currentCampusId());
        $this->tenantScopeEnabled = true;
        $this->campusScopeEnabled = true;
        return parent::find($id);
    }

    public function first()
    {
        if ($this->shouldScope())          $this->where($this->tenantColumn, $this->currentTenantId());
        if ($this->shouldScopeByCampus())  $this->where($this->campusColumn, $this->currentCampusId());
        $this->tenantScopeEnabled = true;
        $this->campusScopeEnabled = true;
        return parent::first();
    }

    public function insert($data = null, bool $returnID = true)
    {
        // Auto-stamp tenant_id
        if (is_array($data) && ! isset($data[$this->tenantColumn])) {
            $data[$this->tenantColumn] = $this->currentTenantId();
        }
        if (! in_array($this->tenantColumn, $this->allowedFields)) {
            $this->allowedFields[] = $this->tenantColumn;
        }

        // Auto-stamp campus_id when the model opts in and session has one
        if ($this->hasCampusId && is_array($data) && ! isset($data[$this->campusColumn])) {
            $campusId = $this->currentCampusId();
            if ($campusId > 0) {
                $data[$this->campusColumn] = $campusId;
            }
        }
        if ($this->hasCampusId && ! in_array($this->campusColumn, $this->allowedFields)) {
            $this->allowedFields[] = $this->campusColumn;
        }

        return parent::insert($data, $returnID);
    }

    public function update($id = null, $data = null): bool
    {
        if ($this->shouldScope())          $this->where($this->tenantColumn, $this->currentTenantId());
        if ($this->shouldScopeByCampus())  $this->where($this->campusColumn, $this->currentCampusId());
        $this->tenantScopeEnabled = true;
        $this->campusScopeEnabled = true;
        return parent::update($id, $data);
    }

    public function delete($id = null, bool $purge = false)
    {
        if ($this->shouldScope())          $this->where($this->tenantColumn, $this->currentTenantId());
        if ($this->shouldScopeByCampus())  $this->where($this->campusColumn, $this->currentCampusId());
        $this->tenantScopeEnabled = true;
        $this->campusScopeEnabled = true;
        return parent::delete($id, $purge);
    }

    public function countAllResults(bool $reset = true, bool $test = false): int
    {
        if ($this->shouldScope())          $this->where($this->tenantColumn, $this->currentTenantId());
        if ($this->shouldScopeByCampus())  $this->where($this->campusColumn, $this->currentCampusId());
        $this->tenantScopeEnabled = true;
        $this->campusScopeEnabled = true;
        return parent::countAllResults($reset, $test);
    }

    // =========================================================================
    //  HELPERS
    // =========================================================================

    public function getTenantId(): int
    {
        return $this->currentTenantId();
    }

    // =========================================================================
    //  SaaS METHODS — unchanged from Phase 3
    // =========================================================================

    /**
     * Get active subscription for a tenant.
     */
    public static function getActiveSub(int $tenantId): ?array
    {
        $db = Database::connect();
        return $db->query("
            SELECT ts.*, sp.plan_name, sp.plan_code, sp.monthly_price, sp.modules_allowed,
                   sp.max_students, sp.max_staff, sp.max_users, sp.color,
                   DATEDIFF(ts.end_date, CURDATE()) AS days_left
            FROM tenant_subscriptions ts
            JOIN subscription_plans sp ON sp.plan_id = ts.plan_id
            WHERE ts.tenant_id = ? AND ts.status = 'Active'
              AND ts.end_date >= CURDATE()
            ORDER BY ts.end_date DESC
            LIMIT 1
        ", [$tenantId])->getRowArray() ?: null;
    }

    /**
     * Get tenant license.
     */
    public static function getTenantLicense(int $tenantId): ?array
    {
        $db = Database::connect();
        return $db->query(
            "SELECT *, DATEDIFF(expiry_date, CURDATE()) AS days_left
             FROM tenant_licenses
             WHERE tenant_id=? AND is_active=1 LIMIT 1",
            [$tenantId]
        )->getRowArray() ?: null;
    }

    /**
     * Check if a module is allowed by the tenant's current plan.
     */
    public static function isModuleAllowed(int $tenantId, string $moduleKey): bool
    {
        $sub = self::getActiveSub($tenantId);
        if (! $sub) return true;
        if (! $sub['modules_allowed']) return true;
        $allowed = json_decode($sub['modules_allowed'], true) ?? [];
        return in_array($moduleKey, $allowed);
    }

    /**
     * Check if tenant is within usage limits.
     */
    public static function checkLimits(int $tenantId): array
    {
        $sub = self::getActiveSub($tenantId);
        if (! $sub) return ['ok' => true];

        $db = Database::connect();

        $studentCount = (int) $db->query(
            "SELECT COUNT(*) AS cnt FROM student_data WHERE tenant_id=? AND st_status=1",
            [$tenantId]
        )->getRow()->cnt;

        $staffCount = (int) $db->query(
            "SELECT COUNT(*) AS cnt FROM hr_staff WHERE tenant_id=? AND status='Active'",
            [$tenantId]
        )->getRow()->cnt;

        $userCount = (int) $db->query(
            "SELECT COUNT(*) AS cnt FROM users WHERE tenant_id=? AND is_active=1",
            [$tenantId]
        )->getRow()->cnt;

        $maxStudents = (int) $sub['max_students'];
        $maxStaff    = (int) $sub['max_staff'];
        $maxUsers    = (int) $sub['max_users'];

        return [
            'ok'           => true,
            'students'     => $studentCount,
            'max_students' => $maxStudents,
            'students_ok'  => ($maxStudents === 0 || $studentCount < $maxStudents),
            'staff'        => $staffCount,
            'max_staff'    => $maxStaff,
            'staff_ok'     => ($maxStaff === 0 || $staffCount < $maxStaff),
            'users'        => $userCount,
            'max_users'    => $maxUsers,
            'users_ok'     => ($maxUsers === 0 || $userCount < $maxUsers),
            'plan_name'    => $sub['plan_name'],
            'days_left'    => (int) $sub['days_left'],
        ];
    }
}