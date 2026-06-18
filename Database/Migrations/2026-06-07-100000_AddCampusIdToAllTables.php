<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: AddCampusIdToAllTables
 *
 * Adds campus_id INT NULL DEFAULT 1 to every major table.
 *
 * FIX (v2): Removed all 'after' keys from addColumn() calls.
 * The original migration used 'after' => 'tenant_id' for every table,
 * which fails with "Unknown column" on tables where tenant_id is not
 * the exact column name or position that MySQL resolves at ALTER time.
 * Removing 'after' is safe — MySQL appends new columns to the end,
 * which is functionally identical for application code.
 *
 * Tables covered (grouped by domain):
 *   Students:    student_data, student_attendance, student_fee_system
 *   Fee:         fee_challans, fee_payments, fee_challan_details, fee_structure
 *   HR:          hr_staff, hr_attendance, hr_leaves, hr_payroll
 *   Academics:   classes_data, section_data, subjects_data, exam_schedules,
 *                exam_results, exam_subjects, student_marks
 *   Timetable:   timetable, timetable_periods
 *   Library:     library_books, library_issues
 *   Inventory:   inventory_items, inventory_transactions
 *   Front Desk:  fd_visitors, fd_gate_log, fd_complaints
 *   Comms:       whatsapp_logs, sms_logs, notice_board
 *   Other:       homework, homework_submissions, transport_vehicles,
 *                transport_routes, student_transport
 *
 * Tables deliberately SKIPPED:
 *   campuses, users (already has campus_id), tenant_subscriptions,
 *   tenant_licenses, subscription_plans, audit_logs, city_namedata,
 *   login_attempts, user_sessions, migrations, system_settings,
 *   bulk_message_campaigns, bulk_message_recipients
 *
 * Run:   php spark migrate
 * Undo:  php spark migrate:rollback
 *
 * File: app/Database/Migrations/2026-06-07-100000_AddCampusIdToAllTables.php
 */
class AddCampusIdToAllTables extends Migration
{
    /**
     * Every table that needs campus_id.
     * Simple flat array — no 'after' column needed.
     */
    private array $tables = [
        // Students
        'student_data',
        'student_attendance',
        'student_fee_system',
        // Fee
        'fee_challans',
        'fee_payments',
        'fee_challan_details',
        'fee_structure',
        // HR
        'hr_staff',
        'hr_attendance',
        'hr_leaves',
        'hr_payroll',
        // Academics
        'classes_data',
        'section_data',
        'subjects_data',
        'exam_schedules',
        'exam_results',
        'exam_subjects',
        'student_marks',
        // Timetable
        'timetable',
        'timetable_periods',
        // Library
        'library_books',
        'library_issues',
        // Inventory
        'inventory_items',
        'inventory_transactions',
        // Front Desk
        'fd_visitors',
        'fd_gate_log',
        'fd_complaints',
        // Communications
        'whatsapp_logs',
        'sms_logs',
        'notice_board',
        // Other
        'homework',
        'homework_submissions',
        'transport_vehicles',
        'transport_routes',
        'student_transport',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            // Guard: skip if table doesn't exist (optional module tables)
            if (! $this->db->tableExists($table)) {
                log_message('info', "[Migration] Skipped '{$table}' — table does not exist.");
                continue;
            }

            // Guard: skip if campus_id already present (safe to re-run)
            if (in_array('campus_id', $this->db->getFieldNames($table) ?? [])) {
                log_message('info', "[Migration] Skipped '{$table}' — campus_id already exists.");
                continue;
            }

            $this->forge->addColumn($table, [
                'campus_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                    'default'    => 1,
                    // No 'after' key — column is appended to end.
                    // Cosmetic ordering is not worth the risk of a missing-column crash.
                ],
            ]);

            // Back-fill existing rows to campus_id = 1 (Main Campus)
            $this->db->query("UPDATE `{$table}` SET campus_id = 1 WHERE campus_id IS NULL");
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! $this->db->tableExists($table)) continue;
            if (! in_array('campus_id', $this->db->getFieldNames($table) ?? [])) continue;

            $this->forge->dropColumn($table, 'campus_id');
        }
    }
}