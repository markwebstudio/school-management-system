<?php

namespace App\Models;

class WhatsAppLogModel extends TenantModel
{
    protected $table      = 'whatsapp_logs';
    protected $primaryKey = 'log_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';

    protected $allowedFields = [
        'tenant_id',                    // ← ADDED
        'student_id', 'recipient_num', 'message_body',
        'status', 'error_msg', 'sent_by', 'log_type',
    ];

    public function getRecentLogs(int $limit = 20): array
    {
        return $this->orderBy('created_at', 'DESC')->findAll($limit);
    }
}