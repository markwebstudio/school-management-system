<?php

namespace App\Models;

/**
 * SubjectGroupModel
 *
 * Manages subject groups (e.g. Science Group, Arts Group, Commerce Group).
 * A subject group bundles multiple subjects together and can be assigned
 * to a class to control which subjects appear for that class.
 *
 * Table: subject_groups
 * File: app/Models/SubjectGroupModel.php
 */
class SubjectGroupModel extends TenantModel
{
    protected $table      = 'subject_groups';
    protected $primaryKey = 'group_id';

    protected $allowedFields = [
        'tenant_id',
        'group_name',
        'group_code',
        'description',
        'active_status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // ── Get all subject groups (ordered by name) ──────────────────────────────

    public function getSubjectGroups(): array
    {
        return $this->orderBy('group_name', 'ASC')->findAll();
    }

    // ── Get active groups only (for dropdowns) ────────────────────────────────

    public function getActiveGroups(): array
    {
        return $this->where('active_status', 1)
                    ->orderBy('group_name', 'ASC')
                    ->findAll();
    }

    // ── CRUD ──────────────────────────────────────────────────────────────────

    public function insertSubjectGroup(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function updateSubjectGroup(int $id, array $data): bool
    {
        return (bool) $this->update($id, $data);
    }

    public function deleteSubjectGroup(int $id): bool
    {
        return (bool) $this->where('group_id', $id)->delete();
    }
}