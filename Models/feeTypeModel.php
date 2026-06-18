<?php

namespace App\Models;

class feeTypeModel extends TenantModel
{
    protected $table      = 'fee_type';
    protected $primaryKey = 'fee_type_id';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'ftype_name',
        'acc_lvl4_id_assets',
        'acc_lvl4_id_liability',
        'acc_lvl4_id_revenue',
        'ftype_status',
        'ftype_timeperiod',
        'fees_freq',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getfeeTypes(): array
    {
        return $this->findAll();
    }

    public function getFeeType(int $id): ?array
    {
        return $this->find($id);
    }

    public function getFeeTypesWithAccounts(): array
    {
        return $this->db->table('fee_type ft')
            ->select('
                ft.fee_type_id,
                ft.ftype_name,
                ft.ftype_timeperiod,
                ft.ftype_status,
                ft.fees_freq,
                ft.acc_lvl4_id_assets,
                ft.acc_lvl4_id_liability,
                ft.acc_lvl4_id_revenue,
                a.lvl4_names AS assets_name,
                l.lvl4_names AS liability_name,
                r.lvl4_names AS revenue_name
            ')
            ->join('accounts_level4 a', 'a.lvl4_id = ft.acc_lvl4_id_assets',    'left')
            ->join('accounts_level4 l', 'l.lvl4_id = ft.acc_lvl4_id_liability', 'left')
            ->join('accounts_level4 r', 'r.lvl4_id = ft.acc_lvl4_id_revenue',   'left')
            ->where('ft.tenant_id', $this->getTenantId())
            ->orderBy('ft.fee_type_id', 'ASC')
            ->get()->getResultArray();
    }

    public function insertFeeType(array $data)
    {
        return $this->insert($data);
    }

    public function updateFeeType(int $id, array $data)
    {
        return $this->where('fee_type_id', $id)->set($data)->update();
    }

    public function deleteFeeType(int $id)
    {
        return $this->where('fee_type_id', $id)->delete();
    }
}