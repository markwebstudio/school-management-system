<?php

namespace App\Services;

use Config\Database;

/**
 * BackupRetentionService — Enforces the "keep last N backups" policy.
 *
 * Works in two modes:
 *   enforce(N)  → actually deletes files and DB log rows beyond N
 *   preview(N)  → returns what would be deleted without touching anything
 *
 * Design decisions:
 *   - Always operates on physical files in writable/backups/ as the source
 *     of truth, cross-referenced against backup_logs for DB cleanup.
 *   - Sorted by filename descending (backup_YYYY_MM_DD_HHiiss_xxxxxx.sql),
 *     so newest backups are always protected.
 *   - Orphaned DB log rows (no matching file) are also cleaned up.
 *   - Files not matching the backup_*.sql pattern are never touched.
 *
 * File: app/Services/BackupRetentionService.php
 */
class BackupRetentionService
{
    private string $backupDir;
    private string $filePattern = '/^backup_[\w\-]+\.sql(\.gz)?$/';

    public function __construct()
    {
        $this->backupDir = WRITEPATH . 'backups/';
    }

    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Enforce retention: delete all backup files beyond the most recent $keep.
     * Also removes orphaned DB log rows with no matching file.
     *
     * @return array{ deleted: string[], errors: string[], cleaned_logs: int }
     */
    public function enforce(int $keep): array
    {
        $keep    = max(1, $keep);  // always keep at least 1
        $files   = $this->getSortedBackupFiles();
        $deleted = [];
        $errors  = [];

        // Files beyond the keep window
        $toDelete = array_slice($files, $keep);

        foreach ($toDelete as $filename) {
            $path = $this->backupDir . $filename;
            if (! unlink($path)) {
                $errors[] = "Could not delete: {$filename}";
                continue;
            }
            $deleted[] = $filename;

            // Remove from backup_logs
            Database::connect()
                ->table('backup_logs')
                ->where('filename', $filename)
                ->delete();
        }

        // Clean up orphaned DB log rows (log entry exists but file is gone)
        $cleanedLogs = $this->cleanOrphanedLogs();

        return [
            'deleted'      => $deleted,
            'errors'       => $errors,
            'cleaned_logs' => $cleanedLogs,
        ];
    }

    /**
     * Preview what enforce() would delete — no changes made.
     *
     * @return array{ would_delete: string[], would_keep: string[], total_files: int }
     */
    public function preview(int $keep): array
    {
        $keep  = max(1, $keep);
        $files = $this->getSortedBackupFiles();

        return [
            'would_keep'   => array_slice($files, 0, $keep),
            'would_delete' => array_slice($files, $keep),
            'total_files'  => count($files),
        ];
    }

    /**
     * Return total disk usage of the backup directory in KB.
     */
    public function getTotalSizeKb(): int
    {
        $total = 0;
        foreach ($this->getSortedBackupFiles() as $filename) {
            $path = $this->backupDir . $filename;
            if (file_exists($path)) {
                $total += filesize($path);
            }
        }
        return (int) ($total / 1024);
    }

    /**
     * Count how many valid backup files exist.
     */
    public function getFileCount(): int
    {
        return count($this->getSortedBackupFiles());
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Return backup filenames sorted newest-first.
     * Filename format: backup_YYYY_MM_DD_HHiiss_xxxxxx.sql
     * Lexicographic sort works perfectly for this format.
     */
    private function getSortedBackupFiles(): array
    {
        if (! is_dir($this->backupDir)) {
            return [];
        }

        $files = [];
        foreach (scandir($this->backupDir) as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            if (! preg_match($this->filePattern, $entry)) continue;
            if (! is_file($this->backupDir . $entry)) continue;
            $files[] = $entry;
        }

        // Sort descending — newest first
        rsort($files);
        return $files;
    }

    /**
     * Remove DB log rows whose backup file no longer exists on disk.
     * Returns the number of rows cleaned.
     */
    private function cleanOrphanedLogs(): int
    {
        $db   = Database::connect();
        $rows = $db->table('backup_logs')
            ->select('backup_id, filename')
            ->get()
            ->getResultArray();

        $cleaned = 0;
        foreach ($rows as $row) {
            $filename = $row['filename'];
            // Only clean rows that look like backup files (not empty/manual notes)
            if (! preg_match($this->filePattern, $filename)) continue;
            if (! file_exists($this->backupDir . $filename)) {
                $db->table('backup_logs')
                    ->where('backup_id', $row['backup_id'])
                    ->delete();
                $cleaned++;
            }
        }

        return $cleaned;
    }
}