<?php

namespace App\Controllers;

use App\Models\HrStaffModel;
use App\Models\HrAttendanceModel;
use App\Models\HrPayrollModel;
use App\Models\HrDepartmentModel;
use App\Models\HrDesignationModel;
use App\Models\PayrollAllowanceRuleModel;
use App\Models\PayrollDeductionRuleModel;
use App\Models\schoolRegModel;

/**
 * PayrollCont — Monthly Payroll Generation & Management
 *
 * Routes (add to Routes.php under PAYROLL MANAGEMENT):
 *   GET  mws-hr-payroll                     → Manage()
 *   GET  mws-hr-payroll/preview             → PreviewPayroll() AJAX
 *   POST mws-hr-payroll/generate            → GeneratePayroll() AJAX
 *   GET  mws-hr-payroll/get                 → GetPayroll() AJAX
 *   POST mws-hr-payroll/mark-paid           → MarkPaid() AJAX
 *   POST mws-hr-payroll/update-row          → UpdateRow() AJAX
 *   GET  mws-hr-payroll/slip/(:num)         → PrintSalarySlip()
 *   GET  mws-hr-payroll/bank-list/(:any)    → PrintBankList()
 *   GET  mws-hr-payroll/settings            → ManageSettings()
 *   POST mws-hr-payroll/save-allowance      → SaveAllowanceRule() AJAX
 *   POST mws-hr-payroll/save-deduction      → SaveDeductionRule() AJAX
 *   POST mws-hr-payroll/delete-allowance    → DeleteAllowanceRule() AJAX
 *   POST mws-hr-payroll/delete-deduction    → DeleteDeductionRule() AJAX
 *
 * File: app/Controllers/PayrollCont.php
 */
class PayrollCont extends BaseController
{
    protected HrStaffModel               $staffModel;
    protected HrAttendanceModel          $attModel;
    protected HrPayrollModel             $payrollModel;
    protected HrDepartmentModel          $deptModel;
    protected HrDesignationModel         $desigModel;
    protected PayrollAllowanceRuleModel   $allowanceRuleModel;
    protected PayrollDeductionRuleModel   $deductionRuleModel;
    protected schoolRegModel             $schoolModel;

    public function __construct()
    {
        $this->staffModel         = new HrStaffModel();
        $this->attModel           = new HrAttendanceModel();
        $this->payrollModel       = new HrPayrollModel();
        $this->deptModel          = new HrDepartmentModel();
        $this->desigModel         = new HrDesignationModel();
        $this->allowanceRuleModel = new PayrollAllowanceRuleModel();
        $this->deductionRuleModel = new PayrollDeductionRuleModel();
        $this->schoolModel        = new schoolRegModel();
    }

    // ── Main Payroll Page ─────────────────────────────────────────────────────

    public function Manage()
    {
        return view('payroll/manage_payroll', [
            'title'       => 'Payroll Management',
            'departments' => $this->deptModel->getActive(),
            'currentMonth'=> date('Y-m'),
            'activePay'   => $this->payrollModel->getMonthPayroll(date('Y-m')),
        ]);
    }

    // ── Preview payroll for a month (AJAX) ────────────────────────────────────

    public function PreviewPayroll()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $month      = $this->request->getGet('month') ?? date('Y-m');
        $deptId     = (int) ($this->request->getGet('dept_id') ?? 0);
        $totalDays  = (int) ($this->request->getGet('total_days') ?? 30);
        if ($totalDays < 1) $totalDays = 30;

        $staff = $this->payrollModel->getPayrollPreviewStaff($month, $deptId);

        $allowanceRules = $this->allowanceRuleModel->getActiveForAll();
        $deductionRules = $this->deductionRuleModel->getActiveForAll();

        foreach ($staff as &$s) {
            $basic       = (float) $s['basic_salary'] ?? 0;
            $presentDays = (int) ($s['present_days'] ?? 0);
            $absentDays  = (int) ($s['absent_days'] ?? 0);
            $leaveDays   = (int) ($s['leave_days'] ?? 0);
            $monthDays   = $totalDays; // from input field (default 30)

            $perDayRate  = $monthDays > 0 ? ($basic / $monthDays) : 0;
            $earnedBasic = round($perDayRate * $presentDays, 2);
            $absentDeduct= round($perDayRate * $absentDays, 2);

            $totalAllowances  = 0;
            $allowanceBreakdown = [];
            foreach ($allowanceRules as $r) {
                $val = $r['rule_type'] === 'Percentage'
                    ? round($basic * ($r['rule_value'] ?? 0) / 100, 2)
                    : (float) ($r['rule_value'] ?? 0);
                $totalAllowances += $val;
                $allowanceBreakdown[] = ['name' => $r['rule_name'] ?? '', 'amount' => $val];
            }

            $grossSalary = $earnedBasic + $totalAllowances;

            $totalDeductions  = $absentDeduct;
            $deductionBreakdown = [];
            if ($absentDays > 0) {
                $deductionBreakdown[] = ['name' => 'Absent Deduction (' . $absentDays . ' days × ' . number_format($perDayRate, 2) . ')', 'amount' => $absentDeduct];
            }
            foreach ($deductionRules as $r) {
                $val = $r['rule_type'] === 'Percentage'
                    ? round($grossSalary * ($r['rule_value'] ?? 0) / 100, 2)
                    : (float) ($r['rule_value'] ?? 0);
                $totalDeductions += $val;
                $deductionBreakdown[] = ['name' => $r['rule_name'] ?? '', 'amount' => $val];
            }

            $netSalary = max(0, $grossSalary - $totalDeductions);

            $s['calculated_allowances']    = $totalAllowances;
            $s['calculated_deductions']    = $totalDeductions;
            $s['calculated_gross']         = $grossSalary;
            $s['calculated_net']           = $netSalary;
            $s['allowance_breakdown']      = $allowanceBreakdown;
            $s['deduction_breakdown']      = $deductionBreakdown;
            $s['per_day_rate']             = round($perDayRate, 2);
            $s['month_days']               = $monthDays;
        }
        unset($s);

        $totalGross = array_sum(array_column($staff, 'calculated_gross'));
        $totalNet   = array_sum(array_column($staff, 'calculated_net'));

        return $this->response->setJSON([
            'status'   => true,
            'staff'    => $staff,
            'month'    => $month,
            'summary'  => [
                'total_staff'      => count($staff),
                'total_gross'      => $totalGross,
                'total_net'        => $totalNet,
                'already_generated'=> count(array_filter($staff, fn($s) => !empty($s['existing_payroll_id']))),
            ],
        ]);
    }

    // ── Generate Payroll for a month (AJAX) ──────────────────────────────────

    public function GeneratePayroll()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        try {
            $month      = $this->request->getPost('month') ?? date('Y-m');
            $deptId     = (int) ($this->request->getPost('dept_id') ?? 0);
            $payDate    = $this->request->getPost('pay_date') ?? date('Y-m-d');
            $skipExist  = (bool) $this->request->getPost('skip_existing');
            $totalDays  = (int) ($this->request->getPost('total_days') ?? 0);
            $userId     = (int) session()->get('user_id');

            if ($totalDays < 1) {
                $totalDays = 30;
            }

            if (! $userId) {
                return $this->jsonError('Session expired. Please refresh the page and try again.');
            }

            $staff = $this->payrollModel->getPayrollPreviewStaff($month, $deptId);
            if (empty($staff)) {
                return $this->jsonError('Could not load staff data. Ensure staff records exist and are marked Active.');
            }

            $allowanceRules = $this->allowanceRuleModel->getActiveForAll();
            $deductionRules = $this->deductionRuleModel->getActiveForAll();

            $insertRows = [];
            foreach ($staff as $s) {
                $basic       = (float) ($s['basic_salary'] ?? 0);
                $presentDays = (int) ($s['present_days'] ?? 0);
                $absentDays  = (int) ($s['absent_days'] ?? 0);
                $leaveDays   = (int) ($s['leave_days'] ?? 0);

                $perDayRate  = $totalDays > 0 ? ($basic / $totalDays) : 0;
                $earnedBasic = round($perDayRate * $presentDays, 2);
                $absentDeduct= round($perDayRate * $absentDays, 2);

                $totalAllowances  = 0;
                $allowanceBreakdown = [];
                foreach ($allowanceRules as $r) {
                    $val = ($r['rule_type'] ?? '') === 'Percentage'
                        ? round($basic * ($r['rule_value'] ?? 0) / 100, 2)
                        : (float) ($r['rule_value'] ?? 0);
                    $totalAllowances += $val;
                    $allowanceBreakdown[] = ['name' => $r['rule_name'] ?? '', 'amount' => $val];
                }

                $grossSalary = $earnedBasic + $totalAllowances;

                $totalDeductions  = $absentDeduct;
                $deductionBreakdown = [];
                if ($absentDays > 0) {
                    $deductionBreakdown[] = ['name' => 'Absent Deduction (' . $absentDays . ' days × ' . number_format($perDayRate, 2) . ')', 'amount' => $absentDeduct];
                }
                foreach ($deductionRules as $r) {
                    $val = ($r['rule_type'] ?? '') === 'Percentage'
                        ? round($grossSalary * ($r['rule_value'] ?? 0) / 100, 2)
                        : (float) ($r['rule_value'] ?? 0);
                    $totalDeductions += $val;
                    $deductionBreakdown[] = ['name' => $r['rule_name'] ?? '', 'amount' => $val];
                }

                $netSalary = max(0, $grossSalary - $totalDeductions);

                $insertRows[] = [
                    'staff_id'          => (int) $s['staff_id'],
                    'basic_salary'      => $basic,
                    'allowances'        => $totalAllowances,
                    'allowance_details' => json_encode($allowanceBreakdown),
                    'gross_salary'      => $grossSalary,
                    'deductions'        => $totalDeductions,
                    'deduction_details' => json_encode($deductionBreakdown),
                    'tax'               => 0,
                    'net_salary'        => $netSalary,
                    'present_days'      => $presentDays,
                    'absent_days'       => $absentDays,
                    'leave_days'        => $leaveDays,
                    'working_days'      => $totalDays,
                    'status'            => 'Pending',
                    'payment_date'      => $payDate,
                    'payment_method'    => 'Cash',
                    'created_by'        => $userId,
                    'existing_payroll_id'=> $s['existing_payroll_id'] ?? 0,
                ];
            }

            if (empty($insertRows)) {
                return $this->jsonError('No salary data was calculated. Check staff salaries and attendance.');
            }

            $result = $this->payrollModel->savePayrollBatch($insertRows, $month, $skipExist, $userId);

            return $this->response->setJSON([
                'status'    => true,
                'message'   => "Payroll generated for {$result['generated']} staff. {$result['skipped']} skipped.",
                'generated' => $result['generated'],
                'skipped'   => $result['skipped'],
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[Payroll] GeneratePayroll failed: ' . $e->getMessage());
            return $this->jsonError('Error: ' . $e->getMessage());
        }
    }

    // ── Get payroll DataTable (AJAX) ──────────────────────────────────────────

    public function GetPayroll()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $month  = $this->request->getGet('month') ?? date('Y-m');
        $deptId = (int) ($this->request->getGet('dept_id') ?? 0);
        $status = $this->request->getGet('status') ?? '';

        $rows = $this->payrollModel->getPayrollListByMonth($month, $deptId, $status);

        $data   = [];
        $serial = 1;
        $totalNet = 0;

        foreach ($rows as $row) {
            $totalNet += (float) $row['net_salary'];
            $statusColor = match($row['status']) {
                'Paid'    => 'success',
                'Pending' => 'warning',
                'Hold'    => 'danger',
                default   => 'secondary',
            };
            $data[] = [
                'Serial_Num'   => $serial++,
                'payroll_id'   => $row['payroll_id'],
                'staff_id'     => $row['staff_id'],
                'emp_num'      => $row['emp_num'],
                'full_name'    => $row['full_name'],
                'dept_name'    => $row['dept_name'] ?? '—',
                'desig_name'   => $row['desig_name'] ?? '—',
                'basic_salary' => number_format($row['basic_salary'], 0),
                'allowances'   => number_format($row['allowances'], 0),
                'gross_salary' => number_format($row['gross_salary'], 0),
                'deductions'   => number_format($row['deductions'], 0),
                'net_salary'   => number_format($row['net_salary'], 0),
                'present_days' => $row['present_days'],
                'absent_days'  => $row['absent_days'],
                'status'       => $row['status'],
                'status_color' => $statusColor,
                'payment_date' => $row['payment_date'],
                'bank_name'    => $row['bank_name'] ?? '—',
                'bank_account' => $row['bank_account'] ?? '—',
            ];
        }

        return $this->response->setJSON([
            'data'      => $data,
            'total_net' => number_format($totalNet, 0),
            'count'     => count($data),
        ]);
    }

    // ── Mark as Paid (single or bulk) ─────────────────────────────────────────

    public function MarkPaid()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $payrollIds    = $this->request->getPost('payroll_ids') ?? [];
        $paymentMethod = $this->request->getPost('payment_method') ?? 'Cash';
        $paymentDate   = $this->request->getPost('payment_date')   ?? date('Y-m-d');

        if (empty($payrollIds)) return $this->jsonError('No payroll records selected.');

        $success = $this->payrollModel->bulkMarkPaid((array)$payrollIds, $paymentMethod, $paymentDate);

        return $this->response->setJSON([
            'status'  => (bool) $success,
            'message' => count((array)$payrollIds) . ' salary payment(s) marked as paid.',
        ]);
    }

    // ── Update single payroll row (manual override) ───────────────────────────

    public function UpdateRow()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $payrollId  = (int) $this->request->getPost('payroll_id');
        $allowances = (float) $this->request->getPost('allowances');
        $deductions = (float) $this->request->getPost('deductions');
        $basic      = (float) $this->request->getPost('basic_salary');
        $gross      = $basic + $allowances;
        $net        = max(0, $gross - $deductions);

        $this->payrollModel->updatePayrollRow($payrollId, [
            'basic_salary' => $basic,
            'allowances'   => $allowances,
            'gross_salary' => $gross,
            'deductions'   => $deductions,
            'net_salary'   => $net,
            'notes'        => trim($this->request->getPost('notes') ?? ''),
        ]);

        return $this->response->setJSON(['status' => true, 'message' => 'Payroll row updated.']);
    }

    // ── Print Salary Slip ─────────────────────────────────────────────────────

    public function PrintSalarySlip(string $payrollId)
    {
        // Support comma-separated IDs for bulk
        if (str_contains($payrollId, ',')) {
            $ids = array_filter(array_map('intval', explode(',', $payrollId)));
            if (count($ids) > 1) return $this->printBulkSlipsImpl($ids);
            $payrollId = (string) ($ids[0] ?? 0);
        }

        $payroll = $this->payrollModel->getPayrollWithStaff((int) $payrollId);
        if (!$payroll) return redirect()->to(base_url('mws-hr-payroll'))
            ->with('error', 'Payroll record not found.');

        $school = $this->schoolModel->getSchoolRegistrations();
        $allowanceBreakdown = json_decode($payroll['allowance_details'] ?? '[]', true) ?? [];
        $deductionBreakdown = json_decode($payroll['deduction_details'] ?? '[]', true) ?? [];

        return view('payroll/print_salary_slip', [
            'title'               => 'Salary Slip — ' . $payroll['full_name'],
            'payroll'             => $payroll,
            'school'              => $school,
            'allowanceBreakdown'  => $allowanceBreakdown,
            'deductionBreakdown'  => $deductionBreakdown,
            'currency'            => $school['currency_symbol'] ?? 'Rs.',
        ]);
    }

    public function PrintBulkSlips()
    {
        $ids = $this->request->getGet('ids') ?? '';
        $idList = array_filter(array_map('intval', explode(',', $ids)));
        if (empty($idList)) return redirect()->to(base_url('mws-hr-payroll'));
        return $this->printBulkSlipsImpl($idList);
    }

    private function printBulkSlipsImpl(array $ids): string
    {
        $school     = $this->schoolModel->getSchoolRegistrations();
        $currency   = $school['currency_symbol'] ?? 'Rs.';
        $slips      = [];

        foreach ($ids as $id) {
            $p = $this->payrollModel->getPayrollWithStaff($id);
            if (! $p) continue;
            $p['allowance_breakdown'] = json_decode($p['allowance_details'] ?? '[]', true) ?? [];
            $p['deduction_breakdown'] = json_decode($p['deduction_details'] ?? '[]', true) ?? [];
            $slips[] = $p;
        }

        return view('payroll/print_bulk_slips', [
            'title'    => 'Salary Slips — Bulk Print',
            'school'   => $school,
            'currency' => $currency,
            'slips'    => $slips,
        ]);
    }

    // ── Print Bank Transfer List ──────────────────────────────────────────────

    public function PrintBankList(string $month)
    {
        $rows     = $this->payrollModel->getBankTransferList($month);
        $school   = $this->schoolModel->getSchoolRegistrations();
        $totalNet = array_sum(array_column($rows, 'net_salary'));

        return view('payroll/print_bank_list', [
            'title'   => 'Bank Transfer List — ' . $month,
            'rows'    => $rows,
            'school'  => $school,
            'month'   => $month,
            'totalNet'=> $totalNet,
            'currency'=> $school['currency_symbol'] ?? 'Rs.',
        ]);
    }

    // ── Payroll Settings Page ─────────────────────────────────────────────────

    public function ManageSettings()
    {
        return view('payroll/payroll_settings', [
            'title'           => 'Payroll Settings',
            'allowanceRules'  => $this->allowanceRuleModel->findAll(),
            'deductionRules'  => $this->deductionRuleModel->findAll(),
            'designations'    => $this->desigModel->getActive(),
        ]);
    }

    // ── Save Allowance Rule (AJAX) ────────────────────────────────────────────

    public function SaveAllowanceRule()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id   = (int) ($this->request->getPost('rule_id') ?? 0);
        $data = [
            'rule_name'  => trim($this->request->getPost('rule_name') ?? ''),
            'rule_type'  => $this->request->getPost('rule_type') ?? 'Fixed',
            'rule_value' => (float) $this->request->getPost('rule_value'),
            'apply_to'   => $this->request->getPost('apply_to') ?? 'All',
            'desig_id'   => (int) ($this->request->getPost('desig_id') ?? 0) ?: null,
            'is_active'  => (int) ($this->request->getPost('is_active') ?? 1),
        ];
        if (empty($data['rule_name'])) return $this->jsonError('Rule name is required.');

        $this->allowanceRuleModel->saveRule($id, $data);
        return $this->response->setJSON(['status' => true, 'message' => $id ? 'Updated.' : 'Added.']);
    }

    // ── Save Deduction Rule (AJAX) ────────────────────────────────────────────

    public function SaveDeductionRule()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id   = (int) ($this->request->getPost('rule_id') ?? 0);
        $data = [
            'rule_name'  => trim($this->request->getPost('rule_name') ?? ''),
            'rule_type'  => $this->request->getPost('rule_type') ?? 'Fixed',
            'rule_value' => (float) $this->request->getPost('rule_value'),
            'apply_to'   => $this->request->getPost('apply_to') ?? 'All',
            'desig_id'   => (int) ($this->request->getPost('desig_id') ?? 0) ?: null,
            'is_active'  => (int) ($this->request->getPost('is_active') ?? 1),
        ];
        if (empty($data['rule_name'])) return $this->jsonError('Rule name is required.');

        $this->deductionRuleModel->saveRule($id, $data);
        return $this->response->setJSON(['status' => true, 'message' => $id ? 'Updated.' : 'Added.']);
    }

    // ── Delete Rules ──────────────────────────────────────────────────────────

    public function DeleteAllowanceRule()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $this->allowanceRuleModel->deleteRule((int)$this->request->getPost('rule_id'));
        return $this->response->setJSON(['status' => true, 'message' => 'Deleted.']);
    }

    public function DeleteDeductionRule()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $this->deductionRuleModel->deleteRule((int)$this->request->getPost('rule_id'));
        return $this->response->setJSON(['status' => true, 'message' => 'Deleted.']);
    }

    // ── Export Payroll to CSV ─────────────────────────────────────────────────

    public function ExportPayroll()
    {
        $month  = $this->request->getGet('month')   ?? date('Y-m');
        $deptId = (int) ($this->request->getGet('dept_id') ?? 0);
        $status = $this->request->getGet('status')  ?? '';

        $rows = $this->payrollModel->getPayrollListByMonth($month, $deptId, $status);

        // Build CSV
        $headers = [
            '#', 'Employee No', 'Full Name', 'Department', 'Designation',
            'Basic Salary', 'Allowances', 'Gross Salary',
            'Deductions', 'Net Salary',
            'Present Days', 'Absent Days', 'Leave Days',
            'Status', 'Payment Date', 'Bank', 'Account No',
        ];

        $csv  = implode(',', $headers) . "\n";
        $serial = 1;

        foreach ($rows as $row) {
            $csv .= implode(',', [
                $serial++,
                '"' . ($row['emp_num']      ?? '') . '"',
                '"' . ($row['full_name']    ?? '') . '"',
                '"' . ($row['dept_name']    ?? '') . '"',
                '"' . ($row['desig_name']   ?? '') . '"',
                number_format((float)($row['basic_salary'] ?? 0), 2),
                number_format((float)($row['allowances']   ?? 0), 2),
                number_format((float)($row['gross_salary'] ?? 0), 2),
                number_format((float)($row['deductions']   ?? 0), 2),
                number_format((float)($row['net_salary']   ?? 0), 2),
                (int)($row['present_days']  ?? 0),
                (int)($row['absent_days']   ?? 0),
                (int)($row['leave_days']    ?? 0),
                '"' . ($row['status']        ?? '') . '"',
                '"' . ($row['payment_date']  ?? '') . '"',
                '"' . ($row['bank_name']     ?? '') . '"',
                '"' . ($row['bank_account']  ?? '') . '"',
            ]) . "\n";
        }

        $filename = 'payroll_' . $month . '_' . date('Ymd_His') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Expires', '0')
            ->setBody("\xEF\xBB\xBF" . $csv); // UTF-8 BOM for Excel
    }

    // ── Get Rules for AJAX table refresh (no page reload) ────────────────────

    public function GetRules()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $allowance = $this->allowanceRuleModel->orderBy('rule_id', 'ASC')->findAll();
        $deduction = $this->deductionRuleModel->orderBy('rule_id', 'ASC')->findAll();

        return $this->response->setJSON([
            'status'    => true,
            'allowance' => $allowance,
            'deduction' => $deduction,
        ]);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}