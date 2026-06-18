<?php

namespace App\Controllers;

use App\Models\AuthModel;
use App\Models\UserModel;
use App\Models\SystemSettingModel;
use App\Models\schoolRegModel;
use App\Models\FooterSettingModel;
use App\Services\AuditLogger;

/**
 * StaffAuthCont — Dedicated Login / Logout for the Staff Self-Service Portal
 *
 * Mirrors StudentAuthCont exactly. Staff members are stored in hr_staff with
 * a linked users row (role = 'staff').  The user row must have a
 * portal_staff_id (or we link via hr_staff.user_id if that column exists).
 *
 * Routes (add to Routes.php BEFORE the staffauth-protected group):
 *   GET  staff/login  → Login()
 *   POST staff/login  → DoLogin()
 *
 * File: app/Controllers/StaffAuthCont.php
 */
class StaffAuthCont extends BaseController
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

    // ── GET staff/login ───────────────────────────────────────────────────────

    public function Login()
    {
        // Already logged-in staff → go home
        if (session()->get('logged_in') && session()->get('role') === 'staff') {
            return redirect()->to(base_url('staff'));
        }

        return view('staff_portal/login', [
            'title'  => 'Staff Portal — ' . ($this->schoolModel->getSchoolRegistrations()['schl_name'] ?? 'School'),
            'school' => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    // ── POST staff/login ──────────────────────────────────────────────────────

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

        // ── Brute-force protection ────────────────────────────────────────────
        $settings    = $this->sysModel->getAll();
        $maxAttempts = (int) ($settings['max_login_attempts'] ?? 5);
        $lockoutMins = (int) ($settings['lockout_minutes']    ?? 15);

        if ($this->authModel->countFailedLoginAttempts($identifier, $ip, $lockoutMins) >= $maxAttempts) {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            AuditLogger::auth('staff_portal_login_blocked', $identifier);
            return $this->loginError("Too many failed attempts. Please wait {$lockoutMins} minutes.");
        }

        // ── Verify credentials ────────────────────────────────────────────────
        $user = $this->userModel->findByIdentifier($identifier);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            AuditLogger::auth('staff_portal_login_failed', $identifier);
            return $this->loginError('Invalid credentials. Please try again.');
        }

        // ── CRITICAL: staff-role only ─────────────────────────────────────────
        if ($user['role'] !== 'staff') {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            return $this->loginError('This portal is for staff only. Admin users must use the main login.');
        }

        if (! $user['is_active']) {
            return $this->loginError('Your account has been deactivated. Please contact administration.');
        }

        // ── Find linked hr_staff record ───────────────────────────────────────
        $db       = \Config\Database::connect();
        $tenantId = $user['tenant_id'] ?? 1;

        $staffRow = $db->query(
            "SELECT staff_id, full_name, profile_pic, dept_id, desig_id, campus_id
             FROM hr_staff
             WHERE user_id   = ?
               AND tenant_id = ?
               AND status    = 'Active'
             LIMIT 1",
            [$user['user_id'], $tenantId]
        )->getRowArray();

        if (! $staffRow) {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
            return $this->loginError(
                'No active staff record is linked to this account. Please contact administration.'
            );
        }

        // ── Auto-upgrade bcrypt cost ──────────────────────────────────────────
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $this->userModel->updateUser($user['user_id'], [
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            ]);
        }

        // ── SUCCESS — create session ──────────────────────────────────────────
        session()->regenerate(true);
        $this->authModel->logAttempt($identifier, $ip, $ua, true);

        session()->set([
            'user_id'          => $user['user_id'],
            'username'         => $user['username'],
            'full_name'        => $staffRow['full_name'] ?: $user['full_name'],
            'email'            => $user['email'],
            'role'             => 'staff',
            'tenant_id'        => $tenantId,
            'campus_id'        => $staffRow['campus_id'] ?? $user['campus_id'],
            'is_developer'     => false,
            'is_superadmin'    => false,
            'profile_pic'      => $staffRow['profile_pic'] ?? $user['profile_pic'],
            'logged_in'        => true,
            '_auth_token'      => bin2hex(random_bytes(32)),
            '_portal'          => 'staff',
            'portal_staff_id'  => (int) $staffRow['staff_id'],
        ]);

        $this->authModel->recordUserSession(session_id(), $user['user_id'], $ip, $ua);
        $this->userModel->updateLastLogin($user['user_id'], $ip);
        AuditLogger::auth('staff_portal_login', $user['username']);

        return $this->response->setJSON(['status' => true, 'redirect' => base_url('staff')]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function loginError(string $message)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => $message]);
        }
        return redirect()->back()->with('error', $message)->withInput();
    }
}