<?php

namespace App\Models;

use CodeIgniter\Model;

class BackupLogModel extends Model
{
    protected $table      = 'backup_logs';
    protected $primaryKey = 'backup_id';

    protected $allowedFields = [
        'filename', 'size_kb', 'backup_type', 'status', 'notes', 'created_by',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';

    public function getRecentBackups(int $limit = 20): array
    {
        return $this->orderBy('created_at', 'DESC')->findAll($limit);
    }

    public function logBackup(array $data)
    {
        return $this->insert($data);
    }
}