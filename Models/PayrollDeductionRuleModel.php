<?php

namespace App\Models;

/**
 * PayrollDeductionRuleModel
 *
 * File: app/Models/PayrollDeductionRuleModel.php
 */
class PayrollDeductionRuleModel extends TenantModel
{
    protected $table      = 'payroll_deduction_rules';
    protected $primaryKey = 'rule_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id',
        'rule_name',
        'rule_type',
        'rule_value',
        'apply_to',
        'desig_id',
        'staff_id',
        'is_active',
    ];

    public function getActiveForAll(): array
    {
        return $this->where('is_active', 1)
                    ->where('apply_to', 'All')
                    ->orderBy('rule_name', 'ASC')
                    ->findAll();
    }

    public function saveRule(int $id, array $data): bool
    {
        if ($id) {
            return (bool) $this->update($id, $data);
        }
        return (bool) $this->insert($data);
    }

    public function deleteRule(int $id): bool
    {
        return (bool) $this->delete($id);
    }
}