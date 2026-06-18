<?php
namespace App\Models;

use CodeIgniter\Model;

class InnerSubPagesModel extends Model
{
    protected $table      = 'pages_innersubpage';
    protected $primaryKey = 'spi_id';

    protected $allowedFields = [
        'spi_name', 'spi_url', 'spi_title', 'spi_image',
        'subpage_id', 'spi_filterid', 'spi_status', 'spi_developermode',
        'module_price', 'is_core',
    ];

    public function getInnerSubPages($SubPageId)
    {
        $isDeveloper = (bool) session()->get('is_developer');

        if ($isDeveloper) {
            // Developer sees ALL inner pages regardless of status
            // Skip empty garbage rows (no name/url)
            return $this->where('subpage_id', $SubPageId)
                        ->where('spi_name !=', '')
                        ->orderBy('spi_filterid', 'ASC')
                        ->findAll();
        }

        // Everyone else: only active inner pages with valid names
        return $this->where([
                        'subpage_id' => $SubPageId,
                        'spi_status' => '1',
                    ])
                    ->where('spi_name !=', '')
                    ->orderBy('spi_filterid', 'ASC')
                    ->findAll();
    }
}