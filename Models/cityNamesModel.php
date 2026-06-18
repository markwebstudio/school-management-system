<?php

namespace App\Models;

use CodeIgniter\Model;

class cityNamesModel extends Model
{
    protected $table      = 'city_namedata';
    protected $primaryKey = 'city_id';

    protected $allowedFields = [
        'city_name',
        'city_status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // ── All rows ──────────────────────────────────────────────────────────────

    public function getCityNames(): array
    {
        return $this->findAll();
    }

    // ── Single row ────────────────────────────────────────────────────────────

    public function getCityName(int $id): ?array
    {
        return $this->where('city_id', $id)->first();
    }

    // ── CRUD ─────────────────────────────────────────────────────────────────

    public function insertCity(array $data)
    {
        return $this->insert($data);
    }

    public function updateCity(int $id, array $data)
    {
        return $this->where('city_id', $id)->set($data)->update();
    }

    public function deleteCity(int $id)
    {
        return $this->where('city_id', $id)->delete();
    }
}