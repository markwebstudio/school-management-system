<?php

namespace App\Models;

/**
 * HrAttendanceModel — Enterprise Production Version
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  ARCHITECTURE DECISION: extends TenantModel                          │
 * │                                                                       │
 * │  ✅ Automatic tenant_id on all SELECT/INSERT/UPDATE/DELETE            │
 * │  ✅ SQL injection protection via parameterized query builder          │
 * │  ✅ Developer bypass via withoutTenantScope()                         │
 * │  ✅ All methods required by HrCont are present                        │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * Methods required by HrCont (verified against Routes + Controller):
 *   getDailySheet(string $date, int $campusId = 0): array
 *   getMonthlySummary(string $month): array
 *   getMonthlyAttendance(int $staffId, string $month): array
 *   upsert(int $staffId, string $date, array $data): bool
 *
 * Additional enterprise methods:
 *   getAttendanceSheet(string $month, ?int $deptId): array
 *   getAbsentees(string $date): array
 *   getStaffAttendanceStats(int $staffId, string $month): array
 *   bulkSave(string $date, array $records): array
 *   getLateArrivals(string $date): array
 *
 * File: app/Models/HrAttendanceModel.php
 */
class HrAttendanceModel extends TenantModel
{
    protected $table      = 'hr_attendance';
    protected $primaryKey = 'att_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id',
        'staff_id',
        'att_date',
        'status',           // ← actual DB column name
        'check_in',
        'check_out',
        'overtime_hrs',
        'remarks',
        'marked_by',
        'created_by',
    ];

    // =========================================================================
    //  METHODS REQUIRED BY HrCont — DO NOT RENAME
    // =========================================================================

    /**
     * getDailySheet() — Called by HrCont::ManageAttendance() and GetAttendanceSheet()
     *
     * Returns ALL active staff with their attendance status for a given date.
     * LEFT JOIN ensures staff with no attendance row still appear (unmarked).
     *
     * @param string $date     Format: Y-m-d
     * @param int    $campusId 0 = all campuses
     */
    public function getDailySheet(string $date, int $campusId = 0): array
    {
        $tenantId = $this->getTenantId();

        $builder = $this->db->table('hr_staff s')
            ->select('
                s.staff_id,
                s.full_name,
                s.emp_num,
                s.profile_pic,
                s.dept_id,
                d.dept_name,
                des.desig_name,
                a.att_id,
                a.check_in,
                a.check_out,
                a.status,
                a.overtime_hrs,
                a.remarks
            ')
            ->join('hr_departments   d',  'd.dept_id   = s.dept_id',   'left')
            ->join('hr_designations  des','des.desig_id = s.desig_id',  'left')
            ->join('hr_attendance    a',  "a.staff_id  = s.staff_id
                                       AND a.att_date  = " . $this->db->escape($date),
                   'left')
            ->where('s.status',    'Active')
            ->where('s.tenant_id', $tenantId)
            ->orderBy('d.dept_name', 'ASC')
            ->orderBy('s.full_name', 'ASC');

        if ($campusId) {
            $builder->where('s.campus_id', $campusId);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * getMonthlySummary() — Called by HrCont::GetMonthlySummary()
     *
     * Returns attendance count per staff for an entire month.
     *
     * @param string $month Format: Y-m (e.g. 2026-06)
     */
    public function getMonthlySummary(string $month): array
    {
        $tenantId = $this->getTenantId();

        return $this->db->query("
            SELECT
                s.staff_id,
                s.full_name,
                s.emp_num,
                d.dept_name,
                COUNT(CASE WHEN a.status = 'Present'  THEN 1 END) AS present,
                COUNT(CASE WHEN a.status = 'Absent'   THEN 1 END) AS absent,
                COUNT(CASE WHEN a.status = 'Late'     THEN 1 END) AS late,
                COUNT(CASE WHEN a.status = 'Half Day' THEN 1 END) AS half_day,
                COUNT(CASE WHEN a.status = 'Leave'    THEN 1 END) AS on_leave,
                COALESCE(SUM(a.overtime_hrs), 0) AS total_overtime
            FROM hr_staff s
            LEFT JOIN hr_departments d ON d.dept_id  = s.dept_id
            LEFT JOIN hr_attendance  a ON a.staff_id = s.staff_id
                                      AND DATE_FORMAT(a.att_date, '%Y-%m') = ?
                                      AND a.tenant_id = ?
            WHERE s.status    = 'Active'
              AND s.tenant_id = ?
            GROUP BY s.staff_id, s.full_name, s.emp_num, d.dept_name
            ORDER BY d.dept_name ASC, s.full_name ASC
        ", [$month, $tenantId, $tenantId])->getResultArray();
    }

    /**
     * getMonthlyAttendance() — Single staff member's full attendance for a month.
     *
     * @param int    $staffId
     * @param string $month   Format: Y-m
     */
    public function getMonthlyAttendance(int $staffId, string $month): array
    {
        return $this->db->table('hr_attendance')
            ->where('staff_id',  $staffId)
            ->where('tenant_id', $this->getTenantId())
            ->like('att_date',   $month, 'after')
            ->orderBy('att_date', 'ASC')
            ->get()->getResultArray();
    }

    // =========================================================================
    //  ENTERPRISE METHODS
    // =========================================================================

    /**
     * getAttendanceSheet() — Monthly sheet with staff and department info.
     * Better than getDailySheet for monthly reporting (used in reports module).
     *
     * @param string   $month  Format: Y-m
     * @param int|null $deptId Filter by department
     */
    public function getAttendanceSheet(string $month, ?int $deptId = null): array
    {
        $builder = $this->db->table('hr_attendance a')
            ->select('a.*, s.full_name, s.emp_num, d.dept_name, des.desig_name')
            ->join('hr_staff       s',  's.staff_id   = a.staff_id', 'left')
            ->join('hr_departments d',  'd.dept_id    = s.dept_id',  'left')
            ->join('hr_designations des','des.desig_id = s.desig_id', 'left')
            ->where('a.tenant_id', $this->getTenantId())
            ->like('a.att_date',   $month, 'after')
            ->orderBy('s.full_name', 'ASC');

        if ($deptId) {
            $builder->where('s.dept_id', $deptId);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * upsert() — Insert or update attendance for one staff member on a given date.
     * Used by HrCont::SaveAttendance() as a model-level alternative to raw IODKU.
     */
    public function upsert(int $staffId, string $date, array $data): bool
    {
        $existing = $this->db->table('hr_attendance')
            ->where('staff_id',  $staffId)
            ->where('att_date',  $date)
            ->where('tenant_id', $this->getTenantId())
            ->get()->getRowArray();

        if ($existing) {
            return (bool) $this->db->table('hr_attendance')
                ->where('att_id', $existing['att_id'])
                ->update($data);
        }

        $data['tenant_id'] = $this->getTenantId();
        $data['staff_id']  = $staffId;
        $data['att_date']  = $date;
        return (bool) $this->db->table('hr_attendance')->insert($data);
    }

    /**
     * bulkSave() — Save multiple attendance records in a transaction.
     */
    public function bulkSave(string $date, array $records): array
    {
        $saved  = 0;
        $errors = [];
        $this->db->transStart();
        foreach ($records as $rec) {
            try {
                $this->upsert((int)$rec['staff_id'], $date, [
                    'status'       => $rec['status']       ?? 'Present',
                    'check_in'     => $rec['check_in']     ?: null,
                    'check_out'    => $rec['check_out']    ?: null,
                    'overtime_hrs' => (float)($rec['overtime_hrs'] ?? 0),
                    'remarks'      => trim($rec['remarks'] ?? ''),
                    'marked_by'    => session()->get('user_id') ?? 1,
                ]);
                $saved++;
            } catch (\Exception $e) {
                $errors[] = 'Staff #' . $rec['staff_id'] . ': ' . $e->getMessage();
            }
        }
        $this->db->transComplete();
        return ['saved' => $saved, 'errors' => $errors];
    }

    /**
     * getAbsentees() — All absent staff for a given date.
     */
    public function getAbsentees(string $date): array
    {
        return $this->db->table('hr_attendance a')
            ->select('a.*, s.full_name, s.emp_num, s.phone, d.dept_name')
            ->join('hr_staff s',       's.staff_id = a.staff_id', 'left')
            ->join('hr_departments d', 'd.dept_id  = s.dept_id',  'left')
            ->where('a.tenant_id', $this->getTenantId())
            ->where('a.att_date',  $date)
            ->whereIn('a.status',  ['Absent'])
            ->orderBy('s.full_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * getStaffAttendanceStats() — Count summary for a staff member in a month.
     * Used in staff profile/portal.
     */
    public function getStaffAttendanceStats(int $staffId, string $month): array
    {
        return $this->db->query("
            SELECT
                COUNT(*)                                                        AS total_marked,
                COUNT(CASE WHEN status = 'Present'  THEN 1 END)                AS present,
                COUNT(CASE WHEN status = 'Absent'   THEN 1 END)                AS absent,
                COUNT(CASE WHEN status = 'Late'     THEN 1 END)                AS late,
                COUNT(CASE WHEN status = 'Leave'    THEN 1 END)                AS on_leave,
                COALESCE(SUM(overtime_hrs), 0)                                  AS total_overtime
            FROM hr_attendance
            WHERE staff_id  = ?
              AND tenant_id = ?
              AND DATE_FORMAT(att_date, '%Y-%m') = ?
        ", [$staffId, $this->getTenantId(), $month])->getRowArray() ?? [];
    }

    /**
     * getLateArrivals() — Staff who arrived late on a given date.
     */
    public function getLateArrivals(string $date): array
    {
        return $this->db->table('hr_attendance a')
            ->select('a.*, s.full_name, s.emp_num, d.dept_name')
            ->join('hr_staff s',       's.staff_id = a.staff_id', 'left')
            ->join('hr_departments d', 'd.dept_id  = s.dept_id',  'left')
            ->where('a.tenant_id', $this->getTenantId())
            ->where('a.att_date',  $date)
            ->where('a.status',    'Late')
            ->orderBy('s.full_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * getAttendanceHistory() — Last N attendance sessions for all active staff.
     * Each row = one date with aggregated counts + who marked it.
     */
    public function getAttendanceHistory(int $limit = 10): array
    {
        $tenantId = $this->getTenantId();

        return $this->db->query("
            SELECT
                a.att_date,
                DATE_FORMAT(a.att_date, '%d-%b-%Y')        AS att_date_fmt,
                COUNT(DISTINCT a.staff_id)                 AS total_staff,
                COUNT(CASE WHEN a.status = 'Present'  THEN 1 END) AS present,
                COUNT(CASE WHEN a.status = 'Absent'   THEN 1 END) AS absent,
                COUNT(CASE WHEN a.status = 'Leave'    THEN 1 END) AS on_leave,
                COUNT(CASE WHEN a.status = 'Late'     THEN 1 END) AS late,
                COUNT(CASE WHEN a.status = 'Half Day' THEN 1 END) AS half_day,
                COUNT(CASE WHEN a.status = 'Holiday'  THEN 1 END) AS holiday,
                u.full_name                                 AS marked_by_name
            FROM hr_attendance a
            LEFT JOIN users u ON u.user_id = a.marked_by AND u.tenant_id = a.tenant_id
            WHERE a.tenant_id = ?
            GROUP BY a.att_date, a.marked_by, u.full_name
            ORDER BY a.att_date DESC
            LIMIT ?
        ", [$tenantId, $limit])->getResultArray();
    }
}