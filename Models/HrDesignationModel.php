<?php
// ============================================================
// NOTE: This file contains 6 models for convenience.
// Copy each class into its own individual file.
// ============================================================

// ─────────────────────────────────────────────────────────────
// HrDesignationModel.php → app/Models/HrDesignationModel.php
// ─────────────────────────────────────────────────────────────
namespace App\Models;

class HrDesignationModel extends TenantModel
{
    protected $table      = 'hr_designations';
    protected $primaryKey = 'desig_id';

    // updated_at column added by migration 2026-06-16-100000_AddMissingTimestampsToHrTables
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id',
        'desig_name', 'dept_id', 'desig_status',
    ];

    public function getActive(): array
    {
        return $this->where('desig_status', 1)->orderBy('desig_name')->findAll();
    }

    /**
     * getByDept() — Called by HrCont::GetDesignationsByDept()
     * Alias of getByDepartment() — controller uses this name.
     */
    public function getByDept(int $deptId): array
    {
        return $this->getByDepartment($deptId);
    }

    public function getByDepartment(int $deptId): array
    {
        return $this->where('dept_id', $deptId)
                    ->where('desig_status', 1)
                    ->orderBy('desig_name')
                    ->findAll();
    }

    public function getAllWithDepartment(): array
    {
        return $this->db->table('hr_designations d')
            ->select('d.*, dp.dept_name')
            ->join('hr_departments dp', 'dp.dept_id = d.dept_id', 'left')
            ->orderBy('dp.dept_name', 'ASC')
            ->orderBy('d.desig_name', 'ASC')
            ->get()->getResultArray();
    }
}