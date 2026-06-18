<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * AddParentFamilyIdToUsers
 *
 * ✅ CORRECT filename for CodeIgniter 4 with timestampFormat = 'Y-m-d-His_':
 *      2025-06-05-120000_AddParentFamilyIdToUsers.php
 *
 * Place in: app/Database/Migrations/
 * Run:      php spark migrate
 * Rollback: php spark migrate:rollback
 *
 * This is the ONLY database change needed for the Parent Portal MVP.
 * Adds one nullable INT column `parent_family_id` to the `users` table.
 * When a parent user account is created, this column is set to the
 * family_codes.family_id that belongs to their children.
 */
class AddParentFamilyIdToUsers extends Migration
{
    public function up(): void
    {
        $fields = $this->db->getFieldNames('users');

        if (! in_array('parent_family_id', $fields)) {
            $this->forge->addColumn('users', [
                'parent_family_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'role',
                    'comment'    => 'FK → family_codes.family_id  (only for role=parent)',
                ],
            ]);

            // Fast lookup — called on every parent portal request
            $this->db->query(
                'ALTER TABLE `users` ADD INDEX `idx_users_parent_family` (`parent_family_id`)'
            );
        }
    }

    public function down(): void
    {
        $fields = $this->db->getFieldNames('users');

        if (in_array('parent_family_id', $fields)) {
            $this->db->query('ALTER TABLE `users` DROP INDEX IF EXISTS `idx_users_parent_family`');
            $this->forge->dropColumn('users', 'parent_family_id');
        }
    }
}