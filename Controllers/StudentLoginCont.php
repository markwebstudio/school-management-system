<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\studentModel;
use App\Models\classesModel;
use App\Models\SystemSettingModel;
use App\Models\schoolRegModel;
use App\Services\StudentLoginService;
use App\Services\AuditLogger;
use Config\Database;

/**
 * StudentLoginCont — Student Login Account Management
 * SAVE TO: app/Controllers/StudentLoginCont.php
 *
 * Routes (add to Routes.php):
 *
 * $routes->group('mws-student-login-mgmt', function ($routes) {
 *     $routes->get('/',                         'StudentLoginCont::Dashboard');
 *     $routes->get('get-accounts',              'StudentLoginCont::GetAccounts');
 *     $routes->post('create-account',           'StudentLoginCont::CreateAccount');
 *     $routes->post('bulk-generate',            'StudentLoginCont::BulkGenerate');
 *     $routes->post('reset-password',           'StudentLoginCont::ResetPassword');
 *     $routes->post('toggle-status',            'StudentLoginCont::ToggleStatus');
 *     $routes->post('bulk-action',              'StudentLoginCont::BulkAction');
 *     $routes->get('export',                    'StudentLoginCont::Export');
 *     $routes->get('settings',                  'StudentLoginCont::Settings');
 *     $routes->post('save-settings',            'StudentLoginCont::SaveSettings');
 *     $routes->post('preview-credentials',      'StudentLoginCont::PreviewCredentials');
 * });
 */
class StudentLoginCont extends BaseController
{
    protected UserModel            $userModel;
    protected studentModel         $studentModel;
    protected classesModel         $classModel;
    protected SystemSettingModel   $settingModel;
    protected schoolRegModel       $schoolModel;
    protected StudentLoginService  $loginService;

    public function __construct()
    {
        $this->userModel      = new UserModel();
        $this->studentModel   = new studentModel();
        $this->classModel     = new classesModel();
        $this->settingModel   = new SystemSettingModel();
        $this->schoolModel    = new schoolRegModel();
        $this->loginService   = new StudentLoginService();
    }

    // =========================================================================
    //  DASHBOARD — main management page
    // =========================================================================

    public function Dashboard()
    {
        $tenantId = (int) session()->get('tenant_id');
        $db       = Database::connect();

        // Quick stat counts
        $total       = (int) $db->query("SELECT COUNT(*) c FROM student_data WHERE tenant_id=? AND st_status=1", [$tenantId])->getRow()->c;
        $withAccount = (int) $db->query("SELECT COUNT(*) c FROM student_data WHERE tenant_id=? AND st_status=1 AND portal_user_id IS NOT NULL", [$tenantId])->getRow()->c;
        $active      = (int) $db->query(
            "SELECT COUNT(*) c FROM student_data sd JOIN users u ON u.user_id=sd.portal_user_id WHERE sd.tenant_id=? AND sd.st_status=1 AND u.is_active=1 AND u.role='student'",
            [$tenantId]
        )->getRow()->c;
        $inactive    = $withAccount - $active;
        $noAccount   = $total - $withAccount;

        // Recent logins (last 10)
        $recentLogins = $db->query(
            "SELECT u.full_name, u.username, u.last_login, u.last_login_ip,
                    sd.reg_num, c.class_name, sec.sec_name
             FROM users u
             JOIN student_data sd ON sd.portal_user_id = u.user_id
             LEFT JOIN classes_data c ON c.class_id = sd.class_id
             LEFT JOIN section_data sec ON sec.section_id = sd.section_id
             WHERE u.role='student' AND u.tenant_id=? AND u.last_login IS NOT NULL
             ORDER BY u.last_login DESC LIMIT 10",
            [$tenantId]
        )->getResultArray();

        $settings = $this->settingModel->getAll();
        $classes  = $this->classModel->getActiveClassesWithActiveSections();
        $school   = $this->schoolModel->getSchoolRegistrations();

        return view('student_login_mgmt/dashboard', [
            'title'        => 'Student Login Management',
            'total'        => $total,
            'withAccount'  => $withAccount,
            'active'       => $active,
            'inactive'     => $inactive,
            'noAccount'    => $noAccount,
            'recentLogins' => $recentLogins,
            'settings'     => $settings,
            'classes'      => $classes,
            'school'       => $school,
        ]);
    }

    // =========================================================================
    //  GET ACCOUNTS — AJAX DataTable
    // =========================================================================

    public function GetAccounts()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId  = (int) session()->get('tenant_id');
        $db        = Database::connect();

        // Filters
        $search    = trim($this->request->getGet('search')   ?? '');
        $classId   = (int) ($this->request->getGet('class_id')   ?? 0);
        $sectionId = (int) ($this->request->getGet('section_id') ?? 0);
        $status    = $this->request->getGet('status') ?? 'all'; // all|active|inactive|no_account

        $builder = $db->table('student_data sd')
            ->select([
                'sd.student_id', 'sd.reg_num', 'sd.student_name', 'sd.class_id',
                'sd.section_id', 'sd.portal_user_id', 'sd.fath_num',
                'c.class_name', 'sec.sec_name',
                'u.user_id', 'u.username', 'u.is_active AS acc_active',
                'u.last_login', 'u.last_login_ip', 'u.created_at AS acc_created',
            ])
            ->join('classes_data c',   'c.class_id=sd.class_id',         'left')
            ->join('section_data sec', 'sec.section_id=sd.section_id',   'left')
            ->join('users u',          'u.user_id=sd.portal_user_id AND u.role=\'student\'', 'left')
            ->where('sd.tenant_id', $tenantId)
            ->where('sd.st_status', 1);

        if ($search) {
            $builder->groupStart()
                ->like('sd.student_name', $search)
                ->orLike('sd.reg_num',    $search)
                ->orLike('u.username',    $search)
            ->groupEnd();
        }

        if ($classId)   $builder->where('sd.class_id',   $classId);
        if ($sectionId) $builder->where('sd.section_id', $sectionId);

        switch ($status) {
            case 'active':     $builder->where('u.is_active', 1)->where('sd.portal_user_id IS NOT NULL'); break;
            case 'inactive':   $builder->where('u.is_active', 0)->where('sd.portal_user_id IS NOT NULL'); break;
            case 'no_account': $builder->where('sd.portal_user_id IS NULL'); break;
        }

        $builder->orderBy('sd.student_name', 'ASC');

        $data = $builder->get()->getResultArray();

        return $this->response->setJSON(['status' => true, 'data' => $data]);
    }

    // =========================================================================
    //  CREATE SINGLE ACCOUNT
    // =========================================================================

    public function CreateAccount()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentId = (int) ($this->request->getPost('student_id') ?? 0);
        $tenantId  = (int) session()->get('tenant_id');

        if (! $studentId) return $this->jsonError('Student ID required.');

        $student = Database::connect()->query(
            "SELECT * FROM student_data WHERE student_id=? AND tenant_id=? LIMIT 1",
            [$studentId, $tenantId]
        )->getRowArray();

        if (! $student) return $this->jsonError('Student not found.');

        $result = $this->loginService->createAccountForStudent($student, true);

        return $this->response->setJSON($result);
    }

    // =========================================================================
    //  BULK GENERATE
    // =========================================================================

    public function BulkGenerate()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId  = (int) session()->get('tenant_id');
        $classId   = (int) ($this->request->getPost('class_id')   ?? 0) ?: null;
        $sectionId = (int) ($this->request->getPost('section_id') ?? 0) ?: null;

        $summary = $this->loginService->generateBulkAccounts($tenantId, $classId, $sectionId);

        return $this->response->setJSON(['status' => true, 'summary' => $summary]);
    }

    // =========================================================================
    //  RESET PASSWORD
    // =========================================================================

    public function ResetPassword()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $userId  = (int) ($this->request->getPost('user_id') ?? 0);
        $regNum  = $this->request->getPost('reg_num') ?? '';

        if (! $userId) return $this->jsonError('User ID required.');

        $result = $this->loginService->resetPassword($userId, $regNum);

        return $this->response->setJSON($result);
    }

    // =========================================================================
    //  TOGGLE STATUS
    // =========================================================================

    public function ToggleStatus()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $userId   = (int)  ($this->request->getPost('user_id') ?? 0);
        $activate = (bool) ((int) ($this->request->getPost('activate') ?? 0));

        if (! $userId) return $this->jsonError('User ID required.');

        $result = $this->loginService->toggleStatus($userId, $activate);

        return $this->response->setJSON($result);
    }

    // =========================================================================
    //  BULK ACTION
    // =========================================================================

    public function BulkAction()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $action     = $this->request->getPost('action') ?? '';
        $studentIds = $this->request->getPost('student_ids') ?? [];
        $tenantId   = (int) session()->get('tenant_id');

        if (empty($studentIds) || ! is_array($studentIds)) {
            return $this->jsonError('No students selected.');
        }

        $studentIds = array_map('intval', $studentIds);
        $db         = Database::connect();
        $processed  = 0;

        switch ($action) {
            case 'activate':
            case 'deactivate':
                $active = $action === 'activate' ? 1 : 0;
                // Get user_ids for these students
                $userIds = $db->query(
                    "SELECT portal_user_id FROM student_data
                     WHERE student_id IN (" . implode(',', $studentIds) . ")
                       AND tenant_id=? AND portal_user_id IS NOT NULL",
                    [$tenantId]
                )->getResultArray();

                foreach ($userIds as $row) {
                    $this->loginService->toggleStatus((int)$row['portal_user_id'], (bool)$active);
                    $processed++;
                }
                break;

            case 'reset_password':
                $students = $db->query(
                    "SELECT sd.student_id, sd.reg_num, sd.portal_user_id
                     FROM student_data sd
                     WHERE sd.student_id IN (" . implode(',', $studentIds) . ")
                       AND sd.tenant_id=? AND sd.portal_user_id IS NOT NULL",
                    [$tenantId]
                )->getResultArray();

                foreach ($students as $s) {
                    $this->loginService->resetPassword((int)$s['portal_user_id'], $s['reg_num']);
                    $processed++;
                }
                break;

            case 'create_accounts':
                $students = $db->query(
                    "SELECT * FROM student_data
                     WHERE student_id IN (" . implode(',', $studentIds) . ")
                       AND tenant_id=? AND portal_user_id IS NULL",
                    [$tenantId]
                )->getResultArray();

                foreach ($students as $s) {
                    $r = $this->loginService->createAccountForStudent($s, true);
                    if ($r['status']) $processed++;
                }
                break;

            default:
                return $this->jsonError('Unknown action.');
        }

        AuditLogger::log('StudentLogin', 'bulk_action', null, null,
            "Bulk {$action}: {$processed} students processed");

        return $this->response->setJSON([
            'status'    => true,
            'message'   => ucfirst(str_replace('_',' ',$action)) . ": {$processed} student(s) processed.",
            'processed' => $processed,
        ]);
    }

    // =========================================================================
    //  EXPORT (CSV)
    // =========================================================================

    public function Export()
    {
        $tenantId  = (int) session()->get('tenant_id');
        $classId   = (int) ($this->request->getGet('class_id') ?? 0);
        $format    = $this->request->getGet('format') ?? 'csv';

        $db = Database::connect();
        $builder = $db->table('student_data sd')
            ->select('sd.reg_num, sd.student_name, c.class_name, sec.sec_name,
                      u.username, u.is_active, u.last_login, u.created_at AS acc_created')
            ->join('classes_data c',   'c.class_id=sd.class_id', 'left')
            ->join('section_data sec', 'sec.section_id=sd.section_id', 'left')
            ->join('users u',          "u.user_id=sd.portal_user_id AND u.role='student'", 'left')
            ->where('sd.tenant_id', $tenantId)
            ->where('sd.st_status', 1)
            ->orderBy('c.class_name', 'ASC')
            ->orderBy('sd.student_name', 'ASC');

        if ($classId) $builder->where('sd.class_id', $classId);

        $rows = $builder->get()->getResultArray();

        // Build CSV
        $headers = ['Reg No','Student Name','Class','Section','Username','Status','Last Login','Account Created'];
        $output  = implode(',', $headers) . "\n";

        foreach ($rows as $r) {
            $output .= implode(',', [
                '"' . $r['reg_num']      . '"',
                '"' . $r['student_name'] . '"',
                '"' . ($r['class_name']  ?? '—') . '"',
                '"' . ($r['sec_name']    ?? '—') . '"',
                '"' . ($r['username']    ?? 'No Account') . '"',
                '"' . ($r['username'] ? ($r['is_active'] ? 'Active' : 'Inactive') : 'No Account') . '"',
                '"' . ($r['last_login']    ?? 'Never') . '"',
                '"' . ($r['acc_created']   ?? '—') . '"',
            ]) . "\n";
        }

        $filename = 'student_accounts_' . date('Y-m-d') . '.csv';

        AuditLogger::log('StudentLogin', 'export', null, null, "Exported student accounts CSV");

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', "attachment; filename=\"{$filename}\"")
            ->setBody($output);
    }

    // =========================================================================
    //  SETTINGS PAGE
    // =========================================================================

    public function Settings()
    {
        $settings = $this->settingModel->getAll();
        $school   = $this->schoolModel->getSchoolRegistrations();

        return view('student_login_mgmt/settings', [
            'title'    => 'Student Authentication Settings',
            'settings' => $settings,
            'school'   => $school,
        ]);
    }

    public function SaveSettings()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $keys = [
            'student_username_format',   // std_id | reg_num | auto
            'student_password_format',   // random | dob | reg_num | custom
            'student_password_custom',   // custom pattern
            'student_auto_create',       // 1|0
            'student_auto_activate',     // 1|0
            'student_password_expiry',   // 30|60|90|never
        ];

        foreach ($keys as $key) {
            $val = $this->request->getPost($key);
            if ($val !== null) {
                $this->settingModel->saveSetting($key, $val);
            }
        }

        AuditLogger::log('StudentLogin', 'settings_updated', null, null, 'Student auth settings updated');

        return $this->response->setJSON(['status' => true, 'message' => 'Settings saved successfully.']);
    }

    /**
     * Preview what credentials would be generated for a student (dry run).
     */
    public function PreviewCredentials()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentId = (int) ($this->request->getPost('student_id') ?? 0);
        $tenantId  = (int) session()->get('tenant_id');

        $student = Database::connect()->query(
            "SELECT * FROM student_data WHERE student_id=? AND tenant_id=? LIMIT 1",
            [$studentId, $tenantId]
        )->getRowArray();

        if (! $student) return $this->jsonError('Student not found.');

        [$username, $password] = $this->loginService->generateCredentials($student);

        return $this->response->setJSON([
            'status'   => true,
            'username' => $username,
            'password' => $password,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    private function jsonError(string $msg, int $code = 400)
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => false, 'message' => $msg]);
    }
}