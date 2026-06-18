<?php

namespace App\Services;

use Config\Database;
use App\Services\AuditLogger;

/**
 * SmsService — Multi-provider SMS gateway abstraction.
 *
 * Supports: Twilio, Zong (Pakistan), Jazz/Warid, custom HTTP POST.
 * Falls back to test-mode log when no provider is configured.
 *
 * Usage:
 *   SmsService::send($phone, $message, 'fee_due', 'student', $studentId);
 *   SmsService::sendFromTemplate('admission_confirm', ['{student_name}'=>'Ali'], $phone);
 *
 * File: app/Services/SmsService.php
 */
class SmsService
{
    // ── Default message templates ─────────────────────────────────────────────

    private const DEFAULTS = [
        'admission_confirm' =>
            "Dear {father_name}, your admission application for {student_name} " .
            "(Ref: {app_number}) has been received at {school_name}. " .
            "We will contact you shortly.",

        'admission_shortlisted' =>
            "Congratulations! {student_name}'s application at {school_name} has been shortlisted. " .
            "Test/Interview Date: {test_date}. Ref: {app_number}.",

        'admission_admitted' =>
            "Dear {father_name}, {student_name} has been admitted to {school_name}. " .
            "Welcome! Please visit the school for further formalities.",

        'admission_rejected' =>
            "Dear {father_name}, we regret to inform you that {student_name}'s application " .
            "to {school_name} was not successful this time. Thank you for applying.",

        'fee_due' =>
            "Dear {father_name}, Rs.{amount} fee for {student_name} is due by {due_date}. " .
            "Please pay at {school_name}. Challan#{challan_num}.",

        'result_published' =>
            "Dear {father_name}, {student_name}'s exam results for {exam_title} are now published. " .
            "Score: {score}%. Visit portal for details.",

        'attendance_absent' =>
            "{student_name} was ABSENT from {school_name} on {date}. " .
            "If this is an error please contact the school.",

        'general' =>
            "Dear Parent, this is a message from {school_name} regarding {student_name}. " .
            "Please contact us for more information.",
    ];

    // ── Main dispatch ─────────────────────────────────────────────────────────

    /**
     * send() — Send an SMS and log it.
     *
     * @param string $phone         Recipient (raw — normalised internally)
     * @param string $message       Final message text (already rendered)
     * @param string $templateKey   For logging only (e.g. 'fee_due')
     * @param string $refType       'student'|'staff'|'application'|'general'
     * @param int    $refId         Reference record ID
     * @return array{sent:bool, reason:string, msg_id:string|null}
     */
    public static function send(
        string $phone,
        string $message,
        string $templateKey = 'general',
        string $refType = 'general',
        int    $refId = 0
    ): array {
        $tenantId = (int)(session()->get('tenant_id') ?? 1);
        $db       = Database::connect();

        // Load provider settings
        $provider = $db->table('sms_providers')
            ->where('tenant_id', $tenantId)
            ->where('is_active',  1)
            ->get()->getRowArray();

        $normalised = self::normalise($phone);
        if (empty($normalised)) {
            return self::log($db, $tenantId, $phone, $message, $templateKey, $refType, $refId,
                'failed', null, 'Invalid phone number');
        }

        // Test mode or no provider
        if (!$provider || ($provider['test_mode'] ?? 1)) {
            return self::log($db, $tenantId, $phone, $message, $templateKey, $refType, $refId,
                'test', null, 'Test mode — not actually sent');
        }

        // Dispatch to provider
        try {
            $result = match(strtolower($provider['provider_name'])) {
                'twilio'      => self::sendTwilio($normalised, $message, $provider),
                'zong'        => self::sendZong($normalised, $message, $provider),
                'jazz','warid'=> self::sendJazz($normalised, $message, $provider),
                default       => self::sendCustomHttp($normalised, $message, $provider),
            };
        } catch (\Throwable $e) {
            $result = ['success' => false, 'msg_id' => null, 'error' => $e->getMessage()];
        }

        AuditLogger::log('SMS', 'sms_sent', $refId ?: null, $templateKey,
            "SMS [{$templateKey}] → {$normalised} | " . ($result['success'] ? 'SENT' : 'FAILED'));

        return self::log($db, $tenantId, $phone, $message, $templateKey, $refType, $refId,
            $result['success'] ? 'sent' : 'failed',
            $result['msg_id']  ?? null,
            $result['error']   ?? null
        );
    }

    /**
     * sendFromTemplate() — Build message from template key + vars, then send.
     */
    public static function sendFromTemplate(
        string $templateKey,
        array  $vars,
        string $phone,
        string $refType = 'general',
        int    $refId = 0,
        int    $tenantId = 0
    ): array {
        $tid = $tenantId ?: (int)(session()->get('tenant_id') ?? 1);
        $db  = Database::connect();

        // Try DB template first
        $tpl = $db->table('sms_templates')
            ->where('tenant_id',   $tid)
            ->where('template_key',$templateKey)
            ->where('is_active',   1)
            ->get()->getRowArray();

        $body = $tpl['message_body'] ?? (self::DEFAULTS[$templateKey] ?? self::DEFAULTS['general']);

        // Inject school name if not in vars
        if (!isset($vars['{school_name}'])) {
            $school = $db->table('school_reg')->where('tenant_id',$tid)->get()->getRowArray();
            $vars['{school_name}'] = $school['schl_name'] ?? 'School';
        }

        $message = str_replace(array_keys($vars), array_values($vars), $body);

        return self::send($phone, $message, $templateKey, $refType, $refId);
    }

    /**
     * bulkSend() — Send same template to multiple recipients (e.g. fee reminders).
     * Returns ['sent'=>N, 'failed'=>N, 'test'=>N]
     */
    public static function bulkSend(array $recipients, string $templateKey, int $createdBy = 0): array
    {
        $sent = 0; $failed = 0; $test = 0;
        foreach ($recipients as $r) {
            $result = self::sendFromTemplate(
                $templateKey,
                $r['vars'] ?? [],
                $r['phone'],
                $r['ref_type'] ?? 'general',
                $r['ref_id']   ?? 0
            );
            if ($result['sent'])              $sent++;
            elseif ($result['reason']==='test') $test++;
            else                              $failed++;
        }
        return ['sent'=>$sent,'failed'=>$failed,'test'=>$test,'total'=>count($recipients)];
    }

    // ── Provider implementations ──────────────────────────────────────────────

    private static function sendTwilio(string $phone, string $message, array $cfg): array
    {
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$cfg['account_sid']}/Messages.json";
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_USERPWD        => $cfg['account_sid'] . ':' . $cfg['api_secret'],
            CURLOPT_POSTFIELDS     => http_build_query([
                'To'   => '+' . $phone,
                'From' => $cfg['sender_id'],
                'Body' => $message,
            ]),
        ]);
        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $resp = json_decode($raw, true);
        if ($code >= 200 && $code < 300 && isset($resp['sid'])) {
            return ['success'=>true, 'msg_id'=>$resp['sid']];
        }
        return ['success'=>false, 'msg_id'=>null, 'error'=>$resp['message']??$raw];
    }

    private static function sendZong(string $phone, string $message, array $cfg): array
    {
        // Zong MTAPI / SMSAPI standard HTTP POST
        return self::sendCustomHttp($phone, $message, $cfg);
    }

    private static function sendJazz(string $phone, string $message, array $cfg): array
    {
        // Jazz/Warid uses similar HTTP POST with different param names
        return self::sendCustomHttp($phone, $message, $cfg);
    }

    /** Generic HTTP POST — covers most Pakistani & custom SMS APIs */
    private static function sendCustomHttp(string $phone, string $message, array $cfg): array
    {
        if (empty($cfg['api_url'])) {
            return ['success'=>false,'msg_id'=>null,'error'=>'API URL not configured'];
        }

        $payload = json_encode([
            'token'    => $cfg['api_key']    ?? '',
            'secret'   => $cfg['api_secret'] ?? '',
            'sender'   => $cfg['sender_id']  ?? '',
            'to'       => $phone,
            'message'  => $message,
        ]);

        $ch = curl_init($cfg['api_url']);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . ($cfg['api_key'] ?? ''),
            ],
        ]);
        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            $resp = json_decode($raw, true);
            return ['success'=>true, 'msg_id'=>$resp['message_id']??$resp['msgid']??null];
        }
        return ['success'=>false,'msg_id'=>null,'error'=>"HTTP {$code}: ".substr($raw,0,200)];
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private static function normalise(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone);
        if (empty($d)) return '';
        if (strlen($d) === 11 && $d[0] === '0') return '92' . substr($d, 1);
        return $d;
    }

    private static function log(
        object  $db,
        int     $tenantId,
        string  $phone,
        string  $message,
        string  $templateKey,
        string  $refType,
        int     $refId,
        string  $status,
        ?string $msgId,
        ?string $error
    ): array {
        try {
            $db->table('sms_logs')->insert([
                'tenant_id'      => $tenantId,
                'phone_to'       => $phone,
                'message_body'   => $message,
                'template_key'   => $templateKey,
                'reference_type' => $refType,
                'reference_id'   => $refId ?: null,
                'status'         => $status,
                'provider_msg_id'=> $msgId,
                'error_message'  => $error,
                'sent_by'        => session()->get('user_id') ?? 0,
                'sent_at'        => date('Y-m-d H:i:s'),
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[SmsService] log insert failed: ' . $e->getMessage());
        }

        return [
            'sent'   => $status === 'sent',
            'reason' => $status === 'sent' ? 'sent' : ($error ?? $status),
            'msg_id' => $msgId,
        ];
    }
}