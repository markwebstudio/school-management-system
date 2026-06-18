<?php

namespace App\Controllers;

use App\Models\MasterDataModel;
use App\Models\classesModel;
use App\Models\sectionsModel;
use App\Models\subjectsModel;
use App\Models\academicSessionModel;
use App\Models\HrStaffModel;

/**
 * MasterDataCont — Phase 3 updated
 *
 * CHANGES vs original:
 *
 *  All $tenantId = session()->get('tenant_id') ?? 1 extractions removed.
 *  MasterDataModel now reads the tenant from session internally via
 *  TenantModel::getTenantId(). Controllers no longer need to pass it.
 *
 *  Affected call sites (20 in total):
 *    getShifts($tenantId)                          → getShifts()
 *    shiftExists($name, $tenantId)                 → shiftExists($name)
 *    getShiftStatus($id, $tenantId)                → getShiftStatus($id)
 *    setShiftStatus($id, $tenantId, $status)       → setShiftStatus($id, $status)
 *    deleteShift($id, $tenantId)                   → deleteShift($id)
 *    getSubjectsByClass($classId, $tenantId)       → getSubjectsByClass($classId)
 *    saveSubjectClassAssignments(..., $tenantId)   → saveSubjectClassAssignments(...)
 *    getSubjectTeacherAssign(..., $tenantId)       → getSubjectTeacherAssign(...)
 *    getActiveTeachers($tenantId)                  → getActiveTeachers()
 *    saveSubjectTeacherAssignments(..., $tenantId) → saveSubjectTeacherAssignments(...)
 *    getClassIncharge($tenantId)                   → getClassIncharge()
 *    getClassInchargeByClassAndSection(..., $tid)  → getClassInchargeByClassAndSection(...)
 *    saveClassIncharge(..., $tenantId, $id)        → saveClassIncharge(..., $id)
 *    deleteClassIncharge($id, $tenantId)           → deleteClassIncharge($id)
 *    getGradeScale($tenantId)                      → getGradeScale()
 *    deleteGrade($id, $tenantId)                   → deleteGrade($id)
 *    getHolidays($tenantId, $sessionId)            → getHolidays($sessionId)
 *    deleteHoliday($id, $tenantId)                 → deleteHoliday($id)
 *
 *  $data arrays that previously included 'tenant_id' => $tenantId are kept
 *  exactly as-is — the model still receives and stores tenant_id from the
 *  caller's data array when inserting/updating records. This is intentional:
 *  the model's getTenantId() is used for WHERE filtering, but for INSERT
 *  data the caller still populates the tenant_id field in the $data array.
 *
 * File path: app/Controllers/MasterDataCont.php
 */
class MasterDataCont extends BaseController
{
    protected classesModel         $classModel;
    protected sectionsModel        $sectionModel;
    protected subjectsModel        $subjectModel;
    protected academicSessionModel $sessionModel;
    protected HrStaffModel         $staffModel;
    protected MasterDataModel      $masterDataModel;

    public function __construct()
    {
        $this->classModel      = new classesModel();
        $this->sectionModel    = new sectionsModel();
        $this->subjectModel    = new subjectsModel();
        $this->sessionModel    = new academicSessionModel();
        $this->staffModel      = new HrStaffModel();
        $this->masterDataModel = new MasterDataModel();
    }

    // =========================================================================
    //  SHIFTS
    // =========================================================================

    public function ManageShifts()
    {
        return view('academic_mngmt/settings/manage_shifts', [
            'title' => 'Manage Shifts',
        ]);
    }

    public function GetShifts()
    {
        $rows = $this->masterDataModel->getShifts(); // ← tenantId removed

        $data = [];
        $i    = 1;
        foreach ($rows as $row) {
            $data[] = [
                'id'           => $row['shift_id'],
                'Serial_Num'   => $i++,
                'Shift_Name'   => $row['shift_name'],
                'Start_Time'   => date('h:i A', strtotime($row['start_time'])),   // display (12hr)
                'End_Time'     => date('h:i A', strtotime($row['end_time'])),     // display (12hr)
                'shift_name'   => $row['shift_name'],                             // form fill — matches input[name]
                'start_time'   => date('H:i', strtotime($row['start_time'])),     // form fill — <input type="time"> needs HH:MM
                'end_time'     => date('H:i', strtotime($row['end_time'])),       // form fill — <input type="time"> needs HH:MM
                'Shift_Status' => $row['shift_status'],
            ];
        }
        return $this->response->setJSON(['data' => $data]);
    }

    public function SaveShift()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id        = (int) ($this->request->getPost('hiddenDbId') ?? 0);
        $name      = trim($this->request->getPost('shift_name') ?? '');
        $startTime = trim($this->request->getPost('start_time') ?? '');
        $endTime   = trim($this->request->getPost('end_time')   ?? '');
        $tenantId  = session()->get('tenant_id') ?? 1; // still needed for $data array

        if (empty($name))      return $this->jsonError('Shift name is required.');
        if (empty($startTime)) return $this->jsonError('Start time is required.');
        if (empty($endTime))   return $this->jsonError('End time is required.');
        if ($startTime >= $endTime) return $this->jsonError('End time must be after start time.');

        $data = [
            'shift_name' => $name,
            'start_time' => $startTime,
            'end_time'   => $endTime,
            'tenant_id'  => $tenantId, // kept — model uses for INSERT
        ];

        if ($id) {
            $this->masterDataModel->saveShift($data, $id);
            return $this->response->setJSON(['status' => true, 'message' => 'Shift updated successfully.']);
        }

        if ($this->masterDataModel->shiftExists($name)) { // ← tenantId removed
            return $this->jsonError('A shift with this name already exists.');
        }

        $this->masterDataModel->saveShift($data);
        return $this->response->setJSON(['status' => true, 'message' => 'Shift added successfully.']);
    }

    public function ToggleShiftStatus()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id  = (int) $this->request->getPost('id');

        $row = $this->masterDataModel->getShiftStatus($id); // ← tenantId removed
        if (! $row) return $this->jsonError('Shift not found.');

        $newStatus = $row['shift_status'] == 1 ? 0 : 1;
        $this->masterDataModel->setShiftStatus($id, $newStatus); // ← tenantId removed
        return $this->response->setJSON(['status' => true]);
    }

    public function DeleteShift()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) $this->request->getPost('id');
        $this->masterDataModel->deleteShift($id); // ← tenantId removed
        return $this->response->setJSON(['status' => true, 'message' => 'Shift deleted.']);
    }

    // =========================================================================
    //  SUBJECT-CLASS ASSIGNMENT
    // =========================================================================

    public function ManageSubjectClass()
    {
        return view('academic_mngmt/settings/manage_subject_class', [
            'title'    => 'Subject-Class Assignment',
            'classes'  => $this->classModel->getActiveClasses(),
            'subjects' => $this->subjectModel->getActiveSubjects(),
        ]);
    }

    public function GetSubjectsByClass()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId = (int) $this->request->getGet('class_id');
        $rows    = $this->masterDataModel->getSubjectsByClass($classId); // ← tenantId removed

        return $this->response->setJSON(['status' => true, 'data' => $rows]);
    }

    public function SaveSubjectClassAssign()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId    = (int) $this->request->getPost('class_id');
        $subjectIds = $this->request->getPost('subject_ids') ?? [];
        $compulsory = $this->request->getPost('compulsory')  ?? [];
        if (! $classId) return $this->jsonError('Class is required.');

        $this->masterDataModel->saveSubjectClassAssignments(
            $classId, $subjectIds, $compulsory
        ); // ← tenantId removed

        return $this->response->setJSON(['status' => true, 'message' => 'Subject assignments saved successfully.']);
    }

    // =========================================================================
    //  SUBJECT-TEACHER ASSIGNMENT
    // =========================================================================

    public function ManageSubjectTeacher()
    {
        return view('academic_mngmt/settings/manage_subject_teacher', [
            'title'         => 'Subject-Teacher Assignment',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'activeSession' => $this->sessionModel->where('acadsess_status', 1)->first(),
        ]);
    }

    public function GetSubjectTeacherAssign()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) $this->request->getGet('class_id');
        $sectionId = (int) $this->request->getGet('section_id');

        $subjects = $this->masterDataModel->getSubjectTeacherAssign($classId, $sectionId); // ← tenantId removed
        $teachers = $this->masterDataModel->getActiveTeachers();                           // ← tenantId removed

        return $this->response->setJSON([
            'status'   => true,
            'subjects' => $subjects,
            'teachers' => $teachers,
        ]);
    }

    public function SaveSubjectTeacherAssign()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId     = (int) $this->request->getPost('class_id');
        $sectionId   = (int) $this->request->getPost('section_id');
        $sessionId   = (int) ($this->request->getPost('session_id') ?? 0) ?: null;
        $assignments = $this->request->getPost('assignments') ?? [];

        if (! $classId || ! $sectionId) {
            return $this->jsonError('Class and section are required.');
        }

        $this->masterDataModel->saveSubjectTeacherAssignments(
            $classId, $sectionId, $sessionId, $assignments
        ); // ← tenantId removed

        return $this->response->setJSON(['status' => true, 'message' => 'Teacher assignments saved successfully.']);
    }

    // =========================================================================
    //  CLASS INCHARGE
    // =========================================================================

    public function ManageClassIncharge()
    {
        return view('academic_mngmt/settings/manage_class_incharge', [
            'title'         => 'Class Incharge Assignment',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'ActiveStaff'   => $this->staffModel->getActiveStaff(),
            'activeSession' => $this->sessionModel->where('acadsess_status', 1)->first(),
        ]);
    }

    public function GetClassIncharge()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $rows = $this->masterDataModel->getClassIncharge(); // ← tenantId removed
        return $this->response->setJSON(['status' => true, 'data' => $rows]);
    }

    public function SaveClassIncharge()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) $this->request->getPost('class_id');
        $sectionId = (int) $this->request->getPost('section_id');
        $staffId   = (int) $this->request->getPost('staff_id');
        $sessionId = (int) ($this->request->getPost('session_id') ?? 0) ?: null;

        if (! $classId || ! $sectionId || ! $staffId) {
            return $this->jsonError('Class, section, and teacher are required.');
        }

        $existing = $this->masterDataModel->getClassInchargeByClassAndSection(
            $classId, $sectionId
        ); // ← tenantId removed

        $this->masterDataModel->saveClassIncharge(
            $classId,
            $sectionId,
            $staffId,
            $sessionId,
            $existing ? (int) $existing->incharge_id : null
        ); // ← tenantId removed (was 5th param, now absent)

        return $this->response->setJSON([
            'status'  => true,
            'message' => $existing ? 'Class incharge updated.' : 'Class incharge assigned.',
        ]);
    }

    public function DeleteClassIncharge()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) $this->request->getPost('id');
        $this->masterDataModel->deleteClassIncharge($id); // ← tenantId removed
        return $this->response->setJSON(['status' => true, 'message' => 'Incharge removed.']);
    }

    // =========================================================================
    //  GRADE SCALE
    // =========================================================================

    public function ManageGradeScale()
    {
        return view('academic_mngmt/settings/manage_grade_scale', [
            'title' => 'Grade Scale Configuration',
        ]);
    }

    public function GetGradeScale()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $rows = $this->masterDataModel->getGradeScale(); // ← tenantId removed
        return $this->response->setJSON(['status' => true, 'data' => $rows]);
    }

    public function SaveGradeScale()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id        = (int) ($this->request->getPost('hiddenDbId') ?? 0);
        $gradeName = trim($this->request->getPost('grade_name')  ?? '');
        $minMarks  = (float) $this->request->getPost('min_marks');
        $maxMarks  = (float) $this->request->getPost('max_marks');
        $gpaPoints = (float) ($this->request->getPost('gpa_points') ?? 0);
        $remarks   = trim($this->request->getPost('remarks')    ?? '');
        $isPassing = (int) ($this->request->getPost('is_passing') ?? 1);
        $sortOrder = (int) ($this->request->getPost('sort_order') ?? 0);
        $tenantId  = session()->get('tenant_id') ?? 1; // still needed for $data array

        if (empty($gradeName))      return $this->jsonError('Grade name is required.');
        if ($minMarks >= $maxMarks) return $this->jsonError('Max marks must be greater than min marks.');

        $data = [
            'tenant_id'  => $tenantId, // kept — model uses for INSERT
            'grade_name' => $gradeName,
            'min_marks'  => $minMarks,
            'max_marks'  => $maxMarks,
            'gpa_points' => $gpaPoints,
            'remarks'    => $remarks,
            'is_passing' => $isPassing,
            'sort_order' => $sortOrder,
        ];

        $this->masterDataModel->saveGradeScale($data, $id ?: null);
        return $this->response->setJSON(['status' => true, 'message' => $id ? 'Grade updated.' : 'Grade added.']);
    }

    public function DeleteGrade()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) $this->request->getPost('id');
        $this->masterDataModel->deleteGrade($id); // ← tenantId removed
        return $this->response->setJSON(['status' => true, 'message' => 'Grade deleted.']);
    }

    // =========================================================================
    //  HOLIDAY CALENDAR
    // =========================================================================

    public function ManageHolidays()
    {
        return view('academic_mngmt/settings/manage_holidays', [
            'title'    => 'Holiday Calendar',
            'sessions' => $this->sessionModel->getAcademicSessions(),
        ]);
    }

    public function GetHolidays()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $sessionId = (int) ($this->request->getGet('session_id') ?? 0);
        $rows      = $this->masterDataModel->getHolidays($sessionId ?: null); // ← tenantId removed
        return $this->response->setJSON(['status' => true, 'data' => $rows]);
    }

    public function SaveHoliday()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id       = (int) ($this->request->getPost('hiddenDbId') ?? 0);
        $name     = trim($this->request->getPost('holiday_name') ?? '');
        $date     = trim($this->request->getPost('holiday_date') ?? '');
        $type     = $this->request->getPost('holiday_type') ?? 'Public';
        $sessId   = (int) ($this->request->getPost('session_id') ?? 0) ?: null;
        $desc     = trim($this->request->getPost('description') ?? '');
        $tenantId = session()->get('tenant_id') ?? 1; // still needed for $data array

        if (empty($name)) return $this->jsonError('Holiday name is required.');
        if (empty($date)) return $this->jsonError('Holiday date is required.');

        $data = [
            'tenant_id'    => $tenantId, // kept — model uses for INSERT
            'holiday_name' => $name,
            'holiday_date' => $date,
            'holiday_type' => $type,
            'session_id'   => $sessId,
            'description'  => $desc,
        ];

        $this->masterDataModel->saveHoliday($data, $id ?: null);
        return $this->response->setJSON(['status' => true, 'message' => $id ? 'Holiday updated.' : 'Holiday added.']);
    }

    public function DeleteHoliday()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) $this->request->getPost('id');
        $this->masterDataModel->deleteHoliday($id); // ← tenantId removed
        return $this->response->setJSON(['status' => true, 'message' => 'Holiday deleted.']);
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}