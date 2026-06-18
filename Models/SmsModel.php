<?php

namespace App\Models;

/**
 * SmsModel
 *
 * Owns every database operation for the SMS Gateway module.
 * Covers three tables: sms_providers, sms_templates, sms_logs.
 *
 * Extracted from SmsCont as part of Phase 3 refactor.
 *
 * File: app/Models/SmsModel.php
 */
class SmsModel extends TenantModel
{
    // Primary table / key satisfy CI4 Model requirements.
    // Direct $this->db calls are used throughout because this model
    // spans three tables and all writes are tenant-scoped explicitly.
    protected $table      = 'sms_logs';
    protected $primaryKey = 'log_id';

    protected $useTimestamps = false; // sms_logs manages its own timestamps

    // =========================================================================
    //  PROVIDER  (sms_providers)
    // =========================================================================

    /**
     * Return the SMS provider config row for a tenant, or an empty array.
     *
     * Used by: SmsCont::Manage()
     */
    public function getProvider(int $tenantId): array
    {
        return $this->db->table('sms_providers')
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray() ?: [];
    }

    /**
     * Upsert the SMS provider config for a tenant.
     * Detects existing row and updates; inserts on first save.
     *
     * Used by: SmsCont::SaveProvider()
     */
    public function saveProvider(int $tenantId, array $data): void
    {
        $existing = $this->db->table('sms_providers')
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();

        if ($existing) {
            $this->db->table('sms_providers')
                ->where('tenant_id', $tenantId)
                ->update($data);
        } else {
            $this->db->table('sms_providers')->insert($data);
        }
    }

    // =========================================================================
    //  TEMPLATES  (sms_templates)
    // =========================================================================

    /**
     * Return all active templates for a tenant, ordered by key.
     *
     * Used by: SmsCont::Manage(), SmsCont::GetTemplates()
     */
    public function getActiveTemplates(int $tenantId): array
    {
        return $this->db->table('sms_templates')
            ->where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->orderBy('template_key')
            ->get()->getResultArray();
    }

    /**
     * Insert a new template or update an existing one (by template_id).
     *
     * Used by: SmsCont::SaveTemplate()
     */
    public function saveTemplate(int $tenantId, int $id, array $data): void
    {
        if ($id > 0) {
            $this->db->table('sms_templates')
                ->where('template_id', $id)
                ->where('tenant_id', $tenantId)
                ->update($data);
        } else {
            $this->db->table('sms_templates')
                ->insert(array_merge($data, ['created_at' => date('Y-m-d H:i:s')]));
        }
    }

    /**
     * Hard-delete a template scoped to tenant.
     *
     * Used by: SmsCont::DeleteTemplate()
     */
    public function deleteTemplate(int $id, int $tenantId): void
    {
        $this->db->table('sms_templates')
            ->where('template_id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();
    }

    // =========================================================================
    //  BULK RECIPIENTS  (student_data)
    // =========================================================================

    /**
     * Return active students with phone numbers, optionally filtered by class.
     * Phone preference: whatsapp_num first, then fath_num.
     *
     * Returns rows: [student_id, student_name, father_name, phone, whatsapp_num]
     *
     * Used by: SmsCont::SendBulk()
     *
     * @param int   $tenantId
     * @param array $classIds  Empty = all classes
     */
    public function getBulkRecipients(int $tenantId, array $classIds = []): array
    {
        $builder = $this->db->table('student_data sd')
            ->select('sd.student_id, sd.student_name, sd.father_name, sd.fath_num AS phone, sd.whatsapp_num')
            ->where('sd.tenant_id', $tenantId)
            ->where('sd.st_status', 1);

        if (! empty($classIds)) {
            $builder->whereIn('sd.class_id', $classIds);
        }

        return $builder->get()->getResultArray();
    }

    // =========================================================================
    //  LOGS  (sms_logs)
    // =========================================================================

    /**
     * Return up to 200 log rows for a tenant within an inclusive date range.
     *
     * Used by: SmsCont::GetLogs()
     */
    public function getLogs(int $tenantId, string $from, string $to): array
    {
        return $this->db->table('sms_logs')
            ->where('tenant_id', $tenantId)
            ->where('DATE(sent_at) >=', $from)
            ->where('DATE(sent_at) <=', $to)
            ->orderBy('sent_at', 'DESC')
            ->limit(200)
            ->get()->getResultArray();
    }

    /**
     * Delete log rows older than (before) a given date, scoped to tenant.
     *
     * Used by: SmsCont::ClearLogs()
     */
    public function clearLogs(int $tenantId, string $beforeDate): void
    {
        $this->db->table('sms_logs')
            ->where('tenant_id', $tenantId)
            ->where('DATE(sent_at) <', $beforeDate)
            ->delete();
    }

    /**
     * Return a stats summary for the dashboard KPI cards.
     * All five counts hit sms_logs in a single method to keep the
     * controller call-site clean and the queries together.
     *
     * Returns: [today, this_month, sent_total, failed_total, test_total]
     *
     * Used by: SmsCont::Manage(), SmsCont::GetStats()
     */
    public function getStats(int $tenantId): array
    {
        $q = fn(string $sql) => (int) ($this->db->query($sql, [$tenantId])->getRowArray()['c'] ?? 0);

        return [
            'today'        => $q("SELECT COUNT(*) c FROM sms_logs WHERE tenant_id=? AND DATE(sent_at)=CURDATE()"),
            'this_month'   => $q("SELECT COUNT(*) c FROM sms_logs WHERE tenant_id=? AND DATE_FORMAT(sent_at,'%Y-%m')=DATE_FORMAT(NOW(),'%Y-%m')"),
            'sent_total'   => $q("SELECT COUNT(*) c FROM sms_logs WHERE tenant_id=? AND status='sent'"),
            'failed_total' => $q("SELECT COUNT(*) c FROM sms_logs WHERE tenant_id=? AND status='failed'"),
            'test_total'   => $q("SELECT COUNT(*) c FROM sms_logs WHERE tenant_id=? AND status='test'"),
        ];
    }
}