<?php

namespace App\Services;

use Config\Database;

/**
 * AuditLogger — Application-Level Audit Trail
 *
 * Call from any Controller after any significant action.
 * Writes to the `audit_logs` table. Never throws — failures are silent
 * so a logging error never breaks a user-facing action.
 *
 * ── Usage ────────────────────────────────────────────────────────────────────
 *
 *   use App\Services\AuditLogger;
 *
 *   // Simple action
 *   AuditLogger::log('Fee', 'fee_collected', $paymentId, 'CHN-2026-00001');
 *
 *   // With before/after snapshot (edit actions)
 *   AuditLogger::log('Student', 'student_updated', $studentId, $regNum,
 *       'Updated class and section',
 *       $oldData,   // array — auto-JSON encoded
 *       $newData    // array — auto-JSON encoded
 *   );
 *
 *   // Auth events (no record_id)
 *   AuditLogger::log('Auth', 'login');
 *   AuditLogger::log('Auth', 'logout');
 *   AuditLogger::log('Auth', 'login_failed', null, $username);
 *
 * ── Predefined module + action constants ────────────────────────────────────
 *
 *   Module       | Actions
 *   -------------|----------------------------------------------------------
 *   Auth         | login, logout, login_failed, password_changed
 *   Student      | student_added, student_updated, student_withdrawn, student_promoted
 *   Fee          | challan_generated, fee_collected, challan_cancelled, discount_applied
 *   HR           | staff_added, staff_updated, attendance_saved, leave_approved, payroll_generated
 *   Exam         | marks_saved, results_published
 *   Accounts     | voucher_created, voucher_posted, opening_balance_saved
 *   Settings     | school_settings_updated, user_added, user_updated
 *   WhatsApp     | message_sent, bulk_sent
 *
 * File: app/Services/AuditLogger.php
 */
class AuditLogger
{
    /**
     * Write one audit log entry.
     *
     * @param string     $module      Module name  e.g. 'Fee', 'Student', 'Auth'
     * @param string     $action      Action name  e.g. 'fee_collected', 'login'
     * @param int|null   $recordId    PK of the affected record (null for global actions)
     * @param string|null $recordRef  Human-readable ref  e.g. 'CHN-2026-00001', 'Reg-0001'
     * @param string|null $description  Free-text note
     * @param array|null  $oldValues  Snapshot before the change (for edits)
     * @param array|null  $newValues  Snapshot after  the change (for edits)
     */
    public static function log(
        string  $module,
        string  $action,
        ?int    $recordId    = null,
        ?string $recordRef   = null,
        ?string $description = null,
        ?array  $oldValues   = null,
        ?array  $newValues   = null
    ): void {
        try {
            $session = session();
            $request = service('request');

            $db = Database::connect();
            $db->table('audit_logs')->insert([
                'tenant_id'   => (int)  ($session->get('tenant_id') ?? 1),
                'user_id'     => (int)  ($session->get('user_id')   ?? 0) ?: null,
                'username'    => $session->get('username')   ?? null,
                'role'        => $session->get('role')       ?? null,
                'module'      => $module,
                'action'      => $action,
                'record_id'   => $recordId,
                'record_ref'  => $recordRef,
                'description' => $description,
                'old_values'  => $oldValues  ? json_encode($oldValues,  JSON_UNESCAPED_UNICODE) : null,
                'new_values'  => $newValues  ? json_encode($newValues,  JSON_UNESCAPED_UNICODE) : null,
                'ip_address'  => $request->getIPAddress(),
                'user_agent'  => substr($request->getUserAgent()->getAgentString(), 0, 300),
            ]);
        } catch (\Throwable $e) {
            // Never let audit logging break a user action
            log_message('error', '[AuditLogger] Failed: ' . $e->getMessage());
        }
    }

    /**
     * Shorthand for login/logout events.
     */
    public static function auth(string $action, ?string $username = null): void
    {
        static::log('Auth', $action, null, $username ?? session()->get('username'));
    }

    /**
     * Shorthand for fee events.
     */
    public static function fee(string $action, int $recordId, string $ref, ?string $desc = null): void
    {
        static::log('Fee', $action, $recordId, $ref, $desc);
    }

    /**
     * Shorthand for student events.
     */
    public static function student(string $action, int $studentId, string $regNum, ?string $desc = null, ?array $old = null, ?array $new = null): void
    {
        static::log('Student', $action, $studentId, $regNum, $desc, $old, $new);
    }

    /**
     * Shorthand for HR events.
     */
    public static function hr(string $action, int $staffId, string $empNum, ?string $desc = null): void
    {
        static::log('HR', $action, $staffId, $empNum, $desc);
    }

    /**
     * Get recent logs for the current tenant (used by the viewer controller).
     */
    public static function getRecentLogs(
        int    $tenantId,
        string $module    = '',
        string $action    = '',
        string $dateFrom  = '',
        string $dateTo    = '',
        int    $limit     = 100,
        int    $offset    = 0
    ): array {
        $db      = Database::connect();
        $builder = $db->table('audit_logs')
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'DESC');

        if ($module)   $builder->where('module',  $module);
        if ($action)   $builder->where('action',  $action);
        if ($dateFrom) $builder->where('created_at >=', $dateFrom . ' 00:00:00');
        if ($dateTo)   $builder->where('created_at <=', $dateTo   . ' 23:59:59');

        return $builder->limit($limit, $offset)->get()->getResultArray();
    }

    /**
     * Count logs (for pagination).
     */
    public static function countLogs(
        int    $tenantId,
        string $module   = '',
        string $action   = '',
        string $dateFrom = '',
        string $dateTo   = ''
    ): int {
        $db      = Database::connect();
        $builder = $db->table('audit_logs')->where('tenant_id', $tenantId);

        if ($module)   $builder->where('module',  $module);
        if ($action)   $builder->where('action',  $action);
        if ($dateFrom) $builder->where('created_at >=', $dateFrom . ' 00:00:00');
        if ($dateTo)   $builder->where('created_at <=', $dateTo   . ' 23:59:59');

        return $builder->countAllResults();
    }
}