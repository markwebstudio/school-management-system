<?php

namespace App\Models;

use CodeIgniter\Model;

class NotifSettingModel extends Model
{
    protected $table      = 'notification_settings';
    protected $primaryKey = 'ns_id';

    protected $allowedFields = [
        'ns_type', 'ns_provider', 'ns_api_key', 'ns_api_secret',
        'ns_from', 'ns_is_active', 'ns_test_mode', 'ns_settings',
    ];

    public function getAllIndexed(): array
    {
        $rows = $this->findAll();
        $out  = [];
        foreach ($rows as $r) {
            $out[$r['ns_type']] = $r;
        }
        return $out;
    }

    public function updateByType(string $type, array $data)
    {
        return $this->where('ns_type', $type)->set($data)->update();
    }
}