<?php

namespace App\Models;

class sectionsModel extends TenantModel
{
    protected $table      = 'section_data';
    protected $primaryKey = 'section_id';

    protected $allowedFields = [
        'tenant_id',
        'campus_id',                    // ← campus scoping support
        'sec_name', 'sec_status',
    ];

    public function getSectionNames(): array
    {
        return $this->findAll();
    }

    public function getActiveSectionNames(): array
    {
        return $this->where('sec_status', 1)->findAll();
    }

    /**
     * Get a single section record by ID.
     * Used in changeStatus() in SectionController.
     */
    public function getSectionName(int $id): ?array
    {
        return $this->find($id);
    }

    public function getSectionNamesUsingIds(string $ids): string
    {
        if (empty(trim($ids))) return '—';
        $idArr = array_filter(array_map('intval', explode(',', $ids)));
        if (empty($idArr)) return '—';
        $rows = $this->whereIn('section_id', $idArr)->findAll();
        return implode(', ', array_column($rows, 'sec_name')) ?: '—';
    }

    public function insertSection(array $data)
    {
        return $this->insert($data);
    }

    public function updateSection($id, array $data)
    {
        return $this->where('section_id', $id)->set($data)->update();
    }

    public function deleteSection($id)
    {
        return $this->where('section_id', $id)->delete();
    }
}