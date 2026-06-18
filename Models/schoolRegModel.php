<?php

namespace App\Models;

class schoolRegModel extends TenantModel
{
    protected $table      = 'school_regist';
    protected $primaryKey = 'schl_regid';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'schl_name', 'schl_abbr', 'schl_email', 'schl_logo',
        'schl_cont_primary', 'schl_cont_second', 'schl_whatsapp',
        'city_id', 'schl_address',
        'reg_prefix', 'reg_postfix',
        'family_codeprefix', 'family_codepostfix',
        'staff_prefix', 'staff_postfix',
        'academicsess_id', 'currency_name', 'currency_symbol',
        'bank_dbid', 'late_feefine', 'fee_fine_typeid',
        'dir1_name', 'dir1_desig_name', 'dir1_signature',
        'dir2_name', 'dir2_desig_name', 'dir2_signature',
        'dir3_name', 'dir3_desig_name', 'dir3_signature',
        'schl_other_social',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getSchoolRegistrations(): ?array
    {
        return $this->first();
    }
}