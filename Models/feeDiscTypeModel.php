<?php

namespace App\Models;

class feeDiscTypeModel extends TenantModel
{
    protected $table        = 'fee_discount_type';
    protected $primaryKey   = 'fee_disc_type_id';
    protected $returnType   = 'array';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'disc_type_name', 'disc_type_status', 'acc_lvl4_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getFeeDiscTypes()
    {
        return $this->findAll();
    }

    public function getFeeDiscType($id)
    {
        return $this->where('fee_disc_type_id', $id)->first();
    }

    public function getFeeDiscAccounts($lvl3Id)
    {
        return $this->where('lvl3_id', $lvl3Id)->findAll();
    }
}