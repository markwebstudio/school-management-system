<?php

namespace App\Models;

class StudentCategoryModel extends TenantModel
{
    protected $table      = 'student_categories';
    protected $primaryKey = 'st_cat_id';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'st_cat_name', 'active_status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getStudentCategories(): array
    {
        return $this->findAll();
    }

    public function getStudentCategory(int $id): ?array
    {
        return $this->find($id);
    }

    public function insertStudentCategory(array $data)
    {
        return $this->insert($data);
    }

    public function updateStudentCategory(int $id, array $data)
    {
        return $this->where('st_cat_id', $id)->set($data)->update();
    }

    public function deleteStudentCategory(int $id)
    {
        return $this->where('st_cat_id', $id)->delete();
    }
}