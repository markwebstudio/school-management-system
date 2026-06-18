<?php

namespace App\Controllers;

use App\Services\SmsService;
use App\Services\AuditLogger;
use App\Models\SmsModel;

/**
 * SmsCont — SMS Gateway Configuration & Management
 *
 * ┌─────────────────────────────────────────────────────────────────────────────┐
 * │  PHASE 3 REFACTOR — Database::connect() eliminated                         │
 * │                                                                             │
 * │  BEFORE: 9 Database::connect() calls across 7 methods + 2 private         │
 * │          helpers, touching sms_providers, sms_templates, and sms_logs     │
 * │          with 13 separate queries inline in the controller.                │
 * │                                                                             │
 * │  AFTER:  All DB access delegated to SmsModel (8 focused methods).          │
 * │          Controller is now HTTP-only: read input → call model → JSON.     │
 * │          Zero Database::connect() calls remain.                            │
 * └─────────────────────────────────────────────────────────────────────────────┘
 *
 * Routes (unchanged):
 *   $routes->group('mws-sms-gateway', function ($routes) {
 *       $routes->get('/',                'SmsCont::Manage');
 *       $routes->post('save-provider',   'SmsCont::SaveProvider');
 *       $routes->post('test-send',       'SmsCont::TestSend');
 *       $routes->get('logs',             'SmsCont::GetLogs');
 *       $routes->post('clear-logs',      'SmsCont::ClearLogs');
 *       $routes->get('templates',        'SmsCont::GetTemplates');
 *       $routes->post('save-template',   'SmsCont::SaveTemplate');
 *       $routes->post('delete-template', 'SmsCont::DeleteTemplate');
 *       $routes->post('send-bulk',       'SmsCont::SendBulk');
 *       $routes->get('stats',            'SmsCont::GetStats');
 *   });
 *
 * File: app/Controllers/SmsCont.php
 */
class SmsCont extends BaseController
{
    protected SmsModel $smsModel;

    public function __construct()
    {
        $this->smsModel = new SmsModel();
    }

    private function tid(): int { return (int) (session()->get('tenant_id') ?? 1); }
    private function uid(): int { return (int) (session()->get('user_id')   ?? 0); }

    // =========================================================================
    //  VIEW
    // =========================================================================

    public function Manage()
    {
        $tid = $this->tid();

        return view('sms/manage_sms', [
            'title'     => 'SMS Gateway',
            'provider'  => $this->smsModel->getProvider($tid),
            'templates' => $this->smsModel->getActiveTemplates($tid),
            'stats'     => $this->smsModel->getStats($tid),
        ]);
    }

    // =========================================================================
    //  PROVIDER CONFIG
    // =========================================================================

    public function SaveProvider()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tid = $this->tid();

        $data = [
            'tenant_id'     => $tid,
            'provider_name' => $this->request->getPost('provider_name') ?? 'custom_http',
            'api_url'       => trim($this->request->getPost('api_url')      ?? ''),
            'api_key'       => trim($this->request->getPost('api_key')      ?? ''),
            'api_secret'    => trim($this->request->getPost('api_secret')   ?? ''),
            'sender_id'     => trim($this->request->getPost('sender_id')    ?? ''),
            'account_sid'   => trim($this->request->getPost('account_sid')  ?? ''),
            'is_active'     => $this->request->getPost('is_active') ? 1 : 0,
            'test_mode'     => $this->request->getPost('test_mode') ? 1 : 0,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        $this->smsModel->saveProvider($tid, $data);

        AuditLogger::log('Settings', 'sms_provider_saved', null, $data['provider_name']);

        return $this->response->setJSON(['status' => true, 'message' => 'SMS provider settings saved.']);
    }

    public function TestSend()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $phone   = trim($this->request->getPost('test_phone')   ?? '');
        $message = trim($this->request->getPost('test_message') ?? 'Test SMS from EduERP. If received, your gateway is working correctly.');

        if (! $phone) return $this->jsonError('Phone number required.');

        $result = SmsService::send($phone, $message, 'test', 'general', 0);

        return $this->response->setJSON([
            'status'  => $result['sent'] || $result['reason'] === 'test',
            'message' => $result['sent']
                ? 'SMS sent successfully!'
                : ($result['reason'] === 'test' ? 'Test mode: logged but not sent.' : 'Failed: ' . $result['reason']),
            'result'  => $result,
        ]);
    }

    // =========================================================================
    //  TEMPLATES
    // =========================================================================

    public function GetTemplates()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->smsModel->getActiveTemplates($this->tid()),
        ]);
    }

    public function SaveTemplate()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tid  = $this->tid();
        $id   = (int) ($this->request->getPost('template_id') ?? 0);
        $key  = trim($this->request->getPost('template_key')  ?? '');
        $body = trim($this->request->getPost('message_body')  ?? '');
        $name = trim($this->request->getPost('template_name') ?? '');

        if (! $key || ! $body) return $this->jsonError('Template key and message body are required.');

        $data = [
            'tenant_id'     => $tid,
            'template_key'  => $key,
            'template_name' => $name,
            'message_body'  => $body,
            'is_active'     => 1,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        $this->smsModel->saveTemplate($tid, $id, $data);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Template updated.' : 'Template saved.',
        ]);
    }

    public function DeleteTemplate()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) ($this->request->getPost('template_id') ?? 0);

        $this->smsModel->deleteTemplate($id, $this->tid());

        return $this->response->setJSON(['status' => true, 'message' => 'Template deleted.']);
    }

    // =========================================================================
    //  BULK SEND
    // =========================================================================

    public function SendBulk()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $templateKey = $this->request->getPost('template_key')   ?? '';
        $targetType  = $this->request->getPost('target_type')    ?? 'all_students';
        $classIds    = (array) ($this->request->getPost('class_ids') ?? []);
        $customMsg   = trim($this->request->getPost('custom_message') ?? '');

        $tid = $this->tid();

        // Resolve recipients via model (no DB call in the controller)
        $rows = $this->smsModel->getBulkRecipients($tid, $classIds);

        $recipients = [];
        foreach ($rows as $s) {
            $phone = $s['whatsapp_num'] ?: $s['phone'];
            if (! $phone) continue;
            $recipients[] = [
                'phone'    => $phone,
                'ref_type' => 'student',
                'ref_id'   => (int) $s['student_id'],
                'vars'     => [
                    '{student_name}' => $s['student_name'],
                    '{father_name}'  => $s['father_name'] ?? 'Parent',
                ],
            ];
        }

        if (empty($recipients)) return $this->jsonError('No recipients found with phone numbers.');

        if ($customMsg) {
            $results = ['sent' => 0, 'failed' => 0, 'test' => 0, 'total' => count($recipients)];
            foreach ($recipients as $r) {
                $msg = str_replace(array_keys($r['vars']), array_values($r['vars']), $customMsg);
                $res = SmsService::send($r['phone'], $msg, 'bulk_custom', $r['ref_type'], $r['ref_id']);
                if ($res['sent'])              $results['sent']++;
                elseif ($res['reason'] === 'test') $results['test']++;
                else                           $results['failed']++;
            }
        } else {
            $results = SmsService::bulkSend($recipients, $templateKey ?: 'general');
        }

        AuditLogger::log(
            'SMS', 'bulk_sms_sent', null, $templateKey,
            "Bulk: {$results['sent']} sent, {$results['failed']} failed, {$results['test']} test"
        );

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Bulk SMS: {$results['sent']} sent, {$results['failed']} failed"
                       . ($results['test'] ? ", {$results['test']} test mode" : '') . '.',
            'results' => $results,
        ]);
    }

    // =========================================================================
    //  LOGS
    // =========================================================================

    public function GetLogs()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $from = $this->request->getGet('from') ?? date('Y-m-01');
        $to   = $this->request->getGet('to')   ?? date('Y-m-d');

        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->smsModel->getLogs($this->tid(), $from, $to),
        ]);
    }

    public function ClearLogs()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $before = $this->request->getPost('before_date') ?? date('Y-m-d', strtotime('-30 days'));

        $this->smsModel->clearLogs($this->tid(), $before);

        return $this->response->setJSON(['status' => true, 'message' => "Logs before {$before} cleared."]);
    }

    // =========================================================================
    //  STATS
    // =========================================================================

    public function GetStats()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->smsModel->getStats($this->tid()),
        ]);
    }

    // =========================================================================
    //  PRIVATE HELPERS
    // =========================================================================

    private function jsonError(string $msg, int $code = 400)
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => false, 'message' => $msg]);
    }
}