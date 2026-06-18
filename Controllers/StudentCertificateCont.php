<?php

namespace App\Controllers;

use App\Models\classesModel;
use App\Models\studentModel;
use App\Models\schoolRegModel;
use App\Models\StudentCertificateModel;

/**
 * StudentCertificateCont
 *
 * Issues and prints school certificates:
 *   - Transfer Certificate (TC)
 *   - Character Certificate
 *   - Bonafide Certificate
 *   - Leaving Certificate
 *   - Attendance Certificate
 *
 * Routes:
 *   GET  mws-student-certificates              → Manage()
 *   GET  mws-student-certificates/get          → GetAll()
 *   POST mws-student-certificates/issue        → Issue()
 *   GET  mws-student-certificates/print/(:num) → PrintCert()
 *   POST mws-student-certificates/delete       → Delete()
 *
 * File path: app/Controllers/StudentCertificateCont.php
 */
class StudentCertificateCont extends BaseController
{
    protected studentModel          $studentModel;
    protected classesModel          $classModel;
    protected schoolRegModel        $schoolRegModel;
    protected StudentCertificateModel $certificateModel;

    protected const CERT_TYPES = [
        'Transfer Certificate',
        'Character Certificate',
        'Bonafide Certificate',
        'Leaving Certificate',
        'Merit Certificate',
        'Attendance Certificate',
        'Other',
    ];

    public function __construct()
    {
        $this->studentModel     = new studentModel();
        $this->classModel       = new classesModel();
        $this->schoolRegModel   = new schoolRegModel();
        $this->certificateModel = new StudentCertificateModel();
    }

    // ── Main management page ──────────────────────────────────────────────────

    public function Manage()
    {
        return view('student_mngmt/manage_student_certificates', [
            'title'     => 'Student Certificates',
            'certTypes' => self::CERT_TYPES,
            'classes'   => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    // ── Get all issued certificates (DataTable) ───────────────────────────────

    public function GetAll()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $rows = $this->certificateModel->getAllCertificates();

        $data   = [];
        $serial = 1;
        foreach ($rows as $row) {
            $data[] = [
                'Serial_Num'   => $serial++,
                'cert_id'      => $row['cert_id'],
                'cert_number'  => $row['cert_number'] ?? '—',
                'cert_type'    => $row['cert_type'],
                'student_name' => $row['student_name'],
                'reg_num'      => $row['reg_num'],
                'father_name'  => $row['father_name'],
                'class_name'   => $row['class_name'] ?? '—',
                'issue_date'   => $row['issue_date'],
                'issued_by'    => $row['issued_by_name'] ?? '—',
                'printed_at'   => $row['printed_at'] ? date('d M Y H:i', strtotime($row['printed_at'])) : 'Not printed',
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Issue a certificate ───────────────────────────────────────────────────

    public function Issue()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentId = (int) $this->request->getPost('student_id');
        $certType  = $this->request->getPost('cert_type')  ?? 'Character Certificate';
        $issueDate = $this->request->getPost('issue_date') ?? date('Y-m-d');
        $reason    = trim($this->request->getPost('reason')  ?? '');
        $remarks   = trim($this->request->getPost('remarks') ?? '');
        $userId    = (int) session()->get('user_id');

        if (! $studentId) return $this->jsonError('Student ID is required.');
        if (! in_array($certType, self::CERT_TYPES)) return $this->jsonError('Invalid certificate type.');

        $student = $this->studentModel->getStudentData($studentId);
        if (! $student) return $this->jsonError('Student not found.');

        $prefix    = match ($certType) {
            'Transfer Certificate'   => 'TC',
            'Character Certificate'  => 'CC',
            'Bonafide Certificate'   => 'BC',
            'Leaving Certificate'    => 'LC',
            'Attendance Certificate' => 'AC',
            'Merit Certificate'      => 'MC',
            default                  => 'OC',
        };
        $year       = date('Y');
        $lastCert   = $this->certificateModel->getLastCertificateNumber($certType);
        $lastNum    = 0;

        if ($lastCert) {
            preg_match('/(\d+)$/', $lastCert, $m);
            $lastNum = (int) ($m[1] ?? 0);
        }

        $certNumber = $prefix . '-' . $year . '-' . str_pad($lastNum + 1, 5, '0', STR_PAD_LEFT);

        $certId = $this->certificateModel->issueCertificate([
            'student_id' => $studentId,
            'cert_type'  => $certType,
            'cert_number'=> $certNumber,
            'issue_date' => $issueDate,
            'reason'     => $reason,
            'remarks'    => $remarks,
            'issued_by'  => $userId,
        ]);

        return $this->response->setJSON([
            'status'      => true,
            'message'     => $certType . ' issued successfully.',
            'cert_id'     => $certId,
            'cert_number' => $certNumber,
        ]);
    }

    // ── Print certificate ─────────────────────────────────────────────────────

    public function PrintCert(int $certId)
    {
        $cert = $this->certificateModel->getCertificateById($certId);

        if (! $cert) {
            return redirect()->to(base_url('mws-student-certificates'))
                ->with('error', 'Certificate not found.');
        }

        $school = $this->schoolRegModel->getSchoolRegistrations();
        $this->certificateModel->markPrinted($certId);

        $religions = [1 => 'Islam', 2 => 'Christianity', 3 => 'Hinduism', 4 => 'Other'];

        return view('student_mngmt/print_certificate', [
            'title'     => $cert['cert_type'] . ' — ' . $cert['cert_number'],
            'cert'      => $cert,
            'school'    => $school,
            'religions' => $religions,
        ]);
    }

    // ── Delete certificate ────────────────────────────────────────────────────

    public function Delete()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $certId = (int) $this->request->getPost('cert_id');
        $this->certificateModel->deleteCertificate($certId);

        return $this->response->setJSON(['status' => true, 'message' => 'Certificate record deleted.']);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}