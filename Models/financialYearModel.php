<?php

namespace App\Models;

class financialYearModel extends TenantModel
{
    protected $table      = 'financial_year';
    protected $primaryKey = 'financialyear_id';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'fy_name', 'fy_startdate', 'fy_enddate', 'active_status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getFinancialYears(): array
    {
        return $this->orderBy('financialyear_id', 'DESC')->findAll();
    }

    public function getFinancialYear(int $id): ?array
    {
        return $this->where('financialyear_id', $id)->first();
    }

    public function getActiveFinancialYear(): ?array
    {
        return $this->where('active_status', 1)->first();
    }

    public function deactivateAll(): void
    {
        $this->db->table($this->table)
                 ->where('tenant_id', $this->getTenantId())
                 ->update(['active_status' => 0]);
    }

    public function getCompareDatesDB(string $fromDate, string $toDate, $excludeId = null): array
    {
        $builder = $this->where('fy_startdate <=', $toDate)
                        ->where('fy_enddate >=', $fromDate);
        if ($excludeId) {
            $builder->where('financialyear_id !=', (int) $excludeId);
        }
        return $builder->findAll();
    }

    public function insertFinancialYear(array $data)
    {
        return $this->insert($data);
    }

    public function updateFinancialYear(int $id, array $data)
    {
        return $this->where('financialyear_id', $id)->set($data)->update();
    }

    public function deleteFinancialYear(int $id)
    {
        return $this->where('financialyear_id', $id)->delete();
    }
}