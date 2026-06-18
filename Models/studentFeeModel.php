<?php

namespace App\Models;

class studentFeeModel extends TenantModel
{
    protected $table      = 'student_fee_system';
    protected $primaryKey = 'fee_system_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'student_id', 'fee_structid', 'fee_type_id',
        'disc_type_id', 'standard_fee', 'discount_amt', 'actual_fee',
    ];

    public function insertFeeRows(array $rows): bool
    {
        if (empty($rows)) return false;
        $tenantId = $this->getTenantId();
        foreach ($rows as $row) {
            $row['tenant_id'] = $tenantId;
            $this->insert($row);
        }
        return true;
    }

    public function deleteByStudentId(int $studentId): bool
    {
        return $this->where('student_id', $studentId)->delete();
    }

    public function getFeeByStudentId(int $studentId): array
    {
        return $this->db->table('student_fee_system sfs')
            ->select('sfs.*, ft.ftype_name, ft.ftype_name as fee_type_name')
            ->join('fee_type ft', 'ft.fee_type_id = sfs.fee_type_id', 'left')
            ->where('sfs.tenant_id', $this->getTenantId())
            ->where('sfs.student_id', $studentId)
            ->orderBy('sfs.fee_system_id', 'ASC')
            ->get()->getResultArray();
    }
}