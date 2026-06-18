<?php

namespace App\Controllers;

use App\Models\studentModel;
use App\Models\StudentAttendanceModel;
use App\Models\FeeChallanModel;
use App\Models\StudentFeeHistoryModel;
use App\Models\TimetableModel;
use App\Models\ExamModel;
use App\Models\academicSessionModel;
use App\Models\schoolRegModel;
use App\Models\UserModel;
use App\Models\HomeworkModel;                  // ← NEW
use App\Models\HomeworkSubmissionModel;        // ← NEW
use App\Services\AuditLogger;

/**
 * StudentPortalCont — Student Self-Service Portal
 * SAVE TO: app/Controllers/StudentPortalCont.php
 *
 * CHANGED: Added HomeworkModel + HomeworkSubmissionModel + 3 new methods:
 *   Homework()      — view homework list
 *   HomeworkData()  — AJAX list
 *   HomeworkMark()  — AJAX mark done / undo
 */
class StudentPortalCont extends BaseController
{
    protected studentModel            $studentModel;
    protected StudentAttendanceModel  $attModel;
    protected FeeChallanModel         $challanModel;
    protected StudentFeeHistoryModel  $feeHistModel;
    protected TimetableModel          $ttModel;
    protected ExamModel               $examModel;
    protected academicSessionModel    $sessionModel;
    protected schoolRegModel          $schoolModel;
    protected UserModel               $userModel;
    protected HomeworkModel           $hwModel;         // ← NEW
    protected HomeworkSubmissionModel $hwSubModel;      // ← NEW

    public function __construct()
    {
        $this->studentModel = new studentModel();
        $this->attModel     = new StudentAttendanceModel();
        $this->challanModel = new FeeChallanModel();
        $this->feeHistModel = new StudentFeeHistoryModel();
        $this->ttModel      = new TimetableModel();
        $this->examModel    = new ExamModel();
        $this->sessionModel = new academicSessionModel();
        $this->schoolModel  = new schoolRegModel();
        $this->userModel    = new UserModel();
        $this->hwModel      = new HomeworkModel();      // ← NEW
        $this->hwSubModel   = new HomeworkSubmissionModel(); // ← NEW
        helper(['url', 'general']);
    }

    // ── Dashboard ─────────────────────────────────────────────────────────────

    public function Dashboard()
    {
        $studentId = $this->sid();
        $tenantId  = $this->tid();
        $student   = $this->getStudent($studentId);
        if (! $student) return $this->noStudent();

        $db            = \Config\Database::connect();
        $school        = $this->schoolModel->getSchoolRegistrations();
        $activeSession = null;
        try { $activeSession = $this->sessionModel->where('acadsess_status', 1)->first(); } catch (\Throwable $e) {}

        // Today's attendance
        $todayAtt = null;
        try {
            $todayAtt = $db->query(
                "SELECT att_status FROM student_attendance WHERE student_id=? AND tenant_id=? AND att_date=CURDATE() LIMIT 1",
                [$studentId, $tenantId]
            )->getRowArray()['att_status'] ?? null;
        } catch (\Throwable $e) {}

        // This month summary
        $monthAtt = ['Present'=>0,'Absent'=>0,'Late'=>0,'Leave'=>0];
        try {
            $attRows = $db->query(
                "SELECT att_status, COUNT(*) c FROM student_attendance
                 WHERE student_id=? AND tenant_id=? AND DATE_FORMAT(att_date,'%Y-%m')=?
                 GROUP BY att_status",
                [$studentId, $tenantId, date('Y-m')]
            )->getResultArray();
            foreach ($attRows as $r) { if (isset($monthAtt[$r['att_status']])) $monthAtt[$r['att_status']]=(int)$r['c']; }
        } catch (\Throwable $e) {}

        // Outstanding fee
        $outstanding = 0.0;
        try {
            $outRow = $db->query(
                "SELECT COALESCE(SUM(fc.net_payable - COALESCE(fp_sum.paid_amt,0)),0) AS outstanding_amt
                 FROM fee_challans fc
                 LEFT JOIN (SELECT challan_id,SUM(amount_paid) AS paid_amt FROM fee_payments
                            WHERE tenant_id=? AND is_deleted=0 GROUP BY challan_id) fp_sum
                        ON fp_sum.challan_id=fc.challan_id
                 WHERE fc.student_id=? AND fc.tenant_id=?
                   AND fc.is_deleted=0 AND fc.status IN ('Pending','Partial','Overdue')",
                [$tenantId, $studentId, $tenantId]
            )->getRowArray();
            $outstanding = max(0, (float)($outRow['outstanding_amt'] ?? 0));
        } catch (\Throwable $e) {}

        // Next exam
        $nextExam = null;
        try {
            $nextExam = $db->query(
                "SELECT es.exam_date, es.start_time, s.subj_name AS subject_name, e.exam_title
                 FROM exam_schedules es
                 JOIN subjects_data s ON s.subject_id=es.subject_id
                 JOIN exams e ON e.exam_id=es.exam_id
                 WHERE es.class_id=? AND es.tenant_id=? AND es.exam_date>=CURDATE()
                 ORDER BY es.exam_date ASC, es.start_time ASC LIMIT 1",
                [$student['class_id'], $tenantId]
            )->getRowArray() ?: null;
        } catch (\Throwable $e) {}

        // Today's timetable
        $todayTT = [];
        try {
            $todayTT = $db->query(
                "SELECT tt.*, s.subj_name AS subject_name,
                        CONCAT(hs.first_name,' ',hs.last_name) AS teacher_name,
                        tp.period_name, tp.start_time, tp.end_time
                 FROM timetable tt
                 JOIN subjects_data s ON s.subject_id=tt.subject_id
                 LEFT JOIN hr_staff hs ON hs.staff_id=tt.staff_id
                 JOIN timetable_periods tp ON tp.period_id=tt.period_id AND tp.tenant_id=tt.tenant_id
                 WHERE tt.class_id=? AND tt.section_id=? AND tt.day_of_week=? AND tt.tenant_id=? AND tp.period_type='Class'
                 ORDER BY tp.sort_order ASC",
                [$student['class_id'], $student['section_id'], date('l'), $tenantId]
            )->getResultArray();
        } catch (\Throwable $e) {}

        // Latest published result
        $latestResult = null;
        try {
            $latestResult = $db->query(
                "SELECT er.*, e.exam_title FROM exam_results er
                 JOIN exams e ON e.exam_id=er.exam_id AND e.tenant_id=er.tenant_id
                 WHERE er.student_id=? AND er.tenant_id=? AND er.is_published=1
                 ORDER BY e.start_date DESC LIMIT 1",
                [$studentId, $tenantId]
            )->getRowArray() ?: null;
        } catch (\Throwable $e) {}

        // Pending homework count
        $pendingHwCount = 0;
        try { $pendingHwCount = $this->hwSubModel->getPendingCountForStudent($studentId); } catch (\Throwable $e) {}

        return view('student_portal/dashboard', compact(
            'student','school','activeSession','todayAtt','monthAtt',
            'outstanding','nextExam','todayTT','latestResult',
            'pendingHwCount'
        ) + ['title' => 'My Dashboard']);

    }

    // ── Timetable ─────────────────────────────────────────────────────────────

    public function Timetable()
    {
        $student = $this->getStudent($this->sid());
        if (! $student) return $this->noStudent();

        $db = \Config\Database::connect();
        $slots = [];
        try {
            $slots = $db->query(
                "SELECT tt.*, s.subj_name AS subject_name,
                        CONCAT(hs.first_name,' ',hs.last_name) AS teacher_name,
                        tp.period_name, tp.start_time, tp.end_time, tp.period_type, tp.sort_order
                 FROM timetable tt
                 JOIN subjects_data s ON s.subject_id=tt.subject_id
                 LEFT JOIN hr_staff hs ON hs.staff_id=tt.staff_id
                 JOIN timetable_periods tp ON tp.period_id=tt.period_id AND tp.tenant_id=tt.tenant_id
                 WHERE tt.class_id=? AND tt.section_id=? AND tt.tenant_id=?
                 ORDER BY FIELD(tt.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tp.sort_order ASC",
                [$student['class_id'], $student['section_id'], $this->tid()]
            )->getResultArray();
        } catch (\Throwable $e) {}

        $grid = []; $periods = [];
        $days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        foreach ($slots as $s) {
            $grid[$s['day_of_week']][$s['period_id']] = $s;
            if (! isset($periods[$s['period_id']])) $periods[$s['period_id']] = $s;
        }
        uasort($periods, fn($a,$b) => ($a['sort_order']??0) <=> ($b['sort_order']??0));

        return view('student_portal/timetable', [
            'title'   => 'My Timetable',
            'student' => $student,
            'school'  => $this->schoolModel->getSchoolRegistrations(),
            'grid'    => $grid,
            'periods' => $periods,
            'days'    => $days,
        ]);
    }

    // ── Attendance ────────────────────────────────────────────────────────────

    public function Attendance()
    {
        $student = $this->getStudent($this->sid());
        if (! $student) return $this->noStudent();
        return view('student_portal/attendance', [
            'title' => 'My Attendance', 'student' => $student,
            'school' => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    public function AttendanceData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $studentId = $this->sid(); $tenantId = $this->tid();
        $month     = $this->request->getGet('month') ?? date('Y-m');
        $year      = substr($month, 0, 4);
        $db        = \Config\Database::connect();

        $records = $db->query(
            "SELECT att_date, att_status, remarks FROM student_attendance
             WHERE student_id=? AND tenant_id=? AND DATE_FORMAT(att_date,'%Y-%m')=?
             ORDER BY att_date ASC",
            [$studentId, $tenantId, $month]
        )->getResultArray();

        $summary = ['Present'=>0,'Absent'=>0,'Late'=>0,'Half Day'=>0,'Leave'=>0,'Holiday'=>0];
        foreach ($records as $r) { if (isset($summary[$r['att_status']])) $summary[$r['att_status']]++; }

        $yearRows = $db->query(
            "SELECT att_status, COUNT(*) cnt FROM student_attendance
             WHERE student_id=? AND tenant_id=? AND YEAR(att_date)=?
             GROUP BY att_status",
            [$studentId, $tenantId, $year]
        )->getResultArray();
        $yearSum = ['Present'=>0,'Absent'=>0,'Late'=>0,'Half Day'=>0,'Leave'=>0];
        foreach ($yearRows as $r) { if (isset($yearSum[$r['att_status']])) $yearSum[$r['att_status']] = (int)$r['cnt']; }
        $total   = array_sum($yearSum);
        $present = $yearSum['Present'] + $yearSum['Late'] + $yearSum['Half Day'];
        $pct     = $total > 0 ? round(($present / $total) * 100, 1) : 0;

        return $this->response->setJSON([
            'status'=>true,'records'=>$records,'summary'=>$summary,
            'yearSummary'=>$yearSum,'percentage'=>$pct,'month'=>$month,
        ]);
    }

    // ── Fee History ───────────────────────────────────────────────────────────

    public function Fees()
    {
        $student = $this->getStudent($this->sid());
        if (! $student) return $this->noStudent();
        return view('student_portal/fees', [
            'title' => 'My Fee History', 'student' => $student,
            'school' => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    public function FeesData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $sid = $this->sid(); $tid = $this->tid();
        $db  = \Config\Database::connect();
        $challans = [];
        try {
            $challans = $db->query(
                "SELECT fc.challan_id, fc.challan_number, fc.month, fc.due_date,
                        fc.net_payable, fc.discount_amount, fc.fine_amount, fc.status,
                        COALESCE(SUM(fp.amount_paid),0) AS received,
                        (fc.net_payable - COALESCE(SUM(fp.amount_paid),0)) AS balance
                 FROM fee_challans fc
                 LEFT JOIN fee_payments fp ON fp.challan_id=fc.challan_id
                        AND fp.tenant_id=fc.tenant_id
                        AND fp.is_deleted=0
                 WHERE fc.student_id=? AND fc.tenant_id=?
                   AND fc.is_deleted=0 AND fc.status!='Cancelled'
                 GROUP BY fc.challan_id ORDER BY fc.month DESC",
                [$sid, $tid]
            )->getResultArray();
        } catch (\Throwable $e) {}

        return $this->response->setJSON([
            'status'=>true,'challans'=>$challans,
            'totalBilled'  => array_sum(array_column($challans,'net_payable')),
            'totalPaid'    => array_sum(array_column($challans,'received')),
            'totalBalance' => max(0, array_sum(array_column($challans,'net_payable')) - array_sum(array_column($challans,'received'))),
        ]);
    }

    // ── Results ───────────────────────────────────────────────────────────────

    public function Results()
    {
        $student = $this->getStudent($this->sid());
        if (! $student) return $this->noStudent();
        $db   = \Config\Database::connect();
        $exams = [];
        try {
            $exams = $db->query(
                "SELECT DISTINCT e.exam_id, e.exam_title, e.exam_type, e.start_date
                 FROM exams e JOIN exam_results er ON er.exam_id=e.exam_id AND er.tenant_id=e.tenant_id
                 WHERE er.student_id=? AND er.tenant_id=? AND er.is_published=1
                 ORDER BY e.start_date DESC",
                [$this->sid(), $this->tid()]
            )->getResultArray();
        } catch (\Throwable $e) {}

        return view('student_portal/results', [
            'title' => 'My Results', 'student' => $student,
            'school' => $this->schoolModel->getSchoolRegistrations(), 'exams' => $exams,
        ]);
    }

    public function ResultsData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $examId = (int)($this->request->getGet('exam_id') ?? 0);
        if (! $examId) return $this->jsonError('Exam ID required.');
        $sid = $this->sid(); $tid = $this->tid();
        $db  = \Config\Database::connect();

        try {
            $result = $db->query(
                "SELECT er.*, e.exam_title, e.exam_type
                 FROM exam_results er JOIN exams e ON e.exam_id=er.exam_id AND e.tenant_id=er.tenant_id
                 WHERE er.student_id=? AND er.exam_id=? AND er.tenant_id=? AND er.is_published=1 LIMIT 1",
                [$sid, $examId, $tid]
            )->getRowArray();
        } catch (\Throwable $e) {
            return $this->jsonError('Exam module not available.');
        }
        if (! $result) return $this->jsonError('Results not published yet for this exam.');

        try {
            $marks = $db->query(
                "SELECT sm.*, s.subj_name AS subject_name, es.total_marks AS max_marks, es.pass_marks
                 FROM student_marks sm
                 JOIN subjects_data s ON s.subject_id=sm.subject_id
                 JOIN exam_subjects es ON es.exam_id=sm.exam_id AND es.subject_id=sm.subject_id
                                      AND es.class_id=sm.class_id AND es.tenant_id=?
                 WHERE sm.exam_id=? AND sm.student_id=? AND sm.tenant_id=?
                 ORDER BY s.subj_name ASC",
                [$tid, $examId, $sid, $tid]
            )->getResultArray();

            $rankRow = $db->query(
                "SELECT COUNT(*)+1 AS rn FROM exam_results
                 WHERE exam_id=? AND tenant_id=? AND class_id=? AND total_obtained>? AND is_published=1",
                [$examId, $tid, $result['class_id'], $result['total_obtained'] ?? 0]
            )->getRow();
        } catch (\Throwable $e) {
            $marks   = [];
            $rankRow = null;
        }

        return $this->response->setJSON([
            'status'=>true,'result'=>$result,'marks'=>$marks,'classRank'=>($rankRow->rn ?? '—'),
        ]);
    }

    // ── Homework ──────────────────────────────────────────────────────────────
    // ← NEW SECTION START

    public function Homework()
    {
        $student = $this->getStudent($this->sid());
        if (! $student) return $this->noStudent();
        return view('student_portal/homework', [
            'title'   => 'My Homework',
            'student' => $student,
            'school'  => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    /** AJAX GET student/homework/data */
    public function HomeworkData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $student = $this->getStudent($this->sid());
        if (! $student) return $this->jsonError('Student not found.', 404);

        $list = $this->hwModel->getForStudent(
            $this->sid(),
            (int) $student['class_id'],
            (int) $student['section_id']
        );

        return $this->response->setJSON(['status' => true, 'homework' => $list]);
    }

    /** AJAX POST student/homework/mark — mark done or undo */
    public function HomeworkMark()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $homeworkId   = (int) ($this->request->getPost('homework_id')   ?? 0);
        $submissionId = (int) ($this->request->getPost('submission_id') ?? 0);
        $action       = trim($this->request->getPost('action')          ?? 'done'); // done | undo

        if (! $homeworkId) return $this->jsonError('homework_id required.');

        $studentId = $this->sid();

        if ($action === 'undo' && $submissionId) {
            $ok = $this->hwSubModel->undoSubmission($submissionId, $studentId);
            AuditLogger::student('homework_undo', $studentId, '', "Undo hw #{$homeworkId}");
            return $this->response->setJSON([
                'status'  => $ok,
                'message' => $ok ? 'Marked as pending.' : 'Could not undo.',
            ]);
        }

        $ok = $this->hwSubModel->markDone($homeworkId, $studentId);
        AuditLogger::student('homework_done', $studentId, '', "Done hw #{$homeworkId}");
        return $this->response->setJSON([
            'status'  => $ok,
            'message' => $ok ? 'Homework marked as done!' : 'Already submitted or not found.',
        ]);
    }

    // ← NEW SECTION END

    // ── Profile ───────────────────────────────────────────────────────────────

    public function Profile()
    {
        $student = $this->getStudent($this->sid());
        if (! $student) return $this->noStudent();
        return view('student_portal/profile', [
            'title' => 'My Profile', 'student' => $student,
            'school' => $this->schoolModel->getSchoolRegistrations(),
            'user'  => $this->userModel->find((int) session()->get('user_id')),
        ]);
    }

    public function UpdateProfile()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $db = \Config\Database::connect();
        $db->table('student_data')
            ->where('student_id', $this->sid())
            ->where('tenant_id',  $this->tid())
            ->update([
                'whatsapp_num'  => trim($this->request->getPost('whatsapp_num') ?? ''),
                'st_address'    => trim($this->request->getPost('st_address')   ?? ''),
                'guardian_name' => trim($this->request->getPost('guardian_name') ?? ''),
                'guard_num'     => trim($this->request->getPost('guard_num')    ?? ''),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        AuditLogger::student('profile_self_update', $this->sid(), '', 'Student updated own portal profile');
        return $this->response->setJSON(['status'=>true,'message'=>'Profile updated successfully.']);
    }

    public function ChangePassword()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $userId  = (int) session()->get('user_id');
        $current = trim($this->request->getPost('current_password') ?? '');
        $new     = trim($this->request->getPost('new_password')     ?? '');
        $confirm = trim($this->request->getPost('confirm_password') ?? '');
        $user    = $this->userModel->find($userId);

        if (! $user)                                        return $this->jsonError('User not found.');
        if (! password_verify($current, $user['password_hash'])) return $this->jsonError('Current password is incorrect.');
        if ($new !== $confirm)                              return $this->jsonError('New passwords do not match.');
        if (strlen($new) < 8)                              return $this->jsonError('Password must be at least 8 characters.');
        if (! preg_match('/[A-Z]/', $new))                 return $this->jsonError('Password needs at least one uppercase letter.');
        if (! preg_match('/[0-9]/', $new))                 return $this->jsonError('Password needs at least one number.');

        $this->userModel->updateUser($userId, [
            'password_hash' => password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]),
        ]);
        AuditLogger::auth('student_password_change', session()->get('username'));
        return $this->response->setJSON(['status'=>true,'message'=>'Password changed successfully.']);
    }

    // ── Logout ────────────────────────────────────────────────────────────────

    public function Logout()
    {
        \Config\Database::connect()->query(
            "UPDATE user_sessions SET is_valid=0 WHERE session_id=?", [session_id()]
        );
        AuditLogger::auth('student_logout', session()->get('username'));
        session()->destroy();
        return redirect()->to(base_url('student/login'));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function sid(): int { return (int) session()->get('portal_student_id'); }
    private function tid(): int { return (int) session()->get('tenant_id'); }

    private function getStudent(int $studentId): ?array
    {
        if (! $studentId) return null;
        return \Config\Database::connect()->query(
            "SELECT sd.*, c.class_name, sec.sec_name, sh.shift_name
             FROM student_data sd
             LEFT JOIN classes_data c ON c.class_id=sd.class_id
             LEFT JOIN section_data sec ON sec.section_id=sd.section_id
             LEFT JOIN shifts sh ON sh.shift_id=sd.shift_id
             WHERE sd.student_id=? AND sd.tenant_id=? LIMIT 1",
            [$studentId, $this->tid()]
        )->getRowArray() ?: null;
    }

    private function noStudent()
    {
        return view('student_portal/no_student', [
            'title'  => 'Student Portal',
            'school' => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    private function jsonError(string $msg, int $code = 400)
    {
        return $this->response->setStatusCode($code)->setJSON(['status'=>false,'message'=>$msg]);
    }
}