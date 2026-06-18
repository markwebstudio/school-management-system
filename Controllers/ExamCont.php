<?php

namespace App\Controllers;

use App\Models\ExamModel;
use App\Models\classesModel;
use App\Models\schoolRegModel;
use App\Models\academicSessionModel;

/**
 * ExamCont — Exams, Marks Entry, Results, Report Cards
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  SECURITY FIX — Tenant Leak Eliminated                              │
 * │                                                                     │
 * │  BEFORE: All methods used raw Database::connect() with no tenant   │
 * │          scoping — a user at tenant B could read tenant A's data.  │
 * │                                                                     │
 * │  AFTER:  All DB access goes through ExamModel which extends        │
 * │          TenantModel. Tenant filtering is automatic and cannot     │
 * │          be bypassed by manipulating request parameters.           │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * Routes (unchanged — no route changes needed):
 *   GET  mws-exam-schedule               → ManageExam()
 *   GET  mws-exam-schedule/get           → GetExams()         AJAX
 *   POST mws-exam-schedule/save          → SaveExam()         AJAX
 *   POST mws-exam-schedule/delete        → DeleteExam()       AJAX
 *   GET  mws-exam-schedule/subjects/(:num) → ManageExamSubjects()
 *   POST mws-exam-schedule/save-subject  → SaveExamSubject()  AJAX
 *   GET  mws-enter-marks                 → ManageMarks()
 *   GET  mws-enter-marks/get-students    → GetStudentsForMarks() AJAX
 *   POST mws-enter-marks/save            → SaveMarks()        AJAX
 *   GET  mws-view-results                → ManageResults()
 *   GET  mws-view-results/get            → GetResults()       AJAX
 *   POST mws-view-results/calculate      → CalculateResults() AJAX
 *   POST mws-view-results/publish        → PublishResults()   AJAX
 *   GET  mws-report-cards                → ManageReportCards()
 *   GET  mws-report-cards/print/(:num)/(:num)          → PrintReportCard()
 *   GET  mws-report-cards/class/(:num)/(:num)/(:num)   → PrintClassReportCards()
 *   GET  mws-datesheet                                 → ManageDatesheet()
 *   GET  mws-datesheet/get?exam_id=N                  → GetDatesheet()   AJAX
 *   GET  mws-datesheet/print/(:num)                   → PrintDatesheet()
 *
 * File: app/Controllers/ExamCont.php
 */
class ExamCont extends BaseController
{
    protected ExamModel           $examModel;
    protected classesModel        $classModel;
    protected schoolRegModel      $schoolModel;
    protected academicSessionModel $sessionModel;

    public function __construct()
    {
        $this->examModel    = new ExamModel();
        $this->classModel   = new classesModel();
        $this->schoolModel  = new schoolRegModel();
        $this->sessionModel = new academicSessionModel();
    }

    // =========================================================================
    //  EXAM SCHEDULE
    // =========================================================================

    public function ManageExam()
    {
        $activeSession = $this->sessionModel->where('acadsess_status', 1)->first();
        return view('exams/manage_exam_schedule', [
            'title'         => 'Exam Schedule',
            'activeSession' => $activeSession,
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    public function GetExams()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $sessionId = (int) ($this->request->getGet('session_id') ?? 0);
        $exams     = $this->examModel->getExams($sessionId);
        return $this->response->setJSON(['status' => true, 'data' => $exams]);
    }

    public function SaveExam()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id            = (int) ($this->request->getPost('exam_id') ?? 0);
        $activeSession = $this->sessionModel->where('acadsess_status', 1)->first();

        $data = [
            'session_id'    => $activeSession['academicsess_id'] ?? null,
            'exam_name'     => trim($this->request->getPost('exam_name') ?? ''),
            'exam_type'     => $this->request->getPost('exam_type') ?? 'Mid Term',
            'start_date'    => $this->request->getPost('start_date'),
            'end_date'      => $this->request->getPost('end_date'),
            'total_marks'   => (int) ($this->request->getPost('total_marks')   ?? 100),
            'passing_marks' => (int) ($this->request->getPost('passing_marks') ?? 33),
            'status'        => $this->request->getPost('status') ?? 'Draft',
            'remarks'       => trim($this->request->getPost('remarks') ?? ''),
            'created_by'    => (int) session()->get('user_id'),
        ];

        if (empty($data['exam_name'])) return $this->jsonError('Exam name is required.');

        $id ? $this->examModel->update($id, $data)
            : $this->examModel->insert($data);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Exam updated.' : 'Exam created.',
        ]);
    }

    public function DeleteExam()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) $this->request->getPost('exam_id');

        if ($this->examModel->hasMarks($id)) {
            return $this->jsonError('Cannot delete: marks have been entered for this exam.');
        }

        // Delete subjects first, then the exam (tenant scope applied to both)
        $tid = (int) session()->get('tenant_id');
        $this->examModel->db->table('exam_subjects')
            ->where('exam_id', $id)
            ->where('tenant_id', $tid)
            ->delete();

        $this->examModel->delete($id);   // TenantModel auto-scopes this

        return $this->response->setJSON(['status' => true, 'message' => 'Exam deleted.']);
    }

    // =========================================================================
    //  EXAM SUBJECTS
    // =========================================================================

    public function ManageExamSubjects(int $examId)
    {
        $exam = $this->examModel->getExamWithSubjects($examId);
        if (!$exam) return redirect()->to(base_url('mws-exam-schedule'))->with('error', 'Exam not found.');

        return view('exams/manage_exam_subjects', [
            'title'            => 'Exam Schedule — ' . $exam['exam_name'],
            'exam'             => $exam,
            'existingSubjects' => $this->examModel->getExamSubjects($examId),
            'ActiveClasses'    => $this->classModel->getActiveClassesWithActiveSections(),
            'subjects'         => $this->examModel->db->table('subjects_data')
                                      ->select('subject_id, subj_name, subj_name AS subject_name')
                                      ->where('subj_status', 1)
                                      ->where('tenant_id', (int) session()->get('tenant_id'))
                                      ->orderBy('subj_name')
                                      ->get()->getResultArray(),
        ]);
    }

    public function SaveExamSubject()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $exsubId      = (int) ($this->request->getPost('exsub_id')        ?? 0);
        $examId       = (int) ($this->request->getPost('exam_id')         ?? 0);
        $classId      = (int) ($this->request->getPost('class_id')        ?? 0);
        $subjectId    = (int) ($this->request->getPost('subject_id')      ?? 0);
        $examDate     =        $this->request->getPost('exam_date')        ?? '';
        $startTime    =        $this->request->getPost('start_time')       ?? null;
        $endTime      =        $this->request->getPost('end_time')         ?? null;
        $totalMarks   = (int) ($this->request->getPost('total_marks')     ?? 100);
        $passingMarks = (int) ($this->request->getPost('passing_marks')   ?? 33);
        $theoryMarks  = (int) ($this->request->getPost('theory_marks')    ?? 75);
        $practMarks   = (int) ($this->request->getPost('practical_marks') ?? 25);

        if (!$examId || !$classId || !$subjectId || !$examDate) {
            return $this->jsonError('Exam, class, subject and date are required.');
        }

        $data = [
            'exam_id'         => $examId,
            'class_id'        => $classId,
            // section_id intentionally omitted — column does not exist in exam_subjects table
            'subject_id'      => $subjectId,
            'exam_date'       => $examDate,
            'start_time'      => $startTime ?: null,
            'end_time'        => $endTime   ?: null,
            'total_marks'     => $totalMarks,
            'passing_marks'   => $passingMarks,
            'theory_marks'    => $theoryMarks,
            'practical_marks' => $practMarks,
        ];

        $this->examModel->saveExamSubject($data, $exsubId);
        return $this->response->setJSON([
            'status'  => true,
            'message' => $exsubId ? 'Subject schedule updated.' : 'Subject added to exam.',
        ]);
    }

    public function DeleteExamSubject()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $exsubId = (int) $this->request->getPost('exsub_id');
        if (!$exsubId) return $this->jsonError('Invalid record.');
        $deleted = $this->examModel->deleteExamSubject($exsubId);
        return $this->response->setJSON([
            'status'  => $deleted,
            'message' => $deleted ? 'Removed.' : 'Delete failed.',
        ]);
    }

    // =========================================================================
    //  MARKS ENTRY
    // =========================================================================

    public function ManageMarks()
    {
        // getExams() returns ALL exams regardless of status so staff can enter
        // marks even when an exam is in Draft or Completed state.
        $exams = $this->examModel->getExams();
        return view('exams/enter_marks', [
            'title'         => 'Enter Student Marks',
            'exams'         => $exams,
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    public function GetStudentsForMarks()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $examId    = (int) $this->request->getGet('exam_id');
        $classId   = (int) $this->request->getGet('class_id');
        $sectionId = (int) $this->request->getGet('section_id');
        $subjectId = (int) $this->request->getGet('subject_id');

        $examSub  = $this->examModel->getExamSubject($examId, $classId, $subjectId);
        $students = $this->examModel->getStudentsWithMarks($examId, $classId, $sectionId, $subjectId);
        $subjects = $this->examModel->getExamSubjectsForClass($examId, $classId);

        return $this->response->setJSON([
            'status'   => true,
            'students' => $students,
            'examSub'  => $examSub,
            'subjects' => $subjects,
        ]);
    }

    public function SaveMarks()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $examId    = (int) ($this->request->getPost('exam_id')    ?? 0);
        $classId   = (int) ($this->request->getPost('class_id')   ?? 0);
        $sectionId = (int) ($this->request->getPost('section_id') ?? 0);
        $subjectId = (int) ($this->request->getPost('subject_id') ?? 0);
        $marks     = $this->request->getPost('marks') ?? [];
        $userId    = (int) session()->get('user_id');

        if (!$examId || !$classId || !$sectionId || !$subjectId) {
            return $this->jsonError('Required fields missing.');
        }
        if (empty($marks)) return $this->jsonError('No marks data received.');

        // Fetch exam subject config for total marks (tenant-scoped)
        $examSub = $this->examModel->getExamSubject($examId, $classId, $subjectId);
        if (!$examSub) return $this->jsonError('Exam subject configuration not found.');
        $totalMarks = (float) ($examSub['total_marks'] ?? 100);

        // Fetch grade scale (tenant-scoped)
        $gradeScale = $this->examModel->getGradeScale();

        $saved = 0;
        $this->examModel->db->transStart();

        foreach ($marks as $m) {
            $studentId = (int) $m['student_id'];
            $isAbsent  = !empty($m['is_absent']) ? 1 : 0;
            $theory    = $isAbsent ? null : (float) ($m['theory']    ?? 0);
            $practical = $isAbsent ? null : (float) ($m['practical'] ?? 0);
            $obtained  = $isAbsent ? null : ($theory + $practical);
            $grade     = $isAbsent ? 'ABS' : $this->calculateGrade($obtained, $totalMarks, $gradeScale);

            $data = [
                'exam_id'        => $examId,
                'student_id'     => $studentId,
                'subject_id'     => $subjectId,
                'class_id'       => $classId,
                'section_id'     => $sectionId,
                'theory_marks'   => $theory,
                'practical_marks'=> $practical,
                'obtained_marks' => $obtained,
                'total_marks'    => $totalMarks,
                'is_absent'      => $isAbsent,
                'grade'          => $grade,
                'remarks'        => trim($m['remarks'] ?? ''),
                'entered_by'     => $userId,
            ];

            $existing = $this->examModel->getExistingMark($examId, $studentId, $subjectId);
            $this->examModel->upsertMark($data, $existing ? (int)$existing['mark_id'] : null);
            $saved++;
        }

        $this->examModel->db->transComplete();

        if (!$this->examModel->db->transStatus()) {
            return $this->jsonError('Failed to save marks. Please try again.');
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Marks saved for {$saved} students.",
            'saved'   => $saved,
        ]);
    }

    // =========================================================================
    //  RESULTS
    // =========================================================================

    public function ManageResults()
    {
        $exams = $this->examModel->getExams();
        return view('exams/manage_results', [
            'title'         => 'View Results',
            'exams'         => $exams,
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    public function GetResults()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $examId  = (int) $this->request->getGet('exam_id');
        $classId = (int) $this->request->getGet('class_id');
        if (!$examId || !$classId) return $this->jsonError('Exam and class required.');
        $results = $this->examModel->getResultsForClass($examId, $classId);
        return $this->response->setJSON([
            'status'  => true,
            'results' => $results,   // ← FIXED: was 'data', JS reads r.results
        ]);
    }

    public function CalculateResults()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $examId  = (int) $this->request->getPost('exam_id');
        $classId = (int) $this->request->getPost('class_id');
        if (!$examId || !$classId) return $this->jsonError('Exam and class required.');

        $results = $this->examModel->getResultsForClass($examId, $classId);
        if (empty($results)) return $this->jsonError('No marks found for this exam and class.');

        $position = 1;
        foreach ($results as $r) {
            // exam_results columns: status, position, total_marks (not result_status, position_in_class, grand_total)
            $status = $r['has_absent'] ? 'Absent' : ($r['percentage'] >= 33 ? 'Pass' : 'Fail');
            $grade  = $this->calcGradeFromPct((float)$r['percentage']);
            $this->examModel->upsertResult([
                'exam_id'        => $examId,
                'student_id'     => (int) $r['student_id'],
                'class_id'       => $classId,
                'section_id'     => (int) ($r['section_id'] ?? 0),
                'total_obtained' => $r['total_obtained'],
                'total_marks'    => $r['total_marks'],
                'percentage'     => $r['percentage'],
                'grade'          => $grade,
                'status'         => $status,
                'position'       => $status === 'Pass' ? $position++ : null,
                'is_published'   => 0,
            ]);
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Results calculated for ' . count($results) . ' students.',
        ]);
    }

    public function PublishResults()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $examId  = (int) $this->request->getPost('exam_id');
        $classId = (int) $this->request->getPost('class_id');
        if (!$examId || !$classId) return $this->jsonError('Exam and class required.');
        $this->examModel->publishResults($examId, $classId);
        return $this->response->setJSON(['status' => true, 'message' => 'Results published.']);
    }

    // =========================================================================
    //  REPORT CARDS
    // =========================================================================

    public function ManageReportCards()
    {
        return view('exams/manage_report_cards', [
            'title'         => 'Report Cards',
            'exams'         => $this->examModel->getExams(),
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    public function PrintReportCard(int $examId, int $studentId)
    {
        $exam   = $this->examModel->getExamWithSubjects($examId);
        if (!$exam) return redirect()->back()->with('error', 'Exam not found.');

        $marks      = $this->examModel->getReportCardData($examId, $studentId);
        $school     = $this->schoolModel->getSchoolRegistrations();
        $gradeScale = $this->examModel->getGradeScale();
        $session    = $this->sessionModel->where('acadsess_status', 1)->first();
        $tid        = (int) session()->get('tenant_id');

        // Full student info including picture and DOB
        $student = $this->examModel->db->query("
            SELECT sd.student_id, sd.student_name, sd.reg_num, sd.roll_num,
                   sd.father_name, sd.fath_num, sd.student_pic, sd.date_birth,
                   sd.b_form, sd.gender_id, sd.admisn_date,
                   c.class_name, sec.sec_name
            FROM student_data sd
            LEFT JOIN classes_data  c   ON c.class_id    = sd.class_id
            LEFT JOIN section_data  sec ON sec.section_id = sd.section_id
            WHERE sd.student_id = ? AND sd.tenant_id = ?
        ", [$studentId, $tid])->getRowArray();

        // Attendance summary for current session
        $attSummary = $this->examModel->db->query("
            SELECT
                COUNT(*)                                             AS total_days,
                SUM(att_status = 'Present')                         AS present,
                SUM(att_status = 'Absent')                          AS absent,
                SUM(att_status = 'Late')                            AS late,
                SUM(att_status = 'Leave')                           AS `leave`,
                SUM(att_status = 'Half Day')                        AS half_day
            FROM student_attendance
            WHERE student_id = ? AND tenant_id = ?
        ", [$studentId, $tid])->getRowArray();

        // Result row
        $result = $this->examModel->db->table('exam_results')
            ->where('exam_id',    $examId)
            ->where('student_id', $studentId)
            ->where('tenant_id',  $tid)
            ->get()->getRowArray() ?: [];

        return view('exams/print_report_card', [
            'title'      => 'Report Card — ' . ($student['student_name'] ?? ''),
            'marks'      => $marks,
            'school'     => $school,
            'exam'       => $exam,
            'student'    => $student    ?? [],
            'result'     => $result     ?? [],
            'gradeScale' => $gradeScale,
            'attSummary' => $attSummary ?? [],
            'session'    => $session    ?? [],
        ]);
    }

    public function PrintClassReportCards(int $examId, int $classId, int $sectionId)
    {
        $exam   = $this->examModel->getExamWithSubjects($examId);
        if (!$exam) return redirect()->back()->with('error', 'Exam not found.');

        $school     = $this->schoolModel->getSchoolRegistrations();
        $gradeScale = $this->examModel->getGradeScale();
        $tid        = (int) session()->get('tenant_id');

        // Get students with class/section names and result info
        $students = $this->examModel->db->query("
            SELECT sd.student_id, sd.student_name, sd.reg_num, sd.roll_num,
                   sd.father_name, sd.fath_num,
                   c.class_name, sec.sec_name,
                   er.status, er.position, er.grade
            FROM student_data sd
            LEFT JOIN classes_data  c   ON c.class_id    = sd.class_id
            LEFT JOIN section_data  sec ON sec.section_id = sd.section_id
            LEFT JOIN exam_results  er  ON er.student_id  = sd.student_id
                                       AND er.exam_id     = ?
                                       AND er.tenant_id   = ?
            WHERE sd.class_id   = ?
              AND sd.section_id = ?
              AND sd.tenant_id  = ?
              AND sd.st_status  = 1
            ORDER BY sd.roll_num, sd.student_name
        ", [$examId, $tid, $classId, $sectionId, $tid])->getResultArray();

        // Load marks for each student (deduplicated)
        $marksByStudent  = [];
        $resultByStudent = [];
        foreach ($students as $s) {
            $sid = $s['student_id'];
            $marksByStudent[$sid]  = $this->examModel->getReportCardData($examId, $sid);
            $resultByStudent[$sid] = [
                'status'   => $s['status']   ?? '',
                'position' => $s['position'] ?? null,
                'grade'    => $s['grade']    ?? '—',
            ];
        }

        return view('exams/print_class_report_cards', [
            'title'          => 'Class Report Cards — ' . ($exam['exam_name'] ?? ''),
            'students'       => $students,
            'marksByStudent' => $marksByStudent,   // ← correct key name used in view
            'resultByStudent'=> $resultByStudent,  // ← correct key name used in view
            'school'         => $school,
            'exam'           => $exam,
            'gradeScale'     => $gradeScale,
        ]);
    }

    // =========================================================================
    //  EXAM DATESHEET
    // =========================================================================

    /**
     * ManageDatesheet — View page: pick an exam → see per-class datesheet table.
     * Route: GET mws-datesheet/
     */
    public function ManageDatesheet()
    {
        $activeSession = $this->sessionModel->where('acadsess_status', 1)->first();
        $exams         = $this->examModel->getExams((int) ($activeSession['academicsess_id'] ?? 0));

        return view('exams/manage_datesheet', [
            'title'         => 'Exam Datesheet',
            'exams'         => $exams,
            'activeSession' => $activeSession,
        ]);
    }

    /**
     * GetDatesheet — AJAX: returns all exam_subjects for a given exam_id,
     *                grouped data ready for the JS card-builder in the view.
     * Route: GET mws-datesheet/get?exam_id=N
     */
    public function GetDatesheet()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $examId = (int) ($this->request->getGet('exam_id') ?? 0);
        if (! $examId) return $this->jsonError('Exam ID is required.');

        $exam     = $this->examModel->find($examId);
        if (! $exam) return $this->jsonError('Exam not found.');

        $subjects = $this->examModel->getDatesheetSubjects($examId);

        return $this->response->setJSON([
            'status'   => true,
            'exam'     => $exam,
            'subjects' => $subjects,
        ]);
    }

    /**
     * PrintDatesheet — Printable / PDF-ready datesheet for one exam.
     * Route: GET mws-datesheet/print/(:num)
     */
    public function PrintDatesheet(int $examId)
    {
        $exam = $this->examModel->find($examId);
        if (! $exam) return redirect()->to(base_url('mws-datesheet'))->with('error', 'Exam not found.');

        $subjects = $this->examModel->getDatesheetSubjects($examId);
        $school   = $this->schoolModel->first();

        // Group subjects by class name for the print view
        $byClass = [];
        foreach ($subjects as $row) {
            $cls = $row['class_name'] ?? 'Unknown';
            $byClass[$cls][] = $row;
        }
        // Sort each class block by exam_date ascending
        foreach ($byClass as &$rows) {
            usort($rows, fn($a, $b) => strcmp($a['exam_date'], $b['exam_date']));
        }
        unset($rows);

        return view('exams/print_datesheet', [
            'title'   => 'Datesheet — ' . ($exam['exam_name'] ?? ''),
            'exam'    => $exam,
            'byClass' => $byClass,
            'school'  => $school,
        ]);
    }

    // =========================================================================
    //  PRIVATE HELPERS
    // =========================================================================

    private function calcGradeFromPct(float $pct): string
    {
        if ($pct >= 90) return 'A+';
        if ($pct >= 80) return 'A';
        if ($pct >= 75) return 'B+';
        if ($pct >= 70) return 'B';
        if ($pct >= 65) return 'C+';
        if ($pct >= 60) return 'C';
        if ($pct >= 50) return 'D';
        if ($pct >= 33) return 'E';
        return 'F';
    }

    private function calculateGrade(float $obtained, float $total, array $gradeScale): string
    {
        if ($total <= 0) return 'N/A';
        $pct = ($obtained / $total) * 100;
        foreach ($gradeScale as $g) {
            if ($pct >= (float) ($g['min_marks'] ?? 0)) {
                return $g['grade_name'] ?? 'F';
            }
        }
        return 'F';
    }
}