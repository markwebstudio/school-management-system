<?php

namespace App\Controllers;

use App\Models\studentModel;
use App\Models\FeeCollectionModel;
use App\Models\FeeChallanModel;
use App\Models\StudentAttendanceModel;
use App\Models\academicSessionModel;
use App\Models\schoolRegModel;
use App\Models\ExamModel;
use App\Models\HomeworkModel;               // ← NEW

/**
 * ParentPortalCont — Parent Self-Service Portal
 *
 * CHANGED: Added HomeworkModel + ChildHomework() AJAX method.
 *
 * File: app/Controllers/ParentPortalCont.php
 */
class ParentPortalCont extends BaseController
{
    protected studentModel           $studentModel;
    protected FeeCollectionModel     $feeModel;
    protected FeeChallanModel        $challanModel;
    protected StudentAttendanceModel $attendanceModel;
    protected academicSessionModel   $sessionModel;
    protected schoolRegModel         $schoolModel;
    protected HomeworkModel          $hwModel;          // ← NEW

    public function __construct()
    {
        $this->studentModel    = new studentModel();
        $this->feeModel        = new FeeCollectionModel();
        $this->challanModel    = new FeeChallanModel();
        $this->attendanceModel = new StudentAttendanceModel();
        $this->sessionModel    = new academicSessionModel();
        $this->schoolModel     = new schoolRegModel();
        $this->hwModel         = new HomeworkModel();   // ← NEW

        helper(['url', 'rbac', 'general']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  DASHBOARD — shows all linked children, summary cards
    // ─────────────────────────────────────────────────────────────────────────

    public function Dashboard()
    {
        $userId    = (int) session()->get('user_id');
        $tenantId  = (int) session()->get('tenant_id');
        $familyId  = $this->getParentFamilyId($userId);

        if (! $familyId) {
            return view('parent/no_children', [
                'title'  => 'Parent Portal',
                'school' => $this->schoolModel->getSchoolRegistrations(),
            ]);
        }

        $children     = $this->getChildrenByFamily($familyId, $tenantId);
        $activeSession = $this->sessionModel->where('acadsess_status', 1)->first();

        foreach ($children as &$child) {
            $child['outstanding'] = $this->getOutstanding($child['student_id'], $tenantId);
            $child['today_att']   = $this->getTodayAttendance($child['student_id']);
        }
        unset($child);

        $school = $this->schoolModel->getSchoolRegistrations();

        return view('parent/dashboard', [
            'title'         => 'Parent Portal — ' . ($school['schl_name'] ?? 'School'),
            'children'      => $children,
            'activeSession' => $activeSession,
            'school'        => $school,
            'parentName'    => session()->get('full_name'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  CHILD DETAIL PAGE
    // ─────────────────────────────────────────────────────────────────────────

    public function ChildDetail(int $studentId)
    {
        if (! $this->parentOwnsStudent($studentId)) {
            return $this->denyAccess();
        }

        $student = $this->getStudentWithClass($studentId);
        if (! $student) {
            return redirect()->to(base_url('parent'))->with('error', 'Student not found.');
        }

        $school        = $this->schoolModel->getSchoolRegistrations();
        $activeSession = $this->sessionModel->where('acadsess_status', 1)->first();

        return view('parent/child_detail', [
            'title'         => $student['student_name'] . ' — Details',
            'student'       => $student,
            'school'        => $school,
            'activeSession' => $activeSession,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  AJAX — Child Fee Challans
    // ─────────────────────────────────────────────────────────────────────────

    public function ChildFees(int $studentId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        if (! $this->parentOwnsStudent($studentId)) return $this->jsonError('Access denied.', 403);

        $tenantId = (int) session()->get('tenant_id');
        $db       = \Config\Database::connect();

        $challans = $db->query(
            "SELECT fc.challan_id, fc.challan_number, fc.month, fc.due_date,
                    fc.net_payable, fc.discount_amount, fc.fine_amount, fc.status,
                    COALESCE(SUM(fp.amount_paid), 0) AS received,
                    (fc.net_payable - COALESCE(SUM(fp.amount_paid), 0)) AS balance
             FROM fee_challans fc
             LEFT JOIN fee_payments fp ON fp.challan_id=fc.challan_id
                    AND fp.tenant_id=fc.tenant_id
                    AND fp.is_deleted=0
             WHERE fc.student_id=? AND fc.tenant_id=?
               AND fc.is_deleted=0 AND fc.status!='Cancelled'
             GROUP BY fc.challan_id ORDER BY fc.month DESC",
            [$studentId, $tenantId]
        )->getResultArray();

        $totalOutstanding = array_sum(array_map(
            fn($r) => max(0, (float) $r['balance']),
            $challans
        ));

        return $this->response->setJSON([
            'status'            => true,
            'challans'          => $challans,
            'total_outstanding' => $totalOutstanding,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  AJAX — Child Attendance
    // ─────────────────────────────────────────────────────────────────────────

    public function ChildAttendance(int $studentId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        if (! $this->parentOwnsStudent($studentId)) return $this->jsonError('Access denied.', 403);

        $month    = $this->request->getGet('month') ?? date('Y-m');
        $tenantId = (int) session()->get('tenant_id');
        $db       = \Config\Database::connect();

        $rows = $db->query(
            "SELECT att_date, att_status, remarks
             FROM student_attendance
             WHERE student_id=? AND tenant_id=? AND DATE_FORMAT(att_date,'%Y-%m')=?
             ORDER BY att_date ASC",
            [$studentId, $tenantId, $month]
        )->getResultArray();

        $summary = ['Present'=>0,'Absent'=>0,'Late'=>0,'Leave'=>0];
        foreach ($rows as $r) {
            if (isset($summary[$r['att_status']])) $summary[$r['att_status']]++;
        }

        return $this->response->setJSON([
            'status'     => true,
            'attendance' => $rows,
            'summary'    => $summary,
            'month'      => $month,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  AJAX — Child Exams
    // ─────────────────────────────────────────────────────────────────────────

    public function ChildExams(int $studentId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        if (! $this->parentOwnsStudent($studentId)) return $this->jsonError('Access denied.', 403);

        $tenantId = (int) session()->get('tenant_id');
        $db       = \Config\Database::connect();

        $student = $this->getStudentWithClass($studentId);

        $exams = [];
        try {
            $exams = $db->query(
                "SELECT DISTINCT e.exam_id, e.exam_title, e.exam_type, e.start_date
                 FROM exams e
                 JOIN exam_results er ON er.exam_id=e.exam_id AND er.tenant_id=e.tenant_id
                 WHERE er.student_id=? AND er.tenant_id=? AND er.is_published=1
                 ORDER BY e.start_date DESC",
                [$studentId, $tenantId]
            )->getResultArray();
        } catch (\Throwable $e) {}

        return $this->response->setJSON([
            'status' => true,
            'exams'  => $exams,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  AJAX — Child Homework                                    ← NEW
    // ─────────────────────────────────────────────────────────────────────────

    public function ChildHomework(int $studentId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        if (! $this->parentOwnsStudent($studentId)) return $this->jsonError('Access denied.', 403);

        $student = $this->getStudentWithClass($studentId);
        if (! $student) return $this->jsonError('Student not found.', 404);

        $homework = [];
        try {
            $homework = $this->hwModel->getForStudent(
                $studentId,
                (int) $student['class_id'],
                (int) $student['section_id']
            );
        } catch (\Throwable $e) {}

        // Summary counts
        $pending = count(array_filter($homework, fn($h) => ($h['submission_status'] ?? 'pending') === 'pending'));
        $done    = count(array_filter($homework, fn($h) => ($h['submission_status'] ?? '') === 'done'));
        $late    = count(array_filter($homework, fn($h) => ($h['submission_status'] ?? '') === 'late'));

        return $this->response->setJSON([
            'status'   => true,
            'homework' => $homework,
            'summary'  => ['pending' => $pending, 'done' => $done, 'late' => $late, 'total' => count($homework)],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  LOGOUT
    // ─────────────────────────────────────────────────────────────────────────

    public function Logout()
    {
        \Config\Database::connect()->query(
            "UPDATE user_sessions SET is_valid=0 WHERE session_id=?",
            [session_id()]
        );
        session()->destroy();
        return redirect()->to(base_url('parent/login'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function getParentFamilyId(int $userId): int
    {
        $db  = \Config\Database::connect();
        $row = $db->query(
            "SELECT family_id FROM users WHERE user_id=? LIMIT 1",
            [$userId]
        )->getRowArray();
        return (int) ($row['family_id'] ?? 0);
    }

    private function getChildrenByFamily(int $familyId, int $tenantId): array
    {
        $db = \Config\Database::connect();
        return $db->query(
            "SELECT sd.student_id, sd.student_name, sd.reg_num, sd.roll_num,
                    sd.photo, sd.dob, sd.gender,
                    c.class_name, sec.sec_name
             FROM student_data sd
             LEFT JOIN classes_data  c   ON c.class_id     = sd.class_id
             LEFT JOIN section_data  sec ON sec.section_id = sd.section_id
             WHERE sd.family_id=? AND sd.tenant_id=? AND sd.st_status=1
             ORDER BY sd.student_name ASC",
            [$familyId, $tenantId]
        )->getResultArray();
    }

    private function parentOwnsStudent(int $studentId): bool
    {
        $userId   = (int) session()->get('user_id');
        $tenantId = (int) session()->get('tenant_id');
        $familyId = $this->getParentFamilyId($userId);
        if (! $familyId) return false;
        $db  = \Config\Database::connect();
        $row = $db->query(
            "SELECT student_id FROM student_data WHERE student_id=? AND family_id=? AND tenant_id=? LIMIT 1",
            [$studentId, $familyId, $tenantId]
        )->getRowArray();
        return (bool) $row;
    }

    private function getOutstanding(int $studentId, int $tenantId): float
    {
        $db  = \Config\Database::connect();
        $row = $db->query(
            "SELECT COALESCE(SUM(fc.net_payable - COALESCE(fp_sum.paid_amt,0)),0) AS outstanding
             FROM fee_challans fc
             LEFT JOIN (SELECT challan_id,SUM(amount_paid) AS paid_amt FROM fee_payments
                        WHERE tenant_id=? AND is_deleted=0 GROUP BY challan_id) fp_sum
                    ON fp_sum.challan_id=fc.challan_id
             WHERE fc.student_id=? AND fc.tenant_id=?
               AND fc.is_deleted=0 AND fc.status IN ('Pending','Partial','Overdue')",
            [$tenantId, $studentId, $tenantId]
        )->getRowArray();
        return max(0, (float)($row['outstanding'] ?? 0));
    }

    private function getTodayAttendance(int $studentId): ?string
    {
        $row = \Config\Database::connect()->query(
            "SELECT att_status FROM student_attendance WHERE student_id=? AND att_date=CURDATE() LIMIT 1",
            [$studentId]
        )->getRowArray();
        return $row['att_status'] ?? null;
    }

    private function getStudentWithClass(int $studentId): ?array
    {
        $tenantId = (int) session()->get('tenant_id');
        return \Config\Database::connect()->query(
            "SELECT sd.*, c.class_name, sec.sec_name
             FROM student_data sd
             LEFT JOIN classes_data  c   ON c.class_id     = sd.class_id
             LEFT JOIN section_data  sec ON sec.section_id = sd.section_id
             WHERE sd.student_id=? AND sd.tenant_id=? LIMIT 1",
            [$studentId, $tenantId]
        )->getRowArray() ?: null;
    }

    private function denyAccess()
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(403)
                ->setJSON(['status' => false, 'message' => 'Access denied.']);
        }
        return redirect()->to(base_url('parent'));
    }

    private function jsonError(string $msg, int $code = 400)
    {
        return $this->response->setStatusCode($code)
            ->setJSON(['status' => false, 'message' => $msg]);
    }
}