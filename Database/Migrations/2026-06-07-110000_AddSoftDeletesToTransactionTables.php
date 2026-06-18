<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: AddSoftDeletesToTransactionTables
 *
 * Adds is_deleted TINYINT DEFAULT 0 and deleted_at DATETIME NULL
 * to every transaction / financial / critical-data table.
 *
 * FIX (v2): Removed all 'after' keys from addColumn() calls.
 * The original migration specified 'after' => 'updated_at' for tables
 * like fee_payments and hr_attendance that have no updated_at column,
 * causing "Unknown column 'updated_at'" errors.
 *
 * Dropping 'after' is the correct fix — column ordering is cosmetic
 * and does not affect any application queries. MySQL appends new columns
 * to the end of the table definition by default.
 *
 * Additionally: 'opening_balance' was renamed to 'open_bal' in the actual
 * schema — corrected here.
 *
 * Tables covered:
 *   fee_challans, fee_payments, fee_challan_details
 *   vouchers, voucher_details
 *   open_bal                        ← was 'opening_balance' in v1 (wrong)
 *   hr_payroll, hr_leaves
 *   student_attendance, hr_attendance
 *   exam_results, student_marks
 *   library_issues                  ← may be library_transactions in some installs
 *   inventory_transactions
 *   whatsapp_logs, sms_logs
 *   audit_logs
 *
 * Run:   php spark migrate
 * Undo:  php spark migrate:rollback
 *
 * File: app/Database/Migrations/2026-06-07-110000_AddSoftDeletesToTransactionTables.php
 */
class AddSoftDeletesToTransactionTables extends Migration
{
    /**
     * Transaction tables that get soft-delete columns.
     * Simple flat array — no 'after' column needed.
     */
    private array $tables = [
        'fee_challans',
        'fee_payments',
        'fee_challan_details',
        'vouchers',
        'voucher_details',
        'open_bal',               // ← corrected from 'opening_balance'
        'hr_payroll',
        'hr_leaves',
        'student_attendance',
        'hr_attendance',
        'exam_results',
        'student_marks',
        'library_issues',
        'inventory_transactions',
        'whatsapp_logs',
        'sms_logs',
        'audit_logs',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            // Guard: skip if table doesn't exist (optional module tables)
            if (! $this->db->tableExists($table)) {
                log_message('info', "[Migration] Skipped '{$table}' — table does not exist.");
                continue;
            }

            $existingColumns = $this->db->getFieldNames($table) ?? [];

            // Add is_deleted if not already present
            if (! in_array('is_deleted', $existingColumns)) {
                $this->forge->addColumn($table, [
                    'is_deleted' => [
                        'type'       => 'TINYINT',
                        'constraint' => 1,
                        'unsigned'   => true,
                        'null'       => false,
                        'default'    => 0,
                        // No 'after' key — appended to end
                    ],
                ]);
            }

            // Add deleted_at if not already present
            if (! in_array('deleted_at', $existingColumns)) {
                $this->forge->addColumn($table, [
                    'deleted_at' => [
                        'type'    => 'DATETIME',
                        'null'    => true,
                        'default' => null,
                        // No 'after' key — appended to end
                    ],
                ]);
            }

            // Add index on is_deleted for query performance
            try {
                $this->db->query(
                    "ALTER TABLE `{$table}` ADD INDEX `idx_{$table}_is_deleted` (`is_deleted`)"
                );
            } catch (\Throwable $e) {
                // Index already exists — safe to ignore
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! $this->db->tableExists($table)) continue;

            $existingColumns = $this->db->getFieldNames($table) ?? [];

            if (in_array('deleted_at', $existingColumns)) {
                $this->forge->dropColumn($table, 'deleted_at');
            }

            if (in_array('is_deleted', $existingColumns)) {
                $this->forge->dropColumn($table, 'is_deleted');
            }
        }
    }
}