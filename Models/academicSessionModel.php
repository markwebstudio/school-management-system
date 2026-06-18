<?php

namespace App\Models;

class academicSessionModel extends TenantModel
{
    protected $table      = 'academic_session';
    protected $primaryKey = 'academicsess_id';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'acadsess_name', 'acadsess_startdate', 'acadsess_enddate', 'acadsess_status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getAcademicSessions(): array
    {
        return $this->orderBy('academicsess_id', 'DESC')->findAll();
    }

    public function getAcademicSession(int $id): ?array
    {
        return $this->where('academicsess_id', $id)->first();
    }

    public function deactivateAll(): void
    {
        $this->db->table($this->table)
                 ->where('tenant_id', $this->getTenantId())
                 ->update(['acadsess_status' => 0]);
    }

    public function getCompareDatesDB(string $fromDate, string $toDate, $excludeId = null): array
    {
        $builder = $this->where('acadsess_startdate <=', $toDate)
                        ->where('acadsess_enddate >=', $fromDate);
        if ($excludeId) {
            $builder->where('academicsess_id !=', (int) $excludeId);
        }
        return $builder->findAll();
    }

    public function insertAcademicSession(array $data)
    {
        return $this->insert($data);
    }

    public function updateAcademicSession(int $id, array $data)
    {
        return $this->where('academicsess_id', $id)->set($data)->update();
    }

    public function deleteAcademicSession(int $id)
    {
        return $this->where('academicsess_id', $id)->delete();
    }
}