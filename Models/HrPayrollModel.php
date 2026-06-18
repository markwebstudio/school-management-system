<?php

namespace App\Models;

/**
 * HrPayrollModel — Enterprise Production Version
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  METHOD NAME ALIGNMENT:                                               │
 * │                                                                       │
 * │  PayrollCont calls:  getMonthPayroll(string $month)                  │
 * │  Sample model had:   getPayrollByMonth(string $month)                │
 * │                                                                       │
 * │  Resolution: Both names exist — getMonthPayroll() is primary,        │
 * │  getPayrollByMonth() is an alias for forward compatibility.           │
 * │                                                                       │
 * │  New fields added for Phase 6:                                        │
 * │   allowance_details (JSON), deduction_details (JSON), working_days   │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * File: app/Models/HrPayrollModel.php
 */
class HrPayrollModel extends TenantModel
{
    protected $table      = 'hr_payroll';
    protected $primaryKey = 'payroll_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id',
        'staff_id',
        'pay_month',
        'basic_salary',
        'allowances',
        'allowance_details',  // ← Phase 6: JSON breakdown
        'overtime_pay',
        'gross_salary',
        'deductions',
        'deduction_details',  // ← Phase 6: JSON breakdown
        'tax',
        'net_salary',
        'present_days',
        'absent_days',
        'leave_days',
        'working_days',       // ← Phase 6: calculated working days
        'status',
        'payment_date',
        'payment_method',
        'notes',
        'created_by',
    ];

    // =========================================================================
    //  METHODS REQUIRED BY PayrollCont — DO NOT RENAME
    // =========================================================================

    /**
     * getMonthPayroll() — Called by PayrollCont::Manage() and GetPayroll()
     *
     * Returns all payroll rows for a given month with staff + dept details.
     *
     * @param string $month Format: Y-m (e.g. 2026-06)
     */
    public function getMonthPayroll(string $month): array
    {
        return $this->db->table('hr_payroll p')
            ->select('
                p.*,
                s.full_name,
                s.emp_num,
                s.bank_name,
                s.bank_account,
                d.dept_name,
                des.desig_name
            ')
            ->join('hr_staff        s',  's.staff_id   = p.staff_id',  'left')
            ->join('hr_departments  d',  'd.dept_id    = s.dept_id',   'left')
            ->join('hr_designations des','des.desig_id = s.desig_id',  'left')
            ->where('p.tenant_id', $this->getTenantId())
            ->where("DATE_FORMAT(p.pay_month, '%Y-%m')", $month)
            ->orderBy('d.dept_name', 'ASC')
            ->orderBy('s.full_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * getByStaff() — Called by PayrollCont to show salary history per staff.
     *
     * @param int $staffId
     */
    public function getByStaff(int $staffId): array
    {
        return $this->db->table('hr_payroll')
            ->where('staff_id',  $staffId)
            ->where('tenant_id', $this->getTenantId())
            ->orderBy('pay_month', 'DESC')
            ->get()->getResultArray();
    }

    // =========================================================================
    //  ENTERPRISE METHODS
    // =========================================================================

    /**
     * getPayrollByMonth() — Alias for getMonthPayroll() (sample model name).
     * Kept for backward compatibility with any future references.
     */
    public function getPayrollByMonth(string $month): array
    {
        return $this->getMonthPayroll($month);
    }

    public function getPayrollPreviewStaff(string $month, int $deptId = 0): array
    {
        $sql = "
            SELECT s.staff_id, s.full_name, s.emp_num, s.basic_salary,
                   s.allowances AS staff_allowances,
                   d.dept_name, des.desig_name,
(SELECT COUNT(*) FROM hr_attendance a
                     WHERE a.staff_id=s.staff_id AND a.status='Present'
                       AND DATE_FORMAT(a.att_date,'%Y-%m') = ?) AS present_days,
                    (SELECT COUNT(*) FROM hr_attendance a
                     WHERE a.staff_id=s.staff_id AND a.status='Absent'
                       AND DATE_FORMAT(a.att_date,'%Y-%m') = ?) AS absent_days,
                    (SELECT COUNT(*) FROM hr_attendance a
                     WHERE a.staff_id=s.staff_id AND a.status='Leave'
                       AND DATE_FORMAT(a.att_date,'%Y-%m') = ?) AS leave_days,
                   (SELECT payroll_id FROM hr_payroll p
                    WHERE p.staff_id=s.staff_id
                      AND DATE_FORMAT(p.pay_month,'%Y-%m') = ?
                      AND p.tenant_id = ?
                    LIMIT 1) AS existing_payroll_id
            FROM hr_staff s
            LEFT JOIN hr_departments d ON d.dept_id = s.dept_id
            LEFT JOIN hr_designations des ON des.desig_id = s.desig_id
            WHERE s.status = 'Active'
              AND s.tenant_id = ?";

        $params = [$month, $month, $month, $month, $this->getTenantId(), $this->getTenantId()];
        if ($deptId) {
            $sql .= ' AND s.dept_id = ?';
            $params[] = $deptId;
        }
        $sql .= ' ORDER BY d.dept_name, s.full_name';

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function savePayrollBatch(array $rows, string $month, bool $skipExisting = false, int $createdBy = 0): array
    {
        $generated = 0;
        $skipped   = 0;
        $payMonthDate = $month . '-01';

        foreach ($rows as $row) {
            if (! empty($row['existing_payroll_id'])) {
                if ($skipExisting) {
                    $skipped++;
                    continue;
                }

                $this->where('payroll_id', (int) $row['existing_payroll_id'])->delete();
            }

            $this->insert([
                'staff_id'          => (int) $row['staff_id'],
                'pay_month'         => $payMonthDate,
                'basic_salary'      => $row['basic_salary'],
                'allowances'        => $row['allowances'],
                'allowance_details' => $row['allowance_details'],
                'gross_salary'      => $row['gross_salary'],
                'deductions'        => $row['deductions'],
                'deduction_details' => $row['deduction_details'],
                'tax'               => $row['tax'],
                'net_salary'        => $row['net_salary'],
                'present_days'      => $row['present_days'],
                'absent_days'       => $row['absent_days'],
                'leave_days'        => $row['leave_days'],
                'working_days'      => $row['working_days'],
                'status'            => $row['status'],
                'payment_date'      => $row['payment_date'],
                'payment_method'    => $row['payment_method'],
                'notes'             => $row['notes'] ?? null,
                'created_by'        => $createdBy,
            ]);
            $generated++;
        }

        return ['generated' => $generated, 'skipped' => $skipped];
    }

    public function getPayrollListByMonth(string $month, int $deptId = 0, string $status = ''): array
    {
        $builder = $this->db->table('hr_payroll p')
            ->select('p.*, s.full_name, s.emp_num, s.bank_name, s.bank_account, d.dept_name, des.desig_name')
            ->join('hr_staff s', 's.staff_id = p.staff_id', 'left')
            ->join('hr_departments d', 'd.dept_id = s.dept_id', 'left')
            ->join('hr_designations des', 'des.desig_id = s.desig_id', 'left')
            ->where('p.tenant_id', $this->getTenantId())
            ->where("DATE_FORMAT(p.pay_month, '%Y-%m')", $month);

        if ($deptId) {
            $builder->where('s.dept_id', $deptId);
        }
        if ($status) {
            $builder->where('p.status', $status);
        }

        return $builder->orderBy('d.dept_name, s.full_name', 'ASC')->get()->getResultArray();
    }

    public function updatePayrollRow(int $payrollId, array $data): bool
    {
        return (bool) $this->where('payroll_id', $payrollId)->update($payrollId, $data);
    }

    public function getPayrollWithStaff(int $payrollId): array
    {
        return $this->db->table('hr_payroll p')
            ->select('p.*, s.full_name, s.emp_num, s.cnic, s.phone, s.joining_date, s.bank_name, s.bank_account, d.dept_name, des.desig_name')
            ->join('hr_staff s', 's.staff_id = p.staff_id', 'left')
            ->join('hr_departments d', 'd.dept_id = s.dept_id', 'left')
            ->join('hr_designations des', 'des.desig_id = s.desig_id', 'left')
            ->where('p.payroll_id', $payrollId)
            ->where('p.tenant_id', $this->getTenantId())
            ->get()->getRowArray() ?? [];
    }

    public function getBankTransferList(string $month): array
    {
        return $this->db->query("\n            SELECT p.*, s.full_name, s.emp_num, s.bank_name, s.bank_account,\n                   d.dept_name, des.desig_name\n            FROM hr_payroll p\n            JOIN hr_staff s ON s.staff_id = p.staff_id\n            LEFT JOIN hr_departments d ON d.dept_id = s.dept_id\n            LEFT JOIN hr_designations des ON des.desig_id = s.desig_id\n            WHERE DATE_FORMAT(p.pay_month, '%Y-%m') = ?\n              AND p.tenant_id = ?\n              AND s.bank_account IS NOT NULL AND s.bank_account != ''\n            ORDER BY d.dept_name, s.full_name\n        ", [$month, $this->getTenantId()])->getResultArray();
    }

    /**
     * existsForMonth() — Check if payroll is already generated for a staff+month.
     * Used in GeneratePayroll() to skip existing records.
     *
     * @param int    $staffId
     * @param string $month   Format: Y-m
     */
    public function existsForMonth(int $staffId, string $month): bool
    {
        $row = $this->db->query("
            SELECT payroll_id
            FROM hr_payroll
            WHERE staff_id  = ?
              AND DATE_FORMAT(pay_month, '%Y-%m') = ?
              AND tenant_id = ?
            LIMIT 1
        ", [$staffId, $month, $this->getTenantId()])->getRow();

        return $row !== null;
    }

    /**
     * getPayrollIdForMonth() — Return existing payroll_id for staff + month.
     * Used when regenerating payroll (delete then recreate).
     */
    public function getPayrollIdForMonth(int $staffId, string $month): int
    {
        $row = $this->db->query("
            SELECT payroll_id
            FROM hr_payroll
            WHERE staff_id  = ?
              AND DATE_FORMAT(pay_month, '%Y-%m') = ?
              AND tenant_id = ?
            LIMIT 1
        ", [$staffId, $month, $this->getTenantId()])->getRowArray();

        return (int) ($row['payroll_id'] ?? 0);
    }

    /**
     * getMonthSummary() — Total/paid/pending salary summary for a month.
     * Used by PayrollCont summary pills and dashboard.
     *
     * @param string $month Format: Y-m
     */
    public function getMonthSummary(string $month): array
    {
        return $this->db->query("
            SELECT
                COUNT(*)                                              AS total_staff,
                COUNT(CASE WHEN status = 'Paid'    THEN 1 END)       AS paid_count,
                COUNT(CASE WHEN status = 'Pending' THEN 1 END)       AS pending_count,
                COALESCE(SUM(gross_salary), 0)                        AS total_gross,
                COALESCE(SUM(net_salary), 0)                          AS total_net,
                COALESCE(SUM(deductions), 0)                          AS total_deductions,
                COALESCE(SUM(CASE WHEN status = 'Paid' THEN net_salary ELSE 0 END), 0) AS total_paid
            FROM hr_payroll
            WHERE DATE_FORMAT(pay_month, '%Y-%m') = ?
              AND tenant_id = ?
        ", [$month, $this->getTenantId()])->getRowArray() ?? [];
    }

    /**
     * getYearlySalaryHistory() — Annual salary data for a staff member.
     * Used in staff profile salary history chart.
     *
     * @param int    $staffId
     * @param string $year    Format: Y
     */
    public function getYearlySalaryHistory(int $staffId, string $year = ''): array
    {
        $year = $year ?: date('Y');

        return $this->db->query("
            SELECT
                DATE_FORMAT(pay_month, '%b %Y') AS month_label,
                pay_month,
                basic_salary,
                allowances,
                gross_salary,
                deductions,
                net_salary,
                status
            FROM hr_payroll
            WHERE staff_id   = ?
              AND YEAR(pay_month) = ?
              AND tenant_id  = ?
            ORDER BY pay_month ASC
        ", [$staffId, $year, $this->getTenantId()])->getResultArray();
    }

    /**
     * getPendingPayments() — All unpaid payroll rows across all months.
     * Used for outstanding salary report.
     */
    public function getPendingPayments(): array
    {
        return $this->db->table('hr_payroll p')
            ->select('p.*, s.full_name, s.emp_num, d.dept_name')
            ->join('hr_staff        s', 's.staff_id  = p.staff_id', 'left')
            ->join('hr_departments  d', 'd.dept_id   = s.dept_id',  'left')
            ->where('p.tenant_id', $this->getTenantId())
            ->where('p.status',    'Pending')
            ->orderBy('p.pay_month', 'ASC')
            ->orderBy('s.full_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * bulkMarkPaid() — Mark multiple payroll records as paid in one transaction.
     *
     * @param array  $payrollIds    Array of payroll_id values
     * @param string $paymentMethod
     * @param string $paymentDate
     */
    public function bulkMarkPaid(array $payrollIds, string $paymentMethod = 'Cash', string $paymentDate = ''): bool
    {
        if (empty($payrollIds)) return false;

        $paymentDate = $paymentDate ?: date('Y-m-d');
        $tenantId    = $this->getTenantId();

        $this->db->transStart();

        foreach ($payrollIds as $id) {
            $this->db->table('hr_payroll')
                ->where('payroll_id', (int)$id)
                ->where('tenant_id',  $tenantId)
                ->update([
                    'status'         => 'Paid',
                    'payment_method' => $paymentMethod,
                    'payment_date'   => $paymentDate,
                ]);
        }

        $this->db->transComplete();

        return $this->db->transStatus();
    }
}