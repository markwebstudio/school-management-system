<?php

namespace App\Models;

/**
 * HrLeaveModel — Enterprise Production Version
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  Methods required by HrCont (MUST NOT be renamed):                   │
 * │   getLeaveWithDetails(): array      ← ManageLeave()                  │
 * │   getStaffLeaves(int $id): array    ← ViewStaff() + PrintStaffProfile│
 * │                                                                       │
 * │  New enterprise methods added:                                        │
 * │   getPendingLeaves(): array         ← Dashboard / approval queue     │
 * │   getLeavesByStaff(int $id): array  ← Alias of getStaffLeaves        │
 * │   approveLeave(int $id): bool                                        │
 * │   rejectLeave(int $id, string $note): bool                           │
 * │   getLeaveSummary(int $staffId, string $year): array                 │
 * │   countPendingByStaff(int $staffId): int                             │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * File: app/Models/HrLeaveModel.php
 */
class HrLeaveModel extends TenantModel
{
    protected $table      = 'hr_leaves';
    protected $primaryKey = 'leave_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id',
        'staff_id',
        'leave_type_id',
        'from_date',
        'to_date',
        'total_days',
        'reason',
        'status',
        'approved_by',
        'approved_at',
        'rejection_note',
        'created_by',
    ];

    // =========================================================================
    //  METHODS REQUIRED BY HrCont — DO NOT RENAME
    // =========================================================================

    /**
     * getLeaveWithDetails() — Called by HrCont::ManageLeave()
     *
     * Returns ALL leaves across all staff with full join details.
     * Scoped to current tenant automatically.
     */
    public function getLeaveWithDetails(): array
    {
        return $this->db->table('hr_leaves l')
            ->select('
                l.*,
                s.full_name,
                s.emp_num,
                d.dept_name,
                lt.leave_name,
                lt.is_paid
            ')
            ->join('hr_staff        s',  's.staff_id       = l.staff_id',       'left')
            ->join('hr_leave_types  lt', 'lt.leave_type_id = l.leave_type_id',  'left')
            ->join('hr_departments  d',  'd.dept_id        = s.dept_id',        'left')
            ->where('l.tenant_id', $this->getTenantId())
            ->orderBy('l.created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * getStaffLeaves() — Called by HrCont::ViewStaff() and PrintStaffProfile()
     *
     * Returns all leave records for a single staff member.
     *
     * @param int $staffId
     */
    public function getStaffLeaves(int $staffId): array
    {
        return $this->db->table('hr_leaves l')
            ->select('l.*, lt.leave_name, lt.is_paid')
            ->join('hr_leave_types lt', 'lt.leave_type_id = l.leave_type_id', 'left')
            ->where('l.tenant_id', $this->getTenantId())
            ->where('l.staff_id',  $staffId)
            ->orderBy('l.from_date', 'DESC')
            ->get()->getResultArray();
    }

    // =========================================================================
    //  ENTERPRISE METHODS
    // =========================================================================

    /**
     * getLeavesByStaff() — Semantic alias for getStaffLeaves().
     * Used in sample model. Alias kept for forward compatibility.
     */
    public function getLeavesByStaff(int $staffId): array
    {
        return $this->getStaffLeaves($staffId);
    }

    /**
     * getPendingLeaves() — All leaves awaiting approval.
     * Used in approval queue (dashboard widget, leave management).
     */
    public function getPendingLeaves(): array
    {
        return $this->db->table('hr_leaves l')
            ->select('l.*, s.full_name, s.emp_num, lt.leave_name, d.dept_name')
            ->join('hr_staff        s',  's.staff_id       = l.staff_id',      'left')
            ->join('hr_leave_types  lt', 'lt.leave_type_id = l.leave_type_id', 'left')
            ->join('hr_departments  d',  'd.dept_id        = s.dept_id',       'left')
            ->where('l.tenant_id', $this->getTenantId())
            ->where('l.status',    'Pending')
            ->orderBy('l.created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * approveLeave() — Approve a leave request.
     *
     * @param int $leaveId
     * @return bool
     */
    public function approveLeave(int $leaveId): bool
    {
        return (bool) $this->update($leaveId, [
            'status'      => 'Approved',
            'approved_by' => session()->get('user_id') ?? 1,
            'approved_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * rejectLeave() — Reject a leave request with a note.
     *
     * @param int    $leaveId
     * @param string $note
     * @return bool
     */
    public function rejectLeave(int $leaveId, string $note = ''): bool
    {
        return (bool) $this->update($leaveId, [
            'status'         => 'Rejected',
            'approved_by'    => session()->get('user_id') ?? 1,
            'approved_at'    => date('Y-m-d H:i:s'),
            'rejection_note' => $note,
        ]);
    }

    /**
     * getLeaveSummary() — Used days vs entitled days per type for a staff member.
     * Used in staff profile and leave balance widget.
     *
     * @param int    $staffId
     * @param string $year    Format: Y (e.g. 2026)
     */
    public function getLeaveSummary(int $staffId, string $year = ''): array
    {
        $year = $year ?: date('Y');

        return $this->db->query("
            SELECT
                lt.leave_name,
                lt.max_days,
                lt.is_paid,
                COALESCE(SUM(CASE WHEN l.status = 'Approved' THEN l.total_days ELSE 0 END), 0) AS used_days,
                (lt.max_days - COALESCE(SUM(CASE WHEN l.status = 'Approved' THEN l.total_days ELSE 0 END), 0)) AS remaining_days
            FROM hr_leave_types lt
            LEFT JOIN hr_leaves l ON l.leave_type_id = lt.leave_type_id
                                 AND l.staff_id = ?
                                 AND YEAR(l.from_date) = ?
                                 AND l.tenant_id = ?
            WHERE lt.leave_status = 1
            GROUP BY lt.leave_type_id, lt.leave_name, lt.max_days, lt.is_paid
            ORDER BY lt.leave_name
        ", [$staffId, $year, $this->getTenantId()])->getResultArray();
    }

    /**
     * countPendingByStaff() — Quick count of pending leaves for a staff member.
     */
    public function countPendingByStaff(int $staffId): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) AS cnt FROM hr_leaves
             WHERE staff_id = ? AND status = 'Pending' AND tenant_id = ?",
            [$staffId, $this->getTenantId()]
        )->getRow()->cnt;
    }

    /**
     * getLeavesByDateRange() — All leaves overlapping a date range.
     * Used in timetable / class coverage planning.
     */
    public function getLeavesByDateRange(string $fromDate, string $toDate): array
    {
        return $this->db->table('hr_leaves l')
            ->select('l.*, s.full_name, s.emp_num, d.dept_name, lt.leave_name')
            ->join('hr_staff        s',  's.staff_id       = l.staff_id',      'left')
            ->join('hr_leave_types  lt', 'lt.leave_type_id = l.leave_type_id', 'left')
            ->join('hr_departments  d',  'd.dept_id        = s.dept_id',       'left')
            ->where('l.tenant_id',  $this->getTenantId())
            ->where('l.status',     'Approved')
            ->where('l.from_date <=', $toDate)
            ->where('l.to_date >=',   $fromDate)
            ->orderBy('l.from_date', 'ASC')
            ->get()->getResultArray();
    }
}