<?php
namespace App\Models;

use CodeIgniter\Model;

class MainPagesModel extends Model
{
    protected $table      = 'pages_main';
    protected $primaryKey = 'page_id';

    protected $allowedFields = [
        'page_name', 'page_url', 'page_title', 'img_path',
        'page_filterid', 'developer_mode', 'page_status',
        'module_price', 'is_core', 'module_key',
    ];

    public function getPages()
    {
        $isDeveloper = (bool) session()->get('is_developer');

        if ($isDeveloper) {
            // Developer sees ALL pages regardless of status
            // (so Developer Mode always shows even if page_status='0')
            return $this->orderBy('page_filterid', 'ASC')->findAll();
        }

        // Everyone else: only active, non-developer-only pages
        return $this->where('page_status', '1')
                    ->orderBy('page_filterid', 'ASC')
                    ->findAll();
    }
}