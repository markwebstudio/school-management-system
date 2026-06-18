<?php

namespace App\Controllers;

use App\Models\AdmissionModel;
use App\Models\classesModel;
use App\Models\schoolRegModel;
use App\Models\studentModel;
use App\Services\AuditLogger;
use App\Services\SmsService;
use App\Services\WhatsAppNotificationService;

/**
 * AdmissionsCont — Online Admissions (admin side + public form)
 *
 * Admin routes (add to Routes.php under mws-admissions):
 *   GET  mws-admissions                         → Manage()
 *   GET  mws-admissions/get                     → GetApplications()
 *   GET  mws-admissions/view/(:num)             → ViewApplication($id)
 *   POST mws-admissions/update-status           → UpdateStatus()
 *   POST mws-admissions/convert/(:num)          → ConvertToStudent($id)
 *   GET  mws-admissions/settings                → ManageSettings()
 *   POST mws-admissions/save-settings           → SaveSettings()
 *   GET  mws-admissions/stats                   → GetStats()
 *
 * Public routes (no auth — gate behind portal_enabled setting):
 *   GET  apply/(:any)                           → PublicForm($tenantSlug)
 *   POST apply/(:any)                           → SubmitForm($tenantSlug)
 *   GET  apply/(:any)/success/(:any)            → SubmitSuccess($tenantSlug,$appNumber)
 *
 * File: app/Controllers/AdmissionsCont.php
 */
class AdmissionsCont extends BaseController
{
    protected AdmissionModel $admModel;
    protected classesModel   $classModel;
    protected schoolRegModel $schoolModel;
    protected studentModel   $studentModel;

    public function __construct()
    {
        $this->admModel    = new AdmissionModel();
        $this->classModel  = new classesModel();
        $this->schoolModel = new schoolRegModel();
        $this->studentModel= new studentModel();
        helper(['url','general','form']);
    }

    // ── ADMIN: Main Management Page ───────────────────────────────────────────

    public function Manage()
    {
        if (!\App\Services\FeatureFlagService::isEnabled('admissions')) {
            return redirect()->to(base_url('mws-dashboard'))->with('error','Admissions module not enabled.');
        }
        return view('admissions/manage_admissions', [
            'title'   => 'Online Admissions',
            'stats'   => $this->admModel->getDashboardStats(),
            'classes' => $this->classModel->getActiveClasses(),
        ]);
    }

    public function GetApplications()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $status  = $this->request->getGet('status')   ?? '';
        $classId = (int)($this->request->getGet('class_id') ?? 0);
        $search  = trim($this->request->getGet('search') ?? '');
        return $this->response->setJSON(['status'=>true,'data'=>$this->admModel->getAll($status,$classId,$search)]);
    }

    public function ViewApplication(int $id)
    {
        $app = $this->admModel->getById($id);
        if (!$app) return redirect()->to(base_url('mws-admissions'))->with('error','Application not found.');
        return view('admissions/view_application', [
            'title'   => 'Application — ' . $app['app_number'],
            'app'     => $app,
            'classes' => $this->classModel->getActiveClasses(),
            'school'  => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    public function UpdateStatus()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id      = (int)($this->request->getPost('application_id') ?? 0);
        $status  = $this->request->getPost('status') ?? '';
        $remarks = trim($this->request->getPost('admin_remarks') ?? '');
        $validStatuses = ['reviewing','shortlisted','admitted','rejected'];

        if (!$id || !in_array($status, $validStatuses))
            return $this->jsonError('Invalid application ID or status.');

        $this->admModel->updateStatus($id, $status, $remarks, (int)session()->get('user_id'));

        // SMS notification to applicant
        $app = $this->admModel->find($id);
        if ($app && ($app['father_phone'] ?? '')) {
            SmsService::sendFromTemplate(
                "admission_{$status}",
                [
                    '{student_name}' => $app['student_name'],
                    '{father_name}'  => $app['father_name'] ?? 'Parent',
                    '{app_number}'   => $app['app_number'],
                    '{test_date}'    => $app['test_date'] ?? '—',
                ],
                $app['father_phone'],
                'application',
                $id
            );
        }

        AuditLogger::log('Admissions', "application_{$status}", $id, null, "Status → {$status}");
        return $this->response->setJSON(['status'=>true,'message'=>"Application {$status} successfully."]);
    }

    public function ConvertToStudent(int $appId)
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $app = $this->admModel->getById($appId);
        if (!$app) return $this->jsonError('Application not found.');
        if ($app['status'] === 'admitted') return $this->jsonError('Already converted to student.');

        $classId   = (int)($this->request->getPost('class_id')   ?? $app['applying_class'] ?? 0);
        $sectionId = (int)($this->request->getPost('section_id') ?? 0);
        $sessionId = (int)($this->request->getPost('session_id') ?? 0);

        if (!$classId) return $this->jsonError('Class is required to create student record.');

        // Build student data from application
        $studentData = [
            'student_name'  => $app['student_name'],
            'date_birth'    => $app['date_birth'],
            'gender_id'     => $app['gender'] === 'Male' ? 1 : ($app['gender'] === 'Female' ? 2 : 3),
            'admisn_date'   => date('Y-m-d'),
            'class_id'      => $classId,
            'section_id'    => $sectionId ?: null,
            'father_name'   => $app['father_name'],
            'fath_cnic'     => $app['father_cnic'],
            'fath_num'      => $app['father_phone'],
            'mother_name'   => $app['mother_name'],
            'whatsapp_num'  => $app['whatsapp_num'] ?: $app['father_phone'],
            'family_add'    => $app['address'],
            'prev_school'   => $app['prev_school'],
            'st_status'     => 1,
            'session_id'    => $sessionId ?: null,
        ];

        $studentId = (int) $this->studentModel->insert($studentData);
        if (!$studentId) return $this->jsonError('Failed to create student record. Please try again.');

        $this->admModel->convertToStudent($appId, $studentId, (int)session()->get('user_id'));

        // SMS confirmation
        if ($app['father_phone'] ?? '') {
            SmsService::sendFromTemplate('admission_admitted', [
                '{student_name}'=> $app['student_name'],
                '{father_name}' => $app['father_name'] ?? 'Parent',
                '{app_number}'  => $app['app_number'],
            ], $app['father_phone'], 'application', $appId);
        }

        AuditLogger::log('Admissions','application_converted',$appId,"→ Student#{$studentId}");
        return $this->response->setJSON([
            'status'     => true,
            'message'    => 'Student record created successfully.',
            'student_id' => $studentId,
        ]);
    }

    public function GetStats()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON(['status'=>true,'data'=>$this->admModel->getDashboardStats()]);
    }

    public function ManageSettings()
    {
        return view('admissions/admissions_settings', [
            'title'  => 'Admissions Settings',
            'school' => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    public function SaveSettings()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $db = \Config\Database::connect();
        $settings = [
            'admissions_portal_enabled' => $this->request->getPost('portal_enabled') ? '1' : '0',
            'admissions_email_notify'   => $this->request->getPost('email_notify')   ? '1' : '0',
            'admissions_sms_confirm'    => $this->request->getPost('sms_confirm')    ? '1' : '0',
        ];
        foreach ($settings as $key => $val) {
    $db->query(
        "INSERT INTO system_settings (ss_key, ss_value)$enabled = \Config\Database::connect()->query(
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE ss_value = VALUES(ss_value)",
        [$key, $val]
    );
}
        return $this->response->setJSON(['status'=>true,'message'=>'Settings saved.']);
    }

    // ── PUBLIC: Online Application Form ──────────────────────────────────────
    // Accessible without login — gated by admissions_portal_enabled setting

    public function PublicForm(string $tenantSlug = '')
    {
        // Multi-tenant: resolve tenant by slug from URL
        $tenantId = $this->resolveTenant($tenantSlug);
        if (!$tenantId) return $this->response->setStatusCode(404)->setBody('Application portal not found.');

        $enabled = \Config\Database::connect()->query(
    "SELECT ss_value FROM system_settings WHERE ss_key = 'admissions_portal_enabled' AND tenant_id = ? LIMIT 1",
    [$tenantId]
)->getRowArray()['ss_value'] ?? '0';

        if ($enabled !== '1') {
            return view('admissions/portal_closed', ['school' => $this->schoolModel->getSchoolRegistrations()]);
        }

        $classes = \Config\Database::connect()->query(
            "SELECT class_id, class_name FROM classes_data WHERE tenant_id=? AND class_status=1 ORDER BY class_name",
            [$tenantId]
        )->getResultArray();

        return view('admissions/public_form', [
            'title'    => 'Online Admission Application',
            'school'   => $this->schoolModel->getSchoolRegistrations(),
            'classes'  => $classes,
            'tenantId' => $tenantId,
            'slug'     => $tenantSlug,
        ]);
    }

    public function SubmitForm(string $tenantSlug = '')
    {
        $tenantId = $this->resolveTenant($tenantSlug);
        if (!$tenantId) return $this->response->setStatusCode(404)->setBody('Not found.');

        // Set session tenant context for model scoping
        session()->set('tenant_id', $tenantId);

        // Basic validation
        $studentName = trim($this->request->getPost('student_name') ?? '');
        $fatherPhone = trim($this->request->getPost('father_phone') ?? '');
        if (!$studentName) return redirect()->back()->withInput()->with('error','Student name is required.');
        if (!$fatherPhone) return redirect()->back()->withInput()->with('error','Father phone is required.');

        $appId = $this->admModel->submit([
            'academic_year' => date('Y'),
            'student_name'  => $studentName,
            'date_birth'    => $this->request->getPost('date_birth')     ?: null,
            'gender'        => $this->request->getPost('gender')          ?? 'Male',
            'applying_class'=> (int)($this->request->getPost('class_id') ?? 0) ?: null,
            'father_name'   => trim($this->request->getPost('father_name')   ?? ''),
            'father_cnic'   => trim($this->request->getPost('father_cnic')   ?? ''),
            'father_phone'  => $fatherPhone,
            'mother_name'   => trim($this->request->getPost('mother_name')   ?? ''),
            'whatsapp_num'  => trim($this->request->getPost('whatsapp_num')  ?? ''),
            'email'         => trim($this->request->getPost('email')         ?? ''),
            'address'       => trim($this->request->getPost('address')       ?? ''),
            'prev_school'   => trim($this->request->getPost('prev_school')   ?? ''),
            'prev_grade'    => trim($this->request->getPost('prev_grade')    ?? ''),
            'notes'         => trim($this->request->getPost('notes')         ?? ''),
        ]);

        $app = $this->admModel->find($appId);

        // Handle document uploads
        foreach (['birth_cert','transcript','photo'] as $docType) {
            $file = $this->request->getFile($docType);
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $name = $file->getRandomName();
                $file->move(WRITEPATH . 'uploads/admissions/', $name);
                $this->admModel->addDocument($appId, $docType, $name, $file->getClientName());
            }
        }

        // SMS confirmation to applicant
        $smsEnabled = \Config\Database::connect()->query(
            "SELECT setting_value FROM system_settings WHERE setting_key='admissions_sms_confirm' AND tenant_id=? LIMIT 1",
            [$tenantId]
        )->getRowArray()['setting_value'] ?? '0';

        if ($smsEnabled === '1') {
            SmsService::sendFromTemplate('admission_confirm', [
                '{student_name}' => $studentName,
                '{father_name}'  => $this->request->getPost('father_name') ?? 'Parent',
                '{app_number}'   => $app['app_number'],
            ], $fatherPhone, 'application', $appId);
        }

        return redirect()->to(base_url("apply/{$tenantSlug}/success/{$app['app_number']}"));
    }

    public function SubmitSuccess(string $tenantSlug = '', string $appNumber = '')
    {
        return view('admissions/submit_success', [
            'title'      => 'Application Submitted',
            'app_number' => $appNumber,
            'school'     => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    private function resolveTenant(string $slug): int
    {
        if (!$slug) return (int)(session()->get('tenant_id') ?? 1);
        $row = \Config\Database::connect()->query(
            "SELECT tenant_id FROM tenants WHERE tenant_code=? OR tenant_slug=? LIMIT 1",
            [$slug, $slug]
        )->getRowArray();
        return (int)($row['tenant_id'] ?? 0);
    }

    private function jsonError(string $msg, int $code = 400)
    {
        return $this->response->setStatusCode($code)->setJSON(['status'=>false,'message'=>$msg]);
    }
}