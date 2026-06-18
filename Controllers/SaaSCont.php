<?php

namespace App\Controllers;

use Config\Database;
use App\Models\TenantModel;

/**
 * SaaSCont — SaaS & Multi-Tenant Management (Developer Only)
 *
 * All methods require is_developer = true in session.
 *
 * Routes:
 *   GET  mws-saas-dashboard              → Dashboard()
 *   GET  mws-saas-dashboard/stats        → Stats()              AJAX
 *
 *   GET  mws-saas-tenants                → ManageTenants()
 *   GET  mws-saas-tenants/get            → GetTenants()         AJAX
 *   POST mws-saas-tenants/save           → SaveTenant()         AJAX
 *   POST mws-saas-tenants/toggle-status  → ToggleTenantStatus() AJAX
 *   GET  mws-saas-tenants/view/(:num)    → ViewTenant()
 *   POST mws-saas-tenants/login-as/(:num)→ LoginAsTenant()      AJAX
 *
 *   GET  mws-saas-subscriptions          → ManageSubscriptions()
 *   GET  mws-saas-subscriptions/get      → GetSubscriptions()   AJAX
 *   POST mws-saas-subscriptions/save     → SaveSubscription()   AJAX
 *   POST mws-saas-subscriptions/cancel   → CancelSubscription() AJAX
 *   GET  mws-saas-subscriptions/expiring → GetExpiring()        AJAX
 *
 *   GET  mws-saas-plans                  → ManagePlans()
 *   GET  mws-saas-plans/get              → GetPlans()           AJAX
 *   POST mws-saas-plans/save             → SavePlan()           AJAX
 *   POST mws-saas-plans/delete           → DeletePlan()         AJAX
 *
 *   GET  mws-saas-licenses               → ManageLicenses()
 *   GET  mws-saas-licenses/get           → GetLicenses()        AJAX
 *   POST mws-saas-licenses/save          → SaveLicense()        AJAX
 *   POST mws-saas-licenses/generate      → GenerateLicense()    AJAX
 *   POST mws-saas-licenses/revoke        → RevokeLicense()      AJAX
 *
 * File: app/Controllers/SaaSCont.php
 */
class SaaSCont extends BaseController
{
    public function __construct()
    {
        // Developer-only gate
        if (! session()->get('is_developer')) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Not found.');
        }
    }

    // =========================================================================
    //  DASHBOARD
    // =========================================================================

    public function Dashboard()
    {
        return view('saas/dashboard', ['title' => 'SaaS Dashboard']);
    }

    public function Stats()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $db = Database::connect();

        $totals = $db->query("
            SELECT
                (SELECT COUNT(*) FROM tenants)           AS total_tenants,
                (SELECT COUNT(*) FROM tenants WHERE is_active=1) AS active_tenants,
                (SELECT COUNT(*) FROM tenant_subscriptions WHERE status='Active' AND end_date>=CURDATE()) AS active_subs,
                (SELECT COUNT(*) FROM tenant_subscriptions WHERE status='Active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)) AS expiring_subs,
                (SELECT COALESCE(SUM(amount_paid),0) FROM tenant_subscriptions WHERE status='Active' AND YEAR(created_at)=YEAR(CURDATE())) AS annual_revenue,
                (SELECT COALESCE(SUM(amount_paid),0) FROM tenant_subscriptions WHERE status='Active' AND DATE_FORMAT(created_at,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')) AS monthly_revenue
        ")->getRowArray();

        // Monthly revenue trend (last 12 months)
        $revTrend = $db->query("
            SELECT DATE_FORMAT(created_at,'%b %Y') AS month_label,
                   DATE_FORMAT(created_at,'%Y-%m') AS month_key,
                   COALESCE(SUM(amount_paid),0) AS revenue,
                   COUNT(*) AS subscriptions
            FROM tenant_subscriptions
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY month_key, month_label
            ORDER BY month_key ASC
        ")->getResultArray();

        // Plan distribution
        $planDist = $db->query("
            SELECT sp.plan_name, sp.color, COUNT(ts.sub_id) AS count
            FROM subscription_plans sp
            LEFT JOIN tenant_subscriptions ts ON ts.plan_id=sp.plan_id AND ts.status='Active'
            GROUP BY sp.plan_id, sp.plan_name, sp.color
            ORDER BY count DESC
        ")->getResultArray();

        // Recent tenants
        $recent = $db->query("
            SELECT t.*, sp.plan_name,
                   ts.end_date AS sub_end, ts.status AS sub_status
            FROM tenants t
            LEFT JOIN tenant_subscriptions ts ON ts.tenant_id=t.tenant_id AND ts.status='Active'
            LEFT JOIN subscription_plans sp ON sp.plan_id=ts.plan_id
            ORDER BY t.created_at DESC LIMIT 5
        ")->getResultArray();

        // Expiring licenses (next 30 days)
        $expiring = $db->query("
            SELECT tl.*, t.tenant_name, t.school_name,
                   DATEDIFF(tl.expiry_date, CURDATE()) AS days_left
            FROM tenant_licenses tl
            JOIN tenants t ON t.tenant_id=tl.tenant_id
            WHERE tl.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)
              AND tl.is_active=1
            ORDER BY tl.expiry_date ASC
        ")->getResultArray();

        return $this->response->setJSON([
            'status'    => true,
            'totals'    => $totals,
            'rev_trend' => $revTrend,
            'plan_dist' => $planDist,
            'recent'    => $recent,
            'expiring'  => $expiring,
        ]);
    }

    // =========================================================================
    //  TENANTS
    // =========================================================================

    public function ManageTenants()
    {
        $db = Database::connect();
        $plans = $db->query("SELECT plan_id, plan_name FROM subscription_plans WHERE is_active=1 ORDER BY sort_order")->getResultArray();
        return view('saas/manage_tenants', ['title' => 'Manage Tenants', 'plans' => $plans]);
    }

    public function GetTenants()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $search = $this->request->getGet('q') ?? '';
        $status = $this->request->getGet('status') ?? '';
        $db     = Database::connect();

        $builder = $db->table('tenants t')
            ->select("t.*,
                      sp.plan_name, sp.color AS plan_color,
                      ts.end_date AS sub_end, ts.status AS sub_status,
                      DATEDIFF(ts.end_date, CURDATE()) AS sub_days_left,
                      (SELECT COUNT(*) FROM users u WHERE u.tenant_id=t.tenant_id) AS user_count,
                      (SELECT COUNT(*) FROM student_data sd WHERE sd.tenant_id=t.tenant_id AND sd.st_status=1) AS student_count,
                      (SELECT COUNT(*) FROM hr_staff hs WHERE hs.tenant_id=t.tenant_id AND hs.status='Active') AS staff_count")
            ->join('tenant_subscriptions ts', "ts.tenant_id=t.tenant_id AND ts.status='Active' AND ts.end_date>=CURDATE()", 'left')
            ->join('subscription_plans sp', 'sp.plan_id=ts.plan_id', 'left')
            ->orderBy('t.created_at', 'DESC');

        if ($search) {
            $builder->groupStart()
                ->like('t.tenant_name', $search)
                ->orLike('t.school_name', $search)
                ->orLike('t.owner_email', $search)
                ->orLike('t.tenant_code', $search)
                ->groupEnd();
        }
        if ($status !== '') $builder->where('t.is_active', (int)$status);

        $tenants = $builder->get()->getResultArray();

        return $this->response->setJSON([
            'status' => true,
            'data'   => $tenants,
            'count'  => count($tenants),
        ]);
    }

    public function SaveTenant()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id    = (int) ($this->request->getPost('tenant_id') ?? 0);
        $db    = Database::connect();
        $userId= (int) session()->get('user_id');

        $tenantName = trim($this->request->getPost('tenant_name') ?? '');
        $tenantCode = trim($this->request->getPost('tenant_code') ?? '');

        if (empty($tenantName)) return $this->jsonError('Tenant name is required.');
        if (empty($tenantCode)) return $this->jsonError('Tenant code is required.');

        // Check unique code
        $existing = $db->query(
            "SELECT tenant_id FROM tenants WHERE tenant_code=?" . ($id ? " AND tenant_id!=?" : ''),
            $id ? [$tenantCode, $id] : [$tenantCode]
        )->getRowArray();
        if ($existing) return $this->jsonError('Tenant code already exists. Choose a unique code.');

        $data = [
            'tenant_name'  => $tenantName,
            'tenant_code'  => strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $tenantCode)),
            'school_name'  => trim($this->request->getPost('school_name')  ?? '') ?: null,
            'owner_name'   => trim($this->request->getPost('owner_name')   ?? '') ?: null,
            'owner_email'  => trim($this->request->getPost('owner_email')  ?? '') ?: null,
            'owner_phone'  => trim($this->request->getPost('owner_phone')  ?? '') ?: null,
            'city'         => trim($this->request->getPost('city')         ?? '') ?: null,
            'country'      => trim($this->request->getPost('country')      ?? 'Pakistan'),
            'subdomain'    => strtolower(trim($this->request->getPost('subdomain') ?? '')) ?: null,
            'max_students' => (int) ($this->request->getPost('max_students') ?? 500),
            'max_staff'    => (int) ($this->request->getPost('max_staff')    ?? 50),
            'max_users'    => (int) ($this->request->getPost('max_users')    ?? 10),
            'is_trial'     => (int) ($this->request->getPost('is_trial')     ?? 0),
            'trial_ends_at'=> $this->request->getPost('trial_ends_at') ?: null,
            'is_active'    => (int) ($this->request->getPost('is_active') ?? 1),
            'notes'        => trim($this->request->getPost('notes') ?? '') ?: null,
            'created_by'   => $userId,
        ];

        if ($id) {
            $db->table('tenants')->where('tenant_id', $id)->update($data);
        } else {
            $db->table('tenants')->insert($data);
            $id = $db->insertID();

            // Log creation
            $this->logActivity($id, 'tenant_created', 'New tenant created: ' . $tenantName, $userId);
        }

        return $this->response->setJSON(['status' => true, 'message' => $id ? 'Tenant saved.' : 'Tenant created.', 'tenant_id' => $id]);
    }

    public function ToggleTenantStatus()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id    = (int) $this->request->getPost('tenant_id');
        $db    = Database::connect();
        $curr  = $db->query("SELECT is_active FROM tenants WHERE tenant_id=?", [$id])->getRow();
        if (!$curr) return $this->jsonError('Tenant not found.');
        $newVal = $curr->is_active ? 0 : 1;
        $db->table('tenants')->where('tenant_id', $id)->update(['is_active' => $newVal]);
        $this->logActivity($id, $newVal ? 'tenant_activated' : 'tenant_deactivated', null, (int)session()->get('user_id'));
        return $this->response->setJSON(['status' => true, 'active' => $newVal]);
    }

    public function ViewTenant(int $tenantId)
    {
        $db     = Database::connect();
        $tenant = $db->query("SELECT * FROM tenants WHERE tenant_id=?", [$tenantId])->getRowArray();
        if (!$tenant) return redirect()->to(base_url('mws-saas-tenants'));

        $subs     = $db->query("SELECT ts.*, sp.plan_name FROM tenant_subscriptions ts JOIN subscription_plans sp ON sp.plan_id=ts.plan_id WHERE ts.tenant_id=? ORDER BY ts.created_at DESC", [$tenantId])->getResultArray();
        $license  = TenantModel::getTenantLicense($tenantId);
        $limits   = TenantModel::checkLimits($tenantId);
        $activity = $db->query("SELECT * FROM tenant_activity_log WHERE tenant_id=? ORDER BY created_at DESC LIMIT 30", [$tenantId])->getResultArray();
        $plans    = $db->query("SELECT * FROM subscription_plans WHERE is_active=1 ORDER BY sort_order")->getResultArray();

        return view('saas/view_tenant', [
            'title'    => 'Tenant — ' . $tenant['tenant_name'],
            'tenant'   => $tenant,
            'subs'     => $subs,
            'license'  => $license,
            'limits'   => $limits,
            'activity' => $activity,
            'plans'    => $plans,
        ]);
    }

    public function LoginAsTenant(int $tenantId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $db     = Database::connect();
        $tenant = $db->query("SELECT * FROM tenants WHERE tenant_id=? AND is_active=1", [$tenantId])->getRowArray();
        if (!$tenant) return $this->jsonError('Tenant not found or inactive.');

        // Find the superadmin for this tenant
        $admin = $db->query(
            "SELECT * FROM users WHERE tenant_id=? AND role='superadmin' AND is_active=1 LIMIT 1",
            [$tenantId]
        )->getRowArray();

        if (!$admin) return $this->jsonError('No active superadmin found for this tenant.');

        // Store developer session for return
        session()->set('dev_impersonating', true);
        session()->set('dev_original_session', [
            'user_id'   => session()->get('user_id'),
            'tenant_id' => session()->get('tenant_id'),
            'role'      => session()->get('role'),
        ]);

        // Switch to tenant session
        session()->set([
            'user_id'       => $admin['user_id'],
            'username'      => $admin['username'],
            'full_name'     => $admin['full_name'],
            'email'         => $admin['email'],
            'role'          => $admin['role'],
            'is_developer'  => false,
            'campus_id'     => $admin['campus_id'],
            'tenant_id'     => $tenantId,
            'logged_in'     => true,
            'is_superadmin' => true,
        ]);

        $this->logActivity($tenantId, 'developer_login_as', 'Developer logged in as tenant', (int)session()->get('dev_original_session')['user_id']);

        return $this->response->setJSON(['status' => true, 'redirect' => base_url('mws-dashboard')]);
    }

    // =========================================================================
    //  SUBSCRIPTIONS
    // =========================================================================

    public function ManageSubscriptions()
    {
        $db    = Database::connect();
        $plans = $db->query("SELECT * FROM subscription_plans WHERE is_active=1 ORDER BY sort_order")->getResultArray();
        $tenants = $db->query("SELECT tenant_id, tenant_name, school_name FROM tenants WHERE is_active=1 ORDER BY tenant_name")->getResultArray();
        return view('saas/manage_subscriptions', ['title' => 'Subscriptions', 'plans' => $plans, 'tenants' => $tenants]);
    }

    public function GetSubscriptions()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $status   = $this->request->getGet('status') ?? '';
        $tenantId = (int) ($this->request->getGet('tenant_id') ?? 0);
        $db       = Database::connect();

        $builder = $db->table('tenant_subscriptions ts')
            ->select("ts.*, t.tenant_name, t.school_name, sp.plan_name, sp.color AS plan_color,
                      DATEDIFF(ts.end_date, CURDATE()) AS days_left")
            ->join('tenants t', 't.tenant_id=ts.tenant_id', 'left')
            ->join('subscription_plans sp', 'sp.plan_id=ts.plan_id', 'left')
            ->orderBy('ts.created_at', 'DESC');

        if ($status)   $builder->where('ts.status', $status);
        if ($tenantId) $builder->where('ts.tenant_id', $tenantId);

        $subs = $builder->get()->getResultArray();

        return $this->response->setJSON([
            'status' => true,
            'data'   => $subs,
            'count'  => count($subs),
            'active' => count(array_filter($subs, fn($s) => $s['status'] === 'Active')),
            'total_revenue' => array_sum(array_column($subs, 'amount_paid')),
        ]);
    }

    public function SaveSubscription()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id       = (int) ($this->request->getPost('sub_id') ?? 0);
        $tenantId = (int) $this->request->getPost('tenant_id');
        $planId   = (int) $this->request->getPost('plan_id');
        $db       = Database::connect();
        $userId   = (int) session()->get('user_id');

        if (!$tenantId) return $this->jsonError('Tenant is required.');
        if (!$planId)   return $this->jsonError('Plan is required.');

        $startDate = $this->request->getPost('start_date') ?: date('Y-m-d');
        $endDate   = $this->request->getPost('end_date');
        if (!$endDate) {
            $cycle   = $this->request->getPost('billing_cycle') ?? 'Monthly';
            $endDate = $cycle === 'Annual'
                ? date('Y-m-d', strtotime('+1 year', strtotime($startDate)))
                : date('Y-m-d', strtotime('+1 month', strtotime($startDate)));
        }

        // Get invoice number
        $lastInv = $db->query("SELECT invoice_num FROM tenant_subscriptions ORDER BY sub_id DESC LIMIT 1")->getRow();
        $lastNum = $lastInv ? (int) substr($lastInv->invoice_num ?? 'INV-0000', 4) : 0;
        $invoiceNum = 'INV-' . str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);

        $data = [
            'tenant_id'      => $tenantId,
            'plan_id'        => $planId,
            'billing_cycle'  => $this->request->getPost('billing_cycle') ?? 'Monthly',
            'amount_paid'    => (float) ($this->request->getPost('amount_paid') ?? 0),
            'currency'       => $this->request->getPost('currency') ?? 'PKR',
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'payment_method' => $this->request->getPost('payment_method') ?? 'Cash',
            'payment_ref'    => trim($this->request->getPost('payment_ref') ?? '') ?: null,
            'status'         => $this->request->getPost('status') ?? 'Active',
            'invoice_num'    => $invoiceNum,
            'notes'          => trim($this->request->getPost('notes') ?? '') ?: null,
            'created_by'     => $userId,
        ];

        if ($id) {
            $db->table('tenant_subscriptions')->where('sub_id', $id)->update($data);
        } else {
            // Expire old active subscription
            $db->table('tenant_subscriptions')
               ->where('tenant_id', $tenantId)->where('status', 'Active')
               ->update(['status' => 'Expired']);

            $db->table('tenant_subscriptions')->insert($data);
            $id = $db->insertID();

            // Update tenant plan_id
            $db->table('tenants')->where('tenant_id', $tenantId)->update(['plan_id' => $planId]);

            // Log
            $plan = $db->query("SELECT plan_name FROM subscription_plans WHERE plan_id=?", [$planId])->getRow();
            $this->logActivity($tenantId, 'subscription_created', 'Plan: ' . ($plan->plan_name ?? '') . ' | Invoice: ' . $invoiceNum, $userId);
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Subscription saved. Invoice: ' . $invoiceNum,
            'sub_id'  => $id,
            'invoice' => $invoiceNum,
        ]);
    }

    public function CancelSubscription()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id    = (int) $this->request->getPost('sub_id');
        $db    = Database::connect();
        $sub   = $db->query("SELECT * FROM tenant_subscriptions WHERE sub_id=?", [$id])->getRowArray();
        if (!$sub) return $this->jsonError('Subscription not found.');

        $db->table('tenant_subscriptions')->where('sub_id', $id)->update(['status' => 'Cancelled']);
        $this->logActivity($sub['tenant_id'], 'subscription_cancelled', 'Sub ID: ' . $id, (int)session()->get('user_id'));

        return $this->response->setJSON(['status' => true, 'message' => 'Subscription cancelled.']);
    }

    public function GetExpiring()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $days = (int) ($this->request->getGet('days') ?? 30);
        $db   = Database::connect();

        $expiring = $db->query("
            SELECT ts.*, t.tenant_name, t.school_name, t.owner_email, t.owner_phone,
                   sp.plan_name, DATEDIFF(ts.end_date, CURDATE()) AS days_left
            FROM tenant_subscriptions ts
            JOIN tenants t ON t.tenant_id=ts.tenant_id
            JOIN subscription_plans sp ON sp.plan_id=ts.plan_id
            WHERE ts.status='Active'
              AND ts.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            ORDER BY ts.end_date ASC
        ", [$days])->getResultArray();

        return $this->response->setJSON(['status' => true, 'data' => $expiring, 'count' => count($expiring)]);
    }

    // =========================================================================
    //  PLANS
    // =========================================================================

    public function ManagePlans()
    {
        return view('saas/manage_plans', ['title' => 'Plans & Pricing']);
    }

    public function GetPlans()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $plans = Database::connect()->query("SELECT *, (SELECT COUNT(*) FROM tenant_subscriptions ts WHERE ts.plan_id=sp.plan_id AND ts.status='Active') AS active_count FROM subscription_plans sp ORDER BY sort_order")->getResultArray();
        return $this->response->setJSON(['status' => true, 'data' => $plans]);
    }

    public function SavePlan()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id   = (int) ($this->request->getPost('plan_id') ?? 0);
        $db   = Database::connect();
        $name = trim($this->request->getPost('plan_name') ?? '');
        if (empty($name)) return $this->jsonError('Plan name is required.');

        // Features JSON
        $featuresRaw = $this->request->getPost('features_text') ?? '';
        $features    = array_filter(array_map('trim', explode("\n", $featuresRaw)));
        $featuresJson= !empty($features) ? json_encode(array_values($features)) : null;

        // Modules JSON
        $modulesRaw  = $this->request->getPost('modules_allowed') ?? [];
        $modulesJson = !empty($modulesRaw) ? json_encode((array)$modulesRaw) : null;

        $data = [
            'plan_name'       => $name,
            'plan_code'       => strtolower(str_replace(' ', '_', $name)),
            'monthly_price'   => (float) ($this->request->getPost('monthly_price') ?? 0),
            'annual_price'    => (float) ($this->request->getPost('annual_price')  ?? 0),
            'max_students'    => (int) ($this->request->getPost('max_students') ?? 500),
            'max_staff'       => (int) ($this->request->getPost('max_staff')    ?? 50),
            'max_users'       => (int) ($this->request->getPost('max_users')    ?? 10),
            'max_campuses'    => (int) ($this->request->getPost('max_campuses') ?? 1),
            'modules_allowed' => $modulesJson,
            'features'        => $featuresJson,
            'color'           => $this->request->getPost('color') ?? '#696cff',
            'is_popular'      => (int) ($this->request->getPost('is_popular') ?? 0),
            'is_active'       => (int) ($this->request->getPost('is_active')  ?? 1),
            'sort_order'      => (int) ($this->request->getPost('sort_order') ?? 1),
        ];

        $id ? $db->table('subscription_plans')->where('plan_id', $id)->update($data)
            : $db->table('subscription_plans')->insert($data);

        return $this->response->setJSON(['status' => true, 'message' => $id ? 'Plan updated.' : 'Plan created.']);
    }

    public function DeletePlan()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id = (int) $this->request->getPost('plan_id');
        $inUse = Database::connect()->query("SELECT COUNT(*) AS cnt FROM tenant_subscriptions WHERE plan_id=? AND status='Active'", [$id])->getRow()->cnt;
        if ($inUse > 0) return $this->jsonError('Cannot delete: plan has active subscriptions.');
        Database::connect()->table('subscription_plans')->where('plan_id', $id)->delete();
        return $this->response->setJSON(['status' => true]);
    }

    // =========================================================================
    //  LICENSES
    // =========================================================================

    public function ManageLicenses()
    {
        $tenants = Database::connect()->query("SELECT tenant_id, tenant_name, school_name FROM tenants WHERE is_active=1 ORDER BY tenant_name")->getResultArray();
        return view('saas/manage_licenses', ['title' => 'License Keys', 'tenants' => $tenants]);
    }

    public function GetLicenses()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId = (int) ($this->request->getGet('tenant_id') ?? 0);
        $db       = Database::connect();

        $builder = $db->table('tenant_licenses tl')
            ->select("tl.*, t.tenant_name, t.school_name, DATEDIFF(tl.expiry_date, CURDATE()) AS days_left")
            ->join('tenants t', 't.tenant_id=tl.tenant_id', 'left')
            ->orderBy('tl.expiry_date', 'ASC');

        if ($tenantId) $builder->where('tl.tenant_id', $tenantId);

        $licenses = $builder->get()->getResultArray();
        return $this->response->setJSON(['status' => true, 'data' => $licenses]);
    }

    public function GenerateLicense()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId    = (int) $this->request->getPost('tenant_id');
        $licType     = $this->request->getPost('license_type') ?? 'Basic';
        $expiryDate  = $this->request->getPost('expiry_date');
        $userId      = (int) session()->get('user_id');
        $db          = Database::connect();

        if (!$tenantId)   return $this->jsonError('Tenant is required.');
        if (!$expiryDate) return $this->jsonError('Expiry date is required.');

        // Generate unique key: EduERP-XXXX-XXXX-XXXX-XXXX
        $key = 'ERP-' . strtoupper(bin2hex(random_bytes(3))) . '-' .
                        strtoupper(bin2hex(random_bytes(3))) . '-' .
                        strtoupper(bin2hex(random_bytes(3))) . '-' .
                        strtoupper(bin2hex(random_bytes(3)));

        // Deactivate old licenses for this tenant
        $db->table('tenant_licenses')->where('tenant_id', $tenantId)->update(['is_active' => 0]);

        $db->table('tenant_licenses')->insert([
            'tenant_id'       => $tenantId,
            'license_key'     => $key,
            'license_type'    => $licType,
            'issued_date'     => date('Y-m-d'),
            'expiry_date'     => $expiryDate,
            'activation_date' => date('Y-m-d'),
            'is_active'       => 1,
            'created_by'      => $userId,
        ]);

        $this->logActivity($tenantId, 'license_generated', 'Key: ' . $key . ' | Expires: ' . $expiryDate, $userId);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'License generated.',
            'key'     => $key,
            'expires' => $expiryDate,
        ]);
    }

    public function RevokeLicense()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $licId = (int) $this->request->getPost('lic_id');
        $db    = Database::connect();
        $lic   = $db->query("SELECT * FROM tenant_licenses WHERE lic_id=?", [$licId])->getRowArray();
        if (!$lic) return $this->jsonError('License not found.');

        $db->table('tenant_licenses')->where('lic_id', $licId)->update(['is_active' => 0]);
        $this->logActivity($lic['tenant_id'], 'license_revoked', 'Key: ' . $lic['license_key'], (int)session()->get('user_id'));

        return $this->response->setJSON(['status' => true, 'message' => 'License revoked.']);
    }

    // =========================================================================
    //  HELPERS
    // =========================================================================

    private function logActivity(int $tenantId, string $action, ?string $desc, int $userId): void
    {
        try {
            Database::connect()->table('tenant_activity_log')->insert([
                'tenant_id'    => $tenantId,
                'action'       => $action,
                'description'  => $desc,
                'performed_by' => $userId,
                'ip_address'   => $this->request->getIPAddress(),
            ]);
        } catch (\Throwable $e) {}
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}