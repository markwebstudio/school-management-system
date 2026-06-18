<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * CampusModel — Phase 5 updated
 *
 * Changes vs original:
 *  1. Added tenant_id to $allowedFields — campuses are per-tenant in a
 *     multi-tenant SaaS deployment. Single-school installs use tenant_id = 1.
 *  2. Added deleteCampus() — needed by the new CampusCont.
 *  3. Added getCampusById() — fetch single campus for edit pre-fill.
 *  4. Added toggleStatus() — activate / deactivate without deleting.
 *  5. Added getCampusCount() — used by dashboard KPI and plan limit checks.
 *  6. Added getMainCampus() — returns the campus where is_main = 1.
 *  7. Extend TenantModel instead of plain Model so campus rows are
 *     automatically tenant-scoped when queries flow through the base class.
 *     NOTE: campuses do NOT have campus_id themselves, so $hasCampusId
 *     remains false (the default).
 *
 * File: app/Models/CampusModel.php
 */
class CampusModel extends TenantModel
{
    protected $table      = 'campuses';
    protected $primaryKey = 'campus_id';

    protected $allowedFields = [
        'tenant_id',          // ← ADDED Phase 5
        'campus_name', 'campus_code', 'campus_addr',
        'campus_phone', 'campus_email', 'campus_logo',
        'is_main', 'is_active',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    // campuses table has no updated_at in original schema — add if present
    protected $updatedField  = 'updated_at';

    // =========================================================================
    //  READ
    // =========================================================================

    /**
     * Return all active campuses for the current tenant, main campus first.
     */
    public function getActiveCampuses(): array
    {
        return $this->where('is_active', 1)
                    ->orderBy('is_main', 'DESC')
                    ->orderBy('campus_name', 'ASC')
                    ->findAll();
    }

    /**
     * Return ALL campuses for the current tenant regardless of status.
     */
    public function getAllCampuses(): array
    {
        return $this->orderBy('is_main', 'DESC')
                    ->orderBy('campus_name', 'ASC')
                    ->findAll();
    }

    /**
     * Fetch a single campus by ID (tenant-scoped via TenantModel::find).
     */
    public function getCampusById(int $id): ?array
    {
        return $this->find($id);
    }

    /**
     * Return the main campus record (is_main = 1).
     */
    public function getMainCampus(): ?array
    {
        return $this->where('is_main', 1)->first();
    }

    /**
     * Return the total number of campuses for the current tenant.
     * Used by plan limit checks (max_campuses on subscription_plans).
     */
    public function getCampusCount(): int
    {
        return $this->countAllResults();
    }

    // =========================================================================
    //  WRITE
    // =========================================================================

    /**
     * Insert a new campus. Returns the new campus_id or false on failure.
     */
    public function insertCampus(array $data)
    {
        return $this->insert($data);
    }

    /**
     * Update an existing campus.
     */
    public function updateCampus(int $id, array $data): bool
    {
        return $this->where('campus_id', $id)->set($data)->update();
    }

    /**
     * Soft-delete equivalent: set is_active = 0 instead of removing the row.
     * Prevents accidental loss of campus history when students/staff reference it.
     *
     * The main campus (is_main = 1) cannot be deactivated.
     * Returns false if the campus is the main campus or not found.
     */
    public function deleteCampus(int $id): bool
    {
        $campus = $this->getCampusById($id);

        if (! $campus) return false;
        if ((int) $campus['is_main'] === 1) return false; // protect main campus

        return $this->where('campus_id', $id)->set(['is_active' => 0])->update();
    }

    /**
     * Toggle the is_active status of a campus.
     * Main campus cannot be deactivated — returns current state unchanged.
     *
     * @return int  New is_active value (0 or 1).
     */
    public function toggleStatus(int $id): int
    {
        $campus = $this->getCampusById($id);
        if (! $campus) return 0;

        $current = (int) $campus['is_active'];
        $newVal  = $current ? 0 : 1;

        // Protect main campus from being deactivated
        if ((int) $campus['is_main'] === 1 && $newVal === 0) {
            return 1; // refuse, return current active state
        }

        $this->where('campus_id', $id)->set(['is_active' => $newVal])->update();
        return $newVal;
    }

    /**
     * Check whether a campus name or code already exists for this tenant.
     * Used for duplicate validation on save.
     */
    public function nameOrCodeExists(string $name, string $code, int $excludeId = 0): bool
    {
        $query = $this->groupStart()
                      ->where('campus_name', $name)
                      ->orWhere('campus_code', $code)
                      ->groupEnd();

        if ($excludeId > 0) {
            $query->where('campus_id !=', $excludeId);
        }

        return $query->countAllResults() > 0;
    }
}