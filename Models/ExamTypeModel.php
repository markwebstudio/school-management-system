<?php

namespace App\Models;

/**
 * ExamTypeModel — Exam Types (1st Term, 2nd Term, 3rd Term, etc.)
 *
 * Tenant-scoped via TenantModel.
 * File: app/Models/ExamTypeModel.php
 */
class ExamTypeModel extends TenantModel
{
    protected $table      = 'exam_types';
    protected $primaryKey = 'exam_type_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id',
        'exam_type_name',
        'exam_type_code',
        'description',
        'sort_order',
        'is_active',
    ];

    public function getExamTypes(): array
    {
        return $this->orderBy('sort_order', 'ASC')
                    ->orderBy('exam_type_name', 'ASC')
                    ->findAll();
    }

    public function getActiveExamTypes(): array
    {
        return $this->where('is_active', 1)
                    ->orderBy('sort_order', 'ASC')
                    ->findAll();
    }

    public function insertExamType(array $data): bool
    {
        $data['tenant_id'] = $this->getTenantId();
        return (bool) $this->insert($data);
    }

    public function updateExamType(int $id, array $data): bool
    {
        return (bool) $this->update($id, $data);
    }

    public function deleteExamType(int $id): bool
    {
        return (bool) $this->delete($id);
    }

    public function isUsedInExam(int $id): bool
    {
        // Check if this type name is in use in exam_schedules
        $typeName = $this->find($id)['exam_type_name'] ?? '';
        return (bool) $this->db->table('exam_schedules')
            ->where('exam_type', $typeName)
            ->where('tenant_id', $this->getTenantId())
            ->countAllResults();
    }
}