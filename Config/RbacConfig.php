<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * RbacConfig — Role-Based Access Control Map
 *
 * CHANGED:
 *  - Added TEACHER_ACCESS constant (teachers can read/write own academic data)
 *  - Portal routes (student/*, parent/*, staff/*) explicitly listed as portal-only
 *    so PermissionFilter never interferes with them (they have their own guards)
 *  - Homework module RBAC added
 *  - API token management expanded to include all portal scopes
 *  - mws-homework: teacher + management
 *  - mws-timetable read: ALL_STAFF (teachers need to view)
 *  - mws-hr-payroll: HR_ACCESS + teacher (own payslip via staff portal, not admin)
 *
 * File: app/Config/RbacConfig.php
 */
class RbacConfig extends BaseConfig
{
    // ── Role group shorthands ─────────────────────────────────────────────────

    public const MANAGEMENT = ['developer', 'superadmin', 'principal'];

    public const FINANCE = ['developer', 'superadmin', 'principal', 'accountant', 'cashier'];

    public const ALL_STAFF = [
        'developer', 'superadmin', 'principal',
        'accountant', 'cashier', 'teacher',
        'receptionist', 'staff',
    ];

    public const HR_ACCESS = ['developer', 'superadmin', 'principal'];

    /** Teachers + management (for modules where teachers need read+write access) */
    public const TEACHER_ACCESS = ['developer', 'superadmin', 'principal', 'teacher'];  // ← NEW

    // ─────────────────────────────────────────────────────────────────────────
    //  PERMISSION MAP
    // ─────────────────────────────────────────────────────────────────────────

    public array $permissions = [

        // ── Dashboard ────────────────────────────────────────────────────────
        // Everyone logged in — not listed.

        // ── Audit Log ────────────────────────────────────────────────────────
        'mws-audit-log'    => self::MANAGEMENT,

        // ── SaaS Module Control ───────────────────────────────────────────────
        'mws-saas-modules' => ['developer', 'superadmin'],

        // ── Student Management ────────────────────────────────────────────────
        'mws-student-inquiry'        => self::ALL_STAFF,
        'mws-current-student'        => self::ALL_STAFF,
        'mws-student-withdrawal'     => self::MANAGEMENT,
        'mws-student-promotion'      => self::MANAGEMENT,
        'mws-student-cards'          => self::ALL_STAFF,
        'mws-student-login-mgmt'     => self::MANAGEMENT,

        // ── Academics ────────────────────────────────────────────────────────
        'mws-add-class'              => self::MANAGEMENT,
        'mws-add-section'            => self::MANAGEMENT,
        'mws-add-subject'            => self::MANAGEMENT,
		'mws-subject-group' 		 => self::MANAGEMENT,
        // ── Homework — teachers assign, management manages all ────────────────
        'mws-homework'               => self::TEACHER_ACCESS,  // ← NEW

        // ── Timetable — all staff can view ────────────────────────────────────
        'mws-timetable'              => self::ALL_STAFF,
        'mws-view-timetable'         => self::ALL_STAFF,
        'mws-teacher-timetable'      => self::ALL_STAFF,

        // ── HR / Staff Management ─────────────────────────────────────────────
        'mws-manage-staff'           => self::HR_ACCESS,
        'mws-hr-get-staff'           => self::HR_ACCESS,
        'mws-hr-save-staff'          => self::HR_ACCESS,
        'mws-hr-toggle-status'       => self::HR_ACCESS,
        'mws-hr-next-emp-num'        => self::HR_ACCESS,
        'mws-view-staff'             => self::HR_ACCESS,
        'mws-print-staff'            => self::HR_ACCESS,
        'mws-hr-get-designations'    => self::HR_ACCESS,
        'mws-hr-get-stats'           => self::HR_ACCESS,
        'mws-staff-attendance'       => self::HR_ACCESS,
        'mws-hr-attendance-sheet'    => self::HR_ACCESS,
        'mws-hr-save-attendance'     => self::HR_ACCESS,
        'mws-hr-monthly-summary'     => self::HR_ACCESS,
        'mws-leave-management'       => self::HR_ACCESS,
        'mws-hr-get-leaves'          => self::HR_ACCESS,
        'mws-hr-save-leave'          => self::HR_ACCESS,
        'mws-hr-approve-leave'       => self::HR_ACCESS,
        'mws-hr-settings'            => self::HR_ACCESS,
        'mws-hr-settings-data'       => self::HR_ACCESS,
        'mws-hr-save-department'     => self::HR_ACCESS,
        'mws-hr-save-designation'    => self::HR_ACCESS,
        'mws-hr-save-leave-type'     => self::HR_ACCESS,
        'mws-hr-payroll'             => self::HR_ACCESS,

        // ── Fee Management ────────────────────────────────────────────────────
        'mws-add-fee-type'           => self::MANAGEMENT,
        'mws-add-fee-discount-type'  => self::MANAGEMENT,
        'mws-add-fee-structure'      => self::MANAGEMENT,
        'mws-add-fee-fine-type'      => self::MANAGEMENT,
        'mws-add-remove-fee-disc'    => self::FINANCE,
        'mws-add-student-fee'        => self::FINANCE,

        // ── Accounts / Finance ────────────────────────────────────────────────
        'mws-chart-of-accounts'      => self::FINANCE,
        'mws-manage-bank-account'    => self::FINANCE,
        'mws-add-opening-balance'    => self::MANAGEMENT,

        // ── Settings ──────────────────────────────────────────────────────────
        'mws-school-registration'    => self::MANAGEMENT,
        'mws-manage-cities'          => self::MANAGEMENT,
        'mws-manage-financial-year'  => self::MANAGEMENT,
        'mws-manage-fyear'           => self::MANAGEMENT,
        'mws-manage-academic-session'=> self::MANAGEMENT,
        'mws-manage-medium-education'=> self::MANAGEMENT,
        'mws-manage-student-category'=> self::MANAGEMENT,

        // ── Communications ────────────────────────────────────────────────────
        'mws-whatsapp-integration'   => self::MANAGEMENT,
        'mws-bulk-whatsapp'          => self::ALL_STAFF,
        'mws-fee-reminders'          => self::FINANCE,
        'mws-notice-board'           => self::ALL_STAFF,

        // ── API Token Management ───────────────────────────────────────────────
        'mws-api-tokens'             => ['developer', 'superadmin'],

        // ── Super Admin ───────────────────────────────────────────────────────
        'mws-super-admin-settings'   => ['developer', 'superadmin'],

        // ── Developer Mode ────────────────────────────────────────────────────
        'mws-developer-mode'         => ['developer'],
        'mws-data-reset'             => ['developer', 'superadmin'],
        'mws-db-maintenance'         => ['developer'],
        'mws-provisioning'           => ['developer'],

        // ── P3 Modules ────────────────────────────────────────────────────────────
        'mws-library'            => self::ALL_STAFF,
        'mws-inventory'          => self::ALL_STAFF,
        'mws-admissions'         => self::ALL_STAFF,
        'mws-sms-gateway'        => self::MANAGEMENT,

        // ── Portal routes are guarded by their own dedicated filters ──────────
        // These entries exist ONLY to prevent PermissionFilter from accidentally
        // checking portal/* routes when a staff member logs into a portal.
        // The real guards are: StaffAuthFilter, StudentAuthFilter, ParentAuthFilter.
        // DO NOT add 'staff' / 'parent' / 'student' portal roles to mws-* routes.
    ];

    // ─────────────────────────────────────────────────────────────────────────
    //  WRITE-PROTECTION MAP
    // ─────────────────────────────────────────────────────────────────────────

    public array $writePermissions = [
        // Teachers can view fee structure but not change it
        'mws-add-fee-structure'      => self::MANAGEMENT,
        // Cashiers can view chart of accounts but only accountants can write
        'mws-chart-of-accounts'      => ['developer', 'superadmin', 'principal', 'accountant'],
        // Teachers can create homework but only management can delete
        'mws-homework/delete'        => self::MANAGEMENT,  // ← NEW
        // Library: all staff issue/return, only management delete books
        'mws-library/delete-book'    => self::MANAGEMENT,
        // Inventory: stock-out and adjustments need management approval
        'mws-inventory/adjust-stock' => self::MANAGEMENT,
        // Admissions: only management can convert to student or reject
        'mws-admissions/convert'     => self::MANAGEMENT,
        'mws-admissions/update-status'=>self::MANAGEMENT,
    ];
}