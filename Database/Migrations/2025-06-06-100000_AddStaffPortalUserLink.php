<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * 2025-06-06-100000_AddStaffPortalUserLink
 *
 * FIXES:
 *  1. Checks if user_id column already exists before adding it
 *     → safe to re-run after a partial crash
 *  2. system_settings INSERT uses ss_key / ss_value / ss_group / ss_label / ss_type
 *     (original used setting_key / setting_value / setting_group / description → crash)
 *
 * What this migration does:
 *   1. Adds user_id column to hr_staff (links staff to portal login)
 *   2. Adds 'staff' to users.role ENUM if not present
 *   3. Seeds staff portal settings into system_settings
 *
 * File: app/Database/Migrations/2025-06-06-100000_AddStaffPortalUserLink.php
 */
class AddStaffPortalUserLink extends Migration
{
    public function up(): void
    {
        // ── 1. Add user_id to hr_staff (only if not already there) ───────────
        $existingCols = $this->db->getFieldNames('hr_staff');

        if (! in_array('user_id', $existingCols)) {
            $this->forge->addColumn('hr_staff', [
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'staff_id',
                    'comment'    => 'FK → users.user_id — linked staff portal account',
                ],
            ]);
        }

        // Add index only if it doesn't already exist
        $indexes = $this->db->query("SHOW INDEX FROM hr_staff WHERE Key_name = 'idx_hr_staff_user_id'")->getResultArray();
        if (empty($indexes)) {
            $this->db->query('ALTER TABLE hr_staff ADD INDEX idx_hr_staff_user_id (user_id)');
        }

        // ── 2. Add 'staff' to users.role ENUM (if not already present) ────────
        $roleColumn = $this->db->query(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME   = 'users'
               AND COLUMN_NAME  = 'role'
             LIMIT 1"
        )->getRowArray();

        if ($roleColumn && str_contains($roleColumn['COLUMN_TYPE'], 'enum')) {
            if (! str_contains($roleColumn['COLUMN_TYPE'], "'staff'")) {
                $this->db->query(
                    "ALTER TABLE users
                     MODIFY role ENUM(
                         'superadmin','developer','admin','manager',
                         'accountant','cashier','teacher','hr',
                         'receptionist','parent','student','staff'
                     ) NOT NULL DEFAULT 'staff'"
                );
            }
        }

        // ── 3. Seed staff portal settings ─────────────────────────────────────
        // FIXED: ss_key / ss_value / ss_group / ss_label / ss_type
        //        (was setting_key / setting_value / setting_group / description → crash)
        $seeds = [
            ['staff_portal_enabled',     '1', 'portals', 'Enable Staff Self-Service Portal',        'toggle'],
            ['staff_portal_reg_enabled', '0', 'portals', 'Allow staff to self-register for portal', 'toggle'],
        ];

        foreach ($seeds as [$key, $val, $group, $label, $type]) {
            $this->db->query(
                "INSERT INTO system_settings (ss_key, ss_value, ss_group, ss_label, ss_type)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE ss_value = VALUES(ss_value)",
                [$key, $val, $group, $label, $type]
            );
        }
    }

    public function down(): void
    {
        // Remove seeded settings
        $this->db->query(
            "DELETE FROM system_settings WHERE ss_key IN ('staff_portal_enabled', 'staff_portal_reg_enabled')"
        );

        // Drop index (ignore if not found)
        try {
            $this->db->query('ALTER TABLE hr_staff DROP INDEX idx_hr_staff_user_id');
        } catch (\Throwable $e) {
            // index may not exist
        }

        // Drop column only if it exists
        $cols = $this->db->getFieldNames('hr_staff');
        if (in_array('user_id', $cols)) {
            $this->forge->dropColumn('hr_staff', 'user_id');
        }
    }
}