<?php

namespace App\Models;

class studentPromotionModel extends TenantModel
{
    protected $table      = 'student_promotions';
    protected $primaryKey = 'promotion_id';

    // fields not listed here, causing NOT NULL columns to fail.
    protected $allowedFields = [
        'tenant_id',
        'student_id',
        'session_id',
        'action_type',       // enum('promote','demote') NOT NULL
        'from_class_id',
        'from_section_id',
        'to_class_id',
        'to_section_id',
        'promoted_by',
        'remarks',           // varchar(500)
        'promoted_at',       // datetime
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function countByStudent(int $studentId): int
    {
        return $this->where('student_id', $studentId)->countAllResults();
    }

    /**
     * Returns full promotion history for one student, newest first.
     * Used by GetPromotionHistory() in StudentPromotionCont.
     */
    public function getHistoryByStudent(int $studentId): array
    {
        return $this->where('student_id', $studentId)
                    ->where('tenant_id',  $this->getTenantId())
                    ->orderBy('promoted_at', 'DESC')
                    ->findAll();
    }
}