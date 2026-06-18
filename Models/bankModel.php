<?php

namespace App\Models;

class bankModel extends TenantModel
{
    protected $table      = 'bank_account';
    protected $primaryKey = 'bank_dbid';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'bank_name', 'account_title', 'account_num', 'bank_address',
        'bank_contact_num', 'bank_contact_person', 'bank_person_num', 'ba_status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getBanksDetails(): array
    {
        return $this->where('ba_status', 1)->findAll();
    }

    public function getAllBanks(): array
    {
        return $this->findAll();
    }
}