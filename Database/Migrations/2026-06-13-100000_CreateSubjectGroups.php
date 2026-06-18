<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * CreateSubjectGroupsTable
 *
 * Creates the subject_groups table for managing subject groups
 * (e.g. Science Group, Arts Group, Commerce Group, General Group).
 *
 * Run: php spark migrate
 * File: app/Database/Migrations/2026-06-13-100000_CreateSubjectGroups.php
 */
class CreateSubjectGroups extends Migration
{
    public function up(): void
    {
        // ── subject_groups ────────────────────────────────────────────────────
        $this->forge->addField([
            'group_id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tenant_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 1,
            ],
            'group_name' => [
                'type'       => 'VARCHAR',
                'constraint' => '100',
                'null'       => false,
            ],
            'group_code' => [
                'type'       => 'VARCHAR',
                'constraint' => '20',
                'null'       => true,
                'default'    => null,
                'comment'    => 'Short code e.g. SCI, ART, COM',
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'active_status' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'comment'    => '1=Active, 0=Inactive',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('group_id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey(['tenant_id', 'group_name']);

        $this->forge->createTable('subject_groups', true);

        // ── Seed default groups ───────────────────────────────────────────────
        $now = date('Y-m-d H:i:s');
        $this->db->table('subject_groups')->insertBatch([
            ['tenant_id' => 1, 'group_name' => 'Science Group',   'group_code' => 'SCI', 'description' => 'Physics, Chemistry, Biology, Mathematics',  'active_status' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => 1, 'group_name' => 'Arts Group',      'group_code' => 'ART', 'description' => 'History, Geography, Civics, Urdu Literature', 'active_status' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => 1, 'group_name' => 'Commerce Group',  'group_code' => 'COM', 'description' => 'Accounting, Economics, Business Studies',      'active_status' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => 1, 'group_name' => 'General Group',   'group_code' => 'GEN', 'description' => 'General subjects for primary/middle classes',  'active_status' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => 1, 'group_name' => 'Computer Science','group_code' => 'CS',  'description' => 'Computer Science, IT, Programming',            'active_status' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('subject_groups', true);
    }
}