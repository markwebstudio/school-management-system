<?php

namespace App\Services;

/**
 * PasswordPolicy — Server-side password rule enforcement (Phase 6)
 *
 * Single source of truth for every password check in the application.
 * Previously each controller (AuthCont, StaffPortalCont, StudentPortalCont,
 * ParentPortalCont) maintained its own inline regex guards. This class
 * replaces all of them so a rule change propagates everywhere instantly.
 *
 * Rules enforced (all configurable via system_settings or constructor):
 *   1. Minimum length          (default: 8,  ss_key: pwd_min_length)
 *   2. At least one uppercase  (always required — non-configurable for security)
 *   3. At least one lowercase  (always required)
 *   4. At least one number     (always required)
 *   5. Passwords must match    (checked when $confirm is provided)
 *
 * NOTE: Special character requirement was in AuthCont::validatePassword() but
 * is intentionally NOT included here — it causes usability issues on mobile
 * keyboards and is not mandated by NIST 800-63B. Add it back by uncommenting
 * the block in validate() if your policy requires it.
 *
 * Usage:
 *   $policy = new PasswordPolicy();
 *   $errors = $policy->validate($newPassword, $confirmPassword);
 *   if ($errors) return $this->jsonError($errors[0]);
 *
 *   // With custom min length:
 *   $errors = (new PasswordPolicy(12))->validate($pwd);
 *
 * File: app/Services/PasswordPolicy.php
 */
class PasswordPolicy
{
    private int $minLength;

    /**
     * @param int|null $minLength  Pass null to read from system_settings at runtime.
     *                             Pass an int to override for testing or special flows.
     */
    public function __construct(?int $minLength = null)
    {
        if ($minLength !== null) {
            $this->minLength = max(6, $minLength); // hard floor of 6 — never go below
        } else {
            $this->minLength = $this->readMinLengthFromSettings();
        }
    }

    // =========================================================================
    //  PUBLIC API
    // =========================================================================

    /**
     * Validate a new password, optionally checking it matches a confirmation.
     *
     * @param string|null $new      The proposed new password.
     * @param string|null $confirm  Confirmation input (optional; pass null to skip).
     * @return string[]  Empty = passes. Non-empty = list of error messages.
     */
    public function validate(?string $new, ?string $confirm = null): array
    {
        $errors = [];

        if (empty($new)) {
            $errors[] = 'Password is required.';
            return $errors; // No point checking rules on an empty string
        }

        if ($confirm !== null && $new !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (strlen($new) < $this->minLength) {
            $errors[] = "Password must be at least {$this->minLength} characters.";
        }

        if (! preg_match('/[A-Z]/', $new)) {
            $errors[] = 'Password must contain at least one uppercase letter.';
        }

        if (! preg_match('/[a-z]/', $new)) {
            $errors[] = 'Password must contain at least one lowercase letter.';
        }

        if (! preg_match('/[0-9]/', $new)) {
            $errors[] = 'Password must contain at least one number.';
        }

        // Uncomment to require a special character:
        // if (! preg_match('/[\W_]/', $new)) {
        //     $errors[] = 'Password must contain at least one special character.';
        // }

        return $errors;
    }

    /**
     * Convenience method — returns true when the password passes all rules.
     */
    public function passes(?string $new, ?string $confirm = null): bool
    {
        return empty($this->validate($new, $confirm));
    }

    /**
     * Return the first error message, or an empty string if none.
     */
    public function firstError(?string $new, ?string $confirm = null): string
    {
        $errors = $this->validate($new, $confirm);
        return $errors[0] ?? '';
    }

    /**
     * Return the configured minimum length.
     */
    public function getMinLength(): int
    {
        return $this->minLength;
    }

    /**
     * Return a human-readable summary of the policy for display in UI hints.
     */
    public function description(): string
    {
        return "Minimum {$this->minLength} characters, at least one uppercase letter, one lowercase letter, and one number.";
    }

    // =========================================================================
    //  PRIVATE HELPERS
    // =========================================================================

    private function readMinLengthFromSettings(): int
    {
        try {
            $db  = \Config\Database::connect();
            $row = $db->query(
                "SELECT ss_value FROM system_settings WHERE ss_key = 'pwd_min_length' LIMIT 1"
            )->getRowArray();

            $val = (int) ($row['ss_value'] ?? 8);
            return max(6, $val); // hard floor
        } catch (\Throwable $e) {
            return 8; // safe fallback if DB isn't available yet (e.g. during install)
        }
    }
}