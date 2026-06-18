<?php

namespace App\Models;

class HrDepartmentModel extends TenantModel
{
    protected $table      = 'hr_departments';
    protected $primaryKey = 'dept_id';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'dept_name', 'dept_head', 'dept_status',
    ];

    public function getActive(): array
    {
        return $this->where('dept_status', 1)->orderBy('dept_name')->findAll();
    }
}