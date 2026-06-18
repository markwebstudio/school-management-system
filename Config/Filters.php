<?php
namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;
use App\Filters\AuthFilter;
use App\Filters\LicenseFilter;
use App\Filters\PermissionFilter;

/**
 * CHANGED:
 *  - Added 'staffauth' alias → StaffAuthFilter
 *  - Added staff portal CSRF body-token routes (leave/apply, profile/update, etc.)
 *  - Added homework module CSRF routes
 */
class Filters extends BaseFilters
{
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'auth'          => AuthFilter::class,
        'license'       => LicenseFilter::class,
        'permission'    => PermissionFilter::class,
        'apiauth'       => \App\Filters\ApiAuthFilter::class,
        'parentauth'    => \App\Filters\ParentAuthFilter::class,
        'studentauth'   => \App\Filters\StudentAuthFilter::class,
        'staffauth'     => \App\Filters\StaffAuthFilter::class,   // ← NEW
    ];

    public array $required = [
        'before' => [],
        'after'  => ['performance', 'toolbar'],
    ];

    public array $globals = [
        'before' => ['auth', 'license', 'permission'],
        'after'  => [],
    ];

    public array $methods = [];

    public array $filters = [
        'csrf' => [
            'before' => [
                // ── HR Module (body-token based) ──────────────────────────────
                'mws-hr-save-staff',
                'mws-hr-toggle-status',
                'mws-hr-save-attendance',
                'mws-hr-save-leave',
                'mws-hr-approve-leave',
                'mws-hr-save-department',
                'mws-hr-save-designation',
                'mws-hr-save-leave-type',

                // ── Payroll ──────────────────────────────────────────────────
                'mws-hr-payroll/generate',
                'mws-hr-payroll/mark-paid',
                'mws-hr-payroll/update-row',
                'mws-hr-payroll/save-allowance',
                'mws-hr-payroll/save-deduction',
                'mws-hr-payroll/delete-allowance',
                'mws-hr-payroll/delete-deduction',

                // ── Auth ──────────────────────────────────────────────────────
                'mws-secure-access-portal/login',
                'mws-change-password/save',

                // ── Staff Portal (body-token based) ───────────────────────────
                'staff/login',               // ← NEW
                'staff/leave/apply',         // ← NEW
                'staff/leave/cancel',        // ← NEW
                'staff/profile/update',      // ← NEW
                'staff/profile/password',    // ← NEW

                // ── Student Portal ────────────────────────────────────────────
                'student/homework/mark',     // ← NEW

                // ── Homework admin ────────────────────────────────────────────
                'mws-homework/delete',       // ← NEW
            ],
        ],
    ];
}