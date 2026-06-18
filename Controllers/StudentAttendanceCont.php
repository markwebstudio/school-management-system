<?php

namespace App\Controllers;

use App\Models\classesModel;
use App\Models\sectionsModel;
use App\Models\studentModel;
use App\Models\academicSessionModel;
use App\Models\StudentAttendanceModel;

/**
 * StudentAttendanceCont
 *
 * Daily student attendance — mark, view, monthly summary, WhatsApp notification.
 *
 * Routes:
 *   GET  mws-student-attendance              → Manage()
 *   GET  mws-student-attendance/sheet        → GetAttendanceSheet()
 *   POST mws-student-attendance/save         → SaveAttendance()
 *   GET  mws-student-attendance/monthly      → GetMonthlySummary()
 *   GET  mws-student-attendance/student-log  → GetStudentLog()
 *   GET  mws-student-attendance/history      → GetAttendanceHistory()   ← NEW
 *
 * File path: app/Controllers/StudentAttendanceCont.php
 */
class StudentAttendanceCont extends BaseController
{
    protected classesModel             $classModel;
    protected sectionsModel            $sectionModel;
    protected studentModel             $studentModel;
    protected academicSessionModel     $sessionModel;
    protected StudentAttendanceModel   $attendanceModel;

    public function __construct()
    {
        $this->classModel      = new classesModel();
        $this->sectionModel    = new sectionsModel();
        $this->studentModel    = new studentModel();
        $this->sessionModel    = new academicSessionModel();
        $this->attendanceModel = new StudentAttendanceModel();
    }

    // ── Main View ─────────────────────────────────────────────────────────────

    public function Manage()
    {
        $activeSession = $this->sessionModel->where('acadsess_status', 1)->first();

        return view('student_mngmt/manage_student_attendance', [
            'title'         => 'Student Attendance',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'activeSession' => $activeSession,
            'today'         => date('Y-m-d'),
        ]);
    }

    // ── Get Attendance Sheet (AJAX) ───────────────────────────────────────────

    public function GetAttendanceSheet()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) $this->request->getGet('class_id');
        $sectionId = (int) $this->request->getGet('section_id');
        $date      = $this->request->getGet('date') ?? date('Y-m-d');

        if (! $classId || ! $sectionId) return $this->jsonError('Class and section required.');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        $students = $this->attendanceModel->getAttendanceSheet($classId, $sectionId, $date);

        $summary = [
            'total'    => count($students),
            'present'  => 0, 'absent'  => 0,
            'late'     => 0, 'leave'   => 0,
            'half_day' => 0, 'holiday' => 0,
            'unmarked' => 0,
        ];
        foreach ($students as $s) {
            $status = $s['att_status'] ?? null;
            if (! $status) { $summary['unmarked']++; continue; }
            match ($status) {
                'Present'  => $summary['present']++,
                'Absent'   => $summary['absent']++,
                'Late'     => $summary['late']++,
                'Leave'    => $summary['leave']++,
                'Half Day' => $summary['half_day']++,
                'Holiday'  => $summary['holiday']++,
                default    => $summary['unmarked']++,
            };
        }

        return $this->response->setJSON([
            'status'   => true,
            'students' => $students,
            'summary'  => $summary,
            'date'     => $date,
        ]);
    }

    // ── Save Attendance (AJAX) ────────────────────────────────────────────────

    public function SaveAttendance()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId    = (int) $this->request->getPost('class_id');
        $sectionId  = (int) $this->request->getPost('section_id');
        $date       = $this->request->getPost('date') ?? date('Y-m-d');
        $sessionId  = (int) ($this->request->getPost('session_id') ?? 0) ?: null;
        $attendance = $this->request->getPost('attendance') ?? [];
        $remarks    = $this->request->getPost('remarks')    ?? [];
        $markedBy   = (int) session()->get('user_id');

        if (! $classId || ! $sectionId) return $this->jsonError('Class and section required.');
        if (empty($attendance)) return $this->jsonError('No attendance data submitted.');

        $saved = 0;
        foreach ($attendance as $studentId => $status) {
            $studentId = (int) $studentId;
            if (! in_array($status, ['Present','Absent','Late','Half Day','Leave','Holiday'])) continue;

            $existing = $this->attendanceModel->findExistingAttendance($studentId, $date);
            $data = [
                'student_id' => $studentId,
                'class_id'   => $classId,
                'section_id' => $sectionId,
                'session_id' => $sessionId,
                'att_date'   => $date,
                'att_status' => $status,
                'remarks'    => $remarks[$studentId] ?? null,
                'marked_by'  => $markedBy,
            ];

            if ($existing) {
                $data['att_id'] = $existing->att_id;
            }

            $this->attendanceModel->saveAttendance($data);
            $saved++;
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Attendance saved for {$saved} student(s).",
            'saved'   => $saved,
        ]);
    }

    // ── Monthly Summary (AJAX) ────────────────────────────────────────────────

    public function GetMonthlySummary()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) $this->request->getGet('class_id');
        $sectionId = (int) $this->request->getGet('section_id');
        $month     = $this->request->getGet('month') ?? date('Y-m');

        $rows = $this->attendanceModel->getMonthlySummary($classId, $sectionId, $month);
        return $this->response->setJSON(['status' => true, 'data' => $rows, 'month' => $month]);
    }

    // ── Student's own attendance log (for portal) ─────────────────────────────

    public function GetStudentLog()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentId = (int) $this->request->getGet('student_id');
        $month     = $this->request->getGet('month') ?? date('Y-m');

        $rows = $this->attendanceModel->getStudentLog($studentId, $month);
        return $this->response->setJSON(['status' => true, 'data' => $rows]);
    }

    // ── Attendance History Preview Widget (AJAX) ──────────────────────────────
    // Returns last 10 attendance sessions for the selected class-section.
    // Pure read-only — does not modify any data.
    // GET mws-student-attendance/history?class_id=X&section_id=Y

    public function GetAttendanceHistory()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) $this->request->getGet('class_id');
        $sectionId = (int) $this->request->getGet('section_id');

        if (! $classId || ! $sectionId) return $this->jsonError('Class and section required.');

        $rows = $this->attendanceModel->getAttendanceHistory($classId, $sectionId, 10);

        // Build summary stats from the history rows
        $lastDate    = $rows[0]['att_date_fmt']    ?? null;
        $lastMarker  = $rows[0]['marked_by_name']  ?? 'N/A';
        $totalRec    = count($rows);
        $totalStud   = $rows[0]['total_students']  ?? 0;

        // Average attendance % across all fetched dates
        $avgPct = 0;
        if ($totalRec > 0) {
            $sumPct = 0;
            foreach ($rows as $r) {
                $total = (int) $r['total_students'];
                $pres  = (int) $r['present'];
                $sumPct += $total > 0 ? round(($pres / $total) * 100) : 0;
            }
            $avgPct = round($sumPct / $totalRec);
        }

        return $this->response->setJSON([
            'status'   => true,
            'rows'     => $rows,
            'stats'    => [
                'last_date'    => $lastDate,
                'total_stud'   => $totalStud,
                'avg_pct'      => $avgPct,
                'last_marker'  => $lastMarker,
                'total_rec'    => $totalRec,
            ],
        ]);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}