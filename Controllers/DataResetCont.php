<?php
namespace App\Controllers;

use App\Models\DataResetModel;
use App\Services\AuditLogger;
use App\Services\DatabaseBackupService;

/**
 * DataResetCont — Data Reset Center
 * File: app/Controllers/DataResetCont.php
 *
 * Routes to add in Routes.php:
 *   $routes->group('mws-data-reset', function($routes) {
 *       $routes->get('/',                     'DataResetCont::Manage');
 *       $routes->get('get-tables',            'DataResetCont::GetTables');
 *       $routes->get('get-logs',              'DataResetCont::GetLogs');
 *       $routes->get('get-stats',             'DataResetCont::GetStats');
 *       $routes->post('toggle-allowed',       'DataResetCont::ToggleAllowed');
 *       $routes->post('execute',              'DataResetCont::Execute');
 *       $routes->post('execute-preset',       'DataResetCont::ExecutePreset');
 *   });
 */
class DataResetCont extends BaseController
{
    protected DataResetModel $resetModel;

    public function __construct()
    {
        $this->resetModel = new DataResetModel();
    }

    // ── Main page ─────────────────────────────────────────────────────────────
    public function Manage()
    {
        // Developer or superadmin only
        if (!session()->get('is_developer') && session()->get('role') !== 'superadmin') {
            return redirect()->to(base_url('mws-dashboard'))->with('error','Access denied.');
        }
        return view('developer/data_reset_center', ['title' => 'Data Reset Center']);
    }

    // ── Get all tables with counts (AJAX) ─────────────────────────────────────
    public function GetTables()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $tenantId = (int) session()->get('tenant_id');
        $tables   = $this->resetModel->getAllWithCounts($tenantId);
        // Group by category for frontend
        $grouped = [];
        foreach ($tables as $t) {
            $grouped[$t['category']][] = $t;
        }
        return $this->response->setJSON(['status' => true, 'tables' => $tables, 'grouped' => $grouped]);
    }

    // ── Stats for header cards ────────────────────────────────────────────────
    public function GetStats()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $stats = $this->resetModel->getStats((int) session()->get('tenant_id'));
        return $this->response->setJSON(['status' => true, 'stats' => $stats]);
    }

    // ── Toggle reset_allowed for a table ─────────────────────────────────────
    public function ToggleAllowed()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        if (!session()->get('is_developer') && session()->get('role') !== 'superadmin') {
            return $this->jsonError('Access denied.');
        }
        $configId = (int) $this->request->getPost('config_id');
        $allowed  = (bool) $this->request->getPost('allowed');
        $tenantId = (int) session()->get('tenant_id');
        $ok = $this->resetModel->toggleResetAllowed($configId, $tenantId, $allowed);
        return $this->response->setJSON([
            'status'  => $ok,
            'message' => $ok ? 'Updated.' : 'Cannot modify protected table.',
        ]);
    }

    // ── Execute reset on selected config_ids ──────────────────────────────────
    public function Execute()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');

        // Auth check
        if (!session()->get('is_developer') && session()->get('role') !== 'superadmin') {
            return $this->jsonError('Access denied.');
        }

        $tenantId   = (int) session()->get('tenant_id');
        $configIds  = $this->request->getPost('config_ids') ?? [];
        $resetType  = $this->request->getPost('reset_type') ?? 'Single';
        $password   = $this->request->getPost('confirm_password') ?? '';
        $confirmText= trim($this->request->getPost('confirm_text') ?? '');

        // ── Validation ────────────────────────────────────────────────────────
        if (empty($configIds)) return $this->jsonError('No tables selected.');
        if ($confirmText !== 'DELETE DATABASE DATA') {
            return $this->jsonError('You must type "DELETE DATABASE DATA" exactly to confirm.');
        }
        if (!$this->verifyPassword($password)) {
            return $this->jsonError('Password incorrect. Reset cancelled.');
        }

        // ── Backup before reset ───────────────────────────────────────────────
        $backupResult = $this->createBackup($tenantId);
        if (!$backupResult['success']) {
            return $this->jsonError('Backup failed — reset aborted. Error: ' . $backupResult['error']);
        }

        // ── Execute ───────────────────────────────────────────────────────────
        $result = $this->resetModel->executeReset($configIds, $tenantId);

        // ── Audit log ─────────────────────────────────────────────────────────
        $this->resetModel->saveLog([
            'tenant_id'       => $tenantId,
            'user_id'         => (int) session()->get('user_id'),
            'username'        => session()->get('username'),
            'role'            => session()->get('role'),
            'reset_type'      => $resetType,
            'tables_reset'    => json_encode(array_keys($result['counts'] ?? [])),
            'records_deleted' => json_encode($result['counts'] ?? []),
            'backup_file'     => $backupResult['file'] ?? null,
            'backup_size_kb'  => $backupResult['size_kb'] ?? 0,
            'ip_address'      => $this->request->getIPAddress(),
            'user_agent'      => substr($this->request->getUserAgent()->getAgentString(), 0, 300),
            'status'          => $result['success'] ? 'Success' : 'Failed',
            'error_msg'       => $result['error'],
        ]);

        AuditLogger::log('Settings', 'data_reset_executed', null, $resetType,
            'Reset type: ' . $resetType . ' | Tables: ' . implode(', ', array_keys($result['counts'] ?? []))
            . ' | Total records deleted: ' . array_sum($result['counts'] ?? [])
        );

        if (!$result['success']) {
            return $this->jsonError('Reset failed (rolled back): ' . $result['error']);
        }

        $totalDeleted = array_sum($result['counts'] ?? []);
        return $this->response->setJSON([
            'status'        => true,
            'message'       => 'Reset completed. ' . count($result['counts']) . ' tables cleared, ' . number_format($totalDeleted) . ' records deleted.',
            'counts'        => $result['counts'],
            'total_deleted' => $totalDeleted,
            'backup_file'   => $backupResult['file'] ?? null,
        ]);
    }

    // ── Execute preset (Academic / Financial / HR / Transport / Full) ─────────
    public function ExecutePreset()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        if (!session()->get('is_developer') && session()->get('role') !== 'superadmin') {
            return $this->jsonError('Access denied.');
        }

        $preset     = $this->request->getPost('preset') ?? '';
        $tenantId   = (int) session()->get('tenant_id');
        $password   = $this->request->getPost('confirm_password') ?? '';
        $confirmText= trim($this->request->getPost('confirm_text') ?? '');

        if (!isset(DataResetModel::RESET_GROUPS[$preset])) {
            return $this->jsonError('Invalid preset selected.');
        }
        if ($confirmText !== 'DELETE DATABASE DATA') {
            return $this->jsonError('You must type "DELETE DATABASE DATA" exactly to confirm.');
        }
        if (!$this->verifyPassword($password)) {
            return $this->jsonError('Password incorrect. Reset cancelled.');
        }

        $categories = DataResetModel::RESET_GROUPS[$preset];
        $resettable = $this->resetModel->getResettable($tenantId, $categories);

        if (empty($resettable)) {
            return $this->jsonError('No resettable tables found for this preset.');
        }

        $configIds = array_column($resettable, 'config_id');

        // Backup first
        $backupResult = $this->createBackup($tenantId);
        if (!$backupResult['success']) {
            return $this->jsonError('Backup failed — reset aborted. Error: ' . $backupResult['error']);
        }

        $result = $this->resetModel->executeReset($configIds, $tenantId);

        $this->resetModel->saveLog([
            'tenant_id'       => $tenantId,
            'user_id'         => (int) session()->get('user_id'),
            'username'        => session()->get('username'),
            'role'            => session()->get('role'),
            'reset_type'      => $preset,
            'tables_reset'    => json_encode(array_keys($result['counts'] ?? [])),
            'records_deleted' => json_encode($result['counts'] ?? []),
            'backup_file'     => $backupResult['file'] ?? null,
            'backup_size_kb'  => $backupResult['size_kb'] ?? 0,
            'ip_address'      => $this->request->getIPAddress(),
            'user_agent'      => substr($this->request->getUserAgent()->getAgentString(), 0, 300),
            'status'          => $result['success'] ? 'Success' : 'Failed',
            'error_msg'       => $result['error'],
        ]);

        AuditLogger::log('Settings', 'data_reset_preset', null, $preset,
            'Preset: ' . $preset . ' | ' . count($result['counts']) . ' tables cleared');

        if (!$result['success']) {
            return $this->jsonError('Reset failed (rolled back): ' . $result['error']);
        }

        return $this->response->setJSON([
            'status'        => true,
            'message'       => $preset . ' reset completed. ' . number_format(array_sum($result['counts'])) . ' records deleted.',
            'counts'        => $result['counts'],
            'total_deleted' => array_sum($result['counts']),
        ]);
    }

    // ── Get reset history logs ────────────────────────────────────────────────
    public function GetLogs()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $tenantId = (int) session()->get('tenant_id');
        $logs     = $this->resetModel->getLogs($tenantId, 50);
        return $this->response->setJSON(['status' => true, 'logs' => $logs]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function verifyPassword(string $password): bool
    {
        if (empty($password)) return false;
        $userId = (int) session()->get('user_id');
        $hash   = \Config\Database::connect()
            ->table('users')
            ->select('password_hash')
            ->where('user_id', $userId)
            ->get()->getRow()?->password_hash;
        return $hash && password_verify($password, $hash);
    }

    private function createBackup(int $tenantId): array
    {
        try {
            $service = new \App\Services\DatabaseBackupService();
            $result  = $service->createBackup();
            if ($result['success']) {
                return [
                    'success' => true,
                    'file'    => $result['filename'] ?? null,
                    'size_kb' => $result['size_kb'] ?? 0,
                ];
            }
            return ['success' => false, 'error' => $result['error'] ?? 'Backup failed'];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}