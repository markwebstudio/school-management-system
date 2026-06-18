<?php
namespace App\Controllers;

use App\Services\DatabaseBackupService;
use App\Services\AuditLogger;
use Config\Database;

/**
 * DbMaintenanceCont — Database Log Cleanup Manager
 *
 * File: app/Controllers/DbMaintenanceCont.php
 *
 * Routes to add in Routes.php (inside Developer Mode group):
 *   $routes->group('mws-db-maintenance', function($routes) {
 *       $routes->get('/',                'DbMaintenanceCont::Manage');
 *       $routes->get('stats',            'DbMaintenanceCont::GetStats');
 *       $routes->get('preview',          'DbMaintenanceCont::Preview');
 *       $routes->post('execute',         'DbMaintenanceCont::Execute');
 *       $routes->get('health',           'DbMaintenanceCont::GetHealth');
 *       $routes->post('save-auto',       'DbMaintenanceCont::SaveAutoCleanup');
 *       $routes->get('history',          'DbMaintenanceCont::GetHistory');
 *   });
 */
class DbMaintenanceCont extends BaseController
{
    public function __construct()
    {
        if (!session()->get('is_developer')) {
            redirect()->to(base_url('mws-dashboard'))->send(); exit;
        }
    }

    // ── Main page ─────────────────────────────────────────────────────────────
    public function Manage()
    {
        $configs = Database::connect()->table('db_cleanup_config')
            ->orderBy('display_name')->get()->getResultArray();
        return view('developer/db_maintenance', [
            'title'   => 'Database Maintenance',
            'configs' => $configs,
        ]);
    }

    // ── Live stats for header cards (AJAX) ────────────────────────────────────
    public function GetStats()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid.');
        $db = Database::connect();

        // Total DB size
        $dbName  = config('Database')->default['database'];
        $sizeRow = $db->query("
            SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
            FROM information_schema.TABLES
            WHERE table_schema = ?
        ", [$dbName])->getRowArray();

        // Largest tables
        $topTables = $db->query("
            SELECT table_name, table_rows,
                   ROUND((data_length + index_length) / 1024, 0) AS size_kb
            FROM information_schema.TABLES
            WHERE table_schema = ?
            ORDER BY (data_length + index_length) DESC
            LIMIT 8
        ", [$dbName])->getResultArray();

        // Today's log entries (sum across all log tables)
        $configs = $db->table('db_cleanup_config')->get()->getResultArray();
        $todayTotal = 0;
        $logCounts  = [];
        $today = date('Y-m-d');

        foreach ($configs as $c) {
            try {
                $exists = $db->query("SHOW TABLES LIKE '{$c['table_name']}'")->getResultArray();
                if (empty($exists)) { $logCounts[$c['log_type']] = 0; continue; }

                $q = "SELECT COUNT(*) AS cnt FROM `{$c['table_name']}` WHERE DATE(`{$c['date_column']}`) = ?";
                $cnt = (int)($db->query($q, [$today])->getRowArray()['cnt'] ?? 0);
                $logCounts[$c['log_type']] = $cnt;
                $todayTotal += $cnt;
            } catch (\Throwable $e) { $logCounts[$c['log_type']] = 0; }
        }

        // Recommendations: tables with > 50k rows
        $recs = array_filter($topTables, fn($t) => (int)$t['table_rows'] > 50000);

        return $this->response->setJSON([
            'status'      => true,
            'size_mb'     => $sizeRow['size_mb'] ?? 0,
            'top_tables'  => $topTables,
            'today_logs'  => $todayTotal,
            'log_counts'  => $logCounts,
            'recommendations' => count($recs),
        ]);
    }

    // ── Preview — show record counts before any deletion ─────────────────────
    public function Preview()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid.');

        $logTypes  = $this->request->getGet('types')     ?? [];
        $dateFrom  = $this->request->getGet('date_from') ?? '';
        $dateTo    = $this->request->getGet('date_to')   ?? '';

        if (empty($logTypes)) return $this->jsonError('Select at least one log type.');

        $db      = Database::connect();
        $tenantId= (int)session()->get('tenant_id');
        $preview = [];
        $total   = 0;

        $configs = $db->table('db_cleanup_config')
            ->whereIn('log_type', $logTypes)->get()->getResultArray();

        foreach ($configs as $c) {
            try {
                $exists = $db->query("SHOW TABLES LIKE '{$c['table_name']}'")->getResultArray();
                if (empty($exists)) continue;

                $builder = $db->table($c['table_name']);

                // Date range filter
                if ($dateFrom) $builder->where("`{$c['date_column']}` >=", $dateFrom . ' 00:00:00');
                if ($dateTo)   $builder->where("`{$c['date_column']}` <=", $dateTo   . ' 23:59:59');

                // Tenant scope if column exists
                if ($c['tenant_column']) {
                    $builder->where($c['tenant_column'], $tenantId);
                }

                $count = $builder->countAllResults();
                $total += $count;

                $preview[] = [
                    'log_type'    => $c['log_type'],
                    'display'     => $c['display_name'],
                    'table'       => $c['table_name'],
                    'count'       => $count,
                    'date_col'    => $c['date_column'],
                ];
            } catch (\Throwable $e) { continue; }
        }

        return $this->response->setJSON([
            'status'  => true,
            'preview' => $preview,
            'total'   => $total,
        ]);
    }

    // ── Execute cleanup ───────────────────────────────────────────────────────
    public function Execute()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid.');

        $logTypes  = $this->request->getPost('types')     ?? [];
        $dateFrom  = $this->request->getPost('date_from') ?? '';
        $dateTo    = $this->request->getPost('date_to')   ?? '';
        $password  = $this->request->getPost('password')  ?? '';
        $userId    = (int)session()->get('user_id');
        $tenantId  = (int)session()->get('tenant_id');

        if (empty($logTypes)) return $this->jsonError('Select at least one log type.');
        if (!$this->verifyPassword($password)) return $this->jsonError('Incorrect password. Cleanup cancelled.');

        // ── Backup first ──────────────────────────────────────────────────────
        $backup = (new DatabaseBackupService())->run();
        if (!$backup['success']) {
            return $this->jsonError('Backup failed — cleanup aborted. ' . $backup['error']);
        }

        $db      = Database::connect();
        $deleted = [];
        $total   = 0;

        $configs = $db->table('db_cleanup_config')
            ->whereIn('log_type', $logTypes)->get()->getResultArray();

        $db->transStart();
        try {
            foreach ($configs as $c) {
                $exists = $db->query("SHOW TABLES LIKE '{$c['table_name']}'")->getResultArray();
                if (empty($exists)) continue;

                $builder = $db->table($c['table_name']);
                if ($dateFrom) $builder->where("`{$c['date_column']}` >=", $dateFrom . ' 00:00:00');
                if ($dateTo)   $builder->where("`{$c['date_column']}` <=", $dateTo   . ' 23:59:59');
                if ($c['tenant_column']) $builder->where($c['tenant_column'], $tenantId);

                // Count before delete
                $count = (clone $builder)->countAllResults(false);
                $builder->delete();

                $deleted[$c['log_type']] = $count;
                $total += $count;

                // Update last_cleaned
                $db->table('db_cleanup_config')
                    ->where('log_type', $c['log_type'])
                    ->update(['last_cleaned' => date('Y-m-d H:i:s'), 'last_count' => $count]);
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->jsonError('Cleanup failed (rolled back): ' . $e->getMessage());
        }

        // ── Audit log ─────────────────────────────────────────────────────────
        $db->table('db_cleanup_logs')->insert([
            'user_id'         => $userId,
            'username'        => session()->get('username'),
            'log_types'       => json_encode($logTypes),
            'date_from'       => $dateFrom ?: null,
            'date_to'         => $dateTo   ?: null,
            'records_deleted' => json_encode($deleted),
            'total_deleted'   => $total,
            'backup_file'     => $backup['filename'] ?? null,
            'ip_address'      => $this->request->getIPAddress(),
        ]);

        AuditLogger::log('Settings', 'db_cleanup_executed', null, implode(',', $logTypes),
            "Deleted {$total} records from " . count($logTypes) . " log tables");

        return $this->response->setJSON([
            'status'      => true,
            'message'     => "Cleanup complete. {$total} records deleted from " . count($deleted) . ' tables.',
            'deleted'     => $deleted,
            'total'       => $total,
            'backup_file' => $backup['filename'] ?? null,
        ]);
    }

    // ── DB Health Report ─────────────────────────────────────────────────────
    public function GetHealth()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid.');
        $db     = Database::connect();
        $dbName = config('Database')->default['database'];

        // All tables with sizes
        $tables = $db->query("
            SELECT table_name AS tbl,
                   table_rows AS rows,
                   ROUND(data_length/1024, 0)                AS data_kb,
                   ROUND(index_length/1024, 0)               AS index_kb,
                   ROUND((data_length+index_length)/1024, 0) AS total_kb,
                   data_free
            FROM information_schema.TABLES
            WHERE table_schema = ?
            ORDER BY (data_length+index_length) DESC
        ", [$dbName])->getResultArray();

        // Tables without any indexes (potential performance issue)
        $noIndex = $db->query("
            SELECT t.table_name
            FROM information_schema.TABLES t
            LEFT JOIN information_schema.STATISTICS s
                ON s.table_schema = t.table_schema AND s.table_name = t.table_name
            WHERE t.table_schema = ?
              AND s.index_name IS NULL
              AND t.table_rows > 100
        ", [$dbName])->getResultArray();

        // Total size
        $totalSize = array_sum(array_column($tables, 'total_kb'));

        return $this->response->setJSON([
            'status'     => true,
            'tables'     => $tables,
            'no_index'   => $noIndex,
            'total_kb'   => $totalSize,
            'total_mb'   => round($totalSize / 1024, 2),
            'table_count'=> count($tables),
        ]);
    }

    // ── Save auto-cleanup schedule ────────────────────────────────────────────
    public function SaveAutoCleanup()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid.');
        $configs = $this->request->getPost('configs') ?? [];
        $db = Database::connect();
        foreach ($configs as $logType => $days) {
            $db->table('db_cleanup_config')
                ->where('log_type', $logType)
                ->update(['auto_days' => (int)$days]);
        }
        AuditLogger::log('Settings', 'auto_cleanup_saved', null, null, 'Auto-cleanup schedule updated');
        return $this->response->setJSON(['status' => true, 'message' => 'Auto-cleanup schedule saved.']);
    }

    // ── History ───────────────────────────────────────────────────────────────
    public function GetHistory()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid.');
        $logs = Database::connect()->table('db_cleanup_logs')
            ->orderBy('executed_at','DESC')->limit(30)->get()->getResultArray();
        return $this->response->setJSON(['status' => true, 'logs' => $logs]);
    }

    private function verifyPassword(string $password): bool
    {
        if (!$password) return false;
        $hash = Database::connect()->table('users')
            ->select('password_hash')
            ->where('user_id', (int)session()->get('user_id'))
            ->get()->getRow()?->password_hash;
        return $hash && password_verify($password, $hash);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}