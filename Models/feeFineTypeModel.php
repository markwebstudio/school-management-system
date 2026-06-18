<?php

namespace App\Models;

class feeFineTypeModel extends TenantModel
{
    protected $table      = 'fee_fine_type';
    protected $primaryKey = 'fee_fine_typeid';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'fine_type_name', 'active_status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getFeeFineTypes()
    {
        return $this->findAll();
    }

    public function getFeeFineType($id)
    {
        return $this->where('fee_fine_typeid', $id)->first();
    }

    public function insertFeeFineType(array $data)
    {
        return $this->insert($data);
    }

    public function updateFeeFineType($id, array $data)
    {
        return $this->where('fee_fine_typeid', $id)->set($data)->update();
    }

    public function deleteFeeFineType($id)
    {
        return $this->where('fee_fine_typeid', $id)->delete();
    }
}