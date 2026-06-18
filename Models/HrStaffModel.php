<?php

namespace App\Models;

/**
 * HrStaffModel — Enterprise Production Version
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  SECURITY FIX: Previous version had SQL injection risk:              │
 * │    WHERE s.tenant_id = {$tenantId}   ← string interpolation         │
 * │  Fixed to:                                                            │
 * │    WHERE s.tenant_id = ?             ← parameterized binding         │
 * │                                                                       │
 * │  Methods required by HrCont (MUST NOT be renamed):                   │
 * │   getAllStaff(): array                                                │
 * │   getActiveStaff(): array                                             │
 * │   getStaffWithDetails(int $id): ?array                               │
 * │   getNextEmpNum(): string                                             │
 * │                                                                       │
 * │  Added shift_id to allowedFields (Phase 3 added shifts table)        │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * File: app/Models/HrStaffModel.php
 */
class HrStaffModel extends TenantModel
{
    protected $table      = 'hr_staff';
    protected $primaryKey = 'staff_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id',
        'emp_num',
        'campus_id',
        'shift_id',         // ← Added in Phase 3 (shifts table)
        'dept_id',
        'desig_id',
        'full_name',
        'father_name',
        'gender',
        'date_birth',
        'joining_date',
        'cnic',
        'phone',
        'whatsapp_num',
        'email',
        'address',
        'city_id',
        'religion',
        'qualification',
        'experience',
        'profile_pic',
        'staff_documents',
        'basic_salary',
        'allowances',
        'deductions',
        'bank_name',
        'bank_account',
        'remarks',
        'status',
        'created_by',
    ];

    // =========================================================================
    //  METHODS REQUIRED BY HrCont — DO NOT RENAME
    // =========================================================================

    /**
     * getAllStaff() — Called by HrCont::ManageStaff() DataTable
     *
     * SECURITY FIX: Was using raw string interpolation `{$tenantId}`.
     * Now uses parameterized query builder.
     */
    public function getAllStaff(): array
    {
        return $this->db->table('hr_staff s')
            ->select('s.*, d.dept_name, des.desig_name')
            ->join('hr_departments   d',  'd.dept_id   = s.dept_id',   'left')
            ->join('hr_designations des', 'des.desig_id = s.desig_id', 'left')
            ->where('s.tenant_id', $this->getTenantId())
            ->orderBy('s.full_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * getActiveStaff() — Called by HrCont::ManageLeave() and PayrollCont
     *
     * SECURITY FIX: Was using raw string interpolation `{$tenantId}`.
     * Now uses parameterized query builder.
     */
    public function getActiveStaff(): array
    {
        return $this->db->table('hr_staff s')
            ->select('s.*, d.dept_name, des.desig_name')
            ->join('hr_departments   d',  'd.dept_id   = s.dept_id',   'left')
            ->join('hr_designations des', 'des.desig_id = s.desig_id', 'left')
            ->where('s.status',    'Active')
            ->where('s.tenant_id', $this->getTenantId())
            ->orderBy('s.full_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * getStaffWithDetails() — Called by HrCont::ViewStaff() and GetStaffById()
     *
     * SECURITY FIX: Was using raw string interpolation `{$tenantId}`.
     * Now uses parameterized binding.
     *
     * @param int $id Staff ID
     */
    public function getStaffWithDetails(int $id): ?array
    {
        return $this->db->query("
            SELECT
                s.*,
                d.dept_name,
                des.desig_name,
                c.city_name,
                sh.shift_name,
                sh.start_time AS shift_start,
                sh.end_time   AS shift_end
            FROM hr_staff s
            LEFT JOIN hr_departments   d   ON d.dept_id   = s.dept_id
            LEFT JOIN hr_designations  des ON des.desig_id = s.desig_id
            LEFT JOIN city_namedata    c   ON c.city_id   = s.city_id
            LEFT JOIN shifts           sh  ON sh.shift_id  = s.shift_id
            WHERE s.staff_id  = ?
              AND s.tenant_id = ?
            LIMIT 1
        ", [$id, $this->getTenantId()])->getRowArray() ?: null;
    }

    /**
     * getNextEmpNum() — Called by HrCont::GetNextEmpNum() (AJAX for Add Staff form)
     *
     * Generates the next employee number based on school settings.
     * Format: {prefix}-{0001}-{postfix}  e.g. EMP-0001-2026
     */
    public function getNextEmpNum(): string
    {
        $school = $this->db->query("
            SELECT staff_prefix, staff_postfix
            FROM school_regist
            WHERE tenant_id = ?
            LIMIT 1
        ", [$this->getTenantId()])->getRowArray();

        $prefix  = ! empty($school['staff_prefix'])  ? trim($school['staff_prefix'])  : 'EMP';
        $postfix = ! empty($school['staff_postfix']) ? trim($school['staff_postfix']) : date('Y');

        $row    = $this->db->query(
            "SELECT MAX(staff_id) AS last_id FROM hr_staff WHERE tenant_id = ?",
            [$this->getTenantId()]
        )->getRowArray();

        $nextId = (int) ($row['last_id'] ?? 0) + 1;

        return $prefix . '-' . str_pad($nextId, 4, '0', STR_PAD_LEFT) . '-' . $postfix;
    }

    // =========================================================================
    //  ENTERPRISE METHODS
    // =========================================================================

    /**
     * getFilteredStaff() — Filter by department and/or status.
     * Used in PayrollCont, AttendanceCont dropdowns.
     */
    public function getFilteredStaff(?int $deptId = null, ?string $status = null): array
    {
        $builder = $this->db->table('hr_staff s')
            ->select('s.*, d.dept_name, des.desig_name')
            ->join('hr_departments   d',  'd.dept_id   = s.dept_id',   'left')
            ->join('hr_designations des', 'des.desig_id = s.desig_id', 'left')
            ->where('s.tenant_id', $this->getTenantId())
            ->orderBy('s.full_name', 'ASC');

        if ($deptId)  $builder->where('s.dept_id', $deptId);
        if ($status)  $builder->where('s.status',  $status);

        return $builder->get()->getResultArray();
    }

    /**
     * cnicExists() — Check if a CNIC is already registered (duplicate prevention).
     *
     * @param string $cnic
     * @param int    $excludeId Exclude this staff_id (for edit checks)
     */
    public function cnicExists(string $cnic, int $excludeId = 0): bool
    {
        $builder = $this->db->table('hr_staff')
            ->where('cnic',      $cnic)
            ->where('tenant_id', $this->getTenantId());

        if ($excludeId) {
            $builder->where('staff_id !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * searchStaff() — Live search for staff (AJAX autocomplete).
     *
     * @param string $query Search term
     * @param int    $limit Max results
     */
    public function searchStaff(string $query, int $limit = 10): array
    {
        return $this->db->table('hr_staff s')
            ->select('s.staff_id, s.full_name, s.emp_num, d.dept_name, des.desig_name')
            ->join('hr_departments   d',  'd.dept_id   = s.dept_id',   'left')
            ->join('hr_designations des', 'des.desig_id = s.desig_id', 'left')
            ->where('s.tenant_id', $this->getTenantId())
            ->where('s.status',    'Active')
            ->groupStart()
                ->like('s.full_name', $query)
                ->orLike('s.emp_num',  $query)
                ->orLike('s.cnic',     $query)
            ->groupEnd()
            ->orderBy('s.full_name', 'ASC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    /**
     * getStaffStats() — Dashboard counts for the HR overview card.
     * Called by HrCont::GetStaffStats()
     */
    public function getStaffStats(): array
    {
        return $this->db->query("
            SELECT
                COUNT(*)                                                         AS total,
                COUNT(CASE WHEN status = 'Active'                   THEN 1 END) AS active,
                COUNT(CASE WHEN status IN ('Inactive','Terminated') THEN 1 END) AS inactive,
                COUNT(CASE WHEN status = 'Terminated'              THEN 1 END) AS terminated,
                (SELECT COUNT(*) FROM hr_departments WHERE tenant_id = ?)     AS depts
            FROM hr_staff
            WHERE tenant_id = ?
        ", [$this->getTenantId(), $this->getTenantId()])->getRowArray() ?? [];
    }

    /**
     * getStaffByDepartment() — All staff grouped under one department.
     */
    public function getStaffByDepartment(int $deptId): array
    {
        return $this->db->table('hr_staff s')
            ->select('s.*, des.desig_name')
            ->join('hr_designations des', 'des.desig_id = s.desig_id', 'left')
            ->where('s.dept_id',   $deptId)
            ->where('s.tenant_id', $this->getTenantId())
            ->where('s.status',    'Active')
            ->orderBy('s.full_name', 'ASC')
            ->get()->getResultArray();
    }
}