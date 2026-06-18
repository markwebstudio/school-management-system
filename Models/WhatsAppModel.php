<?php

namespace App\Models;

class WhatsAppModel extends TenantModel
{
    protected $table      = 'whatsapp_settings';
    protected $primaryKey = 'wa_id';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'wa_mode', 'wa_provider', 'wa_api_url', 'wa_api_token',
        'wa_instance_id', 'wa_phone_from', 'wa_is_active', 'wa_test_mode',
        'wa_default_msg', 'tpl_welcome', 'tpl_fee', 'tpl_withdrawal',
        'tpl_readmission', 'tpl_attendance', 'tpl_siblings', 'tpl_notice',
    ];
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    public function getSettings(): ?array
    {
        return $this->first();
    }

    public function saveSettings(array $data): void
    {
        $existing = $this->first();
        if ($existing) {
            $this->update($existing['wa_id'], $data);
        } else {
            $this->insert($data);
        }
    }
}