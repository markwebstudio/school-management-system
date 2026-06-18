<?php
namespace App\Services;

use Config\Database;
use App\Services\FeatureFlagService;
use App\Services\AuditLogger;

/**
 * ProvisioningService — One-Click New School Setup
 *
 * File: app/Services/ProvisioningService.php
 *
 * When developer clicks "Create Client" this service:
 *   1.  Creates tenant record
 *   2.  Creates superadmin user
 *   3.  Creates campus
 *   4.  Creates academic session
 *   5.  Creates financial year
 *   6.  Creates default classes (Play → Class 10)
 *   7.  Creates default sections (A, B, C)
 *   8.  Creates default subjects
 *   9.  Creates default fee types
 *   10. Creates default HR departments & designations
 *   11. Creates default leave types
 *   12. Creates default grade scale
 *   13. Enables all modules via FeatureFlagService
 *   14. Generates license key
 *   15. Creates default system settings
 *   16. Logs the provisioning event
 *
 * All steps run inside a DB transaction.
 * If any step fails → full rollback, nothing is created.
 */
class ProvisioningService
{
    private array $steps = [];
    private array $errors = [];

    // ── Main entry point ──────────────────────────────────────────────────────

    /**
     * Provision a complete new school.
     *
     * @param array $data {
     *   school_name, tenant_code, owner_name, owner_email, owner_phone,
     *   admin_password, school_type, city, country, currency, timezone,
     *   plan_id, license_type, expiry_date, max_students, max_staff,
     *   subdomain, generate_demo (bool)
     * }
     */
    public function provision(array $data): array
    {
        $db     = Database::connect();
        $userId = (int)session()->get('user_id');

        $this->steps  = [];
        $this->errors = [];

        $db->transStart();

        try {
            // ── STEP 1: Create tenant ─────────────────────────────────────────
            $tenantId = $this->createTenant($db, $data, $userId);
            $this->step('Tenant created', "#{$tenantId} — " . $data['school_name']);

            // ── STEP 2: Create campus ─────────────────────────────────────────
            $campusId = $this->createCampus($db, $tenantId, $data);
            $this->step('Campus created', 'Main Campus');

            // ── STEP 3: Create superadmin user ────────────────────────────────
            $adminId = $this->createAdmin($db, $tenantId, $campusId, $data);
            $this->step('Superadmin created', $data['owner_email']);

            // ── STEP 4: Academic session ──────────────────────────────────────
            $sessionId = $this->createAcademicSession($db, $tenantId);
            $this->step('Academic session created', date('Y') . '-' . (date('Y') + 1));

            // ── STEP 5: Financial year ────────────────────────────────────────
            $this->createFinancialYear($db, $tenantId);
            $this->step('Financial year created', date('Y') . '-' . (date('Y') + 1));

            // ── STEP 6: Default classes ───────────────────────────────────────
            $sectionIds = $this->createDefaultSections($db, $tenantId);
            $this->createDefaultClasses($db, $tenantId, $sectionIds);
            $this->step('Classes & sections created', '13 classes, 3 sections each');

            // ── STEP 7: Default subjects ──────────────────────────────────────
            $this->createDefaultSubjects($db, $tenantId);
            $this->step('Subjects created', '8 default subjects');

            // ── STEP 8: Fee types ─────────────────────────────────────────────
            $this->createDefaultFeeTypes($db, $tenantId);
            $this->step('Fee types created', 'Tuition, Admission, Exam, etc.');

            // ── STEP 9: HR setup ──────────────────────────────────────────────
            $this->createHrDefaults($db, $tenantId);
            $this->step('HR departments & designations created');

            // ── STEP 10: Leave types ──────────────────────────────────────────
            $this->createLeaveTypes($db, $tenantId);
            $this->step('Leave types created');

            // ── STEP 11: Grade scale ──────────────────────────────────────────
            $this->createGradeScale($db, $tenantId);
            $this->step('Grade scale created (A+ to F)');

            // ── STEP 12: System settings ──────────────────────────────────────
            $this->createSystemSettings($db, $tenantId, $data);
            $this->step('System settings initialized');

            // ── STEP 13: Enable all modules ───────────────────────────────────
            FeatureFlagService::seedForTenant($tenantId, $userId);
            $this->step('All modules enabled');

            // ── STEP 14: Generate license ─────────────────────────────────────
            $licenseKey = $this->generateLicense($db, $tenantId, $data, $userId);
            $this->step('License generated', $licenseKey);

            // ── STEP 15: Demo data (optional) ─────────────────────────────────
            if (!empty($data['generate_demo'])) {
                $this->createDemoData($db, $tenantId, $sessionId);
                $this->step('Demo data created');
            }

            $db->transComplete();

            if (!$db->transStatus()) throw new \Exception('Transaction commit failed.');

            // ── Log provisioning event ────────────────────────────────────────
            $db->table('provisioning_logs')->insert([
                'tenant_id'    => $tenantId,
                'tenant_name'  => $data['school_name'],
                'school_type'  => $data['school_type'] ?? 'Single Campus',
                'steps'        => json_encode($this->steps),
                'status'       => 'Completed',
                'created_by'   => $userId,
                'completed_at' => date('Y-m-d H:i:s'),
            ]);

            AuditLogger::log('Settings', 'school_provisioned', $tenantId, $data['school_name'],
                'New school provisioned: ' . $data['school_name'] . ' | Steps: ' . count($this->steps));

            return [
                'success'     => true,
                'tenant_id'   => $tenantId,
                'admin_id'    => $adminId,
                'license_key' => $licenseKey,
                'steps'       => $this->steps,
                'message'     => 'School provisioned successfully in ' . count($this->steps) . ' steps.',
            ];

        } catch (\Throwable $e) {
            $db->transRollback();

            // Log failed provisioning
            try {
                $db->table('provisioning_logs')->insert([
                    'tenant_id'   => null,
                    'tenant_name' => $data['school_name'] ?? 'Unknown',
                    'school_type' => $data['school_type'] ?? '',
                    'steps'       => json_encode($this->steps),
                    'status'      => 'Failed',
                    'error_msg'   => $e->getMessage(),
                    'created_by'  => $userId,
                ]);
            } catch (\Throwable) {}

            return [
                'success' => false,
                'message' => 'Provisioning failed (rolled back): ' . $e->getMessage(),
                'steps'   => $this->steps,
            ];
        }
    }

    // ── Individual steps ──────────────────────────────────────────────────────

    private function createTenant($db, array $data, int $userId): int
    {
        $code = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $data['tenant_code'] ?? ''));
        if (empty($code)) throw new \Exception('Tenant code is required.');

        $existing = $db->table('tenants')->where('tenant_code', $code)->countAllResults();
        if ($existing) throw new \Exception("Tenant code '{$code}' already exists.");

        $db->table('tenants')->insert([
            'tenant_name'   => $data['school_name'],
            'tenant_code'   => $code,
            'school_name'   => $data['school_name'],
            'owner_name'    => $data['owner_name']    ?? null,
            'owner_email'   => $data['owner_email']   ?? null,
            'owner_phone'   => $data['owner_phone']   ?? null,
            'city'          => $data['city']          ?? null,
            'country'       => $data['country']       ?? 'Pakistan',
            'currency'      => $data['currency']      ?? 'PKR',
            'timezone'      => $data['timezone']      ?? 'Asia/Karachi',
            'max_students'  => (int)($data['max_students'] ?? 500),
            'max_staff'     => (int)($data['max_staff']    ?? 50),
            'max_users'     => (int)($data['max_users']    ?? 10),
            'is_active'     => 1,
            'created_by'    => $userId,
        ]);
        return (int)$db->insertID();
    }

    private function createCampus($db, int $tenantId, array $data): int
    {
        $db->table('campuses')->insert([
            'campus_name'  => ($data['school_name'] ?? 'School') . ' — Main Campus',
            'campus_code'  => 'MAIN',
            'campus_phone' => $data['owner_phone'] ?? null,
            'campus_email' => $data['owner_email'] ?? null,
            'is_main'      => 1,
            'is_active'    => 1,
        ]);
        return (int)$db->insertID();
    }

    private function createAdmin($db, int $tenantId, int $campusId, array $data): int
    {
        $password = $data['admin_password'] ?? 'Admin@1234';
        if (strlen($password) < 8) throw new \Exception('Admin password must be at least 8 characters.');

        $email = $data['owner_email'] ?? ('admin@' . ($data['tenant_code'] ?? 'school') . '.edu.pk');

        $existing = $db->table('users')->where('email', $email)->where('tenant_id', $tenantId)->countAllResults();
        if ($existing) throw new \Exception("User with email '{$email}' already exists for this tenant.");

        $db->table('users')->insert([
            'tenant_id'    => $tenantId,
            'campus_id'    => $campusId,
            'username'     => strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $data['tenant_code'] ?? 'admin')),
            'email'        => $email,
            'password_hash'=> password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'full_name'    => $data['owner_name'] ?? 'Super Admin',
            'phone'        => $data['owner_phone'] ?? null,
            'role'         => 'superadmin',
            'is_developer' => 0,
            'is_active'    => 1,
        ]);
        return (int)$db->insertID();
    }

    private function createAcademicSession($db, int $tenantId): int
    {
        $year = (int)date('Y');
        $db->table('academic_session')->insert([
            'tenant_id'       => $tenantId,
            'acadsess_name'   => $year . '-' . ($year + 1),
            'acadsess_from'   => $year . '-04-01',
            'acadsess_to'     => ($year + 1) . '-03-31',
            'acadsess_status' => 1,
        ]);
        return (int)$db->insertID();
    }

    private function createFinancialYear($db, int $tenantId): void
    {
        $year = (int)date('Y');
        $db->table('financial_year')->insert([
            'tenant_id'   => $tenantId,
            'year_title'  => $year . '-' . ($year + 1),
            'year_from'   => $year . '-07-01',
            'year_to'     => ($year + 1) . '-06-30',
            'year_status' => 'Active',
        ]);
    }

    private function createDefaultSections($db, int $tenantId): array
    {
        $sections = ['A', 'B', 'C'];
        $ids = [];
        foreach ($sections as $i => $name) {
            $db->table('section_data')->insert([
                'tenant_id'     => $tenantId,
                'sec_name'      => $name,
                'sec_status'    => 1,
                'sec_filterid'  => $i + 1,
            ]);
            $ids[] = $db->insertID();
        }
        return $ids;
    }

    private function createDefaultClasses($db, int $tenantId, array $sectionIds): void
    {
        $classes = ['Play','Nursery','Prep','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten'];
        $secStr  = implode(',', $sectionIds);
        foreach ($classes as $i => $name) {
            $db->table('classes_data')->insert([
                'tenant_id'    => $tenantId,
                'class_name'   => $name,
                'class_sec_ids'=> $secStr,
                'class_status' => 1,
            ]);
        }
    }

    private function createDefaultSubjects($db, int $tenantId): void
    {
        $subjects = [
            ['Urdu',        'Written'],
            ['English',     'Written'],
            ['Mathematics', 'Written'],
            ['Science',     'Written'],
            ['Social Study','Written'],
            ['Islamiat',    'Written'],
            ['Computer',    'Written'],
            ['Drawing',     'Oral'],
        ];
        foreach ($subjects as [$name, $type]) {
            $db->table('subjects_data')->insert([
                'tenant_id'    => $tenantId,
                'subj_name'    => $name,
                'subj_type'    => $type === 'Written' ? 1 : 0,
                'subj_status'  => 1,
            ]);
        }
    }

    private function createDefaultFeeTypes($db, int $tenantId): void
    {
        $types = ['Tuition Fee','Admission Fee','Exam Fee','Annual Fund','Lab Charges','Library Charges'];
        foreach ($types as $i => $name) {
            $db->table('fee_type')->insert([
                'tenant_id'      => $tenantId,
                'fee_type_name'  => $name,
                'fee_type_status'=> 1,
                'fee_filterid'   => $i + 1,
            ]);
        }
    }

    private function createHrDefaults($db, int $tenantId): void
    {
        $depts = ['Administration','Teaching Staff','Support Staff','Finance'];
        foreach ($depts as $i => $d) {
            $db->table('hr_departments')->insert(['tenant_id'=>$tenantId,'dept_name'=>$d,'dept_status'=>1]);
        }
        $deptId = (int)$db->insertID() - 3; // first dept
        $designations = ['Principal','Vice Principal','Teacher','Head Teacher','Accountant','Clerk','Peon'];
        foreach ($designations as $des) {
            $db->table('hr_designations')->insert([
                'tenant_id'    => $tenantId,
                'desig_name'   => $des,
                'dept_id'      => $deptId,
                'desig_status' => 1,
            ]);
        }
    }

    private function createLeaveTypes($db, int $tenantId): void
    {
        $types = [
            ['Casual Leave',       7,  'Paid'],
            ['Medical Leave',      10, 'Paid'],
            ['Annual Leave',       14, 'Paid'],
            ['Emergency Leave',    3,  'Paid'],
            ['Unpaid Leave',       30, 'Unpaid'],
        ];
        foreach ($types as [$name, $days, $pay]) {
            $db->table('hr_leave_types')->insert([
                'tenant_id'       => $tenantId,
                'leave_type_name' => $name,
                'max_days'        => $days,
                'pay_type'        => $pay,
                'is_active'       => 1,
            ]);
        }
    }

    private function createGradeScale($db, int $tenantId): void
    {
        $grades = [
            ['A+', 90, 100, 4.0, 'Excellent',       1],
            ['A',  80,  89, 3.7, 'Very Good',        1],
            ['B+', 70,  79, 3.3, 'Good',             1],
            ['B',  60,  69, 3.0, 'Above Average',    1],
            ['C+', 50,  59, 2.3, 'Average',          1],
            ['C',  40,  49, 2.0, 'Below Average',    1],
            ['D',  33,  39, 1.0, 'Pass',             1],
            ['F',   0,  32, 0.0, 'Fail',             0],
        ];
        foreach ($grades as $i => [$name, $min, $max, $gpa, $remarks, $passing]) {
            $db->table('grade_scales')->insert([
                'tenant_id'  => $tenantId,
                'grade_name' => $name,
                'min_marks'  => $min,
                'max_marks'  => $max,
                'gpa_points' => $gpa,
                'remarks'    => $remarks,
                'is_passing' => $passing,
                'sort_order' => $i + 1,
            ]);
        }
    }

    private function createSystemSettings($db, int $tenantId, array $data): void
    {
        $settings = [
            ['school_name',       $data['school_name'] ?? 'EduERP School'],
            ['currency',          $data['currency']    ?? 'PKR'],
            ['currency_symbol',   $data['currency']    === 'USD' ? '$' : 'Rs.'],
            ['timezone',          $data['timezone']    ?? 'Asia/Karachi'],
            ['academic_year',     date('Y') . '-' . (date('Y') + 1)],
            ['max_students',      $data['max_students'] ?? 500],
            ['max_staff',         $data['max_staff']    ?? 50],
            ['attendance_type',   'Daily'],
            ['fee_due_day',       '10'],
            ['late_fee_enabled',  '0'],
        ];
        foreach ($settings as [$key, $val]) {
            $db->table('system_settings')->insert([
                'tenant_id'  => $tenantId,
                'setting_key'=> $key,
                'setting_val'=> (string)$val,
            ]);
        }
    }

    private function generateLicense($db, int $tenantId, array $data, int $userId): string
    {
        $key = 'ERP-' . strtoupper(bin2hex(random_bytes(3))) . '-'
                      . strtoupper(bin2hex(random_bytes(3))) . '-'
                      . strtoupper(bin2hex(random_bytes(3))) . '-'
                      . strtoupper(bin2hex(random_bytes(3)));

        $expiry = $data['expiry_date'] ?? date('Y-m-d', strtotime('+1 year'));

        $db->table('tenant_licenses')->insert([
            'tenant_id'       => $tenantId,
            'license_key'     => $key,
            'license_type'    => $data['license_type'] ?? 'Basic',
            'issued_date'     => date('Y-m-d'),
            'expiry_date'     => $expiry,
            'activation_date' => date('Y-m-d'),
            'is_active'       => 1,
        ]);

        // Also link subscription if plan_id provided
        $planId = (int)($data['plan_id'] ?? 0);
        if ($planId) {
            $db->table('tenant_subscriptions')->insert([
                'tenant_id'     => $tenantId,
                'plan_id'       => $planId,
                'billing_cycle' => 'Annual',
                'amount_paid'   => 0,
                'currency'      => $data['currency'] ?? 'PKR',
                'start_date'    => date('Y-m-d'),
                'end_date'      => $expiry,
                'payment_method'=> 'Free',
                'status'        => 'Active',
                'created_by'    => $userId,
            ]);
        }

        return $key;
    }

    private function createDemoData($db, int $tenantId, int $sessionId): void
    {
        // Get first class and section
        $class   = $db->table('classes_data')->where('tenant_id',$tenantId)->get()->getRowArray();
        $section = $db->table('section_data') ->where('tenant_id',$tenantId)->get()->getRowArray();
        if (!$class || !$section) return;

        $classId   = (int)$class['class_id'];
        $sectionId = (int)$section['section_id'];

        $demoStudents = [
            ['Ahmed Ali',    'REG-001', 'M', '2010-05-15'],
            ['Sara Khan',    'REG-002', 'F', '2011-03-22'],
            ['Hassan Raza',  'REG-003', 'M', '2010-09-08'],
        ];

        foreach ($demoStudents as [$name, $reg, $gender, $dob]) {
            $db->table('student_data')->insert([
                'tenant_id'       => $tenantId,
                'student_name'    => $name,
                'reg_num'         => $reg,
                'gender'          => $gender,
                'dob'             => $dob,
                'class_id'        => $classId,
                'section_id'      => $sectionId,
                'session_id'      => $sessionId,
                'st_status'       => 1,
                'admission_date'  => date('Y-m-d'),
            ]);
        }
    }

    private function step(string $name, string $detail = ''): void
    {
        $this->steps[] = [
            'step'   => $name,
            'detail' => $detail,
            'time'   => date('H:i:s'),
        ];
    }
}