<?php

namespace App\Controllers;

use App\Services\AuditLogger;

/**
 * AuditLogCont — Audit Log Viewer
 *
 * Shows a searchable, filterable audit trail of all user actions
 * for the current tenant.
 *
 * Routes (add to Routes.php):
 *   GET  mws-audit-log              → Manage()
 *   GET  mws-audit-log/get          → GetLogs()    AJAX / DataTable
 *   GET  mws-audit-log/detail/(:num)→ GetDetail()  AJAX (modal)
 *   POST mws-audit-log/purge        → Purge()      AJAX (superadmin only)
 *
 * File: app/Controllers/AuditLogCont.php
 */
class AuditLogCont extends BaseController
{
    public function Manage()
    {
        return view('audit/manage_audit_log', [
            'title' => 'Audit Log',
        ]);
    }

    public function GetLogs()
    {
        $tenantId = (int) session()->get('tenant_id');
        $module   = trim($this->request->getGet('module')    ?? '');
        $action   = trim($this->request->getGet('action')    ?? '');
        $dateFrom = trim($this->request->getGet('date_from') ?? '');
        $dateTo   = trim($this->request->getGet('date_to')   ?? '');
        $search   = trim($this->request->getGet('search')    ?? '');
        $limit    = (int) ($this->request->getGet('limit')  ?? 100);
        $offset   = (int) ($this->request->getGet('offset') ?? 0);

        $logs  = AuditLogger::getRecentLogs($tenantId, $module, $action, $dateFrom, $dateTo, $limit, $offset);
        $total = AuditLogger::countLogs($tenantId, $module, $action, $dateFrom, $dateTo);

        // Filter by search term (username, description, record_ref)
        if ($search) {
            $s    = strtolower($search);
            $logs = array_filter($logs, fn($l) =>
                str_contains(strtolower($l['username']    ?? ''), $s) ||
                str_contains(strtolower($l['description'] ?? ''), $s) ||
                str_contains(strtolower($l['record_ref']  ?? ''), $s) ||
                str_contains(strtolower($l['action']      ?? ''), $s)
            );
        }

        $i = $offset + 1;
        $data = array_map(function ($l) use (&$i) {
            return [
                'id'          => $l['log_id'],
                'sn'          => $i++,
                'date_time'   => date('d M Y, H:i:s', strtotime($l['created_at'])),
                'module'      => $l['module'],
                'action'      => $l['action'],
                'user'        => ($l['username'] ?? '—') . ' <span class="badge bg-label-secondary" style="font-size:.65rem;">' . ($l['role'] ?? '') . '</span>',
                'record_ref'  => $l['record_ref']  ?? '—',
                'description' => $l['description'] ?? '—',
                'ip'          => $l['ip_address']  ?? '—',
                'has_diff'    => ($l['old_values'] || $l['new_values']) ? 1 : 0,
            ];
        }, array_values($logs));

        return $this->response->setJSON([
            'status' => true,
            'data'   => $data,
            'total'  => $total,
        ]);
    }

    public function GetDetail(int $logId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId = (int) session()->get('tenant_id');
        $log = \Config\Database::connect()
            ->table('audit_logs')
            ->where('log_id',   $logId)
            ->where('tenant_id',$tenantId)
            ->get()->getRowArray();

        if (! $log) return $this->jsonError('Log entry not found.');

        $log['old_decoded'] = $log['old_values'] ? json_decode($log['old_values'], true) : null;
        $log['new_decoded'] = $log['new_values'] ? json_decode($log['new_values'], true) : null;

        return $this->response->setJSON(['status' => true, 'log' => $log]);
    }

    public function Purge()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        // Only superadmin can purge
        $role = session()->get('role');
        if (! in_array($role, ['superadmin', 'developer'])) {
            return $this->jsonError('Access denied.');
        }

        $tenantId = (int) session()->get('tenant_id');
        $days     = (int) ($this->request->getPost('days') ?? 90);
        if ($days < 30) return $this->jsonError('Minimum retention is 30 days.');

        $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        $deleted = \Config\Database::connect()
            ->table('audit_logs')
            ->where('tenant_id',  $tenantId)
            ->where('created_at <', $cutoff)
            ->delete();

        AuditLogger::log('Settings', 'audit_log_purged', null, null,
            "Purged logs older than {$days} days (before {$cutoff})");

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Audit logs older than {$days} days have been purged.",
        ]);
    }
}