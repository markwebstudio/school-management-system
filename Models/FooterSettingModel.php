<?php

namespace App\Models;

use CodeIgniter\Model;

class FooterSettingModel extends Model
{
    protected $table      = 'footer_settings';
    protected $primaryKey = 'fs_id';

    protected $allowedFields = [
        'company_name', 'company_tagline', 'contact_email',
        'contact_phone', 'whatsapp_num', 'website_url',
        'footer_text', 'copyright_year', 'copyright_text',
        'school_name', 'show_powered_by',
    ];

    public function getFooter(): array
    {
        return $this->first() ?? [];
    }

    public function saveFooter(array $data): void
    {
        $existing = $this->first();
        if ($existing) {
            $this->update($existing['fs_id'], $data);
        } else {
            $this->insert($data);
        }
    }
}