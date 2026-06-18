<?php
namespace App\Models;
use Config\Database;

/**
 * DataResetModel — Data Reset Center
 * File: app/Models/DataResetModel.php
 */
class DataResetModel extends TenantModel
{
    protected $table      = 'data_reset_config';
    protected $primaryKey = 'config_id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id','table_name','display_name','category','is_protected',
        'reset_allowed','reset_mode','where_clause','notes',
        'last_reset_at','last_reset_by','last_record_count',
    ];

    public const CATEGORY_COLORS = [
        'Academic'      => '#ff9f43',
        'Financial'     => '#00cfe8',
        'HR'            => '#7367f0',
        'Communication' => '#28c76f',
        'Transport'     => '#ea5455',
        'Logs'          => '#8892a4',
        'System'        => '#ea5455',
        'SaaS'          => '#696cff',
    ];

    public const RESET_GROUPS = [
        'Academic'      => ['Academic'],
        'Financial'     => ['Financial'],
        'HR'            => ['HR'],
        'Communication' => ['Communication'],
        'Transport'     => ['Transport'],
        'Full'          => ['Academic','Financial','HR','Communication','Transport','Logs'],
    ];

    // ── All tables with live record counts ────────────────────────────────────
    public function getAllWithCounts(int $tenantId): array
    {
        $rows = $this->db->table('data_reset_config')
            ->where('tenant_id', $tenantId)
            ->orderBy('is_protected','ASC')
            ->orderBy('category','ASC')
            ->orderBy('display_name','ASC')
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['record_count']    = $this->getTableCount($row['table_name'], $row['where_clause'] ?? null, $tenantId);
            $row['category_color']  = self::CATEGORY_COLORS[$row['category']] ?? '#8892a4';
        }
        return $rows;
    }

    // ── Get resettable tables (optionally filtered by category) ───────────────
    public function getResettable(int $tenantId, array $categories = []): array
    {
        $builder = $this->db->table('data_reset_config')
            ->where('tenant_id',    $tenantId)
            ->where('is_protected', 0)
            ->where('reset_allowed',1);
        if (!empty($categories)) $builder->whereIn('category', $categories);
        return $builder->orderBy('category')->orderBy('display_name')->get()->getResultArray();
    }

    // ── Single config row ─────────────────────────────────────────────────────
    public function getConfig(int $configId, int $tenantId): ?array
    {
        return $this->db->table('data_reset_config')
            ->where('config_id',$configId)->where('tenant_id',$tenantId)
            ->get()->getRowArray() ?: null;
    }

    // ── Toggle reset_allowed ──────────────────────────────────────────────────
    public function toggleResetAllowed(int $configId, int $tenantId, bool $allowed): bool
    {
        $config = $this->getConfig($configId, $tenantId);
        if (!$config || $config['is_protected']) return false;
        return (bool) $this->db->table('data_reset_config')
            ->where('config_id',$configId)->where('tenant_id',$tenantId)
            ->update(['reset_allowed' => $allowed ? 1 : 0]);
    }

    // ── Execute reset — the core engine ──────────────────────────────────────
    /**
     * Process a list of config_ids.
     * SAFETY: only processes is_protected=0 AND reset_allowed=1.
     * Uses DB transaction — full rollback on any failure.
     */
    public function executeReset(array $configIds, int $tenantId): array
    {
        $counts = [];
        $this->db->transStart();
        try {
            foreach ($configIds as $configId) {
                $config = $this->getConfig((int)$configId, $tenantId);
                if (!$config || $config['is_protected'] || !$config['reset_allowed']) continue;

                $table      = $config['table_name'];
                $mode       = $config['reset_mode'];
                $rowsBefore = $this->getTableCount($table, $config['where_clause'], $tenantId);

                if ($mode === 'TRUNCATE') {
                    $this->db->query("SET FOREIGN_KEY_CHECKS=0");
                    $this->db->query("TRUNCATE TABLE `{$table}`");
                    $this->db->query("SET FOREIGN_KEY_CHECKS=1");
                } elseif ($mode === 'DELETE_WHERE') {
                    $this->db->table($table)->where('tenant_id', $tenantId)->delete();
                } elseif ($mode === 'SOFT_DELETE') {
                    $this->db->table($table)->where('tenant_id', $tenantId)
                        ->update(['is_deleted' => 1, 'deleted_at' => date('Y-m-d H:i:s')]);
                }

                $counts[$table] = $rowsBefore;
                $this->db->table('data_reset_config')->where('config_id',$configId)->update([
                    'last_reset_at'     => date('Y-m-d H:i:s'),
                    'last_reset_by'     => session()->get('user_id'),
                    'last_record_count' => $rowsBefore,
                ]);
            }
            $this->db->transComplete();
            if (!$this->db->transStatus()) throw new \Exception('Transaction failed.');
            return ['success' => true, 'counts' => $counts, 'error' => null];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['success' => false, 'counts' => $counts, 'error' => $e->getMessage()];
        }
    }

    // ── Reset logs ────────────────────────────────────────────────────────────
    public function saveLog(array $data): bool
    {
        return (bool) $this->db->table('data_reset_logs')->insert($data);
    }

    public function getLogs(int $tenantId, int $limit = 50): array
    {
        return $this->db->table('data_reset_logs')
            ->where('tenant_id', $tenantId)
            ->orderBy('executed_at','DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    // ── Dashboard stats ───────────────────────────────────────────────────────
    public function getStats(int $tenantId): array
    {
        $configs = $this->getAllWithCounts($tenantId);
        $byCategory = [];
        foreach ($configs as $c) {
            $cat = $c['category'];
            if (!isset($byCategory[$cat])) $byCategory[$cat] = ['count'=>0,'records'=>0,'color'=>$c['category_color']];
            $byCategory[$cat]['count']++;
            $byCategory[$cat]['records'] += $c['record_count'];
        }
        return [
            'total'         => count($configs),
            'protected'     => count(array_filter($configs, fn($r) => $r['is_protected'])),
            'allowed'       => count(array_filter($configs, fn($r) => !$r['is_protected'] && $r['reset_allowed'])),
            'disabled'      => count(array_filter($configs, fn($r) => !$r['is_protected'] && !$r['reset_allowed'])),
            'total_records' => array_sum(array_column($configs,'record_count')),
            'by_category'   => $byCategory,
        ];
    }

    // ── Private helpers ───────────────────────────────────────────────────────
    private function getTableCount(string $table, ?string $whereClause, int $tenantId): int
    {
        try {
            $exists = $this->db->query("SHOW TABLES LIKE '{$table}'")->getResultArray();
            if (empty($exists)) return 0;
            if ($whereClause && str_contains($whereClause, ':tenant_id')) {
                return (int) $this->db->table($table)->where('tenant_id',$tenantId)->countAllResults();
            }
            return (int) $this->db->table($table)->countAllResults();
        } catch (\Throwable $e) { return 0; }
    }
}