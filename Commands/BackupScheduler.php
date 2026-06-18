<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\DatabaseBackupService;
use App\Services\BackupNotificationService;
use App\Services\BackupRetentionService;
use App\Models\BackupLogModel;
use App\Models\SystemSettingModel;
use App\Services\AuditLogger;

/**
 * BackupScheduler — Automated scheduled database backup command.
 *
 * Usage:
 *   php spark backup:run               # full run (backup + retention + notify)
 *   php spark backup:run --dry-run     # simulate — no writes, no deletions
 *   php spark backup:run --no-notify   # skip email notification
 *   php spark backup:run --force       # ignore backup_auto setting, run anyway
 *
 * Cron (runs daily at 2:00 AM):
 *   0 2 * * * /usr/bin/php /var/www/html/spark backup:run >> /var/www/html/writable/logs/backup_cron.log 2>&1
 *
 * The command:
 *   1. Checks backup_auto system setting (unless --force)
 *   2. Runs DatabaseBackupService::run() (mysqldump → PHP fallback)
 *   3. Logs result to backup_logs table
 *   4. Enforces retention policy (deletes old files beyond keep limit)
 *   5. Sends email notification (success or failure) if configured
 *   6. Writes to audit_logs
 *   7. Exits with code 0 on success, 1 on failure (cron-friendly)
 *
 * File: app/Commands/BackupScheduler.php
 */
class BackupScheduler extends BaseCommand
{
    protected $group       = 'Backup';
    protected $name        = 'backup:run';
    protected $description = 'Run the scheduled database backup with retention enforcement and email notification.';
    protected $usage       = 'backup:run [options]';
    protected $options     = [
        '--dry-run'   => 'Simulate the run — no backup created, no files deleted.',
        '--no-notify' => 'Skip the email notification even if configured.',
        '--force'     => 'Run even if backup_auto is disabled in system settings.',
        '--keep'      => 'Override retention count (e.g. --keep=14). Default: uses system setting.',
    ];

    public function run(array $params): int
    {
        $isDryRun   = array_key_exists('dry-run',   $params);
        $noNotify   = array_key_exists('no-notify', $params);
        $force      = array_key_exists('force',     $params);
        $keepParam  = isset($params['keep']) ? (int) $params['keep'] : null;

        $startTime = microtime(true);
        $this->printHeader();

        // ── 1. Load system settings ───────────────────────────────────────────
        $settingModel = new SystemSettingModel();
        $settings     = $settingModel->getAll();

        $backupEnabled = ($settings['backup_auto'] ?? '0') === '1';
        $keepCount     = $keepParam ?? (int) ($settings['backup_keep_count'] ?? 7);
        $notifyEnabled = ($settings['backup_notify'] ?? '0') === '1';

        if (! $backupEnabled && ! $force) {
            CLI::write('[SKIP] Automatic backup is disabled in system settings.', 'yellow');
            CLI::write('       Use --force to run anyway.', 'yellow');
            return 0;
        }

        if ($isDryRun) {
            CLI::write('[DRY RUN] No backup will be created. No files deleted.', 'cyan');
        }

        // ── 2. Run the backup ─────────────────────────────────────────────────
        CLI::write('[1/4] Running database backup...', 'white');

        $result = ['success' => false, 'filename' => 'dry-run.sql',
                   'size_kb' => 0, 'method' => 'dry-run', 'error' => null];

        if (! $isDryRun) {
            $backupService = new DatabaseBackupService();
            $result        = $backupService->run();
        }

        if ($result['success'] || $isDryRun) {
            CLI::write(
                '       ✓ Backup created: ' . $result['filename']
                . ' (' . number_format($result['size_kb']) . ' KB'
                . ', method: ' . $result['method'] . ')',
                'green'
            );
        } else {
            CLI::error('       ✗ Backup FAILED: ' . ($result['error'] ?? 'Unknown error'));
        }

        // ── 3. Log to backup_logs ─────────────────────────────────────────────
        CLI::write('[2/4] Writing backup log...', 'white');

        if (! $isDryRun) {
            $logModel = new BackupLogModel();
            $logModel->logBackup([
                'filename'    => $result['filename']   ?? 'unknown.sql',
                'size_kb'     => $result['size_kb']    ?? 0,
                'backup_type' => 'scheduled',
                'status'      => $result['success'] ? 'success' : 'failed',
                'notes'       => $result['success']
                                    ? 'Scheduled via cron | Method: ' . ($result['method'] ?? 'unknown')
                                    : ($result['error'] ?? 'Unknown error'),
                'created_by'  => 0,  // 0 = system/cron
            ]);

            // Audit log
            AuditLogger::log(
                'Settings',
                $result['success'] ? 'scheduled_backup_success' : 'scheduled_backup_failed',
                null,
                $result['filename'] ?? null,
                $result['success']
                    ? 'Scheduled backup created (' . $result['size_kb'] . ' KB)'
                    : 'Scheduled backup failed: ' . ($result['error'] ?? '')
            );
        }

        CLI::write('       ✓ Log entry written.', 'green');

        // ── 4. Enforce retention policy ───────────────────────────────────────
        CLI::write('[3/4] Enforcing retention policy (keep last ' . $keepCount . ' backups)...', 'white');

        $retentionResult = ['deleted' => [], 'errors' => []];

        if (! $isDryRun) {
            $retentionService = new BackupRetentionService();
            $retentionResult  = $retentionService->enforce($keepCount);
        } else {
            $retentionService = new BackupRetentionService();
            $retentionResult  = $retentionService->preview($keepCount);
            CLI::write('       [DRY RUN] Would delete: ' . implode(', ', $retentionResult['would_delete'] ?? ['none']), 'cyan');
        }

        if (! empty($retentionResult['deleted'])) {
            CLI::write(
                '       ✓ Deleted ' . count($retentionResult['deleted'])
                . ' old backup(s): ' . implode(', ', $retentionResult['deleted']),
                'green'
            );
        } else {
            CLI::write('       ✓ No old backups to delete.', 'green');
        }

        if (! empty($retentionResult['errors'])) {
            foreach ($retentionResult['errors'] as $e) {
                CLI::write('       ⚠ ' . $e, 'yellow');
            }
        }

        // ── 5. Send email notification ────────────────────────────────────────
        CLI::write('[4/4] Sending notification...', 'white');

        if ($noNotify || ! $notifyEnabled) {
            CLI::write('       Notification skipped (disabled or --no-notify flag).', 'yellow');
        } elseif (! $isDryRun) {
            $notifier     = new BackupNotificationService();
            $notifResult  = $notifier->send($result, $retentionResult, $keepCount);

            if ($notifResult['sent']) {
                CLI::write('       ✓ Email sent to: ' . $notifResult['recipient'], 'green');
            } elseif ($notifResult['skipped']) {
                CLI::write('       Notification skipped: ' . $notifResult['reason'], 'yellow');
            } else {
                CLI::write('       ⚠ Email failed: ' . $notifResult['error'], 'yellow');
                // Non-fatal — backup is still a success even if email fails
            }
        }

        // ── Summary ───────────────────────────────────────────────────────────
        $elapsed = round(microtime(true) - $startTime, 2);
        CLI::newLine();
        CLI::write('─────────────────────────────────────────', 'dark_gray');

        if ($result['success'] || $isDryRun) {
            CLI::write('✓ BACKUP COMPLETE in ' . $elapsed . 's', 'green');
            CLI::write(
                '  File    : ' . ($result['filename'] ?? 'n/a') . "\n"
              . '  Size    : ' . number_format($result['size_kb']) . " KB\n"
              . '  Method  : ' . ($result['method'] ?? 'n/a') . "\n"
              . '  Retained: ' . $keepCount . ' backups',
                'white'
            );
            return 0;
        } else {
            CLI::error('✗ BACKUP FAILED in ' . $elapsed . 's');
            CLI::write('  Error: ' . ($result['error'] ?? 'Unknown'), 'red');
            return 1;
        }
    }

    private function printHeader(): void
    {
        CLI::newLine();
        CLI::write('═══════════════════════════════════════════', 'cyan');
        CLI::write('  EduERP Backup Scheduler  — ' . date('d M Y H:i:s'), 'cyan');
        CLI::write('═══════════════════════════════════════════', 'cyan');
        CLI::newLine();
    }
}