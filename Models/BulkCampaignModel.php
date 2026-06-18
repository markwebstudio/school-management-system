<?php

namespace App\Models;

/**
 * BulkCampaignModel
 *
 * Owns all database access for bulk_message_campaigns and bulk_message_recipients.
 * Also provides recipient-resolution queries that span student_data, fee_challans,
 * and hr_staff — previously inline in CommunicationCont::PreviewRecipients().
 *
 * Extracted from CommunicationCont as part of Phase 3 refactor.
 *
 * File: app/Models/BulkCampaignModel.php
 */
class BulkCampaignModel extends TenantModel
{
    protected $table      = 'bulk_message_campaigns';
    protected $primaryKey = 'campaign_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'campaign_name', 'message_type', 'target_type',
        'target_ids', 'message_body', 'total_sent', 'total_failed',
        'status', 'scheduled_at', 'sent_at', 'created_by',
    ];

    // -------------------------------------------------------------------------
    //  CAMPAIGNS
    // -------------------------------------------------------------------------

    /**
     * Return the most-recent N campaigns for a tenant, with author name.
     *
     * Used by: CommunicationCont::ManageBulkWA() and GetCampaigns()
     */
    public function getRecentCampaigns(int $tenantId, int $limit = 20): array
    {
        return $this->db->query(
            "SELECT bc.campaign_id, bc.tenant_id, bc.campaign_name, bc.message_type,
                    bc.target_type, bc.message_body, bc.total_sent, bc.total_failed,
                    bc.status, bc.scheduled_at, bc.sent_at, bc.created_by,
                    bc.created_at,
                    u.full_name AS created_by_name
             FROM bulk_message_campaigns bc
             LEFT JOIN users u ON u.user_id = bc.created_by
             WHERE bc.tenant_id = ?
             ORDER BY bc.campaign_id DESC
             LIMIT ?",
            [$tenantId, $limit]
        )->getResultArray();
    }

    /**
     * Insert a new campaign record and return its ID.
     *
     * Used by: CommunicationCont::SendBulkWA()
     */
    public function createCampaign(array $data): int
    {
        $this->db->table('bulk_message_campaigns')->insert($data);
        return (int) $this->db->insertID();
    }

    /**
     * Insert a single recipient send-log row.
     *
     * Used by: CommunicationCont::SendBulkWA()
     */
    public function insertRecipient(array $data): void
    {
        $this->db->table('bulk_message_recipients')->insert($data);
    }

    /**
     * Update total_sent, total_failed, status, and sent_at on a campaign.
     *
     * Used by: CommunicationCont::SendBulkWA()
     */
    public function finalizeCampaign(int $campaignId, int $sent, int $failed): void
    {
        $this->db->table('bulk_message_campaigns')
            ->where('campaign_id', $campaignId)
            ->update([
                'total_sent'   => $sent,
                'total_failed' => $failed,
                'status'       => 'Sent',
                'sent_at'      => date('Y-m-d H:i:s'),
            ]);
    }

    /**
     * Mark a campaign as failed (called when 0 recipients are found).
     *
     * Used by: CommunicationCont::SendBulkWA()
     */
    public function markCampaignFailed(int $campaignId): void
    {
        $this->db->table('bulk_message_campaigns')
            ->where('campaign_id', $campaignId)
            ->update(['status' => 'Failed', 'total_failed' => 0]);
    }

    // -------------------------------------------------------------------------
    //  RECIPIENT RESOLUTION
    // -------------------------------------------------------------------------

    /**
     * Resolve recipients for a given target type.
     *
     * Returns a uniform array of:
     *   [id, name, phone, father_name, rec_type ('student'|'staff')]
     *
     * Used by: CommunicationCont::PreviewRecipients() and SendBulkWA()
     *
     * @param string $targetType  'All Students' | 'Class' | 'Fee Defaulters' | 'Staff'
     * @param int    $tenantId
     * @param array  $classIds    Required when $targetType === 'Class'
     */
    public function getRecipientsByTarget(string $targetType, int $tenantId, array $classIds = []): array
    {
        switch ($targetType) {

            case 'All Students':
                return $this->db->query(
                    "SELECT student_id AS id, student_name AS name, whatsapp_num AS phone,
                            father_name, 'student' AS rec_type
                     FROM student_data
                     WHERE st_status = 1 AND tenant_id = ? AND whatsapp_num != ''
                     ORDER BY student_name",
                    [$tenantId]
                )->getResultArray();

            case 'Class':
                if (empty($classIds)) return [];
                // Safe integer cast; IN clause built from validated IDs only.
                $ids = implode(',', array_map('intval', $classIds));
                return $this->db->query(
                    "SELECT student_id AS id, student_name AS name, whatsapp_num AS phone,
                            father_name, 'student' AS rec_type
                     FROM student_data
                     WHERE st_status = 1 AND tenant_id = ? AND class_id IN ({$ids})
                       AND whatsapp_num != ''
                     ORDER BY student_name",
                    [$tenantId]
                )->getResultArray();

            case 'Fee Defaulters':
                return $this->db->query(
                    "SELECT DISTINCT sd.student_id AS id, sd.student_name AS name,
                            sd.whatsapp_num AS phone, sd.father_name, 'student' AS rec_type
                     FROM student_data sd
                     JOIN fee_challans fc ON fc.student_id = sd.student_id
                     WHERE fc.status IN ('Pending','Overdue')
                       AND fc.tenant_id = ? AND sd.st_status = 1 AND sd.whatsapp_num != ''
                     ORDER BY sd.student_name",
                    [$tenantId]
                )->getResultArray();

            case 'Staff':
                return $this->db->query(
                    "SELECT staff_id AS id, full_name AS name, phone AS phone,
                            '' AS father_name, 'staff' AS rec_type
                     FROM hr_staff
                     WHERE status = 'Active' AND tenant_id = ? AND phone != ''
                     ORDER BY full_name",
                    [$tenantId]
                )->getResultArray();

            default:
                return [];
        }
    }
}