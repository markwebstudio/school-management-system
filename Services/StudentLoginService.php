<?php

namespace App\Services;

use App\Models\UserModel;
use App\Models\SystemSettingModel;
use Config\Database;

/**
 * StudentLoginService
 * SAVE TO: app/Services/StudentLoginService.php
 *
 * Central service for all student portal credential operations:
 *  - generateCredentials()    → builds username + password per system settings
 *  - createAccountForStudent() → inserts user + links portal_user_id
 *  - generateBulkAccounts()   → batch create for students without accounts
 *  - resetPassword()          → generate & update password
 *  - toggleAccountStatus()    → activate / deactivate
 *
 * Username formats (student_username_format setting):
 *   'std_id'      → STD1001
 *   'reg_num'     → admission reg number
 *   'auto'        → auto-incrementing STD####
 *
 * Password formats (student_password_format setting):
 *   'random'      → 10-char alphanumeric secure
 *   'dob'         → student's date of birth DDMMYYYY
 *   'reg_num'     → admission number
 *   'custom'      → pattern from student_password_custom setting
 */
class StudentLoginService
{
    private UserModel          $userModel;
    private SystemSettingModel $settingModel;
    private array              $settings = [];

    public function __construct()
    {
        $this->userModel    = new UserModel();
        $this->settingModel = new SystemSettingModel();
        $this->settings     = $this->settingModel->getAll();
    }

    // =========================================================================
    //  PUBLIC API
    // =========================================================================

    /**
     * Create a portal login account for a single student.
     * Returns array with status, message, username, plain_password (for display only).
     */
    public function createAccountForStudent(array $student, bool $forceCreate = false): array
    {
        $tenantId  = $student['tenant_id'] ?? (int) session()->get('tenant_id');
        $studentId = (int) $student['student_id'];

        // Already has an account?
        if (! $forceCreate && ! empty($student['portal_user_id'])) {
            return ['status' => false, 'message' => 'Student already has a login account.'];
        }

        // Check auto-create setting
        if (! $forceCreate && ! $this->isAutoCreateEnabled()) {
            return ['status' => false, 'message' => 'Auto account creation is disabled in settings.'];
        }

        [$username, $plainPassword] = $this->generateCredentials($student);

        // Username uniqueness (globally)
        if ($this->userModel->usernameExists($username)) {
            $username = $username . '_' . substr(uniqid(), -4);
        }

        $userData = [
            'tenant_id'     => $tenantId,
            'campus_id'     => $student['campus_id'] ?? 1,
            'username'      => $username,
            'email'         => $this->buildEmail($student, $username, $tenantId),
            'password_hash' => password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            'full_name'     => $student['student_name'],
            'role'          => 'student',
            'is_active'     => $this->isAutoActivateEnabled() ? 1 : 0,
            'must_change_pwd' => 0,
            'parent_family_id' => null,
        ];

        $db = Database::connect();
        $db->transStart();

        $newUserId = $this->userModel->insertUser($userData);

        if (! $newUserId) {
            $db->transRollback();
            return ['status' => false, 'message' => 'Failed to create user record.'];
        }

        // Link portal_user_id → student_data
        $db->table('student_data')
            ->where('student_id', $studentId)
            ->where('tenant_id',  $tenantId)
            ->update(['portal_user_id' => $newUserId]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return ['status' => false, 'message' => 'Database transaction failed.'];
        }

        AuditLogger::log('StudentLogin', 'account_created', $studentId, $student['reg_num'],
            "Portal account created: username={$username}");

        return [
            'status'         => true,
            'message'        => 'Account created successfully.',
            'user_id'        => $newUserId,
            'username'       => $username,
            'plain_password' => $plainPassword,
            'is_active'      => $userData['is_active'],
        ];
    }

    /**
     * Bulk create accounts for all students without a portal_user_id.
     * Returns summary array.
     */
    public function generateBulkAccounts(int $tenantId, ?int $classId = null, ?int $sectionId = null): array
    {
        $db = Database::connect();

        $builder = $db->table('student_data sd')
            ->select('sd.*')
            ->where('sd.portal_user_id IS NULL')
            ->where('sd.st_status', 1)
            ->where('sd.tenant_id', $tenantId);

        if ($classId)   $builder->where('sd.class_id',   $classId);
        if ($sectionId) $builder->where('sd.section_id', $sectionId);

        $students = $builder->get()->getResultArray();

        $created  = 0;
        $failed   = 0;
        $skipped  = 0;
        $results  = [];

        foreach ($students as $student) {
            $result = $this->createAccountForStudent($student, true);

            if ($result['status']) {
                $created++;
            } else {
                $failed++;
            }

            $results[] = [
                'student_name' => $student['student_name'],
                'reg_num'      => $student['reg_num'],
                'status'       => $result['status'] ? 'created' : 'failed',
                'username'     => $result['username'] ?? '—',
                'message'      => $result['message'],
            ];
        }

        AuditLogger::log('StudentLogin', 'bulk_accounts_generated', null, null,
            "Bulk: created={$created} failed={$failed} tenant={$tenantId}");

        return [
            'total'   => count($students),
            'created' => $created,
            'failed'  => $failed,
            'skipped' => $skipped,
            'details' => $results,
        ];
    }

    /**
     * Reset a student's password.
     * Returns plain_password for display/messaging.
     */
    public function resetPassword(int $userId, ?string $studentRegNum = null): array
    {
        $user = $this->userModel->find($userId);
        if (! $user || $user['role'] !== 'student') {
            return ['status' => false, 'message' => 'Student user account not found.'];
        }

        $plainPassword = $this->generateRandomPassword();

        $this->userModel->updateUser($userId, [
            'password_hash'  => password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            'must_change_pwd'=> 0,
        ]);

        AuditLogger::log('StudentLogin', 'password_reset', $userId, $studentRegNum ?? $user['username'],
            "Password reset by admin");

        return [
            'status'         => true,
            'message'        => 'Password reset successfully.',
            'plain_password' => $plainPassword,
            'username'       => $user['username'],
        ];
    }

    /**
     * Toggle active status for a user.
     */
    public function toggleStatus(int $userId, bool $activate): array
    {
        $user = $this->userModel->find($userId);
        if (! $user || $user['role'] !== 'student') {
            return ['status' => false, 'message' => 'Student account not found.'];
        }

        $this->userModel->updateUser($userId, ['is_active' => $activate ? 1 : 0]);

        $action = $activate ? 'account_activated' : 'account_deactivated';
        AuditLogger::log('StudentLogin', $action, $userId, $user['username']);

        return [
            'status'  => true,
            'message' => $activate ? 'Account activated.' : 'Account deactivated.',
        ];
    }

    /**
     * Generate username + plain password for a student based on system settings.
     */
    public function generateCredentials(array $student): array
    {
        $username = $this->generateUsername($student);
        $password = $this->generatePassword($student);
        return [$username, $password];
    }

    // =========================================================================
    //  PRIVATE HELPERS
    // =========================================================================

    private function generateUsername(array $student): string
    {
        $format = $this->settings['student_username_format'] ?? 'std_id';

        switch ($format) {
            case 'reg_num':
                return preg_replace('/[^a-zA-Z0-9]/', '', $student['reg_num'] ?? 'STD');

            case 'auto':
                // Next sequential number across all student users
                $db  = Database::connect();
                $max = $db->query(
                    "SELECT COALESCE(MAX(CAST(SUBSTRING(username,4) AS UNSIGNED)),1000) AS mx
                     FROM users WHERE role='student' AND username REGEXP '^STD[0-9]+$'"
                )->getRow()->mx ?? 1000;
                return 'STD' . str_pad((int)$max + 1, 4, '0', STR_PAD_LEFT);

            case 'std_id':
            default:
                return 'STD' . str_pad((int)$student['student_id'], 4, '0', STR_PAD_LEFT);
        }
    }

    private function generatePassword(array $student): string
    {
        $format = $this->settings['student_password_format'] ?? 'random';

        switch ($format) {
            case 'dob':
                if (! empty($student['date_birth'])) {
                    return date('dmY', strtotime($student['date_birth']));
                }
                return $this->generateRandomPassword();

            case 'reg_num':
                return preg_replace('/[^a-zA-Z0-9]/', '', $student['reg_num'] ?? '') ?: $this->generateRandomPassword();

            case 'custom':
                $pattern = $this->settings['student_password_custom'] ?? '';
                if ($pattern) {
                    return str_replace(
                        ['{student_id}','{reg_num}','{dob}'],
                        [$student['student_id'],$student['reg_num'],date('dmY',strtotime($student['date_birth']??'now'))],
                        $pattern
                    );
                }
                return $this->generateRandomPassword();

            case 'random':
            default:
                return $this->generateRandomPassword();
        }
    }

    private function generateRandomPassword(int $length = 10): string
    {
        $chars  = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789@#!';
        $result = '';
        // Ensure at least one uppercase, one digit
        $result .= $chars[random_int(0, 25)];         // uppercase
        $result .= (string) random_int(1, 9);          // digit
        $result .= '@';                                 // special
        for ($i = 3; $i < $length; $i++) {
            $result .= $chars[random_int(0, strlen($chars) - 1)];
        }
        // Shuffle
        return str_shuffle($result);
    }

    private function buildEmail(array $student, string $username, int $tenantId): string
    {
        // Use father phone or placeholder — avoids duplicate constraint issues
        $fath = preg_replace('/[^0-9]/', '', $student['fath_num'] ?? '');
        if ($fath) {
            $email = $fath . '@student.local';
        } else {
            $email = $username . '@student.local';
        }
        // Uniqueness guard
        if ($this->userModel->emailExists($email)) {
            $email = $username . '_' . substr(uniqid(), -4) . '@student.local';
        }
        return $email;
    }

    private function isAutoCreateEnabled(): bool
    {
        return ($this->settings['student_auto_create'] ?? '1') === '1';
    }

    private function isAutoActivateEnabled(): bool
    {
        return ($this->settings['student_auto_activate'] ?? '1') === '1';
    }
}