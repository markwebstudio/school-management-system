<?php

namespace App\Controllers;

use App\Models\studentModel;
use App\Models\schoolRegModel;
use App\Models\familyCodeModel;
use App\Models\cityNamesModel;
use App\Models\classesModel;
use App\Models\studentFeeModel;
use App\Models\feeStructureModel;
use App\Models\feeDiscTypeModel;
use App\Models\UserModel;
use App\Models\WhatsAppModel;
use App\Models\HomeworkSubmissionModel;
use App\Models\TransportModel;
use App\Models\StudentDocumentModel;
use App\Validators\StudentValidator;
use App\Services\AuditLogger;

/**
 * StudentCont — Student Management
 *
 * Phase 4 change: all scattered inline validation checks replaced with
 * StudentValidator. No logic was changed — only the guard clauses at the
 * top of Add_StudentInquiry(), ProcessWithdrawal(), and CreateParentAccount()
 * are different. Every other method is untouched.
 *
 * File: app/Controllers/StudentCont.php
 */
class StudentCont extends BaseController
{
    protected studentModel      $studentDataModel;
    protected schoolRegModel    $schoolModel;
    protected familyCodeModel   $familyModel;
    protected cityNamesModel    $cityModel;
    protected classesModel      $classModel;
    protected studentFeeModel   $studentFeeModel;
    protected feeStructureModel $feeStructureModel;
    protected feeDiscTypeModel  $discTypeModel;
    protected StudentValidator  $studentValidator;

    // ── Lookup arrays — single source of truth for the whole controller ────────
    // Add / remove entries here and they propagate to view, PDF, and edit modal.
    const RELIGIONS   = [1 => 'Islam', 2 => 'Christian', 3 => 'Hindu', 4 => 'Ahmadi', 5 => 'Other'];
    const HEARD_ABOUT = [1 => 'Advertisement', 2 => 'Friend', 3 => 'Social Media', 4 => 'Newspaper', 5 => 'Other'];

    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct()
    {
        $this->db                = \Config\Database::connect();
        $this->studentDataModel  = new studentModel();
        $this->schoolModel       = new schoolRegModel();
        $this->familyModel       = new familyCodeModel();
        $this->cityModel         = new cityNamesModel();
        $this->classModel        = new classesModel();
        $this->studentFeeModel   = new studentFeeModel();
        $this->feeStructureModel = new feeStructureModel();
        $this->discTypeModel     = new feeDiscTypeModel();
        $this->studentValidator  = new StudentValidator();
    }

    public function index()
    {
        return view('dashboard/index', ['title' => 'Dashboard']);
    }

    // ── Manage Student Inquiry ────────────────────────────────────────────────

    public function Manage_StudentInquiry()
    {
        $nextStudentId  = $this->studentDataModel->getNextStudentId();
        $schoolSettings = $this->schoolModel->getSchoolRegistrations();

        $registrationNum = generateStudentRegNo(
            $schoolSettings['reg_prefix'],
            $nextStudentId,
            $schoolSettings['reg_postfix']
        );

        return view('student_mngmt/add_studentinquiry', [
            'title'           => 'Manage Student Inquiry',
            'RegistrationNum' => $registrationNum,
            'FamilyCode'      => '',
            'CityNames'       => $this->cityModel->getCityNames(),
            'ActiveClasses'   => $this->classModel->getActiveClassesWithActiveSections(),
            'SchoolCityId'    => (int) ($schoolSettings['city_id'] ?? 0),
        ]);
    }

    // ── CNIC lookup ───────────────────────────────────────────────────────────

    public function CNICBase_StudentData(string $guardCNIC = '')
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid request.']);
        }

        if (empty($guardCNIC)) {
            return $this->response->setJSON(['status' => false, 'message' => 'CNIC is required.']);
        }

        $familyRecord = $this->familyModel->checkFamilyCodeExist($guardCNIC);

        $existingFamilyCode = $familyRecord
            ? (int) $familyRecord['family_id']
            : $this->familyModel->getNextFamilyId();

        $existingFamilyId = $familyRecord ? (int) $familyRecord['family_id'] : null;

        $studentData = $this->studentDataModel->getAllStudentsByFamilyCnic($guardCNIC);

        $familyAutoFill = null;

        if (! empty($studentData)) {
            $first = $studentData[0];
            $familyAutoFill = [
                'Father_Name'     => $first['father_name']   ?? '',
                'Father_Cnic'     => $first['fath_cnic']     ?? '',
                'Father_Number'   => $first['fath_num']      ?? '',
                'Father_Occup'    => $first['fath_occup']    ?? '',
                'Mother_Name'     => $first['mother_name']   ?? '',
                'Mother_Cnic'     => $first['moth_cnic']     ?? '',
                'Mother_Number'   => $first['moth_num']      ?? '',
                'Mother_Occup'    => $first['moth_occup']    ?? '',
                'Guardian_Name'   => $first['guardian_name'] ?? '',
                'Guardian_Cnic'   => $first['guard_cnic']    ?? '',
                'Guardian_Number' => $first['guard_num']     ?? '',
                'Guardian_Occup'  => $first['guard_occup']   ?? '',
                'Guardian_Addr'   => $first['family_add']    ?? '',
                'St_City'         => $first['city_id']       ?? '',
                'St_Address'      => $first['st_address']    ?? '',
            ];
        }

        if (empty($studentData)) {
            return $this->response->setJSON([
                'status'          => true,
                'found'           => false,
                'message'         => 'No existing student found. You can add a new one.',
                'data'            => [],
                'family_code'     => $existingFamilyCode,
                'family_id'       => $existingFamilyId,
                'family_autofill' => null,
            ]);
        }

        $data   = [];
        $serial = 1;

        foreach ($studentData as $row) {
            $data[] = [
                'Serial_Num'     => $serial++,
                'Student_Name'   => $row['student_name'],
                'Class_Name'     => $this->classModel->getClassAndSectionOnbaseIds(
                                        $row['class_id'], $row['section_id']
                                    ),
                'Admission_Date' => $row['admisn_date'],
                'Fath_Contact'   => $row['fath_num'],
                'Moth_Contact'   => $row['moth_num']     ?? '',
                'WA_Num'         => $row['whatsapp_num'] ?? '',
                'Father_Name'    => $row['father_name'],
                'Student_id'     => $row['student_id'],
                'Reg_Num'        => $row['reg_num'],
                'St_Status'      => $row['st_status'],
                'Disch_Date'     => ($row['disch_date'] && $row['disch_date'] !== '0000-00-00')
                                        ? $row['disch_date'] : null,
                'Student_Pic'    => $row['student_pic'] ?? null,
            ];
        }

        return $this->response->setJSON([
            'status'          => true,
            'found'           => true,
            'message'         => count($data) . ' student(s) found for this CNIC.',
            'data'            => $data,
            'family_code'     => $existingFamilyCode,
            'family_id'       => $existingFamilyId,
            'family_autofill' => $familyAutoFill,
        ]);
    }

    // ── Add / Update student ──────────────────────────────────────────────────

    public function Add_StudentInquiry()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $fatherCnic   = trim($this->request->getPost('Father_Cnic') ?? '');
        $familyCodePk = (int) $this->request->getPost('Family_Code');
        $hiddenId     = $this->request->getPost('hiddenDbId');

        // ── Validation (Phase 4) ──────────────────────────────────────────────
        $v = $this->studentValidator->load($this->request->getPost());

        $valid = $hiddenId
            ? $v->validateForUpdate()
            : $v->validateForCreate();

        if (! $valid) {
            return $this->jsonError($v->firstError());
        }


        if (! $v->validateFeeRows()) {
            return $this->jsonError($v->firstError());
        }

        // ── Family code ───────────────────────────────────────────────────────
        $familyRecord = $this->familyModel->checkFamilyCodeExist($fatherCnic);

        if ($familyRecord) {
            $familyPkId = (int) $familyRecord['family_id'];
        } else {
            $familyPkId = $this->familyModel->insertFamilyCode([
                'family_num'      => (string) $familyCodePk,
                'family_fathcnic' => $fatherCnic,
                'family_status'   => 1,
            ]);

            if (! $familyPkId) {
                return $this->jsonError('Family code could not be saved. Please try again.');
            }
        }

        // ── Parse class / section from combined "classId,sectionId" value ─────
        // Validator already confirmed this is well-formed, so explode is safe.
        [$classId, $sectionId] = array_map('intval', explode(',', $this->request->getPost('Class_Id'), 2));

        // ── Build student data array ──────────────────────────────────────────
        $data = [
            'campus_id'      => (int) (session()->get('campus_id') ?? 1), // Phase 5: required after migration
            'reg_num'        => trim($this->request->getPost('Registration_Num') ?? ''),
            'family_id'      => $familyPkId,
            'roll_num'       => trim($this->request->getPost('Roll_Number') ?? ''),
            'student_name'   => trim($this->request->getPost('Student_Name') ?? ''),
            'gender_id'      => $this->request->getPost('Gender_Id'),
            'date_birth'     => $this->request->getPost('Date_ofBirth')     ?: null,
            'admisn_date'    => $this->request->getPost('Date_ofAdmission') ?: null,
            'class_id'       => $classId,
            'section_id'     => $sectionId,
            'b_form'         => trim($this->request->getPost('B_Form') ?? ''),
            'whatsapp_num'   => $this->request->getPost('Whatsaap_Number'),
            'religion_id'    => $this->request->getPost('St_Religion'),
            'st_disability'  => trim($this->request->getPost('St_Disability') ?? ''),
            'city_id'        => $this->request->getPost('St_City'),
            'st_address'     => trim($this->request->getPost('St_Address') ?? ''),
            'father_name'    => trim($this->request->getPost('Father_Name') ?? ''),
            'fath_cnic'      => $fatherCnic,
            'fath_num'       => $this->request->getPost('Father_Number'),
            'fath_occup'     => trim($this->request->getPost('Father_Occup') ?? ''),
            'mother_name'    => trim($this->request->getPost('Mother_Name') ?? ''),
            'moth_cnic'      => trim($this->request->getPost('Mother_Cnic') ?? ''),
            'moth_num'       => $this->request->getPost('Mother_Number'),
            'moth_occup'     => trim($this->request->getPost('Mother_Occup') ?? ''),
            'guardian_name'  => trim($this->request->getPost('Guardian_Name') ?? ''),
            'guard_cnic'     => trim($this->request->getPost('Guardian_Cnic_Modal') ?? ''),
            'guard_num'      => $this->request->getPost('Guardian_Number'),
            'guard_occup'    => trim($this->request->getPost('Guardian_Occup') ?? ''),
            'st_documents'   => trim($this->request->getPost('St_Documents') ?? ''),
            'family_add'     => trim($this->request->getPost('Guardian_Addr') ?? ''),
            'prev_school'    => trim($this->request->getPost('Prev_School') ?? ''),
            'heard_about_us' => $this->request->getPost('Heard_AbtUs'),
            'test_marks'     => trim($this->request->getPost('Test_Marks') ?? ''),
            'any_reference'  => trim($this->request->getPost('Any_Reference') ?? ''),
            'st_remarks'     => trim($this->request->getPost('Test_Remarks') ?? ''),
            'st_status'      => 1,
            'user_id'        => 1,
        ];

        // ── Optional previous class/section ───────────────────────────────────
        $prevClassSection = $this->request->getPost('Prev_Class');
        if ($prevClassSection && str_contains($prevClassSection, ',')) {
            [$prevClassId, $prevSectionId] = array_map('intval', explode(',', $prevClassSection));
            if ($prevClassId > 0 && $prevSectionId > 0) {
                $data['prev_classid']    = $prevClassId;
                $data['prev_section_id'] = $prevSectionId;
            }
        }

        // ── Image uploads ─────────────────────────────────────────────────────
        $oldRecord = $hiddenId
            ? ($this->studentDataModel->getStudentData((int) $hiddenId) ?? [])
            : [];

        $imageFields = [
            'student_pic'    => ['Student_Pic',        'student',   'student_pic'],
            'fath_pic'       => ['Father_Pic',         'parents',   'fath_pic'],
            'moth_pic'       => ['Mother_Pic',         'parents',   'moth_pic'],
            'guard_pic'      => ['Guardian_Pic',       'parents',   'guard_pic'],
            'docum_attached' => ['Documents_Attached', 'documents', 'docum_attached'],
        ];

        foreach ($imageFields as $dbKey => [$inputName, $folder, $oldKey]) {
            $file = $this->request->getFile($inputName);
            if ($file && $file->isValid() && ! $file->hasMoved()) {
                $data[$dbKey] = upload_image($file, $folder, $oldRecord[$oldKey] ?? '');
            }
        }

        // ── Persist ───────────────────────────────────────────────────────────
        if ($hiddenId) {
            $this->studentDataModel->updateStudentData((int) $hiddenId, $data);
            $message = 'Student record updated successfully.';
            $rowId   = (int) $hiddenId;
        } else {
            $this->studentDataModel->insertStudentData($data);
            $message = 'Student added successfully.';
            $rowId   = $this->studentDataModel->getInsertID();
        }

        // ── Fee rows ──────────────────────────────────────────────────────────
        $feeTypeIds   = $this->request->getPost('fee_type_id')  ?? [];
        $standardFees = $this->request->getPost('standard_fee') ?? [];
        $discAmounts  = $this->request->getPost('disc_amount')  ?? [];
        $actualFees   = $this->request->getPost('actual_fee')   ?? [];
        $discTypes    = $this->request->getPost('disc_type')    ?? [];
        $feeStructIds = $this->request->getPost('fee_structid') ?? [];

        if (! empty($feeTypeIds)) {
            if ($hiddenId) {
                $this->studentFeeModel->deleteByStudentId($rowId);
            }

            $feeRows = [];
            foreach ($feeTypeIds as $i => $feeTypeId) {
                if (empty($feeTypeId)) continue;

                $standardFee = (int) round((float) ($standardFees[$i] ?? 0));
                $discountAmt = (int) round((float) ($discAmounts[$i]  ?? 0));

                if ($discountAmt < 0)            $discountAmt = 0;
                if ($discountAmt > $standardFee) $discountAmt = $standardFee;

                $actualFee  = $standardFee - $discountAmt;
                $discTypeId = ($discountAmt > 0 && ! empty($discTypes[$i]))
                    ? (int) $discTypes[$i]
                    : null;

                $feeRows[] = [
                    'student_id'   => $rowId,
                    'fee_structid' => (int) ($feeStructIds[$i] ?? 0),
                    'fee_type_id'  => (int) $feeTypeId,
                    'disc_type_id' => $discTypeId,
                    'standard_fee' => $standardFee,
                    'discount_amt' => $discountAmt,
                    'actual_fee'   => $actualFee,
                ];
            }

            $this->studentFeeModel->insertFeeRows($feeRows);
        }

        $row = $this->studentDataModel->getStudentData($rowId);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $message,
            'data'    => $row,
        ]);
    }

    // ── Current Students ──────────────────────────────────────────────────────

    public function Manage_CurrentStudent()
    {
        return view('student_mngmt/manage_currentstudent', [
            'title'           => 'Manage Current Students',
            'CityNames'       => $this->cityModel->getCityNames(),
            'ActiveClasses'   => $this->classModel->getActiveClassesWithActiveSections(),
            'RegistrationNum' => '',
            'FamilyCode'      => '',
        ]);
    }

    public function Get_CurrentStudent()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $rows   = $this->studentDataModel->getActiveStudentsData();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'Serial_Num'   => $serial++,
                'Reg_num'      => $row['reg_num'],
                'Student_Name' => $row['student_name'],
                'Father_Name'  => $row['father_name'],
                'Class_Name'   => $this->classModel->getClassAndSectionOnbaseIds(
                                     $row['class_id'], $row['section_id']
                                  ),
                'Father_Num'   => $row['fath_num'],
                'Moth_Num'     => $row['moth_num']     ?? '',
                'WA_Num'       => $row['whatsapp_num'] ?? '',
                'view_id'      => $row['student_id'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Get next available family ID ──────────────────────────────────────────

    public function getNextFamilyId()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false]);
        }

        return $this->response->setJSON([
            'next_id' => $this->familyModel->getNextFamilyId(),
        ]);
    }

    // ── Get fee structure for a class ────────────────────────────────────────

    public function GetFeeStructureForClass(int $classId)
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid request.']);
        }

        $structures = $this->feeStructureModel->getFeeStructureWithClass($classId);
        $discTypes  = $this->discTypeModel->where('disc_type_status', 1)->findAll();

        return $this->response->setJSON([
            'status'     => true,
            'structures' => $structures,
            'disc_types' => $discTypes,
        ]);
    }

    // ── Check if fee structure exists for a class (admission gate) ───────────

    /**
     * GET mws-student-inquiry/check-fee-structure/:classId
     *
     * Returns { has_structure: true/false }
     * Used by the admission wizard (Step 0 → Next) to block progression
     * when the selected class has no active fee structure configured.
     */
    public function CheckFeeStructureExists(int $classId)
    {
        $this->response->setContentType('application/json');

        if ($classId <= 0) {
            return $this->response->setJSON(['has_structure' => false]);
        }

        // Count active fee structure rows for this class
        $count = $this->feeStructureModel
            ->where('class_id',         $classId)
            ->where('fee_structstatus', 1)
            ->countAllResults();

        return $this->response->setJSON(['has_structure' => $count > 0]);
    }

    // ── Get student data for edit ─────────────────────────────────────────────

    public function GetStudentForEdit(int $studentId)
    {
        if ($studentId <= 0) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['status' => false, 'message' => 'Invalid student identifier.']);
        }

        try {
            $student = $this->studentDataModel->getStudentData($studentId);
        } catch (\Throwable $ex) {
            log_message('error', '[StudentCont] GetStudentForEdit failed: ' . $ex->getMessage());
            return $this->response
                ->setStatusCode(500)
                ->setJSON(['status' => false, 'message' => 'Failed to load student details.']);
        }

        if (! $student) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON(['status' => false, 'message' => 'Student not found.']);
        }

        try {
            $feeRows   = $this->studentFeeModel->getFeeByStudentId($studentId);
            $className = $this->classModel->getClassAndSectionOnbaseIds(
                $student['class_id'],
                $student['section_id']
            );
        } catch (\Throwable $ex) {
            log_message('error', '[StudentCont] GetStudentForEdit related data failed: ' . $ex->getMessage());
            return $this->response
                ->setStatusCode(500)
                ->setJSON(['status' => false, 'message' => 'Failed to load related student data.']);
        }

        return $this->response->setJSON([
            'status'      => true,
            'student'     => $student,
            'fee_rows'    => $feeRows,
            'family_id'   => $student['family_id'],
            'family_code' => $student['family_id'],
            'class_label' => $className,
        ]);
    }

    // ── View student detail page ──────────────────────────────────────────────

    public function ViewStudent(int $studentId)
    {
        $student = $this->studentDataModel->getStudentData($studentId);

        if (! $student) {
            return redirect()->to(base_url('mws-student-inquiry'))->with('error', 'Student not found.');
        }

        $feeRows = $this->studentFeeModel->db
            ->table('student_fee_system sfs')
            ->select('sfs.*, ft.ftype_name, fdt.disc_type_name')
            ->join('fee_type ft',           'ft.fee_type_id = sfs.fee_type_id',          'left')
            ->join('fee_discount_type fdt', 'fdt.fee_disc_type_id = sfs.disc_type_id',   'left')
            ->where('sfs.student_id', $studentId)
            ->get()->getResultArray();

        $city = $this->cityModel->getCityName((int) ($student['city_id'] ?? 0));

        // Load siblings (all other children in same family)
        $siblingRows = $this->studentDataModel->getSiblingsByFamilyId(
            (int) $student['family_id'],
            $studentId
        );

        $siblings       = [];
        $familyFeeTotal = 0;

        foreach ($siblingRows as $sib) {
            $sibFeeRows = $this->studentFeeModel->db
                ->table('student_fee_system sfs')
                ->select('sfs.*, ft.ftype_name')
                ->join('fee_type ft', 'ft.fee_type_id = sfs.fee_type_id', 'left')
                ->where('sfs.student_id', $sib['student_id'])
                ->get()->getResultArray();

            $sibTotal        = array_sum(array_column($sibFeeRows, 'actual_fee'));
            $familyFeeTotal += $sibTotal;

            $siblings[] = [
                'student'    => $sib,
                'class_name' => $this->classModel->getClassAndSectionOnbaseIds(
                                    $sib['class_id'], $sib['section_id']
                                ) ?? '—',
                'fee_rows'   => $sibFeeRows,
                'fee_total'  => $sibTotal,
            ];
        }

        // Add current student's fee to family total
        $familyFeeTotal += array_sum(array_column($feeRows, 'actual_fee'));

        return view('student_mngmt/view_student', [
            'title'          => 'Student Detail — ' . $student['student_name'],
            'student'        => $student,
            'school'         => $this->schoolModel->getSchoolRegistrations() ?? [],
            'className'      => $this->classModel->getClassAndSectionOnbaseIds(
                                   (int) $student['class_id'],
                                   (int) $student['section_id']
                               ) ?? '—',
            'feeRows'        => $feeRows,
            'city_name'      => $city['city_name'] ?? '—',
            'religions'      => self::RELIGIONS,
            'heardAbout'     => self::HEARD_ABOUT,
            'siblings'       => $siblings,
            'familyFeeTotal' => $familyFeeTotal,
            'CityNames'      => $this->cityModel->getCityNames(),
            'ActiveClasses'  => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    // ── Welcome Letter ────────────────────────────────────────────────────────

    public function WelcomeLetter(int $studentId)
    {
        $student = $this->studentDataModel->getStudentData($studentId);
        if (! $student) {
            return redirect()->to(base_url('mws-student-inquiry'))->with('error', 'Student not found.');
        }

        $city         = $this->cityModel->getCityName((int) ($student['city_id'] ?? 0));
        $schoolData   = $this->schoolModel->getSchoolRegistrations();
        $activeSession = null;
        try {
            $activeSession = (new \App\Models\academicSessionModel())->where('acadsess_status', 1)->first();
        } catch (\Throwable $e) {}

        // Merge shift name into student array
        if (! empty($student['shift_id'])) {
            try {
                $shiftRow = $this->db->query(
                    "SELECT shift_name FROM shifts WHERE shift_id = ? LIMIT 1",
                    [(int) $student['shift_id']]
                )->getRowArray();
                $student['shift_name'] = $shiftRow['shift_name'] ?? '';
            } catch (\Throwable $e) {
                $student['shift_name'] = '';
            }
        }

        // principal_name may be in school_regist or dir2
        $schoolData['principal_name']       = $schoolData['principal_name']       ?? $schoolData['dir2_name']       ?? '';
        $schoolData['principal_desig_name'] = $schoolData['principal_desig_name'] ?? $schoolData['dir2_desig_name'] ?? '';
        $schoolData['principal_signature']  = $schoolData['principal_signature']  ?? $schoolData['dir2_signature']  ?? '';

        return view('student_mngmt/welcome_letter', [
            'title'         => 'Welcome Letter — ' . $student['student_name'],
            'student'       => $student,
            'school'        => $schoolData,
            'className'     => $this->classModel->getClassAndSectionOnbaseIds(
                                   (int) $student['class_id'],
                                   (int) $student['section_id']
                               ) ?? '—',
            'cityName'      => $city['city_name'] ?? '—',
            'activeSession' => $activeSession,
        ]);
    }

    // ── Student ID Card ───────────────────────────────────────────────────────

    public function PrintStudentCard(int $studentId)
    {
        return redirect()->to(base_url('mws-student-cards/single/' . $studentId));
    }

    // ── Student profile PDF ───────────────────────────────────────────────────

    public function PrintStudentProfile(int $studentId)
    {
        $student = $this->studentDataModel->getStudentData($studentId);
        if (! $student) return redirect()->to(base_url('mws-student-inquiry'));

        $feeRows = $this->studentFeeModel->db
            ->table('student_fee_system sfs')
            ->select('sfs.*, ft.ftype_name, fdt.disc_type_name')
            ->join('fee_type ft',           'ft.fee_type_id = sfs.fee_type_id',        'left')
            ->join('fee_discount_type fdt', 'fdt.fee_disc_type_id = sfs.disc_type_id', 'left')
            ->where('sfs.student_id', $studentId)
            ->get()->getResultArray();

        $city       = $this->cityModel->getCityName((int) ($student['city_id'] ?? 0));
        $schoolData = $this->schoolModel->getSchoolRegistrations();

        $data = [
            'student'    => $student,
            'className'  => $this->classModel->getClassAndSectionOnbaseIds(
                                (int) $student['class_id'], (int) $student['section_id']
                            ) ?? '—',
            'feeRows'    => $feeRows,
            'city_name'  => $city['city_name'] ?? '—',
            'schoolData' => $schoolData,
            'schoolName' => $schoolData['schl_name'] ?? 'School Management System',
            'religions'  => self::RELIGIONS,
            'heardAbout' => self::HEARD_ABOUT,
        ];

        $mode = $this->request->getGet('mode') ?? 'pdf';

        if ($mode === 'print') {
            return view('student_mngmt/view_student_pdf', $data);
        }

        if (class_exists('Dompdf\Dompdf')) {
            $html     = view('student_mngmt/view_student_pdf', $data);
            $dompdf   = new \Dompdf\Dompdf(['defaultPaperSize' => 'A4']);
            $dompdf->loadHtml($html);
            $dompdf->render();
            $filename = 'student-' . preg_replace('/[^a-z0-9]/i', '-', $student['student_name']) . '.pdf';
            $dompdf->stream($filename, ['Attachment' => true]);
            return;
        }

        // Fallback: browser print / Save as PDF
        return view('student_mngmt/view_student_pdf', array_merge($data, ['autoPrint' => true]));
    }

    // ── Manage pages ─────────────────────────────────────────────────────────

    public function Manage_StudentWithdrawal()
    {
        return view('student_mngmt/manage_studentwithdrawal', [
            'title'           => 'Manage Student Withdrawal',
            'CityNames'       => $this->cityModel->getCityNames(),
            'ActiveClasses'   => $this->classModel->getActiveClassesWithActiveSections(),
            'RegistrationNum' => '',
            'FamilyCode'      => '',
        ]);
    }

    // ── Get withdrawn students for DataTable ─────────────────────────────────

    public function Get_WithdrawnStudents()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $rows   = $this->studentDataModel->where('st_status', 0)->findAll();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'Serial_Num'   => $serial++,
                'Reg_num'      => $row['reg_num'],
                'Student_Name' => $row['student_name'],
                'Father_Name'  => $row['father_name'],
                'Class_Name'   => $this->classModel->getClassAndSectionOnbaseIds(
                                      (int) $row['class_id'], (int) $row['section_id']
                                  ) ?? '—',
                'Father_Num'   => $row['fath_num'],
                'Disch_Date'   => ($row['disch_date'] && $row['disch_date'] !== '0000-00-00')
                                      ? $row['disch_date'] : '—',
                'Disch_Reason' => $row['disch_reason'] ?? '—',
                'view_id'      => $row['student_id'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    public function Get_StudentInquiry()
    {
        // Existing implementation — not changed
    }

    // ── Process withdrawal / re-activate ─────────────────────────────────────

    public function ProcessWithdrawal()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $action = trim($this->request->getPost('action') ?? '');
        $v      = $this->studentValidator->load($this->request->getPost());

        // ── Validation (Phase 4) ──────────────────────────────────────────────
        if ($action === 'withdraw') {
            if (! $v->validateForWithdrawal()) {
                return $this->jsonError($v->firstError());
            }
        } elseif ($action === 'reactivate') {
            if (! $v->validateForReactivation()) {
                return $this->jsonError($v->firstError());
            }
        } else {
            return $this->jsonError('Invalid action.');
        }

        $studentId   = (int) $this->request->getPost('student_id');
        $dischDate   = $this->request->getPost('disch_date')   ?? null;
        $dischReason = trim($this->request->getPost('disch_reason') ?? '');

        $student = $this->studentDataModel->getStudentData($studentId);
        if (! $student) return $this->jsonError('Student not found.');

        if ($action === 'withdraw') {
            $this->studentDataModel->updateStudentData($studentId, [
                'st_status'    => 0,
                'disch_date'   => $dischDate,
                'disch_reason' => $dischReason,
            ]);

            // Auto-send withdrawal WhatsApp if API mode
            try {
                $waModel    = new WhatsAppModel();
                $waSettings = $waModel->getSettings();
                if (! empty($waSettings) && ($waSettings['wa_is_active'] ?? false)
                    && ($waSettings['wa_mode'] ?? 'manual') === 'api') {
                    (new WhatsAppCont())->AutoSendWithdrawal($studentId);
                }
            } catch (\Throwable $e) { /* silent fail */ }

            return $this->response->setJSON([
                'status'  => true,
                'action'  => 'withdrawn',
                'message' => 'Student has been withdrawn successfully.',
            ]);
        }

        // action === 'reactivate'
        $readmissionDate = $this->request->getPost('readmission_date') ?: date('Y-m-d');

        $updateData = [
            'st_status'    => 1,
            'disch_date'   => null,
            'disch_reason' => null,
        ];

        if (in_array('readmission_date', $this->studentDataModel->getAllowedFields())) {
            $updateData['readmission_date'] = $readmissionDate;
        }

        $this->studentDataModel->updateStudentData($studentId, $updateData);

        return $this->response->setJSON([
            'status'  => true,
            'action'  => 'reactivated',
            'message' => 'Student has been re-activated successfully.',
        ]);
    }

    // ── Live student search for autocomplete inputs ───────────────────────────

    public function SearchStudents()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false]);
        }

        $q    = trim($this->request->getGet('q') ?? '');
        $rows = $this->studentDataModel->searchActiveStudents($q);

        return $this->response->setJSON(['status' => true, 'data' => $rows]);
    }

    // ── Create Parent Portal Account from Student Profile ────────────────────

    public function CreateParentAccount()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        // ── Validation (Phase 4) ──────────────────────────────────────────────
        $v = $this->studentValidator->load($this->request->getPost());

        if (! $v->validateForParentAccount()) {
            return $this->jsonError($v->firstError());
        }

        $studentId = (int)  ($this->request->getPost('student_id') ?? 0);
        $phone     = trim($this->request->getPost('phone')     ?? '');
        $password  = trim($this->request->getPost('password')  ?? '');
        $fullName  = trim($this->request->getPost('full_name') ?? '');

        // ── Load student ──────────────────────────────────────────────────────
        $student  = $this->studentDataModel->find($studentId);
        $tenantId = (int) session()->get('tenant_id');

        if (! $student || (int) $student['tenant_id'] !== $tenantId) {
            return $this->jsonError('Student not found.');
        }

        $familyId = (int) ($student['family_id'] ?? 0);

        if (! $familyId) {
            return $this->jsonError(
                'This student does not have a family code assigned. ' .
                'Please assign a family code in the student record first.'
            );
        }

        // ── Check if a parent account already exists for this family ──────────
        $userModel = new UserModel();
        $existing  = $userModel->getParentByFamilyId($familyId, $tenantId);

        if ($existing) {
            return $this->response->setJSON([
                'status'     => false,
                'already'    => true,
                'message'    => 'A parent account already exists for this family.',
                'username'   => $existing['username'],
                'full_name'  => $existing['full_name'],
                'portal_url' => base_url('parent/login'),
            ]);
        }

        // ── Check phone / username not already taken ──────────────────────────
        if ($userModel->usernameExists($phone)) {
            return $this->jsonError(
                'This phone number is already registered as a username. ' .
                'Please use a different phone number.'
            );
        }

        // ── Create the parent user account ────────────────────────────────────
        $userData = [
            'full_name'        => $fullName,
            'username'         => $phone,
            'email'            => $phone . '@parent.local',
            'password_hash'    => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'role'             => 'parent',
            'parent_family_id' => $familyId,
            'tenant_id'        => $tenantId,
            'campus_id'        => (int) ($student['campus_id'] ?? session()->get('campus_id') ?? 1),
            'is_active'        => 1,
            'is_developer'     => 0,
            'must_change_pwd'  => 0,
        ];

        $newUserId = $userModel->insertUser($userData);

        if (! $newUserId) {
            return $this->jsonError('Failed to create parent account. Please try again.');
        }

        // ── Audit log ─────────────────────────────────────────────────────────
        AuditLogger::log(
            'create_parent_account',
            "Parent account created | family_id={$familyId} student_id={$studentId} username={$phone}",
            session()->get('user_id')
        );

        return $this->response->setJSON([
            'status'     => true,
            'message'    => 'Parent login account created successfully.',
            'username'   => $phone,
            'portal_url' => base_url('parent/login'),
        ]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }

    // ── Advanced student search (header search bar) ────────────────────────────

    public function AdvancedSearch()
    {
        // Accept both AJAX and direct GET — some proxies strip X-Requested-With.
        $this->response->setContentType('application/json');

        $query      = trim($this->request->getGet('q') ?? '');
        $filterType = trim($this->request->getGet('filter') ?? '');
        $classId    = $this->request->getGet('class_id') ?? null;

        // ── Quick Filter shortcuts (recent / defaulter / new) ──────────────────
        if (! empty($filterType)) {
            try {
                $rows = $this->studentDataModel->quickFilterSearch($filterType, 20);
            } catch (\Throwable $e) {
                log_message('error', 'AdvancedSearch quickFilter error: ' . $e->getMessage());
                $rows = [];
            }
            return $this->response->setJSON(['status' => true, 'data' => $rows, 'filter' => $filterType]);
        }

        // ── Normal text search ─────────────────────────────────────────────────
        if (empty($query)) {
            return $this->response->setJSON(['status' => true, 'data' => []]);
        }

        $criteria = ['query' => $query, 'class_id' => $classId];
        try {
            $rows = $this->studentDataModel->advancedSearch($criteria, 12);
        } catch (\Throwable $e) {
            log_message('error', 'AdvancedSearch error: ' . $e->getMessage());
            $rows = [];
        }

        return $this->response->setJSON(['status' => true, 'data' => $rows]);
    }

    // ── Full student profile popup ─────────────────────────────────────────────

    public function GetStudentPopupData(int $studentId)
    {
        // Always respond JSON — some jQuery setups don't send X-Requested-With
        $this->response->setContentType('application/json');

        if ($studentId <= 0) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid student ID.']);
        }

        // ── 1. Core student profile ────────────────────────────────────────────
        try {
            $student = $this->studentDataModel->getStudentFullProfile($studentId);
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData profile error: ' . $e->getMessage());
            return $this->response->setJSON(['status' => false, 'message' => 'Database error loading student. Check logs.']);
        }

        if (! $student) {
            return $this->response->setJSON(['status' => false, 'message' => 'Student not found (ID: ' . $studentId . ').']);
        }

        // ── 2. Fee History: challans (unpaid/overdue first, then paid) ───────
        $feeHistory = [];
        try {
            $feeHistory = $this->db->query(
                "SELECT
                    fc.challan_id,
                    fc.challan_number,
                    fc.month,
                    fc.due_date,
                    fc.total_amount,
                    fc.discount_amount,
                    fc.fine_amount,
                    fc.net_payable,
                    fc.status,
                    COALESCE(SUM(fp.amount_paid), 0)   AS received,
                    (fc.net_payable - COALESCE(SUM(fp.amount_paid), 0)) AS balance,
                    MAX(fp.payment_method)             AS payment_method,
                    MAX(fp.receipt_number)             AS last_receipt,
                    MAX(fp.payment_date)               AS last_payment_date,
                    MAX(u.full_name)                   AS collected_by
                 FROM fee_challans fc
                 LEFT JOIN fee_payments fp ON  fp.challan_id = fc.challan_id
                                           AND fp.tenant_id  = fc.tenant_id
                                           AND fp.is_deleted = 0
                 LEFT JOIN users u          ON u.user_id     = fp.collected_by
                 WHERE fc.student_id = ?
                   AND fc.tenant_id  = ?
                   AND fc.is_deleted = 0
                 GROUP BY fc.challan_id
                 ORDER BY
                     FIELD(fc.status,'Overdue','Pending','Partial','Paid','Cancelled') ASC,
                     fc.month DESC",
                [$studentId, $this->studentDataModel->getTenantId()]
            )->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData fee error: ' . $e->getMessage());
        }

        // ── 2b. Fee Structure — student-level first, class-level fallback ──────
        //  Priority 1: student_fee_system  (individual assignment after admission)
        //  Priority 2: fee_structure       (class-level default structure)
        $feeStructure = [];
        try {
            $tenantId = $this->studentDataModel->getTenantId();

            // Try student-specific assignment first
            $feeStructure = $this->db->query(
                "SELECT sfs.fee_system_id,
                        sfs.standard_fee, sfs.discount_amt, sfs.actual_fee,
                        sfs.disc_type_id,
                        ft.ftype_name,
                        fdt.disc_type_name
                 FROM student_fee_system sfs
                 LEFT JOIN fee_type          ft  ON ft.fee_type_id        = sfs.fee_type_id
                 LEFT JOIN fee_discount_type fdt ON fdt.fee_disc_type_id  = sfs.disc_type_id
                 WHERE sfs.student_id = ? AND sfs.tenant_id = ?
                 ORDER BY sfs.fee_system_id ASC",
                [$studentId, $tenantId]
            )->getResultArray();

            // Fallback: class-level fee_structure when no individual rows exist
            if (empty($feeStructure) && ! empty($student['class_id'])) {
                $feeStructure = $this->db->query(
                    "SELECT fs.fee_structid  AS fee_system_id,
                            fs.fee_structamt AS standard_fee,
                            0                AS discount_amt,
                            fs.fee_structamt AS actual_fee,
                            NULL             AS disc_type_id,
                            ft.ftype_name,
                            NULL             AS disc_type_name
                     FROM fee_structure fs
                     LEFT JOIN fee_type ft ON ft.fee_type_id = fs.fee_type_id
                     WHERE fs.class_id  = ?
                       AND fs.tenant_id = ?
                       AND fs.fee_structstatus = 1
                     ORDER BY ft.ftype_name ASC",
                    [(int) $student['class_id'], $tenantId]
                )->getResultArray();
            }
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData fee_structure error: ' . $e->getMessage());
        }

        // ── 3. Login history ───────────────────────────────────────────────────
        $loginHistory = [];
        try {
            $loginHistory = $this->studentDataModel->getStudentLoginHistory($studentId);
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData login history error: ' . $e->getMessage());
        }

        // ── 4. Siblings ────────────────────────────────────────────────────────
        $siblings = [];
        try {
            if (! empty($student['family_id'])) {
                $siblings = $this->studentDataModel->getSiblingsByFamilyId(
                    (int) $student['family_id'],
                    $studentId
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData siblings error: ' . $e->getMessage());
        }

        // ── 5. Attendance — all records + summary stats ───────────────────────
        $attendance = [];
        $attendanceSummary = [
            'total' => 0, 'present' => 0, 'absent' => 0,
            'late'  => 0, 'leave'   => 0, 'holiday' => 0, 'half_day' => 0,
            'percentage' => 0, 'month_total' => 0, 'month_present' => 0, 'month_percentage' => 0,
        ];
        try {
            // Full attendance with marked_by user name
            $attendance = $this->db->query(
                "SELECT sa.att_id, sa.att_date, sa.att_status AS status,
                        sa.remarks, sa.created_at,
                        u.full_name AS marked_by,
                        DAYNAME(sa.att_date) AS day_name
                 FROM student_attendance sa
                 LEFT JOIN users u ON u.user_id = sa.marked_by
                 WHERE sa.student_id = ?
                   AND sa.tenant_id  = ?
                   AND sa.is_deleted = 0
                 ORDER BY sa.att_date DESC",
                [$studentId, $this->studentDataModel->getTenantId()]
            )->getResultArray();

            // Compute summary
            $curMonth = date('Y-m');
            foreach ($attendance as $a) {
                $attendanceSummary['total']++;
                $s = $a['status'];
                if ($s === 'Present')  { $attendanceSummary['present']++;  }
                elseif ($s === 'Absent')   { $attendanceSummary['absent']++;   }
                elseif ($s === 'Late')     { $attendanceSummary['late']++;     }
                elseif ($s === 'Leave')    { $attendanceSummary['leave']++;    }
                elseif ($s === 'Holiday')  { $attendanceSummary['holiday']++;  }
                elseif ($s === 'Half Day') { $attendanceSummary['half_day']++; }
                // Current month stats
                if (str_starts_with($a['att_date'], $curMonth)) {
                    $attendanceSummary['month_total']++;
                    if ($s === 'Present' || $s === 'Late' || $s === 'Half Day') {
                        $attendanceSummary['month_present']++;
                    }
                }
            }
            $workingDays = $attendanceSummary['total'] - $attendanceSummary['holiday'];
            $attendanceSummary['working_days']    = $workingDays;
            $attendanceSummary['percentage']      = $workingDays > 0
                ? round(($attendanceSummary['present'] / $workingDays) * 100, 1) : 0;
            $attendanceSummary['month_percentage'] = $attendanceSummary['month_total'] > 0
                ? round(($attendanceSummary['month_present'] / $attendanceSummary['month_total']) * 100, 1) : 0;
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData attendance error: ' . $e->getMessage());
        }

        // ── 6. Exam results ────────────────────────────────────────────────────
        // exam_results = aggregate per student per exam (no subject_name column)
        // student_marks = per-subject marks; exam_schedules = exam definitions
        $exams = [];
        try {
            $exams = $this->db->query(
                "SELECT sm.obtained_marks, sm.total_marks, sm.grade, sm.is_absent,
                        sd.subj_name AS subject_name,
                        es.exam_name, es.start_date AS exam_date,
                        er.percentage, er.status AS result_status
                 FROM student_marks sm
                 LEFT JOIN subjects_data     sd ON sd.subject_id = sm.subject_id
                 LEFT JOIN exam_schedules    es ON es.exam_id    = sm.exam_id
                 LEFT JOIN exam_results      er ON er.exam_id    = sm.exam_id
                                               AND er.student_id = sm.student_id
                 WHERE sm.student_id = ?
                   AND sm.is_deleted = 0
                 ORDER BY es.start_date DESC
                 LIMIT 30",
                [$studentId]
            )->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData exams error: ' . $e->getMessage());
        }

        // ── 7. Homework ────────────────────────────────────────────────────────
        $homework = [];
        try {
            $classId   = (int) ($student['class_id']   ?? 0);
            $sectionId = (int) ($student['section_id'] ?? 0);
            if ($classId) {
                $hwModel  = new \App\Models\HomeworkModel();
                $homework = $hwModel->getForStudent($studentId, $classId, $sectionId, 20);
                if (! is_array($homework)) $homework = [];
            }
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData homework error: ' . $e->getMessage());
            $homework = [];
        }

        // ── 8. Transport ───────────────────────────────────────────────────────
        $transport = [];
        try {
            $transport = $this->db->query(
                "SELECT st.*,
                        r.route_name,
                        ts.stop_name,
                        v.vehicle_name, v.vehicle_num,
                        d.full_name AS driver_name, d.phone AS driver_phone
                 FROM student_transport st
                 LEFT JOIN transport_routes   r  ON r.route_id   = st.route_id
                 LEFT JOIN transport_stops    ts ON ts.stop_id   = st.stop_id
                 LEFT JOIN transport_vehicles v  ON v.vehicle_id = st.vehicle_id
                 LEFT JOIN hr_staff           d  ON d.staff_id   = v.driver_id
                 WHERE st.student_id = ?
                 LIMIT 1",
                [$studentId]
            )->getRowArray();
            if (! $transport) $transport = [];
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData transport error: ' . $e->getMessage());
            $transport = [];
        }

        // ── 9. Documents ───────────────────────────────────────────────────────
        $documents = [];
        try {
            $dModel    = new \App\Models\StudentDocumentModel();
            $documents = $dModel->getDocumentsByStudent($studentId);
            if (! is_array($documents)) $documents = [];
        } catch (\Throwable $e) {
            log_message('error', 'GetStudentPopupData documents error: ' . $e->getMessage());
            $documents = [];
        }

        return $this->response->setJSON([
            'status'             => true,
            'student'            => $student,
            'fee_history'        => $feeHistory,
            'fee_structure'      => $feeStructure,
            'login_history'      => $loginHistory,
            'siblings'           => $siblings,
            'attendance'         => $attendance,
            'attendance_summary' => $attendanceSummary,
            'exams'              => $exams,
            'homework'           => $homework,
            'transport'          => $transport,
            'documents'          => $documents,
        ]);
    }

    // ── Classes list for search filter ─────────────────────────────────────────

    public function GetClassesList()
    {
        $this->response->setContentType('application/json');

        $classes = $this->classModel->where('class_status', 1)
            ->orderBy('class_name', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'status' => true,
            'data'   => $classes,
        ]);
    }
}