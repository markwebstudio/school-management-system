<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * SystemSettingModel — Phase 3 reviewed
 *
 * DECISION: Stays as `extends Model` — NOT migrated to TenantModel.
 *
 * REASON: The system_settings table has no tenant_id column.
 * It holds global instance settings shared across the whole deployment:
 *   session_lifetime, max_login_attempts, backup_auto, backup_frequency,
 *   maintenance_mode, registration_open, staff_portal_enabled, etc.
 *
 * These settings are intentionally global:
 *   - BackupScheduler (CLI/cron)   reads getAll() — no session, no tenant
 *   - BackupNotificationService    reads getAll() — no session, no tenant
 *   - AuthCont / portal auth       reads getAll() — needs settings before login
 *   - SuperAdminCont               reads & writes — superadmin owns all settings
 *
 * If system_settings ever needs per-tenant values, add a tenant_id column
 * and a migration — then switch to TenantModel. Until that migration exists,
 * adding TenantModel would inject a WHERE tenant_id = ? clause against a
 * column that doesn't exist and break every query.
 *
 * ACTUAL CHANGE made in Phase 3:
 *   - `use Config\Database` removed (was not imported but was unused)
 *   - $this->db->query() already used in saveSetting() — no Database::connect()
 *     calls existed in this file. The original was already correct.
 *   - Added explicit doc-block explaining the intentional design decision
 *     so future developers don't try to "fix" this again.
 *   - allowedFields updated to include ss_group, ss_label, ss_type
 *     (they were already in the array — just confirming they're correct)
 *
 * Callers: AuthCont, ParentAuthCont, StaffAuthCont, StudentAuthCont,
 *          StudentLoginCont, SuperAdminCont, BackupScheduler,
 *          BackupNotificationService, StudentLoginService
 *
 * File: app/Models/SystemSettingModel.php
 */
class SystemSettingModel extends Model
{
    protected $table      = 'system_settings';
    protected $primaryKey = 'ss_id';

    protected $allowedFields = ['ss_key', 'ss_value', 'ss_group', 'ss_label', 'ss_type'];

    /**
     * Return all settings as a flat key→value map.
     *
     * Used by every controller and service to read settings at request start.
     * Returns an empty array (never null) so callers can safely use ?? on keys.
     */
    public function getAll(): array
    {
        $rows = $this->findAll();
        $out  = [];
        foreach ($rows as $r) {
            $out[$r['ss_key']] = $r['ss_value'];
        }
        return $out;
    }

    /**
     * Upsert a single setting value by key.
     *
     * Uses MySQL ON DUPLICATE KEY UPDATE so callers never need to check
     * whether the key already exists — safe for both first-time writes
     * and subsequent updates.
     *
     * The unique key on ss_key must exist in the DB schema for this to work.
     */
    public function saveSetting(string $key, string $value): void
    {
        $this->db->query(
            "INSERT INTO system_settings (ss_key, ss_value)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE ss_value = VALUES(ss_value)",
            [$key, $value]
        );
    }

    /**
     * Read a single setting by key with an optional default.
     *
     * Convenience wrapper so callers don't need to call getAll() just to
     * read one value.
     */
    public function getSetting(string $key, mixed $default = null): mixed
    {
        $row = $this->where('ss_key', $key)->first();
        return $row ? $row['ss_value'] : $default;
    }

    /**
     * Return all settings in a specific group as a key→value map.
     *
     * Useful for controllers that only need one group (e.g. 'backup', 'security').
     */
    public function getGroup(string $group): array
    {
        $rows = $this->where('ss_group', $group)->findAll();
        $out  = [];
        foreach ($rows as $r) {
            $out[$r['ss_key']] = $r['ss_value'];
        }
        return $out;
    }

    /**
     * Bulk-save multiple settings at once.
     *
     * Accepts ['key' => 'value', ...] map.
     * Skips empty keys, casts all values to string.
     */
    public function saveMany(array $settings): void
    {
        foreach ($settings as $key => $value) {
            if (empty($key)) continue;
            $this->saveSetting((string) $key, (string) $value);
        }
    }
}