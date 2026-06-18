<?php

namespace App\Models;

class MediumEducationModel extends TenantModel
{
    protected $table      = 'medium_education';
    protected $primaryKey = 'med_id';

    protected $allowedFields = [
        'tenant_id',
        'med_name', 'active_status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getMediumEducations(): array
    {
        return $this->findAll();
    }

    public function insertMediumEducation(array $data)
    {
        return $this->insert($data);
    }

    public function updateMediumEducation(int $id, array $data): bool
    {
        return $this->update($id, $data);
    }

    public function deleteMediumEducation(int $id)
    {
        return $this->where('med_id', $id)->delete();
    }
}