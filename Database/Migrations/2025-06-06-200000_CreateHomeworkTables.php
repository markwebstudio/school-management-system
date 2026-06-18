<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * 2025-06-06-200000_CreateHomeworkTables
 *
 * FIX: All createTable() calls now use IF NOT EXISTS (second arg = true).
 *      This makes the migration safe to re-run if a previous attempt crashed
 *      partway through (e.g. after the tables were created but before CI4
 *      recorded the migration as complete).
 *
 * Tables:
 *   homework             — assigned by teacher per class/section/subject/date
 *   homework_submissions — one row per student per homework (pending|done|late)
 *
 * File: app/Database/Migrations/2025-06-06-200000_CreateHomeworkTables.php
 */
class CreateHomeworkTables extends Migration
{
    public function up(): void
    {
        // ── homework ──────────────────────────────────────────────────────────
        $this->forge->addField([
            'homework_id'   => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'tenant_id'     => ['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'class_id'      => ['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'section_id'    => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true,'default'=>null,
                                'comment'=>'NULL = all sections of the class'],
            'subject_id'    => ['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'staff_id'      => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true,'default'=>null,
                                'comment'=>'Teacher who assigned; NULL if assigned by admin'],
            'assigned_date' => ['type'=>'DATE','comment'=>'Date homework was assigned'],
            'due_date'      => ['type'=>'DATE','comment'=>'Deadline for submission'],
            'title'         => ['type'=>'VARCHAR','constraint'=>200],
            'description'   => ['type'=>'TEXT','null'=>true],
            'attachment'    => ['type'=>'VARCHAR','constraint'=>300,'null'=>true,'default'=>null,
                                'comment'=>'Optional file attachment path'],
            'is_active'     => ['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'created_by'    => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('homework_id', true);
        $this->forge->addKey(['tenant_id','class_id','section_id','due_date']);
        $this->forge->addKey(['tenant_id','staff_id','assigned_date']);
        // FIXED: second arg true = IF NOT EXISTS — safe to re-run
        $this->forge->createTable('homework', true);

        // ── homework_submissions ──────────────────────────────────────────────
        $this->forge->addField([
            'submission_id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'homework_id'   => ['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'student_id'    => ['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'tenant_id'     => ['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'status'        => ['type'=>'ENUM','constraint'=>['pending','done','late'],'default'=>'pending'],
            'submitted_at'  => ['type'=>'DATETIME','null'=>true,'default'=>null,
                                'comment'=>'When the student marked it done'],
            'remarks'       => ['type'=>'VARCHAR','constraint'=>300,'null'=>true,'default'=>null],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('submission_id', true);
        $this->forge->addUniqueKey(['homework_id','student_id']);
        $this->forge->addKey(['tenant_id','student_id','status']);
        $this->forge->addKey(['homework_id','status']);
        // FIXED: IF NOT EXISTS
        $this->forge->createTable('homework_submissions', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('homework_submissions', true);
        $this->forge->dropTable('homework',             true);
    }
}