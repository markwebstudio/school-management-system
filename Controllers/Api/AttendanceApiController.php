<?php

namespace App\Controllers\Api;

use App\Models\StudentAttendanceModel;
use App\Models\HrAttendanceModel;
use App\Models\classesModel;
use App\Services\AuditLogger;

/**
 * AttendanceApiController — REST endpoints for student and staff attendance.
 *
 * Read scope:  attendance:read
 * Write scope: attendance:write  (POST save only)
 *
 * Endpoints:
 *   GET  api/v1/attendance/students         → daily sheet or monthly summary
 *   GET  api/v1/attendance/students/log     → single student's attendance log
 *   POST api/v1/attendance/students/save    → save attendance for a class (write scope)
 *   GET  api/v1/attendance/staff            → staff daily sheet
 *   GET  api/v1/attendance/staff/summary    → staff monthly summary
 *
 * Query parameters (students sheet):
 *   class_id    int     required
 *   section_id  int     required
 *   date        date    YYYY-MM-DD (default today)
 *   mode        string  'daily' (default) | 'monthly'
 *   month       string  YYYY-MM (required if mode=monthly)
 *
 * Query parameters (staff sheet):
 *   date        date    YYYY-MM-DD (default today)
 *   dept_id     int     optional filter
 *
 * POST body (save students):
 *   class_id    int     required
 *   section_id  int     required
 *   date        date    YYYY-MM-DD required
 *   session_id  int     optional
 *   attendance  object  { "student_id": "Present|Absent|Late|Half Day|Leave|Holiday" }
 *   remarks     object  { "student_id": "free text remark" }
 *
 * File: app/Controllers/Api/AttendanceApiController.php
 */
class AttendanceApiController extends BaseApiController
{
    protected StudentAttendanceModel $studentAttModel;
    protected HrAttendanceModel      $hrAttModel;
    protected classesModel           $classModel;

    private const VALID_STUDENT_STATUSES = [
        'Present', 'Absent', 'Late', 'Half Day', 'Leave', 'Holiday',
    ];

    public function __construct()
    {
        $this->studentAttModel = new StudentAttendanceModel();
        $this->hrAttModel      = new HrAttendanceModel();
        $this->classModel      = new classesModel();
    }

    // ── GET /api/v1/attendance/students ──────────────────────────────────────

    public function students()
    {
        $classId   = (int) ($this->request->getGet('class_id')   ?? 0);
        $sectionId = (int) ($this->request->getGet('section_id') ?? 0);
        $mode      = $this->request->getGet('mode') ?? 'daily';

        if (! $classId || ! $sectionId) {
            return $this->badRequest('class_id and section_id are required.');
        }

        if ($mode === 'monthly') {
            $month = $this->request->getGet('month') ?? date('Y-m');
            if (! $this->isValidMonth($month)) {
                return $this->badRequest('Invalid month format. Use YYYY-MM.');
            }
            $rows = $this->studentAttModel->getMonthlySummary($classId, $sectionId, $month);
            return $this->ok($rows, ['month' => $month, 'class_id' => $classId, 'section_id' => $sectionId]);
        }

        // Daily sheet
        $date = $this->request->getGet('date') ?? date('Y-m-d');
        if (! $this->isValidDate($date)) {
            return $this->badRequest('Invalid date format. Use YYYY-MM-DD.');
        }

        $rows    = $this->studentAttModel->getAttendanceSheet($classId, $sectionId, $date);
        $summary = $this->buildSummary($rows);

        return $this->ok(
            array_map([$this, 'formatStudentRow'], $rows),
            ['date' => $date, 'class_id' => $classId, 'section_id' => $sectionId, 'summary' => $summary]
        );
    }

    // ── GET /api/v1/attendance/students/log ──────────────────────────────────

    public function studentLog()
    {
        $studentId = (int) ($this->request->getGet('student_id') ?? 0);
        $month     = $this->request->getGet('month') ?? date('Y-m');

        if (! $studentId) {
            return $this->badRequest('student_id is required.');
        }
        if (! $this->isValidMonth($month)) {
            return $this->badRequest('Invalid month format. Use YYYY-MM.');
        }

        $rows = $this->studentAttModel->getStudentLog($studentId, $month);
        return $this->ok($rows, ['student_id' => $studentId, 'month' => $month]);
    }

    // ── POST /api/v1/attendance/students/save ────────────────────────────────

    public function saveStudents()
    {
        // Extra scope check — write actions need attendance:write
        if (! $this->hasScope('attendance:write')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'error'   => ['code' => 403, 'message' => "Token does not have required scope: 'attendance:write'."],
            ]);
        }

        $body = $this->request->getJSON(true) ?? $this->request->getPost();

        $classId    = (int) ($body['class_id']   ?? 0);
        $sectionId  = (int) ($body['section_id'] ?? 0);
        $date       = $body['date']       ?? '';
        $sessionId  = (int) ($body['session_id'] ?? 0) ?: null;
        $attendance = $body['attendance'] ?? [];
        $remarks    = $body['remarks']    ?? [];

        // ── Validation ────────────────────────────────────────────────────────
        $errors = [];
        if (! $classId)              $errors[] = 'class_id is required.';
        if (! $sectionId)            $errors[] = 'section_id is required.';
        if (! $this->isValidDate($date)) $errors[] = 'Invalid or missing date. Use YYYY-MM-DD.';
        if (empty($attendance))      $errors[] = 'attendance object is required and cannot be empty.';

        if (! empty($errors)) {
            return $this->badRequest('Validation failed.', $errors);
        }

        // Prevent future-date attendance saves
        if ($date > date('Y-m-d')) {
            return $this->badRequest('Cannot save attendance for a future date.');
        }

        $saved  = 0;
        $skipped = [];
        $markedBy = $this->apiUserId();

        foreach ($attendance as $studentId => $status) {
            $studentId = (int) $studentId;
            if (! $studentId) { $skipped[] = ['student_id' => $studentId, 'reason' => 'Invalid student_id.']; continue; }

            if (! in_array($status, self::VALID_STUDENT_STATUSES, true)) {
                $skipped[] = ['student_id' => $studentId, 'reason' => "Invalid status: '{$status}'."];
                continue;
            }

            $existing = $this->studentAttModel->findExistingAttendance($studentId, $date);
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

            $this->studentAttModel->saveAttendance($data);
            $saved++;
        }

        AuditLogger::log(
            'Student', 'api_attendance_saved', null, null,
            "API: Attendance saved for {$saved} students | Class #{$classId} Section #{$sectionId} | {$date}"
        );

        return $this->created(
            ['saved' => $saved, 'skipped' => $skipped],
            "Attendance saved for {$saved} student(s)."
        );
    }

    // ── GET /api/v1/attendance/staff ─────────────────────────────────────────

    public function staff()
    {
        $date   = $this->request->getGet('date')    ?? date('Y-m-d');
        $deptId = (int) ($this->request->getGet('dept_id') ?? 0);

        if (! $this->isValidDate($date)) {
            return $this->badRequest('Invalid date format. Use YYYY-MM-DD.');
        }

        $sheet = $this->hrAttModel->getDailySheet($date);

        if ($deptId) {
            $sheet = array_values(array_filter($sheet, fn($r) => (int) ($r['dept_id'] ?? 0) === $deptId));
        }

        $summary = [
            'total'   => count($sheet),
            'present' => count(array_filter($sheet, fn($r) => ($r['status'] ?? '') === 'Present')),
            'absent'  => count(array_filter($sheet, fn($r) => ($r['status'] ?? '') === 'Absent')),
            'late'    => count(array_filter($sheet, fn($r) => ($r['status'] ?? '') === 'Late')),
            'leave'   => count(array_filter($sheet, fn($r) => ($r['status'] ?? '') === 'Leave')),
            'unmarked'=> count(array_filter($sheet, fn($r) => empty($r['status']))),
        ];

        return $this->ok(
            array_map([$this, 'formatStaffRow'], $sheet),
            ['date' => $date, 'summary' => $summary]
        );
    }

    // ── GET /api/v1/attendance/staff/summary ─────────────────────────────────

    public function staffSummary()
    {
        $month = $this->request->getGet('month') ?? date('Y-m');

        if (! $this->isValidMonth($month)) {
            return $this->badRequest('Invalid month format. Use YYYY-MM.');
        }

        $rows = $this->hrAttModel->getMonthlySummary($month);
        return $this->ok($rows, ['month' => $month]);
    }

    // ── Format helpers ────────────────────────────────────────────────────────

    private function formatStudentRow(array $s): array
    {
        return [
            'student_id'   => (int) $s['student_id'],
            'student_name' => $s['student_name'],
            'reg_num'      => $s['reg_num'],
            'roll_num'     => $s['roll_num'],
            'att_status'   => $s['att_status'] ?? null,
            'att_id'       => isset($s['att_id']) ? (int) $s['att_id'] : null,
            'remarks'      => $s['remarks'] ?? null,
        ];
    }

    private function formatStaffRow(array $s): array
    {
        return [
            'staff_id'   => (int) $s['staff_id'],
            'full_name'  => $s['full_name'],
            'emp_num'    => $s['emp_num'],
            'dept_name'  => $s['dept_name'] ?? null,
            'status'     => $s['status']    ?? null,
            'check_in'   => $s['check_in']  ?? null,
            'check_out'  => $s['check_out'] ?? null,
            'remarks'    => $s['remarks']   ?? null,
        ];
    }

    private function buildSummary(array $rows): array
    {
        $s = ['total' => count($rows), 'present' => 0, 'absent' => 0,
              'late' => 0, 'leave' => 0, 'half_day' => 0, 'holiday' => 0, 'unmarked' => 0];
        foreach ($rows as $r) {
            $status = $r['att_status'] ?? null;
            if (! $status) { $s['unmarked']++; continue; }
            match ($status) {
                'Present'  => $s['present']++,
                'Absent'   => $s['absent']++,
                'Late'     => $s['late']++,
                'Leave'    => $s['leave']++,
                'Half Day' => $s['half_day']++,
                'Holiday'  => $s['holiday']++,
                default    => $s['unmarked']++,
            };
        }
        return $s;
    }
}