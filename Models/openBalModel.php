<?php

namespace App\Models;

class openBalModel extends TenantModel
{
    protected $table      = 'opening_balance';
    protected $primaryKey = 'open_bal_id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'lvl4_id', 'lvl4_final_codes', 'dr_bal', 'cr_bal', 'fin_yr_id', 'user_id',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getAccountsLevel4()
    {
        return $this->findAll();
    }

    public function getAccountLevel4($id)
    {
        return $this->where('lvl4_id', $id)->first();
    }

    public function getAccountLvl4OnBaseLvl3($lvl3Id)
    {
        return $this->where('lvl3_id', $lvl3Id)->findAll();
    }

    public function insertAccountsLevel4(array $data)
    {
        return $this->insert($data);
    }

    public function updateAccountsLevel4($id, array $data)
    {
        return $this->where('lvl4_id', $id)->set($data)->update();
    }
}