<?php

namespace App\Controllers\Api;

use App\Models\HomeworkModel;
use App\Models\HomeworkSubmissionModel;
use App\Models\HrPayrollModel;
use App\Models\HrAttendanceModel;

/**
 * PortalApiController — Read-only REST endpoints for portal data.
 *
 * Scope: portal:read
 * Used by: mobile apps, external dashboards, third-party integrations.
 *
 * All data is tenant-scoped via ApiAuthFilter → $request->apiTenantId.
 * No session is read. No write operations here.
 *
 * File: app/Controllers/Api/PortalApiController.php
 */
class PortalApiController extends BaseApiController
{
    protected HomeworkModel           $hwModel;
    protected HomeworkSubmissionModel $subModel;
    protected HrPayrollModel          $payrollModel;
    protected HrAttendanceModel       $hrAttModel;

    public function __construct()
    {
        $this->hwModel      = new HomeworkModel();
        $this->subModel     = new HomeworkSubmissionModel();
        $this->payrollModel = new HrPayrollModel();
        $this->hrAttModel   = new HrAttendanceModel();
    }

    // ── Student: homework ─────────────────────────────────────────────────────

    public function studentHomework(int $studentId)
    {
        $db = \Config\Database::connect();

        $student = $db->query(
            "SELECT class_id, section_id FROM student_data WHERE student_id=? AND tenant_id=? LIMIT 1",
            [$studentId, $this->tenantId()]
        )->getRowArray();

        if (! $student) return $this->notFound("Student #{$studentId} not found.");

        $hw = $this->hwModel->getForStudent(
            $studentId,
            (int) $student['class_id'],
            (int) $student['section_id']
        );

        return $this->ok($hw, ['student_id' => $studentId, 'count' => count($hw)]);
    }

    // ── Student: attendance ────────────────────────────────────────────────────

    public function studentAttendance(int $studentId)
    {
        $month = $this->request->getGet('month') ?? date('Y-m');
        if (! $this->isValidMonth($month)) return $this->badRequest('Invalid month. Use YYYY-MM.');

        $db   = \Config\Database::connect();
        $rows = $db->query(
            "SELECT att_date, att_status, remarks
             FROM student_attendance
             WHERE student_id=? AND tenant_id=? AND DATE_FORMAT(att_date,'%Y-%m')=?
             ORDER BY att_date ASC",
            [$studentId, $this->tenantId(), $month]
        )->getResultArray();

        $summary = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Leave' => 0];
        foreach ($rows as $r) { if (isset($summary[$r['att_status']])) $summary[$r['att_status']]++; }

        return $this->ok($rows, ['student_id' => $studentId, 'month' => $month, 'summary' => $summary]);
    }

    // ── Student: fees ─────────────────────────────────────────────────────────

    public function studentFees(int $studentId)
    {
        $db       = \Config\Database::connect();
        $challans = $db->query(
            "SELECT fc.challan_id, fc.challan_number, fc.month, fc.due_date,
                    fc.net_payable, fc.status,
                    COALESCE(SUM(fp.amount_paid),0) AS received,
                    (fc.net_payable - COALESCE(SUM(fp.amount_paid),0)) AS balance
             FROM fee_challans fc
             LEFT JOIN fee_payments fp ON fp.challan_id=fc.challan_id AND fp.tenant_id=fc.tenant_id
             WHERE fc.student_id=? AND fc.tenant_id=? AND fc.status!='Cancelled'
             GROUP BY fc.challan_id ORDER BY fc.month DESC",
            [$studentId, $this->tenantId()]
        )->getResultArray();

        return $this->ok($challans, [
            'student_id'       => $studentId,
            'total_outstanding' => array_sum(array_map(fn($c) => max(0, (float)$c['balance']), $challans)),
        ]);
    }

    // ── Student: timetable ────────────────────────────────────────────────────

    public function studentTimetable(int $studentId)
    {
        $db      = \Config\Database::connect();
        $student = $db->query(
            "SELECT class_id, section_id FROM student_data WHERE student_id=? AND tenant_id=? LIMIT 1",
            [$studentId, $this->tenantId()]
        )->getRowArray();
        if (! $student) return $this->notFound("Student #{$studentId} not found.");

        $slots = $db->query(
            "SELECT tt.day_of_week, s.subj_name AS subject_name,
                    CONCAT(hs.full_name) AS teacher_name,
                    tp.period_name, tp.start_time, tp.end_time, tp.sort_order
             FROM timetable tt
             JOIN subjects_data s ON s.subject_id=tt.subject_id
             LEFT JOIN hr_staff hs ON hs.staff_id=tt.staff_id
             JOIN timetable_periods tp ON tp.period_id=tt.period_id AND tp.tenant_id=tt.tenant_id
             WHERE tt.class_id=? AND tt.section_id=? AND tt.tenant_id=? AND tp.period_type='Class'
             ORDER BY FIELD(tt.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
                      tp.sort_order ASC",
            [$student['class_id'], $student['section_id'], $this->tenantId()]
        )->getResultArray();

        return $this->ok($slots, ['student_id' => $studentId, 'count' => count($slots)]);
    }

    // ── Family: children list ─────────────────────────────────────────────────

    public function familyChildren(int $familyId)
    {
        $db       = \Config\Database::connect();
        $children = $db->query(
            "SELECT sd.student_id, sd.student_name, sd.reg_num, c.class_name, sec.sec_name
             FROM student_data sd
             LEFT JOIN classes_data c ON c.class_id=sd.class_id
             LEFT JOIN section_data sec ON sec.section_id=sd.section_id
             WHERE sd.family_id=? AND sd.tenant_id=? AND sd.st_status=1
             ORDER BY sd.student_name ASC",
            [$familyId, $this->tenantId()]
        )->getResultArray();

        return $this->ok($children, ['family_id' => $familyId]);
    }

    // ── Family: homework summary (all children) ────────────────────────────────

    public function familyHomework(int $familyId)
    {
        $db       = \Config\Database::connect();
        $children = $db->query(
            "SELECT student_id, class_id, section_id FROM student_data
             WHERE family_id=? AND tenant_id=? AND st_status=1",
            [$familyId, $this->tenantId()]
        )->getResultArray();

        $result = [];
        foreach ($children as $child) {
            $hw = $this->hwModel->getForStudent(
                (int) $child['student_id'],
                (int) $child['class_id'],
                (int) $child['section_id'],
                20
            );
            $result[] = ['student_id' => (int) $child['student_id'], 'homework' => $hw];
        }

        return $this->ok($result, ['family_id' => $familyId]);
    }

    // ── Staff: timetable ──────────────────────────────────────────────────────

    public function staffTimetable(int $staffId)
    {
        $db    = \Config\Database::connect();
        $slots = $db->query(
            "SELECT tt.day_of_week, c.class_name, sec.sec_name,
                    s.subj_name AS subject_name,
                    tp.period_name, tp.start_time, tp.end_time, tp.sort_order
             FROM timetable tt
             JOIN subjects_data s ON s.subject_id=tt.subject_id
             JOIN classes_data c ON c.class_id=tt.class_id
             JOIN section_data sec ON sec.section_id=tt.section_id
             JOIN timetable_periods tp ON tp.period_id=tt.period_id AND tp.tenant_id=tt.tenant_id
             WHERE tt.staff_id=? AND tt.tenant_id=? AND tp.period_type='Class'
             ORDER BY FIELD(tt.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
                      tp.sort_order ASC",
            [$staffId, $this->tenantId()]
        )->getResultArray();

        return $this->ok($slots, ['staff_id' => $staffId, 'count' => count($slots)]);
    }

    // ── Staff: attendance ─────────────────────────────────────────────────────

    public function staffAttendance(int $staffId)
    {
        $month = $this->request->getGet('month') ?? date('Y-m');
        if (! $this->isValidMonth($month)) return $this->badRequest('Invalid month. Use YYYY-MM.');

        $rows = \Config\Database::connect()->query(
            "SELECT att_date, att_status, check_in, check_out, remarks
             FROM hr_attendance
             WHERE staff_id=? AND tenant_id=? AND DATE_FORMAT(att_date,'%Y-%m')=?
             ORDER BY att_date ASC",
            [$staffId, $this->tenantId(), $month]
        )->getResultArray();

        $summary = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Leave' => 0];
        foreach ($rows as $r) { if (isset($summary[$r['att_status']])) $summary[$r['att_status']]++; }

        return $this->ok($rows, ['staff_id' => $staffId, 'month' => $month, 'summary' => $summary]);
    }

    // ── Staff: payslips ───────────────────────────────────────────────────────

    public function staffPayslips(int $staffId)
    {
        $payslips = $this->payrollModel->getByStaff($staffId);
        return $this->ok($payslips, ['staff_id' => $staffId, 'count' => count($payslips)]);
    }
}