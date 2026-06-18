<?php

namespace App\Controllers;

use App\Models\AuthModel;
use App\Models\UserModel;
use App\Models\SystemSettingModel;
use App\Models\schoolRegModel;
use App\Models\FooterSettingModel;
use App\Services\AuditLogger;

/**
 * ParentAuthCont — Dedicated Login Controller for Parent Portal
 *
 * Completely separate from the staff login (mws-secure-access-portal).
 * Only accepts users whose role === 'parent'.
 *
 * Routes:
 *   GET  parent/login   → Login()
 *   POST parent/login   → DoLogin()
 *   GET  parent/logout  → handled by ParentPortalCont::Logout()
 *
 * File: app/Controllers/ParentAuthCont.php
 */
class ParentAuthCont extends BaseController
{
    protected AuthModel         $authModel;
    protected UserModel         $userModel;
    protected SystemSettingModel $sysModel;
    protected schoolRegModel    $schoolModel;
    protected FooterSettingModel $footerModel;

    public function __construct()
    {
        $this->authModel   = new AuthModel();
        $this->userModel   = new UserModel();
        $this->sysModel    = new SystemSettingModel();
        $this->schoolModel = new schoolRegModel();
        $this->footerModel = new FooterSettingModel();

        helper(['url', 'form', 'cookie']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  SHOW LOGIN PAGE
    // ─────────────────────────────────────────────────────────────────────────

    public function Login()
    {
        // Already logged in as parent? → redirect to portal
        if (session()->get('logged_in') && session()->get('role') === 'parent') {
            return redirect()->to(base_url('parent'));
        }

        $school = $this->schoolModel->getSchoolRegistrations();
        $footer = $this->footerModel->getFooter();

        return view('parent/login', [
            'title'  => 'Parent Portal — ' . ($school['schl_name'] ?? 'School'),
            'school' => $school,
            'footer' => $footer,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PROCESS LOGIN
    // ─────────────────────────────────────────────────────────────────────────

    public function DoLogin()
    {
        $request    = $this->request;
        $ip         = $request->getIPAddress();
        $ua         = substr($request->getUserAgent()->getAgentString(), 0, 300);
        $identifier = trim($request->getPost('identifier') ?? '');
        $password   = trim($request->getPost('password')   ?? '');

        if (empty($identifier) || empty($password)) {
            return $this->loginError('Username/phone and password are required.');
        }

        // ── Brute-force guard (reuses same table as staff login) ──────────────
        $settings    = $this->sysModel->getAll();
        $maxAttempts = (int) ($settings['max_login_attempts'] ?? 5);
        $lockoutMins = (int) ($settings['lockout_minutes']    ?? 15);

        $failCount = $this->authModel->countFailedLoginAttempts($identifier, $ip, $lockoutMins);
        if ($failCount >= $maxAttempts) {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            AuditLogger::auth('parent_login_blocked', $identifier);
            return $this->loginError("Too many failed attempts. Please wait {$lockoutMins} minutes.");
        }

        // ── Find user ─────────────────────────────────────────────────────────
        $user = $this->userModel->findByIdentifier($identifier);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            AuditLogger::auth('parent_login_failed', $identifier);
            return $this->loginError('Invalid credentials. Please try again.');
        }

        // ── CRITICAL: Parent portal ONLY accepts role === 'parent' ────────────
        if ($user['role'] !== 'parent') {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            AuditLogger::auth('parent_login_wrong_role', $identifier);
            return $this->loginError('This portal is for parents only. Staff must use the main login.');
        }

        // ── Account active? ───────────────────────────────────────────────────
        if (! $user['is_active']) {
            return $this->loginError('Your account has been deactivated. Please contact the school.');
        }

        // ── Auto-upgrade bcrypt cost ──────────────────────────────────────────
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $this->userModel->updateUser($user['user_id'], [
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            ]);
        }

        // ── SUCCESS ───────────────────────────────────────────────────────────
        session()->regenerate(true);

        $this->authModel->logAttempt($identifier, $ip, $ua, true);

        session()->set([
            'user_id'       => $user['user_id'],
            'username'      => $user['username'],
            'full_name'     => $user['full_name'],
            'email'         => $user['email'],
            'role'          => 'parent',                // hardcoded — extra safety
            'tenant_id'     => $user['tenant_id'] ?? 1,
            'is_developer'  => false,
            'is_superadmin' => false,
            'campus_id'     => $user['campus_id'],
            'profile_pic'   => $user['profile_pic'],
            'logged_in'     => true,
            '_auth_token'   => bin2hex(random_bytes(32)),
            '_portal'       => 'parent',               // flag to distinguish from staff portal
        ]);

        $this->authModel->recordUserSession(session_id(), $user['user_id'], $ip, $ua);
        $this->userModel->updateLastLogin($user['user_id'], $ip);

        AuditLogger::auth('parent_login', $user['username']);

        return $this->response->setJSON([
            'status'   => true,
            'redirect' => base_url('parent'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function loginError(string $message)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => $message]);
        }
        return redirect()->back()->with('error', $message)->withInput();
    }
}