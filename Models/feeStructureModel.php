<?php

namespace App\Models;

class feeStructureModel extends TenantModel
{
    protected $table      = 'fee_structure';
    protected $primaryKey = 'fee_structid';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'fee_type_id', 'fee_structamt', 'class_id', 'fee_structstatus',
    ];

    public function getfeeStructures(): array
    {
        return $this->findAll();
    }

    public function getFeeStructure(int $id): ?array
    {
        return $this->find($id);
    }

    public function deleteFeeStructure(int $id): bool
    {
        return $this->delete($id);
    }

    public function upsert(int $classId, int $feeTypeId, array $data): bool
    {
        $existing = $this->where('class_id', $classId)
                         ->where('fee_type_id', $feeTypeId)
                         ->first();
        if ($existing) {
            return $this->update($existing['fee_structid'], $data);
        }
        return (bool) $this->insert($data);
    }

    public function getFeeStructureWithClass(int $classId): array
    {
        return $this->db->table('fee_type ft')
            ->select('
                ft.fee_type_id,
                ft.ftype_name,
                fs.fee_structid,
                fs.class_id,
                fs.fee_structamt,
                fs.fee_structstatus
            ')
            ->join(
                'fee_structure fs',
                'fs.fee_type_id = ft.fee_type_id'
                . ' AND fs.class_id = '   . (int) $classId
                . ' AND fs.tenant_id = '  . $this->getTenantId(),
                'left'
            )
            ->where('ft.ftype_status', '1')
            ->where('ft.tenant_id', $this->getTenantId())
            ->orderBy('ft.fee_type_id', 'ASC')
            ->get()->getResultArray();
    }

    public function getActiveForClass(int $classId): array
    {
        return $this->where('class_id', $classId)
                    ->where('fee_structstatus', 1)
                    ->findAll();
    }

    /**
     * Returns active fee structure rows for a class WITH fee type name joined.
     * Used by StudentPromotionCont for both the fee preview panel and
     * the actual fee assignment when promoting/demoting a student.
     *
     * Returns columns: fee_structid, fee_type_id, ftype_name, fee_structamt
     */
    public function getActiveFeeStructureForClass(int $classId): array
    {
        return $this->db->table('fee_structure fs')
            ->select('fs.fee_structid, fs.fee_type_id, fs.fee_structamt, ft.ftype_name')
            ->join('fee_type ft', 'ft.fee_type_id = fs.fee_type_id', 'left')
            ->where('fs.class_id',        $classId)
            ->where('fs.fee_structstatus', 1)
            ->where('fs.tenant_id',        $this->getTenantId())
            ->orderBy('ft.fee_type_id', 'ASC')
            ->get()->getResultArray();
    }
}