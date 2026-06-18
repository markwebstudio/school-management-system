<?php

namespace App\Models;

class classesModel extends TenantModel
{
    protected $table      = 'classes_data';
    protected $primaryKey = 'class_id';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'class_name', 'class_sec_ids', 'class_status',
    ];

    public function getClassNames(): array
    {
        return $this->findAll();
    }

    public function getActiveClasses(): array
    {
        return $this->where('class_status', '1')->findAll();
    }

    public function getActiveClassesWithActiveSections(): array
    {
        return $this->db->table('classes_data cd')
            ->select('cd.*, sd.sec_name, sd.section_id')
            ->join('section_data sd', 'FIND_IN_SET(sd.section_id, cd.class_sec_ids) > 0', 'inner')
            ->where('cd.tenant_id', $this->getTenantId())
            ->where('sd.tenant_id', $this->getTenantId())
            ->where('cd.class_status', 1)
            ->where('sd.sec_status', 1)
            ->orderBy('cd.class_id', 'ASC')
            ->orderBy('sd.sec_name', 'ASC')
            ->get()->getResultArray();
    }

    public function getClassAndSectionOnbaseIds(int $classId, int $secId): ?string
    {
        $class = $this->db->table('classes_data')
            ->where('class_id', $classId)
            ->where('tenant_id', $this->getTenantId())
            ->get()->getRowArray();

        $section = $this->db->table('section_data')
            ->where('section_id', $secId)
            ->where('tenant_id', $this->getTenantId())
            ->get()->getRowArray();

        if (!$class || !$section) return null;
        return $class['class_name'] . ' (' . $section['sec_name'] . ')';
    }

    public function getClassName($id): ?array
    {
        return $this->where('class_id', $id)->first();
    }

    public function insertClass(array $data)
    {
        return $this->insert($data);
    }

    public function updateClass($id, array $data)
    {
        return $this->where('class_id', $id)->set($data)->update();
    }

    public function deleteClass($id)
    {
        return $this->where('class_id', $id)->delete();
    }
}