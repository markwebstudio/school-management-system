<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * HrLeaveTypeModel
 *
 * CRITICAL FIX: hr_leave_types table does NOT have a tenant_id column.
 * Previous version extended TenantModel which automatically injected
 * WHERE tenant_id = ? into every query → "Unknown column 'tenant_id'" error.
 *
 * Fix: extend plain Model (not TenantModel).
 * Leave types are shared/global config per installation.
 *
 * NOTE: created_at and updated_at columns were added by migration
 * 2026-06-16-100000_AddMissingTimestampsToHrTables — useTimestamps is now safe.
 *
 * File: app/Models/HrLeaveTypeModel.php
 */
class HrLeaveTypeModel extends Model
{
    protected $table      = 'hr_leave_types';
    protected $primaryKey = 'leave_type_id';

    // Timestamp columns added by migration 2026-06-16-100000_AddMissingTimestampsToHrTables
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'leave_name',
        'max_days',
        'is_paid',
        'leave_status',
    ];

    public function getActive(): array
    {
        return $this->where('leave_status', 1)
                    ->orderBy('leave_name', 'ASC')
                    ->findAll();
    }

    public function getAll(): array
    {
        return $this->orderBy('leave_name', 'ASC')->findAll();
    }

    public function saveLeaveType(int $id, array $data): bool
    {
        // Remove tenant_id if accidentally passed — column doesn't exist
        unset($data['tenant_id']);

        if ($id) {
            return (bool) $this->update($id, $data);
        }
        return (bool) $this->insert($data);
    }
}