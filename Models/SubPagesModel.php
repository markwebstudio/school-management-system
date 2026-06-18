<?php
namespace App\Models;

use CodeIgniter\Model;

class SubPagesModel extends Model
{
    protected $table      = 'pages_subpage';
    protected $primaryKey = 'subpage_id';

    protected $allowedFields = [
        'sp_name', 'sp_url', 'sp_title', 'sp_imgpath',
        'page_id', 'sp_filterid', 'sp_status', 'sp_developermode',
        'module_price', 'is_core',
    ];

    public function getSubPages($PageId)
    {
        $isDeveloper = (bool) session()->get('is_developer');

        if ($isDeveloper) {
            // Developer sees ALL sub-pages for this parent regardless of status
            return $this->where('page_id', $PageId)
                        ->orderBy('sp_filterid', 'ASC')
                        ->findAll();
        }

        // Everyone else: only active sub-pages
        return $this->where([
                        'page_id'  => $PageId,
                        'sp_status'=> '1',
                    ])
                    ->orderBy('sp_filterid', 'ASC')
                    ->findAll();
    }
}