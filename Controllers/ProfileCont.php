<?php

namespace App\Controllers;

use App\Models\ProfileModel;
use App\Models\UserModel;

/**
 * ProfileCont — My Profile Portal Controller
 *
 * Handles profile management for ALL roles:
 *   developer, superadmin, principal, accountant, cashier,
 *   teacher, receptionist, staff, parent, student
 *
 * Routes:
 *   GET  mws-my-profile              → ShowProfile()
 *   POST mws-my-profile/update       → UpdateProfile()
 *   POST mws-my-profile/upload-pic   → UploadPicture()
 *   GET  mws-my-profile/login-history → LoginHistory()
 *   GET  mws-my-profile/notif-prefs  → NotifPrefs()
 *   POST mws-my-profile/save-notif   → SaveNotifPrefs()
 *
 * File path: app/Controllers/ProfileCont.php
 */
class ProfileCont extends BaseController
{
    protected UserModel $userModel;
    protected ProfileModel $profileModel;

    public function __construct()
    {
        $this->userModel    = new UserModel();
        $this->profileModel = new ProfileModel();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  SHOW PROFILE PAGE
    // ─────────────────────────────────────────────────────────────────────────

    public function ShowProfile()
    {
        $userId = (int) session()->get('user_id');

        $user = $this->profileModel->getUserProfile($userId);
        if (! $user) {
            return redirect()->to(base_url('mws-dashboard'))
                ->with('error', 'User profile not found.');
        }

        $loginStats = $this->profileModel->getLoginStats($user['username']);
        $recentLogins = $this->profileModel->getRecentLogins($user['username']);
        $notifPrefs = $this->profileModel->getNotifPrefs($userId);

        $children = [];
        if (session()->get('role') === 'parent') {
            $children = $this->profileModel->getParentChildren($userId);
        }

        $studentRecord = null;
        if (session()->get('role') === 'student') {
            $studentRecord = $this->profileModel->getStudentRecord($userId);
        }

        $staffRecord = null;
        if (in_array(session()->get('role'), ['teacher', 'accountant', 'cashier', 'receptionist', 'staff', 'principal'])) {
            $staffRecord = $this->profileModel->getStaffRecord($user['email']);
        }

        return view('portal/my_profile', [
            'title'         => 'My Profile',
            'user'          => $user,
            'loginStats'    => $loginStats,
            'recentLogins'  => $recentLogins,
            'notifPrefs'    => $notifPrefs,
            'children'      => $children,
            'studentRecord' => $studentRecord,
            'staffRecord'   => $staffRecord,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  UPDATE PROFILE (name, email, phone)
    // ─────────────────────────────────────────────────────────────────────────

    public function UpdateProfile()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $userId   = (int) session()->get('user_id');
        $fullName = trim($this->request->getPost('full_name') ?? '');
        $phone    = trim($this->request->getPost('phone')     ?? '');
        $email    = trim($this->request->getPost('email')     ?? '');

        if (empty($fullName)) return $this->jsonError('Full name is required.');
        if (empty($email))    return $this->jsonError('Email is required.');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonError('Please enter a valid email address.');
        }

        if ($this->userModel->emailExists($email, $userId)) {
            return $this->jsonError('This email is already used by another account.');
        }

        $this->userModel->updateUser($userId, [
            'full_name' => $fullName,
            'email'     => $email,
            'phone'     => $phone,
        ]);

        // Update session so header reflects new name immediately
        session()->set('full_name', $fullName);
        session()->set('email', $email);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Profile updated successfully.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  UPLOAD PROFILE PICTURE
    // ─────────────────────────────────────────────────────────────────────────

    public function UploadPicture()
    {
        $userId = (int) session()->get('user_id');
        $file   = $this->request->getFile('profile_pic');

        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->jsonError('No valid file uploaded.');
        }

        // Validate extension + MIME
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext     = strtolower($file->getExtension());
        if (! in_array($ext, $allowed)) {
            return $this->jsonError('Only JPG, PNG, WEBP files are allowed.');
        }

        // Validate file size (max 2MB)
        if ($file->getSize() > 2 * 1024 * 1024) {
            return $this->jsonError('File size must be less than 2MB.');
        }

        $uploadDir = ROOTPATH . 'public/uploads/profiles/';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Delete old picture if it exists
        $oldPic = session()->get('profile_pic');
        if ($oldPic && file_exists($uploadDir . $oldPic)) {
            unlink($uploadDir . $oldPic);
        }

        $newName = 'profile_' . $userId . '_' . time() . '.' . $ext;
        $file->move($uploadDir, $newName);

        // Resize to 200x200 using CI4 image service
        \Config\Services::image()
            ->withFile($uploadDir . $newName)
            ->fit(200, 200, 'center')
            ->save($uploadDir . $newName, 90);

        $this->userModel->updateUser($userId, ['profile_pic' => $newName]);
        session()->set('profile_pic', $newName);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Profile picture updated.',
            'pic_url' => base_url('public/uploads/profiles/' . $newName),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  FULL LOGIN HISTORY PAGE
    // ─────────────────────────────────────────────────────────────────────────

    public function LoginHistory()
    {
        $userId = (int) session()->get('user_id');
        $user   = $this->userModel->find($userId);

        $perPage = 20;
        $page    = (int) ($this->request->getGet('page') ?? 1);
        $offset  = ($page - 1) * $perPage;

        $total = $this->profileModel->countLoginHistory($user['username']);
        $logs  = $this->profileModel->getLoginHistory($user['username'], $perPage, $offset);

        $activeSessions = $this->profileModel->getActiveSessions($userId);
        $currentSessionId = session_id();

        return view('portal/login_history', [
            'title'            => 'Login History',
            'logs'             => $logs,
            'activeSessions'   => $activeSessions,
            'currentSessionId' => $currentSessionId,
            'total'            => $total,
            'page'             => $page,
            'perPage'          => $perPage,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  REVOKE A SESSION (security feature)
    // ─────────────────────────────────────────────────────────────────────────

    public function RevokeSession()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $userId    = (int) session()->get('user_id');
        $sessionId = trim($this->request->getPost('session_id') ?? '');

        // Never revoke the current session via this endpoint
        if ($sessionId === session_id()) {
            return $this->jsonError('Cannot revoke your current session. Use logout instead.');
        }

        if (! $this->profileModel->revokeSession($userId, $sessionId)) {
            return $this->jsonError('Session not found.');
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Session revoked successfully.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  NOTIFICATION PREFERENCES
    // ─────────────────────────────────────────────────────────────────────────

    public function SaveNotifPrefs()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $userId = (int) session()->get('user_id');

        $data = [
            'tenant_id'         => session()->get('tenant_id') ?? 1,
            'user_id'           => $userId,
            'email_enabled'     => (int) ($this->request->getPost('email_enabled')     ?? 1),
            'whatsapp_enabled'  => (int) ($this->request->getPost('whatsapp_enabled')  ?? 1),
            'sms_enabled'       => (int) ($this->request->getPost('sms_enabled')       ?? 0),
            'fee_alerts'        => (int) ($this->request->getPost('fee_alerts')        ?? 1),
            'attendance_alerts' => (int) ($this->request->getPost('attendance_alerts') ?? 1),
            'result_alerts'     => (int) ($this->request->getPost('result_alerts')     ?? 1),
            'notice_alerts'     => (int) ($this->request->getPost('notice_alerts')     ?? 1),
        ];

        $this->profileModel->saveNotificationPrefs($userId, $data);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Notification preferences saved.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}