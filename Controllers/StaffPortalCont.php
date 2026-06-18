<?php

namespace App\Controllers;

use App\Models\HrStaffModel;
use App\Models\HrAttendanceModel;
use App\Models\HrLeaveModel;
use App\Models\HrLeaveTypeModel;
use App\Models\HrPayrollModel;
use App\Models\PayrollAllowanceRuleModel;
use App\Models\PayrollDeductionRuleModel;
use App\Models\TimetableModel;
use App\Models\schoolRegModel;
use App\Models\UserModel;
use App\Services\AuditLogger;

/**
 * StaffPortalCont — Staff Self-Service Portal
 *
 * Provides each staff member with read-only access to their own data:
 *   ✅  Dashboard  — today attendance, this-month summary, pending leaves, payslip status
 *   ✅  Attendance — monthly calendar view (AJAX)
 *   ✅  Leave      — apply, view history, cancel pending leaves
 *   ✅  Payslip    — list payroll records + printable PDF slip
 *   ✅  Timetable  — weekly class timetable
 *   ✅  Profile    — view + update contact details + change password
 *   ✅  Logout
 *
 * All data is scoped by portal_staff_id (session) + tenant_id.
 * Staff can only see / modify their own records — no cross-staff access.
 *
 * Routes (add to Routes.php — protected group with staffauth filter):
 *   $routes->group('staff', ['filter' => 'staffauth'], function ($routes) {
 *       $routes->get('/',                        'StaffPortalCont::Dashboard');
 *       $routes->get('attendance',               'StaffPortalCont::Attendance');
 *       $routes->get('attendance/data',          'StaffPortalCont::AttendanceData');
 *       $routes->get('leave',                    'StaffPortalCont::Leave');
 *       $routes->get('leave/data',               'StaffPortalCont::LeaveData');
 *       $routes->post('leave/apply',             'StaffPortalCont::ApplyLeave');
 *       $routes->post('leave/cancel/(:num)',     'StaffPortalCont::CancelLeave/$1');
 *       $routes->get('payslips',                 'StaffPortalCont::Payslips');
 *       $routes->get('payslip/(:num)',           'StaffPortalCont::PrintPayslip/$1');
 *       $routes->get('timetable',                'StaffPortalCont::Timetable');
 *       $routes->get('profile',                  'StaffPortalCont::Profile');
 *       $routes->post('profile/update',          'StaffPortalCont::UpdateProfile');
 *       $routes->post('profile/password',        'StaffPortalCont::ChangePassword');
 *       $routes->get('logout',                   'StaffPortalCont::Logout');
 *   });
 *
 * File: app/Controllers/StaffPortalCont.php
 */
class StaffPortalCont extends BaseController
{
    protected HrStaffModel              $staffModel;
    protected HrAttendanceModel         $attModel;
    protected HrLeaveModel              $leaveModel;
    protected HrLeaveTypeModel          $leaveTypeModel;
    protected HrPayrollModel            $payrollModel;
    protected PayrollAllowanceRuleModel $allowanceRuleModel;
    protected PayrollDeductionRuleModel $deductionRuleModel;
    protected TimetableModel            $ttModel;
    protected schoolRegModel            $schoolModel;
    protected UserModel                 $userModel;

    public function __construct()
    {
        $this->staffModel         = new HrStaffModel();
        $this->attModel           = new HrAttendanceModel();
        $this->leaveModel         = new HrLeaveModel();
        $this->leaveTypeModel     = new HrLeaveTypeModel();
        $this->payrollModel       = new HrPayrollModel();
        $this->allowanceRuleModel = new PayrollAllowanceRuleModel();
        $this->deductionRuleModel = new PayrollDeductionRuleModel();
        $this->ttModel            = new TimetableModel();
        $this->schoolModel        = new schoolRegModel();
        $this->userModel          = new UserModel();
        helper(['url', 'general']);
    }

    // =========================================================================
    //  DASHBOARD
    // =========================================================================

    public function Dashboard()
    {
        $staff = $this->getStaff();
        if (! $staff) return $this->noStaff();

        $staffId  = $this->staffId();
        $tenantId = $this->tid();
        $db       = \Config\Database::connect();
        $school   = $this->schoolModel->getSchoolRegistrations();

        // ── Today's attendance ────────────────────────────────────────────────
        $todayAtt = $db->query(
            "SELECT att_status, check_in, check_out
             FROM hr_attendance
             WHERE staff_id=? AND tenant_id=? AND att_date=CURDATE() LIMIT 1",
            [$staffId, $tenantId]
        )->getRowArray() ?: null;

        // ── This-month summary ────────────────────────────────────────────────
        $attRows = $db->query(
            "SELECT att_status, COUNT(*) c
             FROM hr_attendance
             WHERE staff_id=? AND tenant_id=? AND DATE_FORMAT(att_date,'%Y-%m')=?
             GROUP BY att_status",
            [$staffId, $tenantId, date('Y-m')]
        )->getResultArray();
        $monthAtt = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Leave' => 0];
        foreach ($attRows as $r) {
            if (isset($monthAtt[$r['att_status']])) $monthAtt[$r['att_status']] = (int) $r['c'];
        }

        // ── Leave balance (pending + approved this year) ───────────────────────
        $pendingLeaveCount = $this->leaveModel->countPendingByStaff($staffId);
        $leaveSummary      = $this->leaveModel->getLeaveSummary($staffId, date('Y'));

        // ── Latest payslip ────────────────────────────────────────────────────
        $latestPayslip = null;
        try {
            $latestPayslip = $db->query(
                "SELECT pay_month, net_salary, status, payment_date
                 FROM hr_payroll
                 WHERE staff_id=? AND tenant_id=?
                 ORDER BY pay_month DESC LIMIT 1",
                [$staffId, $tenantId]
            )->getRowArray() ?: null;
        } catch (\Throwable $e) {}

        // ── Today's timetable ─────────────────────────────────────────────────
        $todayTT = [];
        try {
            $todayTT = $db->query(
                "SELECT tt.day_of_week,
                        c.class_name, sec.sec_name,
                        s.subj_name AS subject_name,
                        tp.period_name, tp.start_time, tp.end_time
                 FROM timetable tt
                 JOIN subjects_data   s   ON s.subject_id   = tt.subject_id
                 JOIN classes_data    c   ON c.class_id     = tt.class_id
                 JOIN section_data    sec ON sec.section_id = tt.section_id
                 JOIN timetable_periods tp ON tp.period_id  = tt.period_id AND tp.tenant_id = tt.tenant_id
                 WHERE tt.staff_id     = ?
                   AND tt.tenant_id    = ?
                   AND tt.day_of_week  = ?
                   AND tp.period_type  = 'Class'
                 ORDER BY tp.sort_order ASC",
                [$staffId, $tenantId, date('l')]
            )->getResultArray();
        } catch (\Throwable $e) {}

        return view('staff_portal/dashboard', [
            'title'             => 'My Dashboard',
            'staff'             => $staff,
            'school'            => $school,
            'todayAtt'          => $todayAtt,
            'monthAtt'          => $monthAtt,
            'pendingLeaveCount' => $pendingLeaveCount,
            'leaveSummary'      => $leaveSummary,
            'latestPayslip'     => $latestPayslip,
            'todayTT'           => $todayTT,
        ]);
    }

    // =========================================================================
    //  ATTENDANCE
    // =========================================================================

    public function Attendance()
    {
        $staff = $this->getStaff();
        if (! $staff) return $this->noStaff();

        return view('staff_portal/attendance', [
            'title'  => 'My Attendance',
            'staff'  => $staff,
            'school' => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    /** AJAX — GET staff/attendance/data?month=YYYY-MM */
    public function AttendanceData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $month    = $this->request->getGet('month') ?? date('Y-m');
        $staffId  = $this->staffId();
        $tenantId = $this->tid();

        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            return $this->jsonError('Invalid month format. Use YYYY-MM.');
        }

        $rows = \Config\Database::connect()->query(
            "SELECT att_date, att_status, check_in, check_out, remarks
             FROM hr_attendance
             WHERE staff_id   = ?
               AND tenant_id  = ?
               AND DATE_FORMAT(att_date,'%Y-%m') = ?
             ORDER BY att_date ASC",
            [$staffId, $tenantId, $month]
        )->getResultArray();

        // Build summary
        $summary = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Leave' => 0, 'total' => count($rows)];
        foreach ($rows as $r) {
            if (isset($summary[$r['att_status']])) $summary[$r['att_status']]++;
        }

        return $this->response->setJSON([
            'status'     => true,
            'attendance' => $rows,
            'summary'    => $summary,
        ]);
    }

    // =========================================================================
    //  LEAVE
    // =========================================================================

    public function Leave()
    {
        $staff = $this->getStaff();
        if (! $staff) return $this->noStaff();

        return view('staff_portal/leave', [
            'title'      => 'My Leaves',
            'staff'      => $staff,
            'school'     => $this->schoolModel->getSchoolRegistrations(),
            'leaveTypes' => $this->leaveTypeModel->getActive(),
            'summary'    => $this->leaveModel->getLeaveSummary($this->staffId(), date('Y')),
        ]);
    }

    /** AJAX — GET staff/leave/data */
    public function LeaveData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $leaves = $this->leaveModel->getLeavesByStaff($this->staffId());

        return $this->response->setJSON(['status' => true, 'leaves' => $leaves]);
    }

    /** AJAX — POST staff/leave/apply */
    public function ApplyLeave()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $staffId     = $this->staffId();
        $leaveTypeId = (int) ($this->request->getPost('leave_type_id') ?? 0);
        $fromDate    = trim($this->request->getPost('from_date') ?? '');
        $toDate      = trim($this->request->getPost('to_date')   ?? '');
        $reason      = trim($this->request->getPost('reason')    ?? '');

        // ── Validation ────────────────────────────────────────────────────────
        if (! $leaveTypeId)                 return $this->jsonError('Please select a leave type.');
        if (! $fromDate || ! $toDate)       return $this->jsonError('Please provide from and to dates.');
        if ($fromDate > $toDate)            return $this->jsonError('"From" date cannot be after "To" date.');
        if (strtotime($fromDate) < strtotime(date('Y-m-d'))) {
            return $this->jsonError('Leave cannot be applied for past dates.');
        }
        if (empty($reason) || strlen($reason) < 5) {
            return $this->jsonError('Please provide a reason (min 5 characters).');
        }

        // ── Overlap check ─────────────────────────────────────────────────────
        $db      = \Config\Database::connect();
        $overlap = $db->query(
            "SELECT leave_id FROM hr_leaves
             WHERE staff_id=? AND tenant_id=? AND status IN ('Pending','Approved')
               AND from_date <= ? AND to_date >= ?
             LIMIT 1",
            [$staffId, $this->tid(), $toDate, $fromDate]
        )->getRow();

        if ($overlap) {
            return $this->jsonError('You already have an overlapping leave application for these dates.');
        }

        // ── Total days ────────────────────────────────────────────────────────
        $totalDays = (int) ((strtotime($toDate) - strtotime($fromDate)) / 86400) + 1;

        $this->leaveModel->insert([
            'tenant_id'     => $this->tid(),
            'staff_id'      => $staffId,
            'leave_type_id' => $leaveTypeId,
            'from_date'     => $fromDate,
            'to_date'       => $toDate,
            'total_days'    => $totalDays,
            'reason'        => $reason,
            'status'        => 'Pending',
            'applied_by'    => (int) session()->get('user_id'),
        ]);

        AuditLogger::hr('staff_portal_leave_apply', $staffId, "Leave applied: {$fromDate} to {$toDate} ({$totalDays} days)");

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Leave application submitted ({$totalDays} day(s)). Awaiting approval.",
        ]);
    }

    /** AJAX — POST staff/leave/cancel/{id} */
    public function CancelLeave(int $leaveId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $staffId = $this->staffId();
        $db      = \Config\Database::connect();

        // Verify ownership + pending status
        $leave = $db->query(
            "SELECT leave_id, status FROM hr_leaves
             WHERE leave_id=? AND staff_id=? AND tenant_id=? LIMIT 1",
            [$leaveId, $staffId, $this->tid()]
        )->getRowArray();

        if (! $leave) {
            return $this->jsonError('Leave application not found.', 404);
        }
        if ($leave['status'] !== 'Pending') {
            return $this->jsonError('Only pending leave applications can be cancelled.');
        }

        $db->table('hr_leaves')
            ->where('leave_id',  $leaveId)
            ->where('tenant_id', $this->tid())
            ->update(['status' => 'Cancelled']);

        AuditLogger::hr('staff_portal_leave_cancel', $staffId, "Cancelled leave ID {$leaveId}");

        return $this->response->setJSON(['status' => true, 'message' => 'Leave application cancelled.']);
    }

    // =========================================================================
    //  PAYSLIPS
    // =========================================================================

    public function Payslips()
    {
        $staff = $this->getStaff();
        if (! $staff) return $this->noStaff();

        $payslips = $this->payrollModel->getByStaff($this->staffId());

        return view('staff_portal/payslips', [
            'title'    => 'My Payslips',
            'staff'    => $staff,
            'school'   => $this->schoolModel->getSchoolRegistrations(),
            'payslips' => $payslips,
        ]);
    }

    /**
     * PrintPayslip — renders the same print_salary_slip view that admin uses,
     * but scoped to this staff member only.
     */
    public function PrintPayslip(int $payrollId)
    {
        $staffId  = $this->staffId();
        $tenantId = $this->tid();
        $db       = \Config\Database::connect();

        // ── Security: confirm this payroll_id belongs to this staff member ────
        $payroll = $db->query(
            "SELECT p.*,
                    s.full_name, s.emp_num, s.cnic, s.joining_date,
                    s.bank_name, s.bank_account,
                    d.dept_name, des.desig_name
             FROM hr_payroll p
             LEFT JOIN hr_staff        s   ON s.staff_id  = p.staff_id
             LEFT JOIN hr_departments  d   ON d.dept_id   = s.dept_id
             LEFT JOIN hr_designations des ON des.desig_id = s.desig_id
             WHERE p.payroll_id = ?
               AND p.staff_id  = ?
               AND p.tenant_id = ?
             LIMIT 1",
            [$payrollId, $staffId, $tenantId]
        )->getRowArray();

        if (! $payroll) {
            return redirect()->to(base_url('staff/payslips'))
                ->with('error', 'Payslip not found or access denied.');
        }

        $allowanceBreakdown = json_decode($payroll['allowance_details'] ?? '[]', true) ?: [];
        $deductionBreakdown = json_decode($payroll['deduction_details'] ?? '[]', true) ?: [];
        $school             = $this->schoolModel->getSchoolRegistrations();
        $currency           = $school['currency'] ?? 'PKR';

        // Reuses the existing print_salary_slip view — staff portal-branded via CSS override
        return view('hr_mngmt/payroll/print_salary_slip', compact(
            'payroll', 'allowanceBreakdown', 'deductionBreakdown', 'school', 'currency'
        ) + ['portal_mode' => true]);
    }

    // =========================================================================
    //  TIMETABLE
    // =========================================================================

    public function Timetable()
    {
        $staff = $this->getStaff();
        if (! $staff) return $this->noStaff();

        $staffId  = $this->staffId();
        $tenantId = $this->tid();
        $db       = \Config\Database::connect();

        $slots = [];
        try {
            $slots = $db->query(
                "SELECT tt.day_of_week, tt.period_id,
                        c.class_name, sec.sec_name,
                        s.subj_name AS subject_name,
                        tp.period_name, tp.start_time, tp.end_time, tp.period_type, tp.sort_order
                 FROM timetable tt
                 JOIN subjects_data   s   ON s.subject_id   = tt.subject_id
                 JOIN classes_data    c   ON c.class_id     = tt.class_id
                 JOIN section_data    sec ON sec.section_id = tt.section_id
                 JOIN timetable_periods tp ON tp.period_id  = tt.period_id AND tp.tenant_id = tt.tenant_id
                 WHERE tt.staff_id  = ?
                   AND tt.tenant_id = ?
                   AND tp.period_type = 'Class'
                 ORDER BY FIELD(tt.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
                          tp.sort_order ASC",
                [$staffId, $tenantId]
            )->getResultArray();
        } catch (\Throwable $e) {}

        $grid = []; $periods = [];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        foreach ($slots as $s) {
            $grid[$s['day_of_week']][$s['period_id']] = $s;
            if (! isset($periods[$s['period_id']])) $periods[$s['period_id']] = $s;
        }
        uasort($periods, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        return view('staff_portal/timetable', [
            'title'   => 'My Timetable',
            'staff'   => $staff,
            'school'  => $this->schoolModel->getSchoolRegistrations(),
            'grid'    => $grid,
            'periods' => $periods,
            'days'    => $days,
        ]);
    }

    // =========================================================================
    //  PROFILE
    // =========================================================================

    public function Profile()
    {
        $staff = $this->getStaff();
        if (! $staff) return $this->noStaff();

        return view('staff_portal/profile', [
            'title'  => 'My Profile',
            'staff'  => $staff,
            'school' => $this->schoolModel->getSchoolRegistrations(),
            'user'   => $this->userModel->find((int) session()->get('user_id')),
        ]);
    }

    /** AJAX — POST staff/profile/update */
    public function UpdateProfile()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $db      = \Config\Database::connect();
        $staffId = $this->staffId();

        $db->table('hr_staff')
            ->where('staff_id',  $staffId)
            ->where('tenant_id', $this->tid())
            ->update([
                'phone'        => trim($this->request->getPost('phone')        ?? ''),
                'whatsapp_num' => trim($this->request->getPost('whatsapp_num') ?? ''),
                'address'      => trim($this->request->getPost('address')      ?? ''),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);

        AuditLogger::hr('staff_portal_profile_update', $staffId, 'Staff updated own portal profile');

        return $this->response->setJSON(['status' => true, 'message' => 'Profile updated successfully.']);
    }

    /** AJAX — POST staff/profile/password */
    public function ChangePassword()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $userId  = (int) session()->get('user_id');
        $current = trim($this->request->getPost('current_password') ?? '');
        $new     = trim($this->request->getPost('new_password')     ?? '');
        $confirm = trim($this->request->getPost('confirm_password') ?? '');
        $user    = $this->userModel->find($userId);

        if (! $user)                                                   return $this->jsonError('User not found.');
        if (! password_verify($current, $user['password_hash']))       return $this->jsonError('Current password is incorrect.');
        if ($new !== $confirm)                                          return $this->jsonError('New passwords do not match.');
        if (strlen($new) < 8)                                          return $this->jsonError('Password must be at least 8 characters.');
        if (! preg_match('/[A-Z]/', $new))                             return $this->jsonError('Password needs at least one uppercase letter.');
        if (! preg_match('/[0-9]/', $new))                             return $this->jsonError('Password needs at least one number.');

        $this->userModel->updateUser($userId, [
            'password_hash' => password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]),
        ]);

        AuditLogger::auth('staff_portal_password_change', session()->get('username'));

        return $this->response->setJSON(['status' => true, 'message' => 'Password changed successfully.']);
    }

    // =========================================================================
    //  LOGOUT
    // =========================================================================

    public function Logout()
    {
        \Config\Database::connect()->query(
            "UPDATE user_sessions SET is_valid=0 WHERE session_id=?",
            [session_id()]
        );
        AuditLogger::auth('staff_portal_logout', session()->get('username'));
        session()->destroy();
        return redirect()->to(base_url('staff/login'));
    }

    // =========================================================================
    //  PRIVATE HELPERS
    // =========================================================================

    private function staffId(): int
    {
        return (int) session()->get('portal_staff_id');
    }

    private function tid(): int
    {
        return (int) session()->get('tenant_id');
    }

    private function getStaff(): ?array
    {
        $staffId = $this->staffId();
        if (! $staffId) return null;

        return \Config\Database::connect()->query(
            "SELECT s.*,
                    d.dept_name,
                    des.desig_name,
                    sh.shift_name,
                    c.campus_name
             FROM hr_staff s
             LEFT JOIN hr_departments  d   ON d.dept_id   = s.dept_id
             LEFT JOIN hr_designations des ON des.desig_id = s.desig_id
             LEFT JOIN shifts          sh  ON sh.shift_id  = s.shift_id
             LEFT JOIN campuses        c   ON c.campus_id  = s.campus_id
             WHERE s.staff_id  = ?
               AND s.tenant_id = ?
             LIMIT 1",
            [$staffId, $this->tid()]
        )->getRowArray() ?: null;
    }

    private function noStaff()
    {
        return view('staff_portal/no_staff', [
            'title'  => 'Staff Portal',
            'school' => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    private function jsonError(string $msg, int $code = 400)
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => false, 'message' => $msg]);
    }
}