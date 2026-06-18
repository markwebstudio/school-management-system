<?php

namespace App\Services;

use App\Models\NotifSettingModel;
use App\Models\SystemSettingModel;
use App\Models\FooterSettingModel;
use App\Models\UserModel;
use Config\Database;

/**
 * BackupNotificationService — Sends backup result emails.
 *
 * Uses the SMTP credentials already stored in notification_settings
 * (ns_type='email'). If no active email provider is configured, the
 * notification is silently skipped — backup success is never blocked
 * by email failure.
 *
 * Recipients:
 *   Primary: superadmin users (role = 'superadmin') — all active ones.
 *   Fallback: developer user if no superadmin exists.
 *   Override: backup_notify_email system setting (single address override).
 *
 * Email types:
 *   success → green summary with file name, size, method, retention counts
 *   failure → red alert with error message and troubleshooting links
 *
 * File: app/Services/BackupNotificationService.php
 */
class BackupNotificationService
{
    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Send backup notification email.
     *
     * @param array $backupResult     Result from DatabaseBackupService::run()
     * @param array $retentionResult  Result from BackupRetentionService::enforce()
     * @param int   $keepCount        Configured retention count
     *
     * @return array{
     *   sent: bool,
     *   skipped: bool,
     *   reason: string|null,
     *   recipient: string|null,
     *   error: string|null
     * }
     */
    public function send(array $backupResult, array $retentionResult, int $keepCount): array
    {
        // ── Load email provider settings ──────────────────────────────────────
        $notifModel = new NotifSettingModel();
        $emailRow   = $notifModel->where('ns_type', 'email')->first();

        if (! $emailRow || ! $emailRow['ns_is_active']) {
            return $this->skipped('Email provider not configured or inactive.');
        }

        // ── Resolve recipient(s) ──────────────────────────────────────────────
        $settingModel   = new SystemSettingModel();
        $settings       = $settingModel->getAll();
        $overrideEmail  = trim($settings['backup_notify_email'] ?? '');

        $recipients = [];
        if ($overrideEmail && filter_var($overrideEmail, FILTER_VALIDATE_EMAIL)) {
            $recipients[] = $overrideEmail;
        } else {
            $recipients = $this->resolveAdminEmails();
        }

        if (empty($recipients)) {
            return $this->skipped('No valid recipient email addresses found.');
        }

        // ── Configure CI4 email service ───────────────────────────────────────
        $email = \Config\Services::email();

        $smtpSettings = $this->buildSmtpConfig($emailRow);
        $email->initialize($smtpSettings);

        $from    = $emailRow['ns_from'] ?? 'no-reply@edugate.app';
        $appName = $this->getAppName();
        $subject = $backupResult['success']
            ? "✅ [{$appName}] Database Backup Successful — " . date('d M Y')
            : "🚨 [{$appName}] Database Backup FAILED — " . date('d M Y');

        $body    = $backupResult['success']
            ? $this->buildSuccessEmail($backupResult, $retentionResult, $keepCount, $appName)
            : $this->buildFailureEmail($backupResult, $appName);

        // ── Send to all recipients ────────────────────────────────────────────
        $sent      = false;
        $lastError = null;
        $sentTo    = [];

        foreach ($recipients as $to) {
            try {
                $email->clear();
                $email->setFrom($from, $appName . ' System');
                $email->setTo($to);
                $email->setSubject($subject);
                $email->setMessage($body);
                $email->setMailType('html');

                if ($email->send(false)) {
                    $sent    = true;
                    $sentTo[] = $to;
                } else {
                    $lastError = $email->printDebugger(['headers']);
                }
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                log_message('error', '[BackupNotification] Email error: ' . $e->getMessage());
            }
        }

        if ($sent) {
            return [
                'sent'      => true,
                'skipped'   => false,
                'reason'    => null,
                'recipient' => implode(', ', $sentTo),
                'error'     => null,
            ];
        }

        return [
            'sent'      => false,
            'skipped'   => false,
            'reason'    => null,
            'recipient' => null,
            'error'     => $lastError ?? 'Unknown email send error',
        ];
    }

    // ── Email templates ───────────────────────────────────────────────────────

    private function buildSuccessEmail(
        array  $backupResult,
        array  $retentionResult,
        int    $keepCount,
        string $appName
    ): string {
        $filename  = esc($backupResult['filename']  ?? 'unknown');
        $sizeKb    = number_format((int) ($backupResult['size_kb'] ?? 0));
        $method    = esc($backupResult['method']    ?? 'unknown');
        $deleted   = count($retentionResult['deleted'] ?? []);
        $date      = date('d M Y, H:i:s');

        $deletedNote = $deleted > 0
            ? "<p style='color:#555;font-size:13px;margin:0 0 6px'>"
              . "🗑️ <strong>{$deleted}</strong> old backup(s) deleted (keeping last {$keepCount}).</p>"
            : "<p style='color:#555;font-size:13px;margin:0 0 6px'>✓ No old backups needed deletion.</p>";

        return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr><td align="center" style="padding:32px 16px;">
<table width="580" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">

  <!-- Header -->
  <tr><td style="background:linear-gradient(135deg,#28c76f,#20b563);padding:28px 32px;text-align:center;">
    <div style="font-size:36px;margin-bottom:8px;">✅</div>
    <h1 style="color:#fff;margin:0;font-size:22px;font-weight:700;">Backup Successful</h1>
    <p style="color:rgba(255,255,255,.85);margin:6px 0 0;font-size:13px;">{$date}</p>
  </td></tr>

  <!-- Body -->
  <tr><td style="padding:28px 32px;">
    <p style="color:#333;font-size:15px;margin:0 0 20px;">
      Your <strong>{$appName}</strong> database has been backed up successfully.
    </p>

    <!-- Stats -->
    <table width="100%" style="background:#f8f9ff;border-radius:8px;padding:16px;margin-bottom:20px;" cellpadding="6">
      <tr>
        <td style="font-size:13px;color:#666;">📁 File</td>
        <td style="font-size:13px;color:#333;font-weight:600;font-family:monospace;">{$filename}</td>
      </tr>
      <tr>
        <td style="font-size:13px;color:#666;">💾 Size</td>
        <td style="font-size:13px;color:#333;font-weight:600;">{$sizeKb} KB</td>
      </tr>
      <tr>
        <td style="font-size:13px;color:#666;">⚙️ Method</td>
        <td style="font-size:13px;color:#333;font-weight:600;">{$method}</td>
      </tr>
      <tr>
        <td style="font-size:13px;color:#666;">🗂️ Retained</td>
        <td style="font-size:13px;color:#333;font-weight:600;">Last {$keepCount} backups</td>
      </tr>
    </table>

    {$deletedNote}

    <!-- Tip -->
    <div style="background:#fff3cd;border-left:4px solid #ffc107;padding:12px 16px;border-radius:0 6px 6px 0;margin-top:20px;">
      <p style="margin:0;font-size:12px;color:#856404;">
        💡 <strong>Tip:</strong> Backup files are stored in <code>writable/backups/</code> on your server.
        Download them periodically or configure off-site storage for disaster recovery.
      </p>
    </div>
  </td></tr>

  <!-- Footer -->
  <tr><td style="background:#f8f9ff;padding:16px 32px;text-align:center;border-top:1px solid #eee;">
    <p style="margin:0;font-size:11px;color:#aaa;">
      This is an automated message from <strong>{$appName}</strong>. Do not reply.
    </p>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
HTML;
    }

    private function buildFailureEmail(array $backupResult, string $appName): string
    {
        $error = esc($backupResult['error'] ?? 'An unknown error occurred during the backup process.');
        $date  = date('d M Y, H:i:s');

        return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0">
<tr><td align="center" style="padding:32px 16px;">
<table width="580" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">

  <!-- Header -->
  <tr><td style="background:linear-gradient(135deg,#ea5455,#c82333);padding:28px 32px;text-align:center;">
    <div style="font-size:36px;margin-bottom:8px;">🚨</div>
    <h1 style="color:#fff;margin:0;font-size:22px;font-weight:700;">Backup Failed</h1>
    <p style="color:rgba(255,255,255,.85);margin:6px 0 0;font-size:13px;">{$date}</p>
  </td></tr>

  <!-- Body -->
  <tr><td style="padding:28px 32px;">
    <p style="color:#333;font-size:15px;margin:0 0 16px;">
      ⚠️ The scheduled backup for <strong>{$appName}</strong> failed. Immediate attention is required.
    </p>

    <div style="background:#fff5f5;border:1.5px solid #fdd;border-radius:8px;padding:16px;margin-bottom:20px;">
      <p style="margin:0 0 6px;font-size:12px;color:#999;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Error Details</p>
      <p style="margin:0;font-size:13px;color:#c82333;font-family:monospace;">{$error}</p>
    </div>

    <!-- Checklist -->
    <p style="font-size:13px;color:#555;font-weight:600;margin:0 0 10px;">Troubleshooting checklist:</p>
    <ul style="font-size:13px;color:#555;line-height:1.8;padding-left:20px;margin:0 0 20px;">
      <li>Check that <code>writable/backups/</code> is writable by the web server.</li>
      <li>Verify MySQL credentials in <code>app/Config/Database.php</code>.</li>
      <li>If using mysqldump, confirm it is installed: <code>which mysqldump</code></li>
      <li>Check <code>writable/logs/</code> for the full PHP error trace.</li>
      <li>Run manually to debug: <code>php spark backup:run --force</code></li>
    </ul>

    <div style="background:#fff3cd;border-left:4px solid #ffc107;padding:12px 16px;border-radius:0 6px 6px 0;">
      <p style="margin:0;font-size:12px;color:#856404;">
        ⚡ <strong>Action required:</strong> No backup was created for today.
        Resolve the issue and run <code>php spark backup:run --force</code>
        to create a manual backup immediately.
      </p>
    </div>
  </td></tr>

  <!-- Footer -->
  <tr><td style="background:#f8f9ff;padding:16px 32px;text-align:center;border-top:1px solid #eee;">
    <p style="margin:0;font-size:11px;color:#aaa;">
      This is an automated alert from <strong>{$appName}</strong>. Do not reply.
    </p>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
HTML;
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Build CI4 email::initialize() config array from the notification_settings row.
     * Supports SMTP (smtp), Sendmail (sendmail), and PHP mail() fallback.
     */
    private function buildSmtpConfig(array $emailRow): array
    {
        $provider = strtolower($emailRow['ns_provider'] ?? 'smtp');
        $extra    = json_decode($emailRow['ns_settings'] ?? '{}', true) ?: [];

        $base = [
            'mailType' => 'html',
            'charset'  => 'UTF-8',
            'validate' => true,
        ];

        if (in_array($provider, ['smtp', 'sendgrid', 'mailgun'], true)) {
            return array_merge($base, [
                'protocol'   => 'smtp',
                'SMTPHost'   => $extra['smtp_host'] ?? 'localhost',
                'SMTPUser'   => $emailRow['ns_api_key'] ?? '',
                'SMTPPass'   => $emailRow['ns_api_secret'] ?? '',
                'SMTPPort'   => (int) ($extra['smtp_port'] ?? 587),
                'SMTPCrypto' => $extra['smtp_crypto'] ?? 'tls',
                'SMTPTimeout'=> 10,
            ]);
        }

        if ($provider === 'sendmail') {
            return array_merge($base, [
                'protocol' => 'sendmail',
                'mailPath' => $extra['sendmail_path'] ?? '/usr/sbin/sendmail',
            ]);
        }

        // Default: PHP mail()
        return array_merge($base, ['protocol' => 'mail']);
    }

    /**
     * Resolve all active superadmin/developer email addresses.
     */
    private function resolveAdminEmails(): array
    {
        $rows = Database::connect()
            ->table('users')
            ->select('email')
            ->groupStart()
                ->where('role', 'superadmin')
                ->orWhere('is_developer', 1)
            ->groupEnd()
            ->where('is_active', 1)
            ->where('email !=', '')
            ->get()
            ->getResultArray();

        return array_filter(
            array_column($rows, 'email'),
            fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)
        );
    }

    private function getAppName(): string
    {
        $setting = Database::connect()
            ->table('developer_settings')
            ->where('ds_key', 'client_name')
            ->get()->getRowArray();

        return $setting['ds_value'] ?? 'EduERP';
    }

    private function skipped(string $reason): array
    {
        return [
            'sent'      => false,
            'skipped'   => true,
            'reason'    => $reason,
            'recipient' => null,
            'error'     => null,
        ];
    }
}