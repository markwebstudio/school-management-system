<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * SmokeTest — EduERP full smoke test suite.
 *
 * v4 — API controller path fix:
 *   Controllers now checked in ALL THREE locations:
 *     1. Controllers/Api/BaseApiController.php        ← ACTUAL location
 *     2. Controllers/BaseApiController.php            ← legacy flat (old)
 *     3. modules/api/v1/Controllers/BaseApiController.php ← post-Phase-1
 *
 * Usage:
 *   php spark mws:smoke
 *   php spark mws:smoke --module=api
 *   php spark mws:smoke --verbose
 *   php spark mws:smoke --fix
 *
 * File: app/Commands/SmokeTest.php
 */
class SmokeTest extends BaseCommand
{
    protected $group       = 'EduERP';
    protected $name        = 'mws:smoke';
    protected $description = 'EduERP smoke tests — tables, files, RBAC, and module health.';
    protected $usage       = 'mws:smoke [--module=<name>] [--verbose] [--fix]';
    protected $options     = [
        '--module'  => 'Run one module only: migrations|rbac|portals|hr_portal|homework|api|whatsapp',
        '--verbose' => 'Show passing checks too (default: failures only).',
        '--fix'     => 'Print the fix command after each failure.',
    ];

    private array $results = [];
    private bool  $verbose = false;
    private bool  $showFix = false;
    private int   $passed  = 0;
    private int   $failed  = 0;

    public function run(array $params): int
    {
        $this->verbose = (CLI::getOption('verbose') !== null);
        $this->showFix = (CLI::getOption('fix')     !== null);
        $module        = CLI::getOption('module');

        $this->header();

        try {
            $db = Database::connect();
        } catch (\Throwable $e) {
            CLI::error('Cannot connect to database: ' . $e->getMessage());
            return 1;
        }

        $suites = [
            'migrations' => fn() => $this->testMigrations($db),
            'rbac'       => fn() => $this->testRbac(),
            'portals'    => fn() => $this->testPortals($db),
            'hr_portal'  => fn() => $this->testHrPortal($db),
            'homework'   => fn() => $this->testHomework($db),
            'api'        => fn() => $this->testApi($db),
            'whatsapp'   => fn() => $this->testWhatsApp($db),
        ];

        foreach ($suites as $name => $fn) {
            if ($module !== null && $module !== $name) continue;
            CLI::write('▶  ' . strtoupper($name), 'yellow');
            try {
                $fn();
            } catch (\Throwable $e) {
                $this->fail('runner', "Suite '{$name}' threw an exception",
                    $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
            }
            CLI::newLine();
        }

        return $this->summary();
    }

    // =========================================================================
    //  SUITE 1 — Migrations
    // =========================================================================

    private function testMigrations(object $db): void
    {
        $mod = 'migrations';

        $tables = [
            'homework', 'homework_submissions',
            'hr_staff', 'hr_attendance', 'hr_leaves', 'hr_payroll',
            'student_data', 'student_attendance',
            'fee_challans', 'fee_payments',
            'timetable', 'timetable_periods',
            'api_tokens', 'user_sessions',
            'system_settings', 'audit_logs',
            'whatsapp_settings', 'whatsapp_logs',
        ];

        foreach ($tables as $table) {
            $exists = $db->tableExists($table);
            $this->check($mod, "table '{$table}' exists",
                $exists, $exists ? 'OK' : 'MISSING', 'php spark migrate');
        }

        if ($db->tableExists('homework_submissions')) {
            $cols = $db->getFieldNames('homework_submissions') ?? [];
            $this->check($mod, 'homework_submissions.submission_id',
                in_array('submission_id', $cols),
                in_array('submission_id', $cols) ? 'OK' : 'Column missing',
                'php spark migrate:refresh');
        }
    }

    // =========================================================================
    //  SUITE 2 — RBAC
    // =========================================================================

    private function testRbac(): void
    {
        $mod  = 'rbac';
        $rbac = new \Config\RbacConfig();

        foreach (['MANAGEMENT', 'FINANCE', 'ALL_STAFF', 'HR_ACCESS', 'TEACHER_ACCESS'] as $const) {
            $defined = defined("\\Config\\RbacConfig::{$const}");
            $this->check($mod, "RbacConfig::{$const} defined",
                $defined, $defined ? 'OK' : 'MISSING',
                "# Add: public const {$const} = [...]; to app/Config/RbacConfig.php");
        }

        $this->check($mod, "TEACHER_ACCESS includes 'teacher'",
            in_array('teacher', \Config\RbacConfig::TEACHER_ACCESS),
            'roles: ' . implode(', ', \Config\RbacConfig::TEACHER_ACCESS));

        $this->check($mod, "permissions['mws-homework'] defined",
            isset($rbac->permissions['mws-homework']),
            isset($rbac->permissions['mws-homework']) ? 'OK' : 'MISSING',
            "# In RbacConfig::\$permissions add: 'mws-homework' => self::TEACHER_ACCESS");

        foreach (['staff', 'parent', 'student'] as $portal) {
            $found = false;
            foreach (array_keys($rbac->permissions) as $k) {
                if ($k === $portal || str_starts_with($k, $portal . '/')) { $found = true; break; }
            }
            $this->check($mod, "portal '{$portal}/*' NOT in \$permissions",
                ! $found,
                $found ? 'Found — remove it; portal routes use dedicated filter guards' : 'OK');
        }

        $keys  = array_keys($rbac->permissions);
        $dupes = array_diff_assoc($keys, array_unique($keys));
        $this->check($mod, 'no duplicate keys in $permissions',
            empty($dupes), empty($dupes) ? 'OK' : 'Duplicates: ' . implode(', ', $dupes));
    }

    // =========================================================================
    //  SUITE 3 — Portals
    // =========================================================================

    private function testPortals(object $db): void
    {
        $mod = 'portals';

        $cols = $db->getFieldNames('user_sessions') ?? [];
        foreach (['session_id', 'user_id', 'is_valid', 'last_activity'] as $col) {
            $this->check($mod, "user_sessions.{$col}",
                in_array($col, $cols), in_array($col, $cols) ? 'OK' : 'Missing column',
                'php spark migrate');
        }

        foreach (['StaffAuthFilter', 'StudentAuthFilter', 'ParentAuthFilter', 'ApiAuthFilter'] as $filter) {
            $path   = APPPATH . 'Filters/' . $filter . '.php';
            $exists = file_exists($path);
            $this->check($mod, "{$filter}.php in app/Filters/", $exists, $exists ? 'OK' : 'FILE NOT FOUND');
        }

        // Portal controllers — check pre-Phase-1 and post-Phase-1 paths
        $controllers = [
            'ParentAuthController'    => ['Controllers/ParentAuthCont.php',   'modules/portals/parent/Controllers/ParentAuthController.php'],
            'ParentPortalController'  => ['Controllers/ParentPortalCont.php', 'modules/portals/parent/Controllers/ParentPortalController.php'],
            'StaffAuthController'     => ['Controllers/StaffAuthCont.php',    'modules/portals/staff/Controllers/StaffAuthController.php'],
            'StaffPortalController'   => ['Controllers/StaffPortalCont.php',  'modules/portals/staff/Controllers/StaffPortalController.php'],
            'StudentAuthController'   => ['Controllers/StudentAuthCont.php',  'modules/portals/student/Controllers/StudentAuthController.php'],
            'StudentPortalController' => ['Controllers/StudentPortalCont.php','modules/portals/student/Controllers/StudentPortalController.php'],
        ];

        foreach ($controllers as $label => [$legacy, $new]) {
            $found = file_exists(APPPATH . $legacy) || file_exists(APPPATH . $new);
            $note  = file_exists(APPPATH . $new)
                ? '(Phase 1 path)'
                : (file_exists(APPPATH . $legacy) ? '(legacy — Phase 1 not done yet)' : 'NOT FOUND');
            $this->check($mod, "{$label} exists", $found, $found ? $note : 'NOT FOUND in either location');
        }

        $filtersCfgPath = APPPATH . 'Config/Filters.php';
        if (file_exists($filtersCfgPath)) {
            $cfg = file_get_contents($filtersCfgPath);
            foreach (['staffauth', 'parentauth', 'studentauth', 'apiauth'] as $alias) {
                $this->check($mod, "Filters.php alias '{$alias}'",
                    str_contains($cfg, $alias),
                    str_contains($cfg, $alias) ? 'OK' : "MISSING — add to \$aliases",
                    "# Edit app/Config/Filters.php: '{$alias}' => \\App\\Filters\\...::class");
            }
        } else {
            $this->fail($mod, 'app/Config/Filters.php exists', 'FILE NOT FOUND');
        }
    }

    // =========================================================================
    //  SUITE 4 — HR Portal
    // =========================================================================

    private function testHrPortal(object $db): void
    {
        $mod = 'hr_portal';

        if ($db->tableExists('hr_staff')) {
            $cols = $db->getFieldNames('hr_staff') ?? [];
            $this->check($mod, 'hr_staff.user_id column',
                in_array('user_id', $cols),
                in_array('user_id', $cols) ? 'OK' : 'MISSING — run migration 2025-06-06-100000_AddStaffPortalUserLink',
                'php spark migrate');
        } else {
            $this->fail($mod, 'hr_staff table exists', 'TABLE MISSING', 'php spark migrate');
        }

        if ($db->tableExists('system_settings')) {
            try {
                $row = $db->query(
                    "SELECT ss_value FROM system_settings WHERE ss_key = 'staff_portal_enabled' LIMIT 1"
                )->getRowArray();
                $this->check($mod, "system_settings: staff_portal_enabled",
                    ! empty($row),
                    empty($row) ? "Key not seeded — run: php spark migrate" : "value = {$row['ss_value']}",
                    'php spark migrate');
            } catch (\Throwable $e) {
                $this->fail($mod, 'system_settings query', $e->getMessage());
            }
        } else {
            $this->fail($mod, 'system_settings table exists', 'TABLE MISSING', 'php spark migrate');
        }

        $hwPaths = [
            APPPATH . 'Models/HomeworkModel.php',
            APPPATH . 'modules/homework/Models/Homework.php',
        ];
        $hwFound = array_filter($hwPaths, 'file_exists');
        $this->check($mod, 'HomeworkModel file exists',
            ! empty($hwFound), ! empty($hwFound) ? implode(', ', $hwFound) : 'NOT FOUND');

        $hwSubPaths = [
            APPPATH . 'Models/HomeworkSubmissionModel.php',
            APPPATH . 'modules/homework/Models/HomeworkSubmission.php',
        ];
        $hwSubFound = array_filter($hwSubPaths, 'file_exists');
        $this->check($mod, 'HomeworkSubmissionModel file exists',
            ! empty($hwSubFound), ! empty($hwSubFound) ? implode(', ', $hwSubFound) : 'NOT FOUND');
    }

    // =========================================================================
    //  SUITE 5 — Homework
    // =========================================================================

    private function testHomework(object $db): void
    {
        $mod = 'homework';

        foreach (['homework', 'homework_submissions'] as $table) {
            $exists = $db->tableExists($table);
            $this->check($mod, "table '{$table}' exists",
                $exists, $exists ? 'OK' : 'MISSING', 'php spark migrate');
        }

        if ($db->tableExists('homework')) {
            $cols = $db->getFieldNames('homework') ?? [];
            foreach (['homework_id', 'tenant_id', 'class_id', 'section_id', 'subject_id', 'due_date', 'title', 'is_active'] as $col) {
                $this->check($mod, "homework.{$col}",
                    in_array($col, $cols), in_array($col, $cols) ? 'OK' : 'Column MISSING');
            }
        }

        if ($db->tableExists('homework_submissions')) {
            $cols = $db->getFieldNames('homework_submissions') ?? [];
            foreach (['submission_id', 'homework_id', 'student_id', 'status', 'submitted_at'] as $col) {
                $this->check($mod, "homework_submissions.{$col}",
                    in_array($col, $cols), in_array($col, $cols) ? 'OK' : 'Column MISSING');
            }
        }

        // HomeworkController — check all three possible locations
        $ctrlPaths = [
            APPPATH . 'Controllers/HomeworkCont.php',
            APPPATH . 'modules/homework/Controllers/HomeworkController.php',
        ];
        $found = array_filter($ctrlPaths, 'file_exists');
        $this->check($mod, 'HomeworkController file exists',
            ! empty($found), ! empty($found) ? implode(', ', $found) : 'NOT FOUND');
    }

    // =========================================================================
    //  SUITE 6 — API
    // =========================================================================

    private function testApi(object $db): void
    {
        $mod = 'api';

        $exists = $db->tableExists('api_tokens');
        $this->check($mod, "table 'api_tokens' exists",
            $exists, $exists ? 'OK' : 'MISSING', 'php spark migrate');

        if ($exists) {
            $cols = $db->getFieldNames('api_tokens') ?? [];
            foreach (['token_id', 'token_hash', 'token_prefix', 'scopes', 'is_active', 'expires_at'] as $col) {
                $this->check($mod, "api_tokens.{$col}",
                    in_array($col, $cols), in_array($col, $cols) ? 'OK' : 'Column MISSING');
            }
        }

        $filterPath = APPPATH . 'Filters/ApiAuthFilter.php';
        $this->check($mod, 'ApiAuthFilter.php in app/Filters/',
            file_exists($filterPath), file_exists($filterPath) ? 'OK' : 'FILE NOT FOUND');

        // ─────────────────────────────────────────────────────────────────────
        // API controllers — check ALL THREE possible locations:
        //   1. Controllers/Api/      ← ACTUAL location (namespace App\Controllers\Api)
        //   2. Controllers/          ← legacy flat location (old versions)
        //   3. modules/api/v1/Controllers/ ← post-Phase-1 location
        // ─────────────────────────────────────────────────────────────────────
        $apiControllers = [
            'BaseApiController',
            'StudentsApiController',
            'AttendanceApiController',
            'FeesApiController',
            'HomeworkApiController',
            'PortalApiController',
            'ApiTokenController',
        ];

        foreach ($apiControllers as $ctrl) {
            $paths = [
                APPPATH . "Controllers/Api/{$ctrl}.php",           // actual location
                APPPATH . "Controllers/{$ctrl}.php",               // legacy flat
                APPPATH . "modules/api/v1/Controllers/{$ctrl}.php", // post-Phase-1
            ];

            $foundPath = null;
            foreach ($paths as $p) {
                if (file_exists($p)) { $foundPath = $p; break; }
            }

            $note = $foundPath
                ? (str_contains($foundPath, 'Controllers/Api/')    ? '(Controllers/Api/ ✓)' :
                  (str_contains($foundPath, 'modules/api/')        ? '(Phase 1 path ✓)'      :
                                                                      '(legacy flat path)'))
                : 'NOT FOUND in Controllers/Api/, Controllers/, or modules/api/v1/Controllers/';

            $this->check($mod, "{$ctrl} exists", $foundPath !== null, $foundPath ? $note : $note);
        }

        // Scope check — find ApiTokenController wherever it lives
        $tokenCtrl = null;
        foreach ([
            APPPATH . 'Controllers/Api/ApiTokenController.php',
            APPPATH . 'Controllers/ApiTokenController.php',
            APPPATH . 'modules/api/v1/Controllers/ApiTokenController.php',
        ] as $p) {
            if (file_exists($p)) { $tokenCtrl = $p; break; }
        }

        if ($tokenCtrl) {
            $content = file_get_contents($tokenCtrl);
            foreach (['homework:read', 'homework:write', 'portal:read', 'reports:read'] as $scope) {
                $this->check($mod, "scope '{$scope}' in ALLOWED_SCOPES",
                    str_contains($content, "'{$scope}'"),
                    str_contains($content, "'{$scope}'") ? 'OK' : 'MISSING — add to ALLOWED_SCOPES');
            }
        } else {
            $this->fail($mod, 'ApiTokenController found for scope check', 'FILE NOT FOUND');
        }
    }

    // =========================================================================
    //  SUITE 7 — WhatsApp
    // =========================================================================

    private function testWhatsApp(object $db): void
    {
        $mod = 'whatsapp';

        foreach (['whatsapp_settings', 'whatsapp_logs'] as $table) {
            $exists = $db->tableExists($table);
            $this->check($mod, "table '{$table}' exists",
                $exists, $exists ? 'OK' : 'MISSING', 'php spark migrate');
        }

        $svcPath = APPPATH . 'Services/WhatsAppNotificationService.php';
        $this->check($mod, 'WhatsAppNotificationService.php exists',
            file_exists($svcPath), file_exists($svcPath) ? 'OK' : 'FILE NOT FOUND');

        if (file_exists($svcPath)) {
            $content = file_get_contents($svcPath);
            foreach (['homework_assigned', 'leave_approved', 'leave_rejected', 'parent_portal_signup'] as $event) {
                $this->check($mod, "event '{$event}' defined",
                    str_contains($content, "'{$event}'"),
                    str_contains($content, "'{$event}'") ? 'OK' : 'MISSING — add to DEFAULTS array');
            }
            $this->check($mod, 'send() is a static method',
                str_contains($content, 'public static function send('),
                str_contains($content, 'public static function send(') ? 'OK' : 'Must be static');
        }
    }

    // =========================================================================
    //  HELPERS
    // =========================================================================

    private function check(string $module, string $label, bool $pass, string $detail = '', string $fix = ''): void
    {
        $this->results[] = compact('module', 'label', 'pass', 'detail', 'fix');

        if ($pass) {
            $this->passed++;
            if ($this->verbose) CLI::write("    \033[32m✓\033[0m {$label}", 'green');
        } else {
            $this->failed++;
            CLI::write("    \033[31m✗\033[0m {$label}", 'red');
            if ($detail) CLI::write("      → {$detail}", 'light_red');
            if ($this->showFix && $fix) CLI::write("      FIX: {$fix}", 'cyan');
        }
    }

    private function fail(string $module, string $label, string $detail = '', string $fix = ''): void
    {
        $this->check($module, $label, false, $detail, $fix);
    }

    private function header(): void
    {
        $dt  = date('d M Y  H:i');
        $pad = str_repeat(' ', max(0, 54 - strlen($dt)));
        CLI::newLine();
        CLI::write('┌──────────────────────────────────────────────────────────┐', 'cyan');
        CLI::write('│  EduERP Smoke Test Suite                                 │', 'cyan');
        CLI::write("│  {$dt}{$pad}│", 'cyan');
        CLI::write('└──────────────────────────────────────────────────────────┘', 'cyan');
        CLI::newLine();
    }

    private function summary(): int
    {
        $total = $this->passed + $this->failed;
        CLI::write(str_repeat('─', 60), 'dark_gray');

        if ($this->failed === 0) {
            CLI::write("  \033[32m✓\033[0m All {$total} checks passed.", 'green');
        } else {
            CLI::write("  {$total} checks  |  ✓ {$this->passed} passed  |  ✗ {$this->failed} failed", 'red');
            CLI::newLine();
            CLI::write('  FAILED CHECKS:', 'red');
            foreach ($this->results as $r) {
                if (! $r['pass']) {
                    CLI::write("    ✗ [{$r['module']}] {$r['label']}", 'red');
                    if ($r['detail']) CLI::write("        → {$r['detail']}", 'light_red');
                }
            }
            CLI::newLine();
            CLI::write('  Tip: --fix shows the fix command per failure.', 'yellow');
            CLI::write('  Tip: --verbose shows passing checks too.', 'yellow');
        }

        CLI::newLine();
        return $this->failed > 0 ? 1 : 0;
    }
}