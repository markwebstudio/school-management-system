<?php

namespace App\Controllers;

use App\Models\classesModel;
use App\Models\schoolRegModel;
use App\Models\WhatsAppModel;
use App\Models\WhatsAppLogModel;
use App\Models\NoticeBoardModel;
use App\Models\BulkCampaignModel;
use App\Models\FeeChallanModel;

/**
 * CommunicationCont — Communication Hub
 *
 * ┌─────────────────────────────────────────────────────────────────────────────┐
 * │  PHASE 3 REFACTOR — Database::connect() eliminated                         │
 * │                                                                             │
 * │  BEFORE: 11 Database::connect() calls scattered across 7 methods.          │
 * │          Raw SQL and query-builder code mixed into controller logic.        │
 * │          No model layer = no tenant safety net, no unit-testability.       │
 * │                                                                             │
 * │  AFTER:  All DB access delegated to three focused models:                  │
 * │          • NoticeBoardModel   — notice CRUD + toggle/print queries         │
 * │          • BulkCampaignModel  — campaign lifecycle + recipient resolution  │
 * │          • FeeChallanModel    — defaulter list + per-challan reminder fetch │
 * │                                                                             │
 * │  The controller now only handles HTTP input/output and orchestration.       │
 * └─────────────────────────────────────────────────────────────────────────────┘
 *
 * Routes (unchanged):
 *
 * Notice Board:
 *   GET  mws-notice-board               → ManageNotices()
 *   GET  mws-notice-board/get           → GetNotices()    AJAX
 *   POST mws-notice-board/save          → SaveNotice()    AJAX
 *   POST mws-notice-board/delete        → DeleteNotice()  AJAX
 *   POST mws-notice-board/toggle-pin    → TogglePin()     AJAX
 *   GET  mws-notice-board/print/(:num)  → PrintNotice()
 *
 * Bulk WhatsApp:
 *   GET  mws-bulk-whatsapp              → ManageBulkWA()
 *   GET  mws-bulk-whatsapp/get-preview  → PreviewRecipients() AJAX
 *   POST mws-bulk-whatsapp/send         → SendBulkWA()    AJAX
 *   GET  mws-bulk-whatsapp/campaigns    → GetCampaigns()  AJAX
 *
 * Fee Reminders:
 *   GET  mws-fee-reminders              → ManageFeeReminders()
 *   GET  mws-fee-reminders/get-defaulters → GetDefaulters() AJAX
 *   POST mws-fee-reminders/send         → SendReminders() AJAX
 *
 * File: app/Controllers/CommunicationCont.php
 */
class CommunicationCont extends BaseController
{
    protected classesModel      $classModel;
    protected schoolRegModel    $schoolModel;
    protected WhatsAppModel     $waModel;
    protected WhatsAppLogModel  $logModel;
    protected NoticeBoardModel  $noticeModel;
    protected BulkCampaignModel $campaignModel;
    protected FeeChallanModel   $challanModel;

    public function __construct()
    {
        $this->classModel    = new classesModel();
        $this->schoolModel   = new schoolRegModel();
        $this->waModel       = new WhatsAppModel();
        $this->logModel      = new WhatsAppLogModel();
        $this->noticeModel   = new NoticeBoardModel();
        $this->campaignModel = new BulkCampaignModel();
        $this->challanModel  = new FeeChallanModel();
    }

    // =========================================================================
    //  NOTICE BOARD
    // =========================================================================

    public function ManageNotices()
    {
        return view('communication/manage_notice_board', [
            'title'         => 'Notice Board',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'school'        => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    public function GetNotices()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId = session()->get('tenant_id') ?? 1;
        $type     = $this->request->getGet('type')   ?? '';
        $active   = $this->request->getGet('active') ?? '';

        $notices = $this->noticeModel->getNotices($tenantId, $type, $active);

        return $this->response->setJSON([
            'status' => true,
            'data'   => $notices,
            'count'  => count($notices),
        ]);
    }

    public function SaveNotice()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id       = (int) ($this->request->getPost('notice_id') ?? 0);
        $tenantId = session()->get('tenant_id') ?? 1;
        $userId   = (int) session()->get('user_id');

        $title = trim($this->request->getPost('notice_title') ?? '');
        $body  = trim($this->request->getPost('notice_body')  ?? '');

        if (empty($title)) return $this->jsonError('Notice title is required.');
        if (empty($body))  return $this->jsonError('Notice content is required.');

        $classIds  = $this->request->getPost('class_ids') ?? [];
        $showUntil = trim($this->request->getPost('show_until') ?? '');

        $data = [
            'tenant_id'    => $tenantId,
            'notice_title' => $title,
            'notice_body'  => $body,
            'notice_type'  => $this->request->getPost('notice_type')  ?? 'General',
            'target_role'  => $this->request->getPost('target_role')  ?? 'All',
            'class_ids'    => !empty($classIds) ? json_encode($classIds) : null,
            'is_pinned'    => (int) ($this->request->getPost('is_pinned') ?? 0),
            'is_active'    => (int) ($this->request->getPost('is_active') ?? 1),
            'show_from'    => $this->request->getPost('show_from') ?: date('Y-m-d H:i:s'),
            'show_until'   => $showUntil ?: null,
            'created_by'   => $userId,
        ];

        $savedId = $this->noticeModel->saveNotice($id, $data);

        return $this->response->setJSON([
            'status'    => true,
            'message'   => $id ? 'Notice updated.' : 'Notice saved.',
            'notice_id' => $savedId,
        ]);
    }

    public function DeleteNotice()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id       = (int) $this->request->getPost('notice_id');
        $tenantId = session()->get('tenant_id') ?? 1;

        $this->noticeModel->deleteNotice($id, $tenantId);

        return $this->response->setJSON(['status' => true]);
    }

    public function TogglePin()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id       = (int) $this->request->getPost('notice_id');
        $tenantId = session()->get('tenant_id') ?? 1;

        $newVal = $this->noticeModel->togglePin($id, $tenantId);

        return $this->response->setJSON(['status' => true, 'pinned' => $newVal]);
    }

    public function PrintNotice(int $noticeId)
    {
        $tenantId = session()->get('tenant_id') ?? 1;
        $notice   = $this->noticeModel->getNoticeForPrint($noticeId, $tenantId);

        if (! $notice) {
            return redirect()->to(base_url('mws-notice-board'))->with('error', 'Notice not found.');
        }

        return view('communication/print_notice', [
            'title'  => 'Notice — ' . $notice['notice_title'],
            'notice' => $notice,
            'school' => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    // =========================================================================
    //  BULK WHATSAPP
    // =========================================================================

    public function ManageBulkWA()
    {
        $tenantId   = session()->get('tenant_id') ?? 1;
        $waSettings = $this->waModel->getSettings();
        $campaigns  = $this->campaignModel->getRecentCampaigns($tenantId);

        return view('communication/manage_bulk_whatsapp', [
            'title'         => 'Bulk WhatsApp',
            'waSettings'    => $waSettings,
            'campaigns'     => $campaigns,
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    public function PreviewRecipients()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $targetType = $this->request->getGet('target_type') ?? 'All Students';
        $classIds   = (array) ($this->request->getGet('class_ids') ?? []);
        $tenantId   = session()->get('tenant_id') ?? 1;

        $recipients = $this->campaignModel->getRecipientsByTarget($targetType, $tenantId, $classIds);

        return $this->response->setJSON([
            'status'     => true,
            'recipients' => $recipients,
            'count'      => count($recipients),
        ]);
    }

    public function SendBulkWA()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $targetType   = $this->request->getPost('target_type')   ?? 'All Students';
        $classIds     = (array) ($this->request->getPost('class_ids') ?? []);
        $messageBody  = trim($this->request->getPost('message_body') ?? '');
        $campaignName = trim($this->request->getPost('campaign_name') ?? 'Campaign ' . date('d M Y H:i'));
        $tenantId     = session()->get('tenant_id') ?? 1;
        $userId       = (int) session()->get('user_id');

        if (empty($messageBody)) return $this->jsonError('Message body is required.');

        $waSettings = $this->waModel->getSettings();

        // Create campaign record
        $campaignId = $this->campaignModel->createCampaign([
            'tenant_id'     => $tenantId,
            'campaign_name' => $campaignName,
            'message_type'  => 'WhatsApp',
            'target_type'   => $targetType,
            'target_ids'    => !empty($classIds) ? json_encode($classIds) : null,
            'message_body'  => $messageBody,
            'status'        => 'Sending',
            'created_by'    => $userId,
        ]);

        // Resolve recipients via model
        $recipients = $this->campaignModel->getRecipientsByTarget($targetType, $tenantId, $classIds);

        if (empty($recipients)) {
            $this->campaignModel->markCampaignFailed($campaignId);
            return $this->jsonError('No recipients found with WhatsApp numbers.');
        }

        $sent   = 0;
        $failed = 0;

        foreach ($recipients as $r) {
            $phone   = $r['phone'];
            $name    = $r['name'];
            $message = str_replace(
                ['{student_name}', '{father_name}', '{name}'],
                [$name, $r['father_name'] ?? '', $name],
                $messageBody
            );

            $sendStatus = 'Sent';
            $errMsg     = null;

            if (! empty($waSettings['wa_is_active']) &&
                ($waSettings['wa_mode'] ?? 'manual') === 'api' &&
                ! empty($waSettings['wa_api_url'])) {

                $result = $this->sendViaWaApi($phone, $message, $waSettings);
                if (! $result['success']) {
                    $sendStatus = 'Failed';
                    $errMsg     = $result['error'] ?? 'API error';
                    $failed++;
                } else {
                    $sent++;
                }
            } else {
                $sent++; // Manual mode — user sends from UI
            }

            $this->campaignModel->insertRecipient([
                'campaign_id' => $campaignId,
                'phone'       => $phone,
                'name'        => $name,
                'student_id'  => $r['rec_type'] === 'student' ? $r['id'] : null,
                'staff_id'    => $r['rec_type'] === 'staff'   ? $r['id'] : null,
                'status'      => $sendStatus,
                'error_msg'   => $errMsg,
                'sent_at'     => date('Y-m-d H:i:s'),
            ]);

            try {
                $this->logModel->insert([
                    'tenant_id'    => $tenantId,
                    'student_id'   => $r['rec_type'] === 'student' ? $r['id'] : null,
                    'phone_num'    => $phone,
                    'message_body' => $message,
                    'sent_via'     => 'bulk',
                    'status'       => $sendStatus === 'Sent' ? 'sent' : 'failed',
                    'sent_by'      => $userId,
                    'sent_at'      => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) { /* silent — log failure must not abort the loop */ }
        }

        $this->campaignModel->finalizeCampaign($campaignId, $sent, $failed);

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Campaign complete: {$sent} sent, {$failed} failed.",
            'sent'    => $sent,
            'failed'  => $failed,
        ]);
    }

    public function GetCampaigns()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId  = session()->get('tenant_id') ?? 1;
        $campaigns = $this->campaignModel->getRecentCampaigns($tenantId);

        return $this->response->setJSON([
            'status' => true,
            'data'   => $campaigns,
        ]);
    }

    // =========================================================================
    //  FEE REMINDERS
    // =========================================================================

    public function ManageFeeReminders()
    {
        $waSettings = $this->waModel->getSettings();

        return view('communication/manage_fee_reminders', [
            'title'         => 'Fee Reminders',
            'waSettings'    => $waSettings,
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'currentMonth'  => date('Y-m'),
        ]);
    }

    public function GetDefaulters()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) ($this->request->getGet('class_id')   ?? 0);
        $sectionId = (int) ($this->request->getGet('section_id') ?? 0);
        $month     = $this->request->getGet('month') ?? date('Y-m');
        $tenantId  = session()->get('tenant_id') ?? 1;

        $defaulters = $this->challanModel->getDefaultersForReminder($tenantId, $month, $classId, $sectionId);

        $withWa   = count(array_filter($defaulters, fn($r) => ! empty($r['whatsapp_num'])));
        $totalOut = array_sum(array_column($defaulters, 'net_payable'))
                  - array_sum(array_column($defaulters, 'paid_amount'));

        return $this->response->setJSON([
            'status'            => true,
            'defaulters'        => $defaulters,
            'count'             => count($defaulters),
            'with_wa'           => $withWa,
            'total_outstanding' => $totalOut,
        ]);
    }

    public function SendReminders()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $challanIds  = $this->request->getPost('challan_ids') ?? [];
        $messageBody = trim($this->request->getPost('message_body') ?? '');
        $tenantId    = session()->get('tenant_id') ?? 1;
        $userId      = (int) session()->get('user_id');

        if (empty($challanIds))  return $this->jsonError('No challans selected.');
        if (empty($messageBody)) return $this->jsonError('Message body is required.');

        $waSettings = $this->waModel->getSettings();
        $school     = $this->schoolModel->getSchoolRegistrations();
        $sent = 0; $failed = 0; $skipped = 0;

        foreach ((array) $challanIds as $challanId) {
            $challan = $this->challanModel->getChallanWithStudent((int) $challanId, $tenantId);

            if (! $challan || empty($challan['whatsapp_num'])) {
                $skipped++;
                continue;
            }

            $message = str_replace([
                '{student_name}', '{father_name}', '{challan_number}',
                '{month}', '{amount}', '{due_date}', '{school_name}', '{school_phone}',
            ], [
                $challan['student_name'], $challan['father_name'],
                $challan['challan_number'], $challan['month'],
                number_format($challan['net_payable'], 0),
                $challan['due_date'],
                $school['schl_name']         ?? '',
                $school['schl_cont_primary'] ?? '',
            ], $messageBody);

            $sendStatus = 'sent';

            if (! empty($waSettings['wa_is_active']) &&
                ($waSettings['wa_mode'] ?? 'manual') === 'api' &&
                ! empty($waSettings['wa_api_url'])) {

                $result     = $this->sendViaWaApi($challan['whatsapp_num'], $message, $waSettings);
                $sendStatus = $result['success'] ? 'sent' : 'failed';
                if ($result['success']) $sent++; else $failed++;
            } else {
                $sent++;
            }

            try {
                $this->logModel->insert([
                    'tenant_id'    => $tenantId,
                    'student_id'   => $challan['student_id'],
                    'phone_num'    => $challan['whatsapp_num'],
                    'message_body' => $message,
                    'sent_via'     => 'fee_reminder',
                    'status'       => $sendStatus,
                    'sent_by'      => $userId,
                    'sent_at'      => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) {}
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Reminders: {$sent} sent, {$failed} failed, {$skipped} skipped (no WA number).",
            'sent'    => $sent,
            'failed'  => $failed,
            'skipped' => $skipped,
        ]);
    }

    // =========================================================================
    //  PRIVATE HELPERS
    // =========================================================================

    private function sendViaWaApi(string $phone, string $message, array $settings): array
    {
        try {
            $phone = preg_replace('/\D/', '', $phone);
            if (strlen($phone) === 11 && $phone[0] === '0') {
                $phone = '92' . substr($phone, 1); // Convert 03xx → 923xx
            }

            $payload = json_encode([
                'token' => $settings['wa_api_token'] ?? '',
                'to'    => $phone,
                'body'  => $message,
            ]);

            $ch = curl_init($settings['wa_api_url']);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . ($settings['wa_api_token'] ?? ''),
                ],
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return ($httpCode >= 200 && $httpCode < 300)
                ? ['success' => true]
                : ['success' => false, 'error' => "HTTP {$httpCode}"];

        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}