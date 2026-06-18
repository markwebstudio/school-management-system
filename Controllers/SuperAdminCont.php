<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\CampusModel;
use App\Models\SystemSettingModel;
use App\Models\NotifSettingModel;
use App\Models\FooterSettingModel;
use App\Models\BackupLogModel;
use App\Models\familyCodeModel;          // ← ADDED for parent portal
use App\Services\DatabaseBackupService;

/**
 * SuperAdminCont — Super Admin Settings
 *
 * SAVE PATH: app/Controllers/SuperAdminCont.php
 *
 * Changes vs original:
 *  1. Added familyCodeModel use + property + constructor injection
 *  2. ManageSuperAdmin() now passes family_codes to view
 *  3. SaveUser() now handles parent_family_id + returns portal_url
 *  4. NEW: GetFamilyCodes() AJAX endpoint
 *
 * Route to add in Routes.php inside mws-super-admin-settings group:
 *   $routes->get('get-family-codes', 'SuperAdminCont::GetFamilyCodes');
 */
class SuperAdminCont extends BaseController
{
    protected UserModel             $userModel;
    protected CampusModel           $campusModel;
    protected SystemSettingModel    $settingModel;
    protected NotifSettingModel     $notifModel;
    protected FooterSettingModel    $footerModel;
    protected BackupLogModel        $backupLogModel;
    protected DatabaseBackupService $backupService;
    protected familyCodeModel       $familyModel;   // ← ADDED

    public function __construct()
    {
        $this->userModel      = new UserModel();
        $this->campusModel    = new CampusModel();
        $this->settingModel   = new SystemSettingModel();
        $this->notifModel     = new NotifSettingModel();
        $this->footerModel    = new FooterSettingModel();
        $this->backupLogModel = new BackupLogModel();
        $this->backupService  = new DatabaseBackupService();
        $this->familyModel    = new familyCodeModel(); // ← ADDED
    }

    // ── Main page ─────────────────────────────────────────────────────────────

    public function ManageSuperAdmin()
    {
        $me = $this->userModel->find((int) session()->get('user_id')) ?? [];

        return view('super_admin/superadmin_settings', [
            'title'          => 'Super Admin Settings',
            'users'          => $this->userModel->getAllUsers(),
            'campuses'       => $this->campusModel->getAllCampuses(),
            'sys_settings'   => $this->settingModel->getAll(),
            'notif_settings' => $this->notifModel->findAll(),
            'footer'         => $this->footerModel->getFooter(),
            'backup_logs'    => $this->backupLogModel->getRecentBackups(20),
            'me'             => $me,
            'family_codes'   => $this->familyModel->where('family_status', 1)->findAll(), // ← ADDED
        ]);
    }

    // ── Get users (AJAX DataTable) ────────────────────────────────────────────

    public function GetUsers()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->userModel->getAllUsers(),
        ]);
    }

    // ── Save user (UPDATED — handles parent_family_id) ────────────────────────

    public function SaveUser()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $userId         = (int)   ($this->request->getPost('user_id')          ?? 0);
        $fullName       = trim($this->request->getPost('full_name')             ?? '');
        $email          = trim($this->request->getPost('email')                 ?? '');
        $username       = trim($this->request->getPost('username')              ?? '');
        $role           = trim($this->request->getPost('role')                  ?? 'staff');
        $campusId       = (int)   ($this->request->getPost('campus_id')         ?? 1);
        $isActive       = (int)   ($this->request->getPost('is_active')         ?? 1);
        $password       = trim($this->request->getPost('password')              ?? '');
        $parentFamilyId = (int)   ($this->request->getPost('parent_family_id')  ?? 0);

        // ── Basic validation ──────────────────────────────────────────────────
        if (empty($fullName)) return $this->jsonError('Full name is required.');
        if (empty($email))    return $this->jsonError('Email is required.');
        if (empty($username)) return $this->jsonError('Username is required.');

        if (! $userId && empty($password)) {
            return $this->jsonError('Password is required for new users.');
        }

        // ── Password strength ─────────────────────────────────────────────────
        if (! empty($password)) {
            $errors = [];
            if (strlen($password) < 8)               $errors[] = 'Min 8 characters.';
            if (! preg_match('/[A-Z]/', $password))  $errors[] = 'Needs uppercase letter.';
            if (! preg_match('/[a-z]/', $password))  $errors[] = 'Needs lowercase letter.';
            if (! preg_match('/[0-9]/', $password))  $errors[] = 'Needs a number.';
            if (! preg_match('/[\W_]/', $password))  $errors[] = 'Needs a special character (!@#$).';
            if (! empty($errors)) {
                return $this->jsonError(implode(' ', $errors));
            }
        }

        // ── Parent role: family_id required ──────────────────────────────────
        if ($role === 'parent' && $parentFamilyId <= 0) {
            return $this->jsonError('Please select a Family Code to link this parent account.');
        }

        // Clear family id for non-parent roles (data hygiene)
        if ($role !== 'parent') {
            $parentFamilyId = 0;
        }

        // ── Developer uniqueness check ────────────────────────────────────────
        if ($role === 'developer' && $this->userModel->developerExists($userId)) {
            return $this->jsonError('Only one developer account is allowed.');
        }

        // ── Duplicate email / username ────────────────────────────────────────
        if ($this->userModel->emailExists($email, $userId)) {
            return $this->jsonError('This email is already registered. Use a different email.');
        }

        if ($this->userModel->usernameExists($username, $userId)) {
            return $this->jsonError('This username is already taken. Choose a different username.');
        }

        // ── Build data array ──────────────────────────────────────────────────
        $data = [
            'full_name'        => $fullName,
            'email'            => $email,
            'username'         => $username,
            'role'             => $role,
            'campus_id'        => $campusId,
            'is_active'        => $isActive,
            'is_developer'     => ($role === 'developer') ? 1 : 0,
            'parent_family_id' => $parentFamilyId ?: null,
        ];

        if (! empty($password)) {
            $data['password_hash']   = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $data['must_change_pwd'] = 0;
        }

        // ── Persist ───────────────────────────────────────────────────────────
        if ($userId) {
            $this->userModel->updateUser($userId, $data);
            $msg = 'User updated successfully.';
        } else {
            $this->userModel->insertUser($data);
            $msg = 'User created successfully.';
        }

        // Return portal URL when a parent account is saved
        $portalUrl = ($role === 'parent') ? base_url('parent/login') : null;

        return $this->response->setJSON([
            'status'     => true,
            'message'    => $msg,
            'portal_url' => $portalUrl,
        ]);
    }

    // ── Get Family Codes for parent account dropdown (AJAX) ── NEW ────────────

    public function GetFamilyCodes()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $families = $this->familyModel
            ->select('family_id, family_num, family_fathcnic')
            ->where('family_status', 1)
            ->findAll();

        $db       = \Config\Database::connect();
        $tenantId = (int) session()->get('tenant_id');
        $result   = [];

        foreach ($families as $f) {
            $children = $db->query(
                "SELECT student_name FROM student_data
                 WHERE family_id = ? AND tenant_id = ? AND st_status = 1
                 ORDER BY student_name ASC LIMIT 5",
                [$f['family_id'], $tenantId]
            )->getResultArray();

            $childNames = implode(', ', array_column($children, 'student_name'));

            $result[] = [
                'family_id'  => $f['family_id'],
                'family_num' => $f['family_num'],
                'cnic'       => $f['family_fathcnic'],
                'children'   => $childNames ?: 'No active children',
                'label'      => $f['family_num'] . ' — ' . ($childNames ?: 'No children'),
            ];
        }

        return $this->response->setJSON(['status' => true, 'data' => $result]);
    }

    // ── Toggle user status ────────────────────────────────────────────────────

    public function ToggleUserStatus()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $userId = (int) $this->request->getPost('user_id');
        $status = (int) $this->request->getPost('status');
        $user   = $this->userModel->find($userId);

        if ($user && $user['is_developer']) {
            return $this->jsonError('Developer account cannot be deactivated.');
        }

        $this->userModel->updateUser($userId, ['is_active' => $status]);
        return $this->response->setJSON(['status' => true, 'message' => 'User status updated.']);
    }

    // ── Save system settings ──────────────────────────────────────────────────

    public function SaveSystemSettings()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $allowed = [
            'session_lifetime', 'max_login_attempts', 'lockout_minutes',
            'backup_auto', 'backup_frequency', 'backup_notify', 'backup_notify_days',
            'multi_campus', 'maintenance_mode', 'registration_open',
        ];

        foreach ($allowed as $key) {
            $val = $this->request->getPost($key);
            if ($val === null) continue;
            $this->settingModel->saveSetting($key, $val);
        }

        return $this->response->setJSON(['status' => true, 'message' => 'System settings saved.']);
    }

    // ── Save notification settings ────────────────────────────────────────────

    public function SaveNotifSettings()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $type = trim($this->request->getPost('ns_type') ?? '');

        $data = [
            'ns_type'       => $type,
            'ns_provider'   => trim($this->request->getPost('ns_provider')   ?? ''),
            'ns_from'       => trim($this->request->getPost('ns_from')       ?? ''),
            'ns_api_key'    => trim($this->request->getPost('ns_api_key')    ?? ''),
            'ns_api_secret' => trim($this->request->getPost('ns_api_secret') ?? ''),
            'ns_is_active'  => (int) ($this->request->getPost('ns_is_active') ?? 0),
            'ns_test_mode'  => (int) ($this->request->getPost('ns_test_mode') ?? 1),
        ];

        $existing = $this->notifModel->where('ns_type', $type)->first();
        if ($existing) {
            $this->notifModel->update($existing['ns_id'], $data);
        } else {
            $this->notifModel->insert($data);
        }

        return $this->response->setJSON(['status' => true, 'message' => ucfirst($type) . ' settings saved.']);
    }

    // ── Save campus ───────────────────────────────────────────────────────────

    public function SaveCampus()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $campusId = (int) ($this->request->getPost('campus_id') ?? 0);
        $data = [
            'campus_name'  => trim($this->request->getPost('campus_name')  ?? ''),
            'campus_code'  => trim($this->request->getPost('campus_code')  ?? ''),
            'campus_addr'  => trim($this->request->getPost('campus_addr')  ?? ''),
            'campus_phone' => trim($this->request->getPost('campus_phone') ?? ''),
            'campus_email' => trim($this->request->getPost('campus_email') ?? ''),
            'is_active'    => (int) ($this->request->getPost('is_active')  ?? 1),
        ];

        if (empty($data['campus_name'])) {
            return $this->jsonError('Campus name is required.');
        }

        if ($campusId) {
            $this->campusModel->update($campusId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Campus updated.']);
        }

        $this->campusModel->insert($data);
        return $this->response->setJSON(['status' => true, 'message' => 'Campus added.']);
    }

    // ── Backup ────────────────────────────────────────────────────────────────

    public function TriggerBackup()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $result = $this->backupService->run();

        $this->backupLogModel->logBackup([
            'filename'    => $result['filename'],
            'size_kb'     => $result['size_kb'],
            'backup_type' => 'manual',
            'status'      => $result['success'] ? 'success' : 'failed',
            'notes'       => $result['success'] ? 'Method: manual' : ($result['error'] ?? 'Unknown error'),
        ]);

        return $this->response->setJSON([
            'status'   => $result['success'],
            'message'  => $result['success'] ? 'Backup created: ' . $result['filename'] : ($result['error'] ?? 'Backup failed.'),
            'filename' => $result['filename'] ?? null,
            'size'     => $result['size_kb']  ?? null,
        ]);
    }

    public function DownloadBackup(string $filename)
    {
        $path = WRITEPATH . 'backups/' . basename($filename);
        if (! file_exists($path)) {
            return redirect()->back()->with('error', 'Backup file not found.');
        }
        return $this->response
            ->setHeader('Content-Type', 'application/octet-stream')
            ->setHeader('Content-Disposition', 'attachment; filename="' . basename($filename) . '"')
            ->setHeader('Content-Length', (string) filesize($path))
            ->setBody(file_get_contents($path));
    }

    public function DeleteBackup()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $filename = basename($this->request->getPost('filename') ?? '');
        $path     = WRITEPATH . 'backups/' . $filename;

        if (file_exists($path)) {
            unlink($path);
        }

        $this->backupLogModel->where('filename', $filename)->delete();

        return $this->response->setJSON(['status' => true, 'message' => 'Backup deleted.']);
    }

    // ── Save footer settings ──────────────────────────────────────────────────

    public function SaveFooter()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $data = [
            'company_name'  => trim($this->request->getPost('company_name')  ?? ''),
            'whatsapp_num'  => trim($this->request->getPost('whatsapp_num')  ?? ''),
            'contact_email' => trim($this->request->getPost('contact_email') ?? ''),
            'footer_text'   => trim($this->request->getPost('footer_text')   ?? ''),
        ];

        $existing = $this->footerModel->first();
        if ($existing) {
            $this->footerModel->update($existing['footer_id'], $data);
        } else {
            $this->footerModel->insert($data);
        }

        return $this->response->setJSON(['status' => true, 'message' => 'Footer settings saved.']);
    }

    // ── Update profile (super admin's own profile) ────────────────────────────

    public function UpdateProfile()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $userId   = (int) session()->get('user_id');
        $fullName = trim($this->request->getPost('full_name') ?? '');
        $email    = trim($this->request->getPost('email')     ?? '');
        $phone    = trim($this->request->getPost('phone')     ?? '');

        if (empty($fullName)) return $this->jsonError('Full name is required.');
        if (empty($email))    return $this->jsonError('Email is required.');

        if ($this->userModel->emailExists($email, $userId)) {
            return $this->jsonError('This email is already used by another account.');
        }

        $data = ['full_name' => $fullName, 'email' => $email, 'phone' => $phone];

        // Profile picture upload
        $file = $this->request->getFile('profile_pic');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (! in_array(strtolower($file->getExtension()), $allowed)) {
                return $this->jsonError('Only JPG, PNG, WEBP allowed.');
            }
            $uploadDir = ROOTPATH . 'public/uploads/profiles/';
            if (! is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $oldPic = session()->get('profile_pic') ?? '';
            if ($oldPic && file_exists(ROOTPATH . 'public/' . $oldPic)) {
                unlink(ROOTPATH . 'public/' . $oldPic);
            }

            $newName = 'profile_' . $userId . '_' . time() . '.' . $file->getExtension();
            $file->move($uploadDir, $newName);
            $data['profile_pic'] = 'uploads/profiles/' . $newName;
            session()->set('profile_pic', $data['profile_pic']);
        }

        $this->userModel->updateUser($userId, $data);
        session()->set('full_name', $fullName);
        session()->set('email', $email);

        return $this->response->setJSON(['status' => true, 'message' => 'Profile updated successfully.']);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function jsonError(string $message): \CodeIgniter\HTTP\Response
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}