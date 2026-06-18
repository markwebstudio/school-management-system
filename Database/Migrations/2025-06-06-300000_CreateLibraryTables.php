<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * 2025-06-06-300000_CreateLibraryTables
 *
 * FIX: All createTable() calls use IF NOT EXISTS (second arg = true).
 *      Safe to re-run after a partial crash.
 *
 * Tables:
 *   library_categories    — book genres/subjects
 *   library_books         — book catalogue (ISBN, copies, rack)
 *   library_members       — students/staff enrolled in library
 *   library_transactions  — issue / return / renew records
 *   library_fine_settings — per-day fine amount per tenant
 *
 * File: app/Database/Migrations/2025-06-06-300000_CreateLibraryTables.php
 */
class CreateLibraryTables extends Migration
{
    public function up(): void
    {
        // ── library_categories ────────────────────────────────────────────────
        $this->forge->addField([
            'category_id'   => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'     => ['type'=>'INT','unsigned'=>true],
            'category_name' => ['type'=>'VARCHAR','constraint'=>100],
            'is_active'     => ['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('category_id', true);
        $this->forge->addKey(['tenant_id','is_active']);
        $this->forge->createTable('library_categories', true);   // IF NOT EXISTS

        // ── library_books ─────────────────────────────────────────────────────
        $this->forge->addField([
            'book_id'       => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'     => ['type'=>'INT','unsigned'=>true],
            'category_id'   => ['type'=>'INT','unsigned'=>true,'null'=>true,'default'=>null],
            'title'         => ['type'=>'VARCHAR','constraint'=>200],
            'author'        => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'isbn'          => ['type'=>'VARCHAR','constraint'=>30,'null'=>true],
            'publisher'     => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'publish_year'  => ['type'=>'YEAR','null'=>true],
            'rack_number'   => ['type'=>'VARCHAR','constraint'=>50,'null'=>true],
            'total_copies'  => ['type'=>'INT','unsigned'=>true,'default'=>1],
            'available_copies'=>['type'=>'INT','unsigned'=>true,'default'=>1],
            'is_active'     => ['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('book_id', true);
        $this->forge->addKey(['tenant_id','category_id','is_active']);
        $this->forge->addKey(['tenant_id','isbn']);
        $this->forge->createTable('library_books', true);        // IF NOT EXISTS

        // ── library_members ───────────────────────────────────────────────────
        $this->forge->addField([
            'member_id'     => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'     => ['type'=>'INT','unsigned'=>true],
            'member_type'   => ['type'=>'ENUM','constraint'=>['student','staff'],'default'=>'student'],
            'reference_id'  => ['type'=>'INT','unsigned'=>true,'comment'=>'student_id or staff_id'],
            'max_books'     => ['type'=>'INT','unsigned'=>true,'default'=>3],
            'is_active'     => ['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'enrolled_at'   => ['type'=>'DATE','null'=>true],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('member_id', true);
        $this->forge->addUniqueKey(['tenant_id','member_type','reference_id']);
        $this->forge->addKey(['tenant_id','member_type','is_active']);
        $this->forge->createTable('library_members', true);      // IF NOT EXISTS

        // ── library_transactions ──────────────────────────────────────────────
        $this->forge->addField([
            'txn_id'        => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'     => ['type'=>'INT','unsigned'=>true],
            'book_id'       => ['type'=>'INT','unsigned'=>true],
            'member_id'     => ['type'=>'INT','unsigned'=>true],
            'txn_type'      => ['type'=>'ENUM','constraint'=>['issue','returned','renewed','lost'],'default'=>'issue'],
            'issue_date'    => ['type'=>'DATE'],
            'due_date'      => ['type'=>'DATE'],
            'return_date'   => ['type'=>'DATE','null'=>true,'default'=>null],
            'fine_per_day'  => ['type'=>'DECIMAL','constraint'=>'8,2','default'=>0.00],
            'fine_days'     => ['type'=>'INT','unsigned'=>true,'default'=>0],
            'fine_amount'   => ['type'=>'DECIMAL','constraint'=>'10,2','default'=>0.00],
            'fine_paid'     => ['type'=>'TINYINT','constraint'=>1,'default'=>0],
            'remarks'       => ['type'=>'VARCHAR','constraint'=>300,'null'=>true],
            'issued_by'     => ['type'=>'INT','unsigned'=>true,'null'=>true],
            'returned_to'   => ['type'=>'INT','unsigned'=>true,'null'=>true],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('txn_id', true);
        $this->forge->addKey(['tenant_id','member_id','txn_type']);
        $this->forge->addKey(['tenant_id','book_id','txn_type']);
        $this->forge->addKey(['tenant_id','due_date','return_date']);
        $this->forge->createTable('library_transactions', true);  // IF NOT EXISTS

        // ── library_fine_settings ─────────────────────────────────────────────
        $this->forge->addField([
            'setting_id'       => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'        => ['type'=>'INT','unsigned'=>true],
            'fine_per_day'     => ['type'=>'DECIMAL','constraint'=>'8,2','default'=>5.00,
                                   'comment'=>'PKR per day overdue'],
            'max_borrow_days'  => ['type'=>'INT','unsigned'=>true,'default'=>14],
            'max_books_student'=> ['type'=>'INT','unsigned'=>true,'default'=>3],
            'max_books_staff'  => ['type'=>'INT','unsigned'=>true,'default'=>5],
            'updated_at'       => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('setting_id', true);
        $this->forge->addUniqueKey('tenant_id');
        $this->forge->createTable('library_fine_settings', true); // IF NOT EXISTS
    }

    public function down(): void
    {
        $this->forge->dropTable('library_fine_settings',  true);
        $this->forge->dropTable('library_transactions',   true);
        $this->forge->dropTable('library_members',        true);
        $this->forge->dropTable('library_books',          true);
        $this->forge->dropTable('library_categories',     true);
    }
}