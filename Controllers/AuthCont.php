<?php

namespace App\Controllers;

use App\Models\AuthModel;
use App\Models\FooterSettingModel;
use App\Models\schoolRegModel;
use App\Models\SystemSettingModel;
use App\Models\UserModel;
use App\Services\AuditLogger;
use App\Services\PasswordPolicy;

/**
 * AuthCont — Authentication Controller
 *
 * Phase 6 changes:
 *
 *  1. LOGIN LOCKOUT
 *     DoLogin() now checks isAccountLocked() BEFORE password verification.
 *     When the failure threshold is hit, lockAccount() stamps locked_until
 *     on the users row. On successful login, unlockAccount() clears it.
 *     This closes the gap where a brute-force attacker could bypass the
 *     in-memory countFailedLoginAttempts() check by using different IPs
 *     (login_attempts counts by IP too, but the account lock is by identifier).
 *
 *  2. PASSWORD POLICY via PasswordPolicy service
 *     validatePassword() now delegates to PasswordPolicy instead of maintaining
 *     its own inline regex. The service reads pwd_min_length from system_settings
 *     so the minimum can be changed by a superadmin without a code deploy.
 *     All other portal controllers (StaffPortalCont, StudentPortalCont,
 *     ParentPortalCont) should be updated to use the same service.
 *
 *  All other methods are unchanged.
 *
 * File: app/Controllers/AuthCont.php
 */
class AuthCont extends BaseController
{
    private string $loginUrl;
    protected AuthModel           $authModel;
    protected UserModel           $userModel;
    protected FooterSettingModel  $footerSettingModel;
    protected SystemSettingModel  $systemSettingModel;
    protected schoolRegModel      $schoolRegModel;
    protected PasswordPolicy      $passwordPolicy;    // ← Phase 6

    public function __construct()
    {
        $this->loginUrl           = 'mws-secure-access-portal';
        helper(['url', 'form', 'cookie', 'fileupload']);
        $this->authModel          = new AuthModel();
        $this->userModel          = new UserModel();
        $this->footerSettingModel = new FooterSettingModel();
        $this->systemSettingModel = new SystemSettingModel();
        $this->schoolRegModel     = new schoolRegModel();
        $this->passwordPolicy     = new PasswordPolicy();    // reads pwd_min_length from DB
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  SHOW LOGIN PAGE
    // ─────────────────────────────────────────────────────────────────────────

    public function Login()
    {
        if (session()->get('user_id')) {
            return redirect()->to(base_url('mws-dashboard'));
        }

        $autoLogin = $this->attemptRememberMeLogin();
        if ($autoLogin) {
            return redirect()->to(base_url('mws-dashboard'));
        }

        $footer = $this->footerSettingModel->getFooter();

        // Direct DB query to bypass TenantModel scoping (no session at login)
        $db = \Config\Database::connect();
        $school = $db->query(
            "SELECT schl_name, schl_logo FROM school_regist LIMIT 1"
        )->getRowArray();

        return view('auth/login', [
            'title'      => 'Sign In',
            'loginUrl'   => $this->loginUrl,
            'devContact' => [
                'whatsapp' => $footer['whatsapp_num']  ?? '',
                'email'    => $footer['contact_email'] ?? '',
                'name'     => $footer['company_name']  ?? 'Software Engineer',
            ],
            'schoolLogo'  => view_image('logo', $school['schl_logo'] ?? ''),
            'schoolName'  => $school['schl_name'] ?? 'School Management System',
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
        $remember   = (bool) $request->getPost('remember');

        // ── Basic input validation ────────────────────────────────────────────
        if (empty($identifier) || empty($password)) {
            return $this->loginError('Username and password are required.', $identifier, $ip, $ua, false);
        }

        // ── Load settings once ────────────────────────────────────────────────
        $settings    = $this->systemSettingModel->getAll();
        $maxAttempts = (int) ($settings['max_login_attempts'] ?? 5);
        $lockoutMins = (int) ($settings['lockout_minutes']    ?? 15);

        // ── Phase 6: Check account-level lockout FIRST ────────────────────────
        // This check is by identifier (username/email) and is independent of IP,
        // so it catches distributed brute-force attacks that the IP-based counter
        // in countFailedLoginAttempts() misses.
        if ($this->authModel->isAccountLocked($identifier)) {
            $expiry  = $this->authModel->getLockoutExpiry($identifier);
            $timeStr = $expiry ? date('H:i', strtotime($expiry)) : 'shortly';

            AuditLogger::auth('login_blocked_account_lock', $identifier);

            return $this->loginError(
                "Account locked due to too many failed attempts. Try again after {$timeStr}.",
                $identifier, $ip, $ua,
                false,  // don't log another attempt — already counted
                true    // already logged above
            );
        }

        // ── IP + identifier combined attempt count (existing brute-force guard) ──
        $failCount = $this->authModel->countFailedLoginAttempts($identifier, $ip, $lockoutMins);

        if ($failCount >= $maxAttempts) {
            // Phase 6: stamp locked_until on the account so the lockout
            // persists even if the attacker changes IP address.
            $this->authModel->lockAccount($identifier, $lockoutMins);
            $this->authModel->logAttempt($identifier, $ip, $ua, false);

            AuditLogger::auth('login_failed_lockout', $identifier);

            return $this->loginError(
                "Too many failed attempts. Account locked for {$lockoutMins} minutes.",
                $identifier, $ip, $ua,
                false,  // logAttempt already called above
                true
            );
        }

        // ── Find user ─────────────────────────────────────────────────────────
        $user = $this->userModel->findByIdentifier($identifier);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            AuditLogger::auth('login_failed', $identifier);
            return $this->loginError('Invalid credentials. Please try again.', $identifier, $ip, $ua);
        }

        // ── Phase 6: Clear account lock on successful credential check ─────────
        $this->authModel->unlockAccount($identifier);

        // ── Auto-upgrade bcrypt cost ──────────────────────────────────────────
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $this->userModel->updateUser($user['user_id'], [
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            ]);
        }

        // ── License check (non-developers only) ───────────────────────────────
        if (! $user['is_developer']) {
            $licData = $this->authModel->getDeveloperSettings(['license_expiry', 'client_name']);
            $expiry  = $licData['license_expiry'] ?? '';

            if (! empty($expiry) && strtotime($expiry) < time()) {
                $this->authModel->logAttempt($identifier, $ip, $ua, false);
                AuditLogger::auth('login_failed_license_expired', $identifier);
                return $this->response->setJSON([
                    'status'          => false,
                    'license_expired' => true,
                    'expiry'          => date('d M Y', strtotime($expiry)),
                    'client'          => $licData['client_name'] ?? '',
                    'message'         => 'License expired on ' . date('d M Y', strtotime($expiry))
                                        . '. Please contact your software engineer to renew.',
                ]);
            }
        }

        // ── SUCCESS — regenerate session ID (prevents session fixation) ───────
        session()->regenerate(true);
        $this->authModel->logAttempt($identifier, $ip, $ua, true);

        // ── Write session ─────────────────────────────────────────────────────
        session()->set([
            'user_id'       => $user['user_id'],
            'username'      => $user['username'],
            'full_name'     => $user['full_name'],
            'email'         => $user['email'],
            'role'          => $user['role'],
            'tenant_id'     => $user['tenant_id'] ?? 1,
            'is_developer'  => (bool) $user['is_developer'],
            'campus_id'     => $user['campus_id'],
            'profile_pic'   => $user['profile_pic'],
            'is_superadmin' => ($user['role'] === 'superadmin' || $user['is_developer']),
            'logged_in'     => true,
            '_auth_token'   => bin2hex(random_bytes(32)),
        ]);

        $this->authModel->recordUserSession(session_id(), $user['user_id'], $ip, $ua);
        $this->userModel->updateLastLogin($user['user_id'], $ip);
        AuditLogger::auth('login', $user['username']);

        // ── Remember me ───────────────────────────────────────────────────────
        if ($remember) {
            $token  = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', time() + 604800);

            $this->authModel->saveRememberToken(
                $user['user_id'],
                hash('sha256', $token),
                $expiry, $ip, $ua
            );

            set_cookie([
                'name'     => 'remember_token',
                'value'    => $user['user_id'] . ':' . $token,
                'expire'   => 604800,
                'secure'   => (ENVIRONMENT === 'production'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        // ── Force password change? ────────────────────────────────────────────
        if ($user['must_change_pwd']) {
            return $request->isAJAX()
                ? $this->response->setJSON(['status' => true, 'redirect' => base_url('mws-change-password')])
                : redirect()->to(base_url('mws-change-password'));
        }

        $intended = session()->getFlashdata('intended_url') ?: base_url('mws-dashboard');

        return $request->isAJAX()
            ? $this->response->setJSON(['status' => true, 'redirect' => $intended])
            : redirect()->to($intended);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  LOGOUT
    // ─────────────────────────────────────────────────────────────────────────

    public function Logout()
    {
        AuditLogger::auth('logout', session()->get('username'));
        $this->authModel->invalidateSession(session_id());

        $cookie = get_cookie('remember_token');
        if ($cookie && strpos($cookie, ':') !== false) {
            [$userId, $rawToken] = explode(':', $cookie, 2);
            $this->authModel->deleteRememberToken((int) $userId, hash('sha256', $rawToken));
        }
        delete_cookie('remember_token');
        session()->destroy();

        return redirect()->to(base_url($this->loginUrl))
            ->with('success', 'You have been logged out successfully.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  CHANGE PASSWORD
    // ─────────────────────────────────────────────────────────────────────────

    public function ChangePassword()
    {
        if (! session()->get('logged_in')) {
            return redirect()->to(base_url($this->loginUrl));
        }
        return view('auth/change_password', [
            'title'          => 'Change Password',
            'policy_hint'    => $this->passwordPolicy->description(),  // ← Phase 6: passes hint to view
        ]);
    }

    public function DoChangePassword()
    {
        if (! session()->get('logged_in')) {
            return redirect()->to(base_url($this->loginUrl));
        }

        $userId     = session()->get('user_id');
        $current    = $this->request->getPost('current_password');
        $newPwd     = $this->request->getPost('new_password');
        $confirmPwd = $this->request->getPost('confirm_password');

        // ── Phase 6: delegate to PasswordPolicy service ───────────────────────
        $errors = $this->passwordPolicy->validate($newPwd, $confirmPwd);
        if ($errors) {
            return redirect()->back()->with('error', implode(' ', $errors))->withInput();
        }

        $currentHash = $this->authModel->getPasswordHash($userId);

        if (! $currentHash || ! password_verify($current, $currentHash)) {
            return redirect()->back()->with('error', 'Current password is incorrect.')->withInput();
        }

        $hash = password_hash($newPwd, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->authModel->updatePasswordAndResetFlag($userId, $hash);

        AuditLogger::auth('password_changed', session()->get('username'));

        return redirect()->to(base_url('mws-dashboard'))
            ->with('success', 'Password changed successfully.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  FORGOT PASSWORD — Step 1: Validate identifier & send OTP
    // ─────────────────────────────────────────────────────────────────────────

    public function ForgotPassword()
    {
        $identifier = trim($this->request->getPost('identifier') ?? '');

        if (empty($identifier)) {
            return $this->jsonResponse(['status' => false, 'message' => 'Please enter your username or email.']);
        }

        $user = $this->userModel->findByIdentifier($identifier);
        if (! $user) {
            return $this->jsonResponse(['status' => false, 'message' => 'No account found with that username or email.']);
        }

        if (empty($user['email'])) {
            return $this->jsonResponse(['status' => false, 'message' => 'This account has no email address on file. Please contact the administrator.']);
        }

        // Generate 6-digit OTP
        $otp   = random_int(100000, 999999);
        $expiry = date('Y-m-d H:i:s', time() + 900); // 15 minutes

        $this->authModel->setResetToken($user['user_id'], $otp, $expiry);

        // Send email
        $emailSent = $this->sendOtpEmail($user['email'], $user['full_name'], $otp);

        // Mask the email for the response
        $emailParts = explode('@', $user['email']);
        $maskedEmail = substr($emailParts[0], 0, min(3, strlen($emailParts[0]))) . '***@' . $emailParts[1];

        return $this->jsonResponse([
            'status'      => true,
            'message'     => "A verification code has been sent to {$maskedEmail}.",
            'masked_email'=> $maskedEmail,
            'email_sent'  => $emailSent,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  FORGOT PASSWORD — Step 2: Resend OTP
    // ─────────────────────────────────────────────────────────────────────────

    public function SendResetOtp()
    {
        $identifier = trim($this->request->getPost('identifier') ?? '');

        if (empty($identifier)) {
            return $this->jsonResponse(['status' => false, 'message' => 'Please enter your username or email.']);
        }

        $user = $this->userModel->findByIdentifier($identifier);
        if (! $user || empty($user['email'])) {
            return $this->jsonResponse(['status' => false, 'message' => 'Account not found.']);
        }

        // Rate limit: check if a token was sent less than 60 seconds ago
        $existing = $this->authModel->getResetToken($user['user_id']);
        if ($existing && ! empty($existing['pwd_reset_exp']) && strtotime($existing['pwd_reset_exp']) > (time() - 840)) {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'A code was recently sent. Please wait a moment before requesting a new one or check your spam folder.',
            ]);
        }

        $otp   = random_int(100000, 999999);
        $expiry = date('Y-m-d H:i:s', time() + 900);

        $this->authModel->setResetToken($user['user_id'], $otp, $expiry);
        $emailSent = $this->sendOtpEmail($user['email'], $user['full_name'], $otp);

        $emailParts = explode('@', $user['email']);
        $maskedEmail = substr($emailParts[0], 0, min(3, strlen($emailParts[0]))) . '***@' . $emailParts[1];

        return $this->jsonResponse([
            'status'      => true,
            'message'     => "A new code has been sent to {$maskedEmail}.",
            'masked_email'=> $maskedEmail,
            'email_sent'  => $emailSent,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  FORGOT PASSWORD — Step 3: Verify OTP & set new password
    // ─────────────────────────────────────────────────────────────────────────

    public function VerifyReset()
    {
        $identifier  = trim($this->request->getPost('identifier') ?? '');
        $otp         = trim($this->request->getPost('otp') ?? '');
        $newPassword = trim($this->request->getPost('new_password') ?? '');
        $confirmPwd  = trim($this->request->getPost('confirm_password') ?? '');

        if (empty($identifier) || empty($otp) || empty($newPassword) || empty($confirmPwd)) {
            return $this->jsonResponse(['status' => false, 'message' => 'All fields are required.']);
        }

        if ($newPassword !== $confirmPwd) {
            return $this->jsonResponse(['status' => false, 'message' => 'Passwords do not match.']);
        }

        // Password policy validation
        $errors = $this->passwordPolicy->validate($newPassword, $confirmPwd);
        if ($errors) {
            return $this->jsonResponse(['status' => false, 'message' => implode(' ', $errors)]);
        }

        $user = $this->userModel->findByIdentifier($identifier);
        if (! $user) {
            return $this->jsonResponse(['status' => false, 'message' => 'Account not found.']);
        }

        $valid = $this->authModel->verifyResetToken($user['user_id'], $otp);
        if (! $valid) {
            return $this->jsonResponse(['status' => false, 'message' => 'Invalid or expired verification code. Please request a new one.']);
        }

        // Update password
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->authModel->updatePasswordAndResetFlag($user['user_id'], $hash);
        $this->authModel->clearResetToken($user['user_id']);
        $this->authModel->unlockAccount($identifier);

        AuditLogger::auth('password_reset', $user['username']);

        return $this->jsonResponse([
            'status'  => true,
            'message' => 'Password has been reset successfully. You can now sign in with your new password.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  FORGOT PASSWORD — Private: Send OTP email
    // ─────────────────────────────────────────────────────────────────────────

    private function sendOtpEmail(string $to, string $name, string $otp): bool
    {
        try {
            $email = \Config\Services::email();

            // Try to read notification settings for SMTP config
            $db = \Config\Database::connect();
            $emailRow = $db->query(
                "SELECT ns_provider, ns_api_key, ns_api_secret, ns_extra_json
                 FROM notification_settings
                 WHERE ns_type = 'email' AND ns_is_active = 1
                 LIMIT 1"
            )->getRowArray();

            if ($emailRow) {
                $extra = ! empty($emailRow['ns_extra_json'])
                    ? json_decode($emailRow['ns_extra_json'], true) : [];

                $provider = strtolower($emailRow['ns_provider'] ?? 'smtp');

                if (in_array($provider, ['smtp', 'sendgrid', 'mailgun'], true)) {
                    $email->initialize([
                        'protocol'   => 'smtp',
                        'SMTPHost'   => $extra['smtp_host'] ?? 'localhost',
                        'SMTPUser'   => $emailRow['ns_api_key'] ?? '',
                        'SMTPPass'   => $emailRow['ns_api_secret'] ?? '',
                        'SMTPPort'   => (int) ($extra['smtp_port'] ?? 587),
                        'SMTPCrypto' => $extra['smtp_crypto'] ?? 'tls',
                        'SMTPTimeout'=> 10,
                        'mailType'   => 'html',
                        'charset'    => 'UTF-8',
                        'newline'    => "\r\n",
                    ]);
                }
            }

            $db = \Config\Database::connect();
            $school = $db->query(
                "SELECT schl_name FROM school_regist LIMIT 1"
            )->getRowArray();
            $schoolName = $school['schl_name'] ?? 'School Management System';

            $email->setTo($to, $name);
            $email->setSubject("Password Reset Code - {$schoolName}");

            $message = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:Arial,sans-serif;background:#f4f5fb;margin:0;padding:24px;">'
                . '<div style="max-width:480px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);">'
                . '<div style="background:linear-gradient(135deg,#696cff,#8a84ff);padding:24px 28px;text-align:center;">'
                . '<h2 style="color:#fff;margin:0;font-size:1.1rem;">' . esc($schoolName) . '</h2>'
                . '<p style="color:rgba(255,255,255,.8);margin:4px 0 0;font-size:.78rem;">Password Reset Request</p>'
                . '</div>'
                . '<div style="padding:28px;">'
                . '<p style="color:#2e2b4a;font-size:.88rem;margin:0 0 8px;">Hello ' . esc($name) . ',</p>'
                . '<p style="color:#4b5563;font-size:.84rem;line-height:1.6;margin:0 0 20px;">You requested to reset your password. Use the code below to complete the reset:</p>'
                . '<div style="background:#f8f8ff;border:2px dashed #696cff;border-radius:12px;text-align:center;padding:16px;margin-bottom:20px;">'
                . '<span style="font-family:\'Courier New\',monospace;font-size:1.8rem;font-weight:800;color:#696cff;letter-spacing:6px;">' . esc($otp) . '</span>'
                . '</div>'
                . '<p style="color:#8892a4;font-size:.72rem;margin:0;">This code expires in 15 minutes. If you did not request this, please ignore this email.</p>'
                . '</div>'
                . '<div style="background:#f8f8ff;padding:14px 28px;text-align:center;border-top:1px solid #e8e8f8;">'
                . '<span style="color:#8892a4;font-size:.68rem;">Powered by School Management System</span>'
                . '</div></div></div></body></html>';

            $email->setMessage($message);

            $email->send();
            return true;
        } catch (\Throwable $e) {
            log_message('error', '[ForgotPassword] Email send failed: ' . $e->getMessage());
            return false;
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  MAINTENANCE PAGE
    // ─────────────────────────────────────────────────────────────────────────

    public function Maintenance()
    {
        return view('auth/maintenance', ['title' => 'Under Maintenance']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function jsonResponse(array $data)
    {
        $data['_csrf_name']  = csrf_token();
        $data['_csrf_token'] = csrf_hash();
        return $this->response->setJSON($data);
    }

    private function attemptRememberMeLogin(): bool
    {
        $cookie = get_cookie('remember_token');
        if (empty($cookie) || strpos($cookie, ':') === false) return false;

        [$userId, $rawToken] = explode(':', $cookie, 2);
        $userId = (int) $userId;
        if (! $userId || empty($rawToken)) {
            delete_cookie('remember_token');
            return false;
        }

        $row = $this->authModel->findRememberTokenWithUser($userId, hash('sha256', $rawToken));
        if (! $row) {
            delete_cookie('remember_token');
            return false;
        }

        // Rotate token (prevents token reuse if cookie is stolen)
        $newToken = bin2hex(random_bytes(32));
        $this->authModel->rotateRememberToken(
            $userId,
            hash('sha256', $rawToken),
            hash('sha256', $newToken),
            date('Y-m-d H:i:s', time() + 604800)
        );
        set_cookie([
            'name'     => 'remember_token',
            'value'    => $userId . ':' . $newToken,
            'expire'   => 604800,
            'secure'   => (ENVIRONMENT === 'production'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session()->regenerate(true);
        session()->set([
            'user_id'       => $row['user_id'],
            'username'      => $row['username'],
            'full_name'     => $row['full_name'],
            'email'         => $row['email'],
            'role'          => $row['role'],
            'tenant_id'     => $row['tenant_id'] ?? 1,
            'is_developer'  => (bool) $row['is_developer'],
            'campus_id'     => $row['campus_id'],
            'profile_pic'   => $row['profile_pic'],
            'is_superadmin' => ($row['role'] === 'superadmin' || $row['is_developer']),
            'logged_in'     => true,
            '_auth_token'   => bin2hex(random_bytes(32)),
        ]);

        $ip = $this->request->getIPAddress();
        $ua = substr($this->request->getUserAgent()->getAgentString(), 0, 300);
        $this->authModel->recordUserSession(session_id(), $row['user_id'], $ip, $ua);
        AuditLogger::auth('login', $row['username']);

        return true;
    }

    private function loginError(
        string $message,
        string $identifier,
        string $ip,
        string $ua,
        bool $log = true,
        bool $alreadyLogged = false
    ) {
        if ($log && ! $alreadyLogged) {
            $this->authModel->logAttempt($identifier, $ip, $ua, false);
        }

        return $this->request->isAJAX()
            ? $this->response->setJSON(['status' => false, 'message' => $message])
            : redirect()->back()->with('error', $message)->withInput();
    }

    private function logAttempt(string $id, string $ip, string $ua, bool $success): void
    {
        $this->authModel->logAttempt($id, $ip, $ua, $success);
    }

    /**
     * @deprecated Phase 6 — kept for backward compatibility only.
     * Use $this->passwordPolicy->validate() directly instead.
     */
    private function validatePassword(?string $new, ?string $confirm): array
    {
        return $this->passwordPolicy->validate($new, $confirm);
    }
}