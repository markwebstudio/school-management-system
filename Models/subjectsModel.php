<?php

namespace App\Models;

class subjectsModel extends TenantModel
{
    protected $table      = 'subjects_data';
    protected $primaryKey = 'subject_id';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'subj_name', 'subj_type', 'subj_status',
    ];

    public function getSubjectNames()
    {
        return $this->findAll();
    }

    public function getActiveSubjects()
    {
        return $this->where('subj_status', 1)->findAll();
    }

    public function getSubjectName($id)
    {
        return $this->where('subject_id', $id)->first();
    }

    public function insertSubject(array $data)
    {
        return $this->insert($data);
    }

    public function updateSubject($id, array $data)
    {
        return $this->where('subject_id', $id)->set($data)->update();
    }

    public function deleteSubject($id)
    {
        return $this->where('subject_id', $id)->delete();
    }
}