<?php
namespace App\Controllers;

use App\Services\ProvisioningService;
use App\Services\AuditLogger;
use Config\Database;

/**
 * ProvisioningCont — New Client / School Provisioning
 *
 * File: app/Controllers/ProvisioningCont.php
 *
 * Routes to add in Routes.php:
 *   $routes->group('mws-provisioning', function($routes) {
 *       $routes->get('/',              'ProvisioningCont::Manage');
 *       $routes->get('check-code',     'ProvisioningCont::CheckCode');
 *       $routes->post('create',        'ProvisioningCont::Create');
 *       $routes->get('history',        'ProvisioningCont::GetHistory');
 *       $routes->get('plans',          'ProvisioningCont::GetPlans');
 *   });
 */
class ProvisioningCont extends BaseController
{
    public function __construct()
    {
        if (!session()->get('is_developer')) {
            redirect()->to(base_url('mws-dashboard'))->send(); exit;
        }
    }

    public function Manage()
    {
        $db    = Database::connect();
        $plans = $db->query("SELECT * FROM subscription_plans WHERE is_active=1 ORDER BY sort_order")->getResultArray();
        return view('developer/client_provisioning', [
            'title' => 'Client Provisioning',
            'plans' => $plans,
        ]);
    }

    public function CheckCode()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid.');
        $code    = strtolower(trim($this->request->getGet('code') ?? ''));
        $exists  = Database::connect()->table('tenants')->where('tenant_code', $code)->countAllResults();
        return $this->response->setJSON(['status' => true, 'available' => !$exists]);
    }

    public function GetPlans()
    {
        $plans = Database::connect()->query("SELECT plan_id, plan_name, monthly_price, annual_price, color FROM subscription_plans WHERE is_active=1 ORDER BY sort_order")->getResultArray();
        return $this->response->setJSON(['status' => true, 'plans' => $plans]);
    }

    public function Create()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid.');

        // Validate required fields
        $required = ['school_name', 'tenant_code', 'owner_email', 'admin_password'];
        foreach ($required as $field) {
            if (empty(trim($this->request->getPost($field) ?? ''))) {
                return $this->jsonError("Field '{$field}' is required.");
            }
        }

        $data = [
            'school_name'    => trim($this->request->getPost('school_name')),
            'tenant_code'    => trim($this->request->getPost('tenant_code')),
            'owner_name'     => trim($this->request->getPost('owner_name')     ?? ''),
            'owner_email'    => trim($this->request->getPost('owner_email')),
            'owner_phone'    => trim($this->request->getPost('owner_phone')    ?? ''),
            'admin_password' => $this->request->getPost('admin_password'),
            'school_type'    => $this->request->getPost('school_type')         ?? 'Single Campus',
            'city'           => trim($this->request->getPost('city')           ?? ''),
            'country'        => trim($this->request->getPost('country')        ?? 'Pakistan'),
            'currency'       => $this->request->getPost('currency')            ?? 'PKR',
            'timezone'       => $this->request->getPost('timezone')            ?? 'Asia/Karachi',
            'plan_id'        => (int)($this->request->getPost('plan_id')       ?? 0) ?: null,
            'license_type'   => $this->request->getPost('license_type')        ?? 'Basic',
            'expiry_date'    => $this->request->getPost('expiry_date')         ?? date('Y-m-d', strtotime('+1 year')),
            'max_students'   => (int)($this->request->getPost('max_students')  ?? 500),
            'max_staff'      => (int)($this->request->getPost('max_staff')     ?? 50),
            'max_users'      => (int)($this->request->getPost('max_users')     ?? 10),
            'generate_demo'  => (bool)$this->request->getPost('generate_demo'),
        ];

        // Email validation
        if (!filter_var($data['owner_email'], FILTER_VALIDATE_EMAIL)) {
            return $this->jsonError('Invalid email address.');
        }

        $service = new ProvisioningService();
        $result  = $service->provision($data);

        if (!$result['success']) {
            return $this->response->setJSON(['status' => false, 'message' => $result['message'], 'steps' => $result['steps']]);
        }

        return $this->response->setJSON([
            'status'      => true,
            'message'     => $result['message'],
            'tenant_id'   => $result['tenant_id'],
            'license_key' => $result['license_key'],
            'steps'       => $result['steps'],
            'redirect'    => base_url('mws-saas-tenants/view/' . $result['tenant_id']),
        ]);
    }

    public function GetHistory()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid.');
        $logs = Database::connect()->table('provisioning_logs')
            ->orderBy('started_at','DESC')->limit(20)->get()->getResultArray();
        return $this->response->setJSON(['status' => true, 'logs' => $logs]);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}