<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * AddStudentAuthSettings
 * SAVE TO: app/Database/Migrations/2025-06-05-140000_AddStudentAuthSettings.php
 *
 * Inserts the student authentication configuration rows into system_settings.
 * Uses ON DUPLICATE KEY so it is safe to re-run.
 */
class AddStudentAuthSettings extends Migration
{
    private const SETTINGS = [
        // key                         value    group              label
        ['student_username_format',  'std_id',  'student_auth',  'Username Format (std_id|reg_num|auto)',    'select'],
        ['student_password_format',  'random',  'student_auth',  'Password Format (random|dob|reg_num|custom)', 'select'],
        ['student_password_custom',  '',        'student_auth',  'Custom Password Pattern',                  'text'],
        ['student_auto_create',      '1',       'student_auth',  'Auto-Create Account on Admission',         'toggle'],
        ['student_auto_activate',    '1',       'student_auth',  'Auto-Activate Account on Creation',        'toggle'],
        ['student_password_expiry',  'never',   'student_auth',  'Password Expiry (30|60|90|never)',         'select'],
    ];

    public function up(): void
    {
        foreach (self::SETTINGS as [$key, $val, $group, $label, $type]) {
            $this->db->query(
                "INSERT INTO system_settings (ss_key, ss_value, ss_group, ss_label, ss_type)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE ss_group=VALUES(ss_group), ss_label=VALUES(ss_label), ss_type=VALUES(ss_type)",
                [$key, $val, $group, $label, $type]
            );
        }
    }

    public function down(): void
    {
        $keys = array_column(self::SETTINGS, 0);
        foreach ($keys as $key) {
            $this->db->query("DELETE FROM system_settings WHERE ss_key=?", [$key]);
        }
    }
}