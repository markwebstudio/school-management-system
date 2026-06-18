<?php

namespace App\Controllers;

use App\Models\AuthModel;
use App\Models\UserModel;
use App\Models\SystemSettingModel;
use App\Models\schoolRegModel;
use App\Models\FooterSettingModel;
use App\Services\AuditLogger;

/**
 * StudentAuthCont — Dedicated Login Controller for Student Portal
 * SAVE TO: app/Controllers/StudentAuthCont.php
 *
 * Routes:
 *   GET  student/login  → Login()
 *   POST student/login  → DoLogin()
 */
class StudentAuthCont extends BaseController
{
    protected AuthModel          $authModel;
    protected UserModel          $userModel;
    protected SystemSettingModel $sysModel;
    protected schoolRegModel     $schoolModel;
    protected FooterSettingModel $footerModel;

    public function __construct()
    {
        $this->authModel   = new AuthModel();
        $this->userModel   = new UserModel();
        $this->sysModel    = new SystemSettingModel();
        $this->schoolModel = new schoolRegModel();
        $this->footerModel = new FooterSettingModel();
        helper(['url', 'form']);
    }

    public function Login()
    {
        if (session()->get('logged_in') && session()->get('role') === 'student') {
            return redirect()->to(base_url('student'));
        }
        return view('student_portal/login', [
            'title'  => 'Student Portal — ' . ($this->schoolModel->getSchoolRegistrations()['schl_name'] ?? 'School'),
            'school' => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    public function DoLogin()
    {
        $request    = $this->request;
        $ip         = $request->getIPAddress();
        $ua         = substr($request->getUserAgent()->getAgentString(), 0, 300);
        $identifier = trim($request->getPost('identifier') ?? '');
        $password   = trim($request->getPost('password')   ?? '');

        if (empty($identifier) || empty($password)) {
            return $this->loginError('Username and password are required.');
        }

        $settings    = $this->sysModel->getAll();
        $maxAttempts = (int)($settings['max_login_attempts'] ?? 5);
        $lockoutMins = (int)($settings['lockout_minutes']    ?? 15);

        if ($this->authModel->countFailedLoginAttempts($identifier, $ip, $lockoutMins) >= $maxAttempts) {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            AuditLogger::auth('student_login_blocked', $identifier);
            return $this->loginError("Too many failed attempts. Please wait {$lockoutMins} minutes.");
        }

        $user = $this->userModel->findByIdentifier($identifier);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            AuditLogger::auth('student_login_failed', $identifier);
            return $this->loginError('Invalid credentials. Please try again.');
        }

        // ── CRITICAL: student portal only ──────────────────────────────────
        if ($user['role'] !== 'student') {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            return $this->loginError('This portal is for students only. Staff must use the main login.');
        }

        if (! $user['is_active']) {
            return $this->loginError('Your account has been deactivated. Please contact the school.');
        }

        // Look up the student record linked to this user account
        $db        = \Config\Database::connect();
        $studentRow = $db->query(
            "SELECT student_id FROM student_data WHERE portal_user_id=? AND tenant_id=? AND st_status=1 LIMIT 1",
            [$user['user_id'], $user['tenant_id'] ?? 1]
        )->getRowArray();

        if (! $studentRow) {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            return $this->loginError('No active student record is linked to this account. Please contact the school administration.');
        }

        // Auto-upgrade bcrypt cost
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $this->userModel->updateUser($user['user_id'], [
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            ]);
        }

        // ── SUCCESS ─────────────────────────────────────────────────────────
        session()->regenerate(true);
        $this->authModel->logAttempt($identifier, $ip, $ua, true);

        session()->set([
            'user_id'           => $user['user_id'],
            'username'          => $user['username'],
            'full_name'         => $user['full_name'],
            'email'             => $user['email'],
            'role'              => 'student',
            'tenant_id'         => $user['tenant_id'] ?? 1,
            'is_developer'      => false,
            'is_superadmin'     => false,
            'campus_id'         => $user['campus_id'],
            'profile_pic'       => $user['profile_pic'],
            'logged_in'         => true,
            '_auth_token'       => bin2hex(random_bytes(32)),
            '_portal'           => 'student',
            'portal_student_id' => (int) $studentRow['student_id'],
        ]);

        $this->authModel->recordUserSession(session_id(), $user['user_id'], $ip, $ua);
        $this->userModel->updateLastLogin($user['user_id'], $ip);
        AuditLogger::auth('student_login', $user['username']);

        return $this->response->setJSON(['status'=>true,'redirect'=>base_url('student')]);
    }

    private function loginError(string $message)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status'=>false,'message'=>$message]);
        }
        return redirect()->back()->with('error', $message)->withInput();
    }
}