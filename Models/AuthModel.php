<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * AuthModel — Phase 6 updated
 *
 * Phase 6 additions:
 *  1. isAccountLocked(string $identifier): bool
 *     Checks users.locked_until. Returns true if the field is set and in the future.
 *     Called by AuthCont::DoLogin() BEFORE password verification so a locked
 *     account gets the lockout message regardless of what password is submitted.
 *
 *  2. lockAccount(string $identifier, int $minutes): void
 *     Sets users.locked_until to NOW() + $minutes after the threshold is hit.
 *     Scoped to the users table by identifier (username or email).
 *
 *  3. unlockAccount(string $identifier): void
 *     Clears users.locked_until = NULL.
 *     Called on successful login so honest users aren't left locked out after
 *     the time has technically passed.
 *
 *  4. getLockoutExpiry(string $identifier): ?string
 *     Returns the locked_until value as a formatted string for the error message.
 *     Returns null if the account is not locked.
 *
 * All existing methods are unchanged.
 *
 * File: app/Models/AuthModel.php
 */
class AuthModel extends Model
{
    protected $table      = 'users';
    protected $primaryKey = 'user_id';
    protected $allowedFields = [
        'username', 'email', 'password_hash', 'is_active',
        'is_developer', 'role', 'campus_id', 'full_name',
        'profile_pic', 'must_change_pwd', 'last_login',
        'last_login_ip', 'login_count', 'locked_until',  // ← ADDED Phase 6
    ];

    // =========================================================================
    //  EXISTING METHODS — unchanged
    // =========================================================================

    public function countFailedLoginAttempts(string $identifier, string $ip, int $lockoutMins): int
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS cnt FROM login_attempts
             WHERE (identifier = ? OR ip_address = ?)
               AND success = 0
               AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)",
            [$identifier, $ip, $lockoutMins]
        )->getRow();

        return $row ? (int) $row->cnt : 0;
    }

    public function logAttempt(string $identifier, string $ip, string $ua, bool $success): void
    {
        $this->db->query(
            "INSERT INTO login_attempts (identifier, ip_address, user_agent, success)
             VALUES (?, ?, ?, ?)",
            [$identifier, $ip, $ua, $success ? 1 : 0]
        );
    }

    public function recordUserSession(string $sessionId, int $userId, string $ip, string $ua): void
    {
        $this->db->query(
            "INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE last_activity = NOW(), is_valid = 1",
            [$sessionId, $userId, $ip, $ua]
        );
    }

    public function invalidateSession(string $sessionId): void
    {
        $this->db->query(
            "UPDATE user_sessions SET is_valid = 0 WHERE session_id = ?",
            [$sessionId]
        );
    }

    public function saveRememberToken(int $userId, string $tokenHash, string $expiry, string $ip, string $ua): void
    {
        $this->db->query(
            "INSERT INTO remember_tokens (user_id, token_hash, expires_at, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                 token_hash = VALUES(token_hash),
                 expires_at = VALUES(expires_at),
                 ip_address = VALUES(ip_address),
                 created_at = NOW()",
            [$userId, $tokenHash, $expiry, $ip, $ua]
        );
    }

    public function deleteRememberToken(int $userId, string $tokenHash): void
    {
        $this->db->query(
            "DELETE FROM remember_tokens WHERE user_id = ? AND token_hash = ?",
            [$userId, $tokenHash]
        );
    }

    public function findRememberTokenWithUser(int $userId, string $tokenHash): ?array
    {
        return $this->db->query(
            "SELECT rt.*, u.*
             FROM remember_tokens rt
             JOIN users u ON u.user_id = rt.user_id
             WHERE rt.user_id    = ?
               AND rt.token_hash = ?
               AND rt.expires_at > NOW()
               AND u.is_active   = 1
             LIMIT 1",
            [$userId, $tokenHash]
        )->getRowArray();
    }

    public function rotateRememberToken(int $userId, string $oldHash, string $newHash, string $expiry): void
    {
        $this->db->query(
            "UPDATE remember_tokens SET token_hash = ?, expires_at = ?, created_at = NOW()
             WHERE user_id = ? AND token_hash = ?",
            [$newHash, $expiry, $userId, $oldHash]
        );
    }

    public function getPasswordHash(int $userId): ?string
    {
        $row = $this->db->query(
            "SELECT password_hash FROM users WHERE user_id = ?",
            [$userId]
        )->getRowArray();

        return $row['password_hash'] ?? null;
    }

    public function updatePasswordAndResetFlag(int $userId, string $hash): void
    {
        $this->db->query(
            "UPDATE users SET password_hash = ?, must_change_pwd = 0 WHERE user_id = ?",
            [$hash, $userId]
        );
    }

    public function getDeveloperSettings(array $keys): array
    {
        $rows = $this->db->table('developer_settings')
            ->select('ds_key, ds_value')
            ->whereIn('ds_key', $keys)
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $out[$row['ds_key']] = $row['ds_value'];
        }
        return $out;
    }

    // =========================================================================
    //  PHASE 6 — Account lockout methods
    // =========================================================================

    /**
     * Return true when the account identified by username/email is currently locked.
     *
     * A locked account has locked_until set to a datetime in the future.
     * A past locked_until or NULL means the account is not locked.
     *
     * Called BEFORE password verification in DoLogin() so the lockout message
     * fires regardless of the submitted password.
     *
     * @param string $identifier  Username or email — matched the same way as login.
     */
    public function isAccountLocked(string $identifier): bool
    {
        $row = $this->db->query(
            "SELECT locked_until FROM users
             WHERE (username = ? OR email = ?)
               AND locked_until IS NOT NULL
               AND locked_until > NOW()
             LIMIT 1",
            [$identifier, $identifier]
        )->getRowArray();

        return ! empty($row);
    }

    /**
     * Return the locked_until value for display in the error message.
     * Returns null when the account is not locked (or locked_until is in the past).
     *
     * @param string $identifier  Username or email.
     * @return string|null  e.g. '2026-06-07 14:35:00'
     */
    public function getLockoutExpiry(string $identifier): ?string
    {
        $row = $this->db->query(
            "SELECT locked_until FROM users
             WHERE (username = ? OR email = ?)
               AND locked_until IS NOT NULL
               AND locked_until > NOW()
             LIMIT 1",
            [$identifier, $identifier]
        )->getRowArray();

        return $row['locked_until'] ?? null;
    }

    /**
     * Lock the account for $minutes minutes.
     *
     * Sets locked_until = NOW() + $minutes on the matching user row.
     * If no matching user exists the query safely affects 0 rows.
     *
     * Called by AuthCont::DoLogin() when countFailedLoginAttempts() hits the threshold.
     *
     * @param string $identifier  Username or email.
     * @param int    $minutes     How long to lock. Read from system_settings.lockout_minutes.
     */
    public function lockAccount(string $identifier, int $minutes): void
    {
        $this->db->query(
            "UPDATE users
             SET locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE)
             WHERE username = ? OR email = ?",
            [$minutes, $identifier, $identifier]
        );
    }

    /**
     * Clear the lockout on successful login.
     *
     * Prevents an honest user from being locked out even after the lockout
     * period has passed, by explicitly resetting the field to NULL.
     *
     * @param string $identifier  Username or email.
     */
    public function unlockAccount(string $identifier): void
    {
        $this->db->query(
            "UPDATE users
             SET locked_until = NULL
             WHERE (username = ? OR email = ?)
               AND locked_until IS NOT NULL",
            [$identifier, $identifier]
        );
    }

    // =========================================================================
    //  PASSWORD RESET TOKEN METHODS
    // =========================================================================

    public function setResetToken(int $userId, string $token, string $expiry): void
    {
        $this->db->query(
            "UPDATE users SET pwd_reset_token = ?, pwd_reset_exp = ? WHERE user_id = ?",
            [$token, $expiry, $userId]
        );
    }

    public function getResetToken(int $userId): ?array
    {
        return $this->db->query(
            "SELECT pwd_reset_token, pwd_reset_exp FROM users WHERE user_id = ?",
            [$userId]
        )->getRowArray() ?: null;
    }

    public function verifyResetToken(int $userId, string $token): bool
    {
        $row = $this->db->query(
            "SELECT pwd_reset_token, pwd_reset_exp FROM users
             WHERE user_id = ? AND pwd_reset_token = ? AND pwd_reset_exp > NOW()",
            [$userId, $token]
        )->getRowArray();

        return ! empty($row);
    }

    public function clearResetToken(int $userId): void
    {
        $this->db->query(
            "UPDATE users SET pwd_reset_token = NULL, pwd_reset_exp = NULL WHERE user_id = ?",
            [$userId]
        );
    }
}