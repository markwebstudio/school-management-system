<?php

namespace App\Services;

/**
 * DatabaseBackupService
 *
 * Performs MySQL database backups securely.
 *
 * THE PROBLEM THIS SOLVES:
 *   The old code did:
 *     mysqldump --user=root --password=secret mydb > backup.sql
 *
 *   That password is visible to EVERYONE on the server via:
 *     ps aux             → shows live process arguments
 *     /proc/[pid]/cmdline → readable by any local user
 *     shell history      → ~/.bash_history, ~/.zsh_history
 *     web server logs    → if exec() output is logged
 *     error logs         → if escapeshellarg fails on special chars
 *
 * THE FIX — two-strategy approach:
 *
 *   Strategy A (preferred): Write a temporary .my.cnf credentials file
 *   to a 0600 path under sys_get_temp_dir(), pass only --defaults-file
 *   to mysqldump. The password never appears in the command string.
 *   The temp file is deleted in a finally{} block so it's always cleaned up.
 *
 *   Strategy B (fallback): Use CI4's built-in $db->backup() which runs
 *   entirely in PHP — no shell process, no credentials exposure at all.
 *   Slower for large DBs but works on every hosting environment.
 */
class DatabaseBackupService
{
    private array  $dbConfig;
    private string $backupDir;

    public function __construct()
    {
        $this->dbConfig  = config('Database')->default;
        $this->backupDir = WRITEPATH . 'backups/';
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  PUBLIC API
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Run a backup. Tries mysqldump first, falls back to PHP export.
     *
     * @return array{
     *   success: bool,
     *   filename: string,
     *   filepath: string,
     *   size_kb: int,
     *   method: string,
     *   error: string|null
     * }
     */
    public function run(): array
    {
        $this->ensureBackupDir();

        $filename = 'backup_' . date('Y_m_d_His') . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '.sql';
        $filepath = $this->backupDir . $filename;

        // Try Strategy A: mysqldump via temp credentials file
        if ($this->mysqldumpAvailable()) {
            $result = $this->runMysqldump($filepath);
            if ($result['success']) {
                return array_merge($result, ['filename' => $filename, 'filepath' => $filepath]);
            }
            // mysqldump failed — log and fall through to PHP fallback
            log_message('warning', '[Backup] mysqldump failed: ' . ($result['error'] ?? 'unknown'));
        }

        // Strategy B: PHP-native export
        $result = $this->runPhpExport($filepath);
        return array_merge($result, ['filename' => $filename, 'filepath' => $filepath]);
    }

    /**
     * Stream a backup file as a download response.
     * Returns null if file not found. Call from controller.
     */
    public function download(string $filename): ?\CodeIgniter\HTTP\Response
    {
        // Sanitize filename — only allow safe characters to prevent path traversal
        $filename = basename($filename);
        if (! preg_match('/^backup_[\w\-]+\.sql(\.gz)?$/', $filename)) {
            return null;
        }

        $filepath = $this->backupDir . $filename;
        if (! file_exists($filepath)) {
            return null;
        }

        return service('response')
            ->setHeader('Content-Type', 'application/octet-stream')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) filesize($filepath))
            ->setHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->setBody(file_get_contents($filepath));
    }

    /**
     * Delete a backup file by name.
     * Returns true on success, false if file not found or name is invalid.
     */
    public function delete(string $filename): bool
    {
        $filename = basename($filename);
        if (! preg_match('/^backup_[\w\-]+\.sql(\.gz)?$/', $filename)) {
            return false;
        }
        $filepath = $this->backupDir . $filename;
        if (! file_exists($filepath)) {
            return false;
        }
        return unlink($filepath);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  STRATEGY A — mysqldump via .my.cnf temp file
    // ─────────────────────────────────────────────────────────────────────────

    private function runMysqldump(string $outputPath): array
    {
        $cfg        = $this->dbConfig;
        $tmpCnfPath = null;

        try {
            // 1. Write temp credentials file
            $tmpCnfPath = $this->writeTempCredentials($cfg);

            // 2. Build command — password is ONLY in the .my.cnf file, never here
            $port    = ! empty($cfg['port']) ? ' --port=' . (int) $cfg['port'] : '';
            $socket  = ! empty($cfg['socket']) ? ' --socket=' . escapeshellarg($cfg['socket']) : '';

            $cmd = sprintf(
                'mysqldump --defaults-file=%s --host=%s%s%s --single-transaction --routines --triggers %s 2>&1',
                escapeshellarg($tmpCnfPath),
                escapeshellarg($cfg['hostname'] ?? 'localhost'),
                $port,
                $socket,
                escapeshellarg($cfg['database'])
            );

            // 3. Open output file handle directly — avoids shell redirection
            $handle = fopen($outputPath, 'w');
            if (! $handle) {
                throw new \RuntimeException("Cannot open output file: {$outputPath}");
            }

            $descriptors = [
                0 => ['pipe', 'r'],           // stdin
                1 => $handle,                  // stdout → directly to file
                2 => ['pipe', 'w'],           // stderr → captured
            ];

            $process = proc_open($cmd, $descriptors, $pipes);
            fclose($handle);

            if (! is_resource($process)) {
                throw new \RuntimeException('proc_open failed — mysqldump not available.');
            }

            fclose($pipes[0]);
            $stderr     = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $returnCode = proc_close($process);

            if ($returnCode !== 0) {
                // Remove empty/corrupt file
                if (file_exists($outputPath)) unlink($outputPath);
                return ['success' => false, 'method' => 'mysqldump', 'size_kb' => 0, 'error' => trim($stderr)];
            }

            $size = file_exists($outputPath) ? (int)(filesize($outputPath) / 1024) : 0;

            if ($size < 1) {
                if (file_exists($outputPath)) unlink($outputPath);
                return ['success' => false, 'method' => 'mysqldump', 'size_kb' => 0, 'error' => 'Output file was empty.'];
            }

            return ['success' => true, 'method' => 'mysqldump', 'size_kb' => $size, 'error' => null];

        } catch (\Throwable $e) {
            return ['success' => false, 'method' => 'mysqldump', 'size_kb' => 0, 'error' => $e->getMessage()];
        } finally {
            // ALWAYS delete the credentials file — even if an exception was thrown
            if ($tmpCnfPath && file_exists($tmpCnfPath)) {
                unlink($tmpCnfPath);
            }
        }
    }

    /**
     * Write a temporary MySQL option file with 0600 permissions.
     * The file is written to sys_get_temp_dir() — outside the web root.
     * Returns the full path.
     */
    private function writeTempCredentials(array $cfg): string
    {
        $path = sys_get_temp_dir() . '/eduERP_db_' . bin2hex(random_bytes(8)) . '.cnf';

        $content = "[client]\n"
                 . "user="     . addcslashes($cfg['username'] ?? '', "\n\"'\\") . "\n"
                 . "password=" . addcslashes($cfg['password'] ?? '', "\n\"'\\") . "\n";

        // Write with restricted permissions BEFORE writing content
        $fd = fopen($path, 'w');
        if (! $fd) {
            throw new \RuntimeException("Cannot create temp credentials file at {$path}");
        }

        // Set 0600 immediately (owner read/write only)
        chmod($path, 0600);

        fwrite($fd, $content);
        fclose($fd);

        return $path;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  STRATEGY B — pure PHP export (no shell, no credentials leak)
    // ─────────────────────────────────────────────────────────────────────────

    private function runPhpExport(string $outputPath): array
    {
        try {
            $db     = \Config\Database::connect();
            $handle = fopen($outputPath, 'w');

            if (! $handle) {
                throw new \RuntimeException("Cannot open output file: {$outputPath}");
            }

            $cfg = $this->dbConfig;

            // Header
            fwrite($handle, "-- EduERP Database Backup\n");
            fwrite($handle, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
            fwrite($handle, "-- Database:  " . ($cfg['database'] ?? '') . "\n");
            fwrite($handle, "-- Method:    PHP native (no shell)\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($handle, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($handle, "SET NAMES utf8mb4;\n\n");

            // Get all tables
            $tables = $db->query('SHOW TABLES')->getResultArray();
            $tableKey = 'Tables_in_' . ($cfg['database'] ?? '');

            foreach ($tables as $tableRow) {
                $table = $tableRow[$tableKey] ?? array_values($tableRow)[0];

                // DROP + CREATE
                $createRow = $db->query("SHOW CREATE TABLE `{$table}`")->getRowArray();
                $createSql = $createRow['Create Table'] ?? '';

                fwrite($handle, "-- --------------------------------------------------------\n");
                fwrite($handle, "-- Table: `{$table}`\n");
                fwrite($handle, "-- --------------------------------------------------------\n\n");
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($handle, $createSql . ";\n\n");

                // Data — process in 500-row chunks to keep memory bounded
                $offset = 0;
                $chunk  = 500;

                while (true) {
                    $rows = $db->query("SELECT * FROM `{$table}` LIMIT {$chunk} OFFSET {$offset}")->getResultArray();
                    if (empty($rows)) break;

                    fwrite($handle, "INSERT INTO `{$table}` VALUES\n");
                    $lines = [];

                    foreach ($rows as $row) {
                        $values = array_map(function ($val) use ($db) {
                            if ($val === null) return 'NULL';
                            return "'" . $db->escapeLikeString((string) $val) . "'";
                        }, array_values($row));

                        $lines[] = '(' . implode(', ', $values) . ')';
                    }

                    fwrite($handle, implode(",\n", $lines) . ";\n\n");
                    $offset += $chunk;
                }
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($handle);

            $size = (int)(filesize($outputPath) / 1024);
            return ['success' => true, 'method' => 'php_export', 'size_kb' => $size, 'error' => null];

        } catch (\Throwable $e) {
            if (isset($handle) && is_resource($handle)) fclose($handle);
            if (file_exists($outputPath)) unlink($outputPath);
            return ['success' => false, 'method' => 'php_export', 'size_kb' => 0, 'error' => $e->getMessage()];
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  UTILITIES
    // ─────────────────────────────────────────────────────────────────────────

    private function ensureBackupDir(): void
    {
        if (! is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0750, true);
        }

        // Place a .htaccess to block direct web access to backup files
        $htaccess = $this->backupDir . '.htaccess';
        if (! file_exists($htaccess)) {
            file_put_contents($htaccess, "Order Deny,Allow\nDeny from all\n");
        }

        // nginx equivalent hint file
        $nginxHint = $this->backupDir . '.nginx_deny';
        if (! file_exists($nginxHint)) {
            file_put_contents($nginxHint,
                "# Add this to your nginx server block:\n"
              . "# location ~* /writable/backups/ { deny all; }\n"
            );
        }
    }

    private function mysqldumpAvailable(): bool
    {
        // Check if proc_open is available (some hosts disable it)
        if (! function_exists('proc_open')) return false;

        // Check if mysqldump binary exists on PATH
        $test = shell_exec('which mysqldump 2>/dev/null') ?? shell_exec('where mysqldump 2>/dev/null');
        return ! empty(trim((string) $test));
    }
}