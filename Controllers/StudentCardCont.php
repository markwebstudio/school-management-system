<?php

namespace App\Controllers;

use App\Models\studentModel;
use App\Models\classesModel;
use App\Models\cityNamesModel;
use App\Models\schoolRegModel;

class StudentCardCont extends BaseController
{
    protected studentModel   $studentModel;
    protected classesModel   $classModel;
    protected cityNamesModel $cityModel;
    protected schoolRegModel $schoolModel;

    public function __construct()
    {
        $this->studentModel = new studentModel();
        $this->classModel   = new classesModel();
        $this->cityModel    = new cityNamesModel();
        $this->schoolModel  = new schoolRegModel();
    }

    public function ManageCards()
    {
        return view('student_mngmt/manage_student_cards', [
            'title'         => 'Student ID Cards',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'schoolData'    => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    public function GetStudents()
    {
        if (! $this->request->isAJAX()) return $this->response->setJSON(['data' => []]);

        $classId   = (int) $this->request->getGet('class_id');
        $sectionId = (int) $this->request->getGet('section_id');
        $query     = $this->studentModel->where('st_status', 1);
        if ($classId)   $query = $query->where('class_id',   $classId);
        if ($sectionId) $query = $query->where('section_id', $sectionId);
        $rows = $query->orderBy('student_name', 'ASC')->findAll();
        $data = [];
        foreach ($rows as $row) {
            $data[] = [
                'student_id'   => $row['student_id'],
                'reg_num'      => $row['reg_num'],
                'student_name' => $row['student_name'],
                'father_name'  => $row['father_name'],
                'class_name'   => $this->classModel->getClassAndSectionOnbaseIds(
                                      (int)$row['class_id'], (int)$row['section_id']) ?? '—',
                'student_pic'  => $row['student_pic'] ?? null,
                'barcode_val'  => 'STU-' . str_pad($row['student_id'], 6, '0', STR_PAD_LEFT),
            ];
        }
        return $this->response->setJSON(['data' => $data]);
    }

    public function SingleCard(int $studentId)
    {
        $student = $this->studentModel->getStudentData($studentId);
        if (!$student) return redirect()->to(base_url('mws-student-cards'));
        return view('student_mngmt/student_id_card', $this->buildCardData($student));
    }

    public function BatchCards()
    {
        $ids      = explode(',', $this->request->getGet('ids') ?? '');
        $ids      = array_filter(array_map('intval', $ids));
        $students = [];
        foreach ($ids as $id) {
            $s = $this->studentModel->getStudentData($id);
            if ($s && $s['st_status'] == 1) $students[] = $this->buildCardData($s);
        }
        if (empty($students)) return redirect()->to(base_url('mws-student-cards'));
        return view('student_mngmt/batch_id_cards', [
            'title'    => 'Print ID Cards (' . count($students) . ' students)',
            'students' => $students,
        ]);
    }

    private function buildCardData(array $student): array
    {
        $schoolData  = $this->schoolModel->getSchoolRegistrations();
        $city        = $this->cityModel->getCityName((int)($student['city_id'] ?? 0));
        $schoolCityId= (int)($schoolData['city_id'] ?? 0);
        $schoolCity  = $schoolCityId ? $this->cityModel->getCityName($schoolCityId) : [];
        $padId       = str_pad($student['student_id'], 6, '0', STR_PAD_LEFT);

        return [
            'student'           => $student,
            'className'         => $this->classModel->getClassAndSectionOnbaseIds(
                                       (int)$student['class_id'], (int)$student['section_id']) ?? '—',
            'city_name'         => $city['city_name'] ?? '—',
            // ── All school fields from school_regist table ──────────────────
            'schoolData'        => $schoolData,
            'schoolName'        => $schoolData['schl_name']         ?? 'School',
            'schoolAbbr'        => $schoolData['schl_abbr']         ?? '',
            'schoolLogo'        => $schoolData['schl_logo']         ?? null,
            'schoolAddr'        => $schoolData['schl_address']      ?? '',
            'schoolCity'        => $schoolCity['city_name']         ?? '',
            'schoolPhone'       => $schoolData['schl_cont_primary'] ?? '',  // Primary Contact
            'schoolPhone2'      => $schoolData['schl_cont_second']  ?? '',  // Secondary Contact
            'schoolWhatsapp'    => $schoolData['schl_whatsapp']     ?? '',
            'schoolEmail'       => $schoolData['schl_email']        ?? '',
            // ── Barcode ────────────────────────────────────────────────────
            'studentIdPadded'   => $padId,
            'barcodeValue'      => 'STU-' . $padId,
        ];
    }
}