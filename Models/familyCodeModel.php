<?php

namespace App\Models;

class familyCodeModel extends TenantModel
{
    protected $table      = 'family_codes';
    protected $primaryKey = 'family_id';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'family_num', 'family_fathcnic', 'family_status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getFamilyCodes(): array
    {
        return $this->findAll();
    }

    public function getNextFamilyId(): int
    {
        // Use global max to prevent duplicate family numbers across tenants
        $row = $this->withoutTenantScope()->selectMax('family_id')->first();
        return $row ? ((int)($row['family_id'] ?? 0) + 1) : 1;
    }

    public function findByCnic(string $cnic): ?array
    {
        return $this->where('family_fathcnic', $cnic)->first();
    }

    public function checkFamilyCodeExist(string $cnic): ?array
    {
        return $this->findByCnic($cnic);
    }

    /**
     * Insert a new family code record.
     * Returns the new family_id (primary key) on success, or 0 on failure.
     */
    public function insertFamilyCode(array $data): int
    {
        $this->insert($data);
        $id = $this->getInsertID();
        return (int) $id;
    }
}