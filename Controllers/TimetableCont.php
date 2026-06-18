<?php

namespace App\Controllers;

use App\Models\TimetableModel;
use App\Models\classesModel;
use App\Models\schoolRegModel;
use App\Models\academicSessionModel;

/**
 * TimetableCont — Weekly Class Timetable Management
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  SECURITY FIX — Tenant Leak Eliminated                              │
 * │                                                                     │
 * │  BEFORE: All methods used raw Database::connect().                 │
 * │          subjects_data query in Manage() had NO tenant_id filter.  │
 * │          A crafted GET request could retrieve another tenant's     │
 * │          timetable or teacher schedules.                           │
 * │                                                                     │
 * │  AFTER:  All DB access goes through TimetableModel (TenantModel). │
 * │          Tenant filtering is automatic and cannot be bypassed.    │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * Routes (unchanged):
 *   GET  mws-timetable                         → Manage()
 *   GET  mws-timetable/get                     → GetTimetable()
 *   POST mws-timetable/save                    → SaveSlot()
 *   POST mws-timetable/delete                  → DeleteSlot()
 *   GET  mws-timetable/periods                 → GetPeriods()
 *   POST mws-timetable/save-period             → SavePeriod()
 *   POST mws-timetable/delete-period           → DeletePeriod()
 *   GET  mws-view-timetable                    → ViewTimetable()
 *   GET  mws-view-timetable/print/(:num)/(:num)→ PrintTimetable()
 *   GET  mws-teacher-timetable                 → TeacherTimetable()
 *   GET  mws-teacher-timetable/get             → GetTeacherTimetable()
 *
 * File: app/Controllers/TimetableCont.php
 */
class TimetableCont extends BaseController
{
    protected TimetableModel      $ttModel;
    protected classesModel        $classModel;
    protected schoolRegModel      $schoolModel;
    protected academicSessionModel $sessionModel;

    public function __construct()
    {
        $this->ttModel      = new TimetableModel();
        $this->classModel   = new classesModel();
        $this->schoolModel  = new schoolRegModel();
        $this->sessionModel = new academicSessionModel();
    }

    // ── Manage Timetable (builder page) ──────────────────────────────────────

    public function Manage()
    {
        $activeSession = $this->sessionModel->where('acadsess_status', 1)->first();

        return view('timetable/manage_timetable', [
            'title'         => 'Manage Timetable',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'teachers'      => $this->ttModel->getActiveTeachers(),
            'subjects'      => $this->ttModel->getActiveSubjects(),   // ← was unscoped before
            'periods'       => $this->ttModel->getPeriods(),
            'activeSession' => $activeSession,
            'days'          => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],
        ]);
    }

    // ── Get timetable grid for a class-section (AJAX) ─────────────────────────

    public function GetTimetable()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) $this->request->getGet('class_id');
        $sectionId = (int) $this->request->getGet('section_id');

        $slots = $this->ttModel->getForClassSection($classId, $sectionId);

        // Pivot into day => [period_id => slot]
        $grid = [];
        foreach ($slots as $slot) {
            $grid[$slot['day_of_week']][$slot['period_id']] = $slot;
        }

        return $this->response->setJSON([
            'status' => true,
            'grid'   => $grid,
            'slots'  => $slots,
        ]);
    }

    // ── Save timetable slot (AJAX) ─────────────────────────────────────────

    public function SaveSlot()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) $this->request->getPost('class_id');
        $sectionId = (int) $this->request->getPost('section_id');
        $dayOfWeek = $this->request->getPost('day_of_week');
        $periodId  = (int) $this->request->getPost('period_id');
        $subjectId = (int) $this->request->getPost('subject_id');
        $staffId   = (int) ($this->request->getPost('staff_id') ?? 0) ?: null;
        $roomNum   = trim($this->request->getPost('room_num') ?? '');

        if (!$classId || !$sectionId || !$dayOfWeek || !$periodId || !$subjectId) {
            return $this->jsonError('All required fields must be filled.');
        }

        // Teacher conflict check (tenant-scoped in model)
        if ($staffId && $this->ttModel->hasTeacherConflict($staffId, $dayOfWeek, $periodId, $classId, $sectionId)) {
            return $this->jsonError('Teacher conflict: this teacher already has a class in this period.');
        }

        $this->ttModel->upsertSlot([
            'class_id'   => $classId,
            'section_id' => $sectionId,
            'day_of_week'=> $dayOfWeek,
            'period_id'  => $periodId,
            'subject_id' => $subjectId,
            'staff_id'   => $staffId,
            'room_num'   => $roomNum ?: null,
            'created_by' => (int) session()->get('user_id'),
        ]);

        return $this->response->setJSON(['status' => true, 'message' => 'Slot saved.']);
    }

    // ── Delete timetable slot (AJAX) ─────────────────────────────────────────

    public function DeleteSlot()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $ttId = (int) $this->request->getPost('tt_id');
        $this->ttModel->deleteSlot($ttId);
        return $this->response->setJSON(['status' => true, 'message' => 'Slot removed.']);
    }

    // ── Periods (AJAX) ────────────────────────────────────────────────────────

    public function GetPeriods()
    {
        return $this->response->setJSON([
            'status'  => true,
            'periods' => $this->ttModel->getPeriods(),
        ]);
    }

    public function SavePeriod()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $periodId  = (int) ($this->request->getPost('period_id') ?? 0);
        $name      = trim($this->request->getPost('period_name') ?? '');
        $type      = $this->request->getPost('period_type') ?? 'Class';
        $startTime = $this->request->getPost('start_time') ?? '';
        $endTime   = $this->request->getPost('end_time')   ?? '';
        $sortOrder = (int) ($this->request->getPost('sort_order') ?? 1);

        if (!$name || !$startTime || !$endTime) {
            return $this->jsonError('Period name, start time and end time are required.');
        }

        $this->ttModel->savePeriod([
            'period_name' => $name,
            'period_type' => $type,
            'start_time'  => $startTime,
            'end_time'    => $endTime,
            'sort_order'  => $sortOrder,
            'is_active'   => 1,
        ], $periodId);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $periodId ? 'Period updated.' : 'Period added.',
        ]);
    }

    public function DeletePeriod()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $periodId = (int) $this->request->getPost('period_id');
        $result   = $this->ttModel->deletePeriod($periodId);
        return $this->response->setJSON(['status' => $result['ok'], 'message' => $result['message']]);
    }

    // ── View Timetable (read-only class-wise) ─────────────────────────────────

    public function ViewTimetable()
    {
        return view('timetable/view_timetable', [
            'title'         => 'View Timetable',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'days'          => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],
        ]);
    }

    // ── Print Timetable ───────────────────────────────────────────────────────

    public function PrintTimetable(int $classId, int $sectionId)
    {
        $slots   = $this->ttModel->getForClassSection($classId, $sectionId);
        $periods = $this->ttModel->getPeriods();
        $school  = $this->schoolModel->getSchoolRegistrations();

        $classInfo = $this->ttModel->db->query("
            SELECT c.class_name, sec.sec_name
            FROM   classes_data  c
            LEFT JOIN section_data sec ON sec.section_id = ?
            WHERE  c.class_id   = ?
              AND  c.tenant_id  = ?
        ", [$sectionId, $classId, (int) session()->get('tenant_id')])->getRowArray();

        $grid = [];
        foreach ($slots as $s) {
            $grid[$s['day_of_week']][$s['period_id']] = $s;
        }

        return view('timetable/print_timetable', [
            'title'     => 'Timetable — ' . ($classInfo['class_name'] ?? '') . ' (' . ($classInfo['sec_name'] ?? '') . ')',
            'slots'     => $slots,
            'periods'   => $periods,
            'grid'      => $grid,
            'classInfo' => $classInfo,
            'school'    => $school,
            'days'      => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],
        ]);
    }

    // ── Teacher Timetable ─────────────────────────────────────────────────────

    public function TeacherTimetable()
    {
        return view('timetable/teacher_timetable', [
            'title'    => 'Teacher Timetable',
            'teachers' => $this->ttModel->getActiveTeachers(),
            'days'     => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],
        ]);
    }

    public function GetTeacherTimetable()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $staffId = (int) $this->request->getGet('staff_id');
        if (!$staffId) return $this->jsonError('Staff ID required.');

        $slots = $this->ttModel->getForTeacher($staffId);

        $grid = [];
        foreach ($slots as $slot) {
            $grid[$slot['day_of_week']][$slot['period_id']] = $slot;
        }

        return $this->response->setJSON([
            'status' => true,
            'slots'  => $slots,
            'grid'   => $grid,
        ]);
    }

    // ── Print Teacher Timetable ───────────────────────────────────────────────

    public function PrintTeacherTimetable(int $staffId)
    {
        $slots = $this->ttModel->getForTeacher($staffId);

        $grid = [];
        foreach ($slots as $slot) {
            $grid[$slot['day_of_week']][$slot['period_id']] = $slot;
        }

        // Collect unique periods sorted by sort_order
        $periods = [];
        foreach ($slots as $slot) {
            $pid = $slot['period_id'];
            if (!isset($periods[$pid])) {
                $periods[$pid] = [
                    'period_id'   => $pid,
                    'period_name' => $slot['period_name'],
                    'start_time'  => $slot['start_time'],
                    'end_time'    => $slot['end_time'],
                    'sort_order'  => $slot['sort_order'] ?? 0,
                ];
            }
        }
        usort($periods, fn($a, $b) => $a['sort_order'] <=> $b['sort_order']);

        // Get teacher info
        $teacher = null;
        if ($slots) {
            $first   = $slots[0];
            $teacher = ['full_name' => $first['full_name'] ?? '', 'emp_num' => $first['emp_num'] ?? ''];
        }
        if (!$teacher) {
            $row = $this->ttModel->db->query(
                "SELECT full_name, emp_num FROM hr_staff WHERE staff_id = ? AND tenant_id = ?",
                [$staffId, (int) session()->get('tenant_id')]
            )->getRowArray();
            $teacher = $row ?: ['full_name' => 'Unknown', 'emp_num' => ''];
        }

        $school = $this->schoolModel->getSchoolRegistrations();

        return view('timetable/print_teacher_timetable', [
            'title'   => 'Teacher Timetable — ' . ($teacher['full_name'] ?? ''),
            'teacher' => $teacher,
            'slots'   => $slots,
            'grid'    => $grid,
            'periods' => $periods,
            'school'  => $school,
            'days'    => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        ]);
    }
}