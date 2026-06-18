<?php

namespace App\Services;

use App\Models\WhatsAppModel;
use App\Models\WhatsAppLogModel;
use App\Models\schoolRegModel;

/**
 * WhatsAppNotificationService
 *
 * Centralised, fire-and-forget WhatsApp dispatcher.
 * Called from portal controllers (ParentPortalCont, HomeworkCont,
 * HrCont leave approval, etc.) — never from views.
 *
 * Usage:
 *   WhatsAppNotificationService::send(
 *       studentId: $studentId,
 *       phone:     $parentPhone,
 *       event:     'homework_assigned',
 *       vars:      ['{title}' => $hw['title'], '{due_date}' => $hw['due_date']],
 *       referenceId: $hw['homework_id']
 *   );
 *
 * Returns ['sent'=>bool, 'reason'=>string]
 *
 * Supported events and their default templates:
 *   homework_assigned    — new homework alert to parent
 *   leave_applied        — staff leave submitted (to HR)
 *   leave_approved       — staff leave approved (to staff)
 *   leave_rejected       — staff leave rejected (to staff)
 *   homework_overdue     — overdue homework reminder to parent
 *   parent_portal_signup — parent account created
 *
 * Custom templates can be stored in system_settings as:
 *   wa_tpl_{event}
 * e.g. wa_tpl_homework_assigned
 *
 * File: app/Services/WhatsAppNotificationService.php
 */
class WhatsAppNotificationService
{
    // ── Default message templates ─────────────────────────────────────────────

    private const DEFAULTS = [
        'homework_assigned' =>
            "Dear *{parent_name}*,\n\n" .
            "📚 New Homework assigned to *{student_name}* ({class_name}):\n\n" .
            "*{title}*\n" .
            "Subject: {subject_name}\n" .
            "Due Date: *{due_date}*\n\n" .
            "Please ensure timely completion.\n\n" .
            "_Regards,_\n*{school_name}*",

        'homework_overdue' =>
            "Dear *{parent_name}*,\n\n" .
            "⚠️ *{student_name}* has an *overdue* homework:\n\n" .
            "*{title}* (Due: {due_date})\n\n" .
            "Please help them complete it as soon as possible.\n\n" .
            "_Regards,_\n*{school_name}*",

        'leave_applied' =>
            "Dear HR Team,\n\n" .
            "📋 *{staff_name}* (Emp# {emp_num}) has applied for leave:\n\n" .
            "Type: {leave_type}\n" .
            "From: {from_date} → To: {to_date}\n" .
            "Days: {total_days}\n" .
            "Reason: {reason}\n\n" .
            "Please review in the HR portal.\n\n" .
            "_EduERP System_",

        'leave_approved' =>
            "Dear *{staff_name}*,\n\n" .
            "✅ Your leave application has been *approved*.\n\n" .
            "From: {from_date} → To: {to_date} ({total_days} days)\n\n" .
            "_Regards,_\n*{school_name}*",

        'leave_rejected' =>
            "Dear *{staff_name}*,\n\n" .
            "❌ Your leave application has been *rejected*.\n\n" .
            "From: {from_date} → To: {to_date}\n" .
            "{rejection_note}\n\n" .
            "_Regards,_\n*{school_name}*",

        'parent_portal_signup' =>
            "Assalam-o-Alaikum *{parent_name}*!\n\n" .
            "Your parent portal account for *{school_name}* has been created.\n\n" .
            "🔗 Login: {portal_url}\n" .
            "👤 Username: {username}\n" .
            "🔑 Password: {password}\n\n" .
            "Please change your password after first login.\n\n" .
            "_Regards,_\n*{school_name}*",
    ];

    // ── Main dispatch method ──────────────────────────────────────────────────

    /**
     * @param int    $studentId    0 for staff/HR events
     * @param string $phone        Target phone number (raw — normalised internally)
     * @param string $event        Event key (see DEFAULTS above)
     * @param array  $vars         Placeholder → value map  e.g. ['{title}' => 'Read Ch5']
     * @param int    $referenceId  Optional ID for logging (homework_id, leave_id, etc.)
     * @return array{sent:bool, reason:string}
     */
    public static function send(
        int    $studentId,
        string $phone,
        string $event,
        array  $vars = [],
        int    $referenceId = 0
    ): array {
        try {
            $waModel     = new WhatsAppModel();
            $logModel    = new WhatsAppLogModel();
            $schoolModel = new schoolRegModel();
            $school      = $schoolModel->getSchoolRegistrations();

            $settings = $waModel->getSettings();

            // Guard: not configured, not active, or manual mode
            if (empty($settings))                           return ['sent' => false, 'reason' => 'WA not configured'];
            if (! ($settings['wa_is_active']  ?? false))    return ['sent' => false, 'reason' => 'WA not active'];
            if (($settings['wa_mode'] ?? 'manual') !== 'api') return ['sent' => false, 'reason' => 'manual mode — skipped'];

            // Build message from custom template or default
            $tplKey  = 'wa_tpl_' . $event;
            $tpl     = $settings[$tplKey] ?? (self::DEFAULTS[$event] ?? '');
            if (empty($tpl))                                return ['sent' => false, 'reason' => "No template for event '{$event}'"];

            // Inject school vars always available
            $vars['{school_name}']  = $school['schl_name']            ?? 'School';
            $vars['{school_phone}'] = $school['schl_cont_primary']    ?? '';
            $vars['{portal_url}']   = base_url('parent');

            $message = str_replace(
                array_keys($vars),
                array_values($vars),
                str_replace('\n', "\n", $tpl)
            );

            $phone    = self::normalise($phone);
            if (empty($phone))                              return ['sent' => false, 'reason' => 'Invalid phone'];

            $result   = self::dispatchViaApi($phone, $message, $settings);

            // Log regardless of success/failure
            try {
                $logModel->insert([
                    'tenant_id'    => session()->get('tenant_id') ?? 1,
                    'student_id'   => $studentId ?: null,
                    'phone_num'    => $phone,
                    'message_body' => $message,
                    'sent_via'     => 'portal_' . $event,
                    'status'       => $result['success'] ? 'sent' : 'failed',
                    'sent_by'      => session()->get('user_id') ?? 0,
                    'sent_at'      => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) {
                log_message('error', '[WhatsAppNotificationService] log insert failed: ' . $e->getMessage());
            }

            AuditLogger::log(
                'WhatsApp',
                'portal_notification_' . $event,
                $referenceId ?: null,
                null,
                "WA [{$event}] → {$phone} | " . ($result['success'] ? 'SENT' : 'FAILED: ' . ($result['error'] ?? ''))
            );

            return [
                'sent'   => $result['success'],
                'reason' => $result['success'] ? 'sent' : ($result['error'] ?? 'unknown'),
            ];

        } catch (\Throwable $e) {
            log_message('error', '[WhatsAppNotificationService] exception: ' . $e->getMessage());
            return ['sent' => false, 'reason' => 'exception: ' . $e->getMessage()];
        }
    }

    // ── Shorthand helpers ─────────────────────────────────────────────────────

    /** Notify parent when homework is assigned to their child's class. */
    public static function homeworkAssigned(array $hw, array $student, string $parentPhone): array
    {
        return self::send(
            studentId:   (int) $student['student_id'],
            phone:       $parentPhone,
            event:       'homework_assigned',
            vars: [
                '{parent_name}'   => $student['father_name'] ?? 'Parent',
                '{student_name}'  => $student['student_name'],
                '{class_name}'    => $student['class_name']  ?? '',
                '{title}'         => $hw['title'],

                '{subject_name}'  => $hw['subject_name'] ?? '',
                '{due_date}'      => date('d M Y', strtotime($hw['due_date'])),
            ],
            referenceId: (int) $hw['homework_id']
        );
    }

    /** Notify parent when leave is approved/rejected. */
    public static function leaveStatusChanged(array $leave, array $staff, string $staffPhone, string $status): array
    {
        $event = $status === 'Approved' ? 'leave_approved' : 'leave_rejected';
        return self::send(
            studentId:   0,
            phone:       $staffPhone,
            event:       $event,
            vars: [
                '{staff_name}'      => $staff['full_name'],
                '{emp_num}'         => $staff['emp_num']    ?? '',
                '{from_date}'       => $leave['from_date'],
                '{to_date}'         => $leave['to_date'],
                '{total_days}'      => (string) $leave['total_days'],
                '{rejection_note}'  => $leave['rejection_note'] ?? '',
            ],
            referenceId: (int) $leave['leave_id']
        );
    }

    // ── Internal helpers ──────────────────────────────────────────────────────

    private static function normalise(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone);
        if (empty($d)) return '';
        if (strlen($d) === 11 && $d[0] === '0') return '92' . substr($d, 1);
        return $d;
    }

    private static function dispatchViaApi(string $phone, string $message, array $settings): array
    {
        if ($settings['wa_test_mode'] ?? true) {
            return ['success' => true, 'message' => "TEST MODE: Would send to {$phone}", 'test' => true];
        }

        try {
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
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . ($settings['wa_api_token'] ?? ''),
                ],
            ]);

            $raw  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code >= 200 && $code < 300) {
                return ['success' => true, 'response' => $raw];
            }

            return ['success' => false, 'error' => "HTTP {$code}: " . substr($raw, 0, 200)];

        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}