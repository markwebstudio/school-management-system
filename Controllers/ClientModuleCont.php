<?php
namespace App\Controllers;

use App\Services\FeatureFlagService;
use App\Services\AuditLogger;
use Config\Database;

/**
 * ClientModuleCont — Per-Tenant Module Enable/Disable Control
 *
 * File: app/Controllers/ClientModuleCont.php
 *
 * Routes (already added in Routes.php from previous session):
 *   GET  mws-saas-modules/(:num)         → Manage($tenantId)
 *   GET  mws-saas-modules/(:num)/get     → GetModules($tenantId)   AJAX
 *   POST mws-saas-modules/toggle         → Toggle()                AJAX
 *   POST mws-saas-modules/bulk-save      → BulkSave()              AJAX
 *   POST mws-saas-modules/seed/(:num)    → Seed($tenantId)         AJAX (auto-enable all for new tenant)
 *   GET  mws-saas-modules/(:num)/history → GetHistory($tenantId)   AJAX
 */
class ClientModuleCont extends BaseController
{
    public function __construct()
    {
        // Developer or superadmin only
        if (!session()->get('is_developer') && session()->get('role') !== 'superadmin') {
            redirect()->to(base_url('mws-dashboard'))->with('error','Access denied.')->send();
            exit;
        }
    }

    // ── Manage page ───────────────────────────────────────────────────────────
    public function Manage(int $tenantId)
    {
        $tenant = Database::connect()->table('tenants')
            ->where('tenant_id', $tenantId)
            ->get()->getRowArray();

        if (!$tenant) {
            return redirect()->to(base_url('mws-saas-tenants'))->with('error','Tenant not found.');
        }

        // Auto-seed if no rows exist yet for this tenant
        $count = Database::connect()->table('client_modules')
            ->where('tenant_id', $tenantId)->countAllResults();
        if ($count === 0) {
            FeatureFlagService::seedForTenant($tenantId, (int)session()->get('user_id'));
        }

        return view('saas/manage_client_modules', [
            'title'    => 'Module Control — ' . ($tenant['school_name'] ?? $tenant['tenant_name']),
            'tenant'   => $tenant,
            'tenantId' => $tenantId,
        ]);
    }

    // ── Get all modules with current state (AJAX) ─────────────────────────────
    public function GetModules(int $tenantId)
    {
        $flags   = FeatureFlagService::getAllForTenant($tenantId);
        $modules = [];

        foreach (FeatureFlagService::ALL_MODULES as $m) {
            $enabled = $flags[$m['key']] ?? true;   // Default enabled if no row
            $modules[] = [
                'key'         => $m['key'],
                'label'       => $m['label'],
                'icon'        => $m['icon'],
                'is_core'     => $m['is_core'],
                'enabled'     => $enabled,
                'last_changed'=> $this->getLastChanged($m['key'], $tenantId),
            ];
        }

        // Summary counts
        $enabled  = count(array_filter($modules, fn($m) => $m['enabled']));
        $disabled = count($modules) - $enabled;

        return $this->response->setJSON([
            'status'   => true,
            'modules'  => $modules,
            'enabled'  => $enabled,
            'disabled' => $disabled,
            'total'    => count($modules),
        ]);
    }

    // ── Toggle single module (AJAX) ───────────────────────────────────────────
    public function Toggle()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId  = (int) $this->request->getPost('tenant_id');
        $moduleKey = trim($this->request->getPost('module_key') ?? '');
        $enabled   = (bool) $this->request->getPost('enabled');
        $userId    = (int) session()->get('user_id');

        if (!$tenantId || !$moduleKey) return $this->jsonError('Missing parameters.');

        // Core module protection
        foreach (FeatureFlagService::ALL_MODULES as $m) {
            if ($m['key'] === $moduleKey && $m['is_core'] && !$enabled) {
                return $this->jsonError("'{$m['label']}' is a core module and cannot be disabled.");
            }
        }

        $enabled
            ? FeatureFlagService::enable($moduleKey,  $tenantId, $userId)
            : FeatureFlagService::disable($moduleKey, $tenantId, $userId);

        AuditLogger::log('Settings', $enabled ? 'module_enabled' : 'module_disabled', $tenantId, $moduleKey,
            "Tenant #{$tenantId} → module '{$moduleKey}' " . ($enabled ? 'enabled' : 'disabled'));

        return $this->response->setJSON([
            'status'  => true,
            'message' => "'{$moduleKey}' " . ($enabled ? 'enabled' : 'disabled') . ' for this tenant.',
        ]);
    }

    // ── Bulk save all modules at once (AJAX) ──────────────────────────────────
    public function BulkSave()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tenantId = (int) $this->request->getPost('tenant_id');
        $modules  = $this->request->getPost('modules') ?? [];  // ['fees'=>1,'transport'=>0,...]
        $userId   = (int) session()->get('user_id');

        if (!$tenantId || empty($modules)) return $this->jsonError('Missing parameters.');

        // Build final map (core modules always forced enabled)
        $toSave = [];
        foreach (FeatureFlagService::ALL_MODULES as $m) {
            $requested     = isset($modules[$m['key']]) ? (bool)$modules[$m['key']] : true;
            $toSave[$m['key']] = $m['is_core'] ? true : $requested;
        }

        FeatureFlagService::setAll($toSave, $tenantId, $userId);

        AuditLogger::log('Settings', 'modules_bulk_saved', $tenantId, null,
            'Bulk module update for tenant #' . $tenantId .
            ' | Disabled: ' . implode(', ', array_keys(array_filter($toSave, fn($v) => !$v)))
        );

        $disabled = array_filter($toSave, fn($v) => !$v);

        return $this->response->setJSON([
            'status'   => true,
            'message'  => 'Module settings saved.',
            'enabled'  => count(array_filter($toSave, fn($v) => $v)),
            'disabled' => count($disabled),
        ]);
    }

    // ── Auto-seed all modules as enabled for a tenant ─────────────────────────
    public function Seed(int $tenantId)
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        FeatureFlagService::seedForTenant($tenantId, (int)session()->get('user_id'));
        return $this->response->setJSON(['status' => true, 'message' => 'All modules enabled for this tenant.']);
    }

    // ── Get change history for a tenant ──────────────────────────────────────
    public function GetHistory(int $tenantId)
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $logs = Database::connect()->table('audit_logs')
            ->whereIn('action', ['module_enabled','module_disabled','modules_bulk_saved'])
            ->where('record_id', $tenantId)
            ->orderBy('created_at','DESC')
            ->limit(30)
            ->get()->getResultArray();

        return $this->response->setJSON(['status' => true, 'logs' => $logs]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────
    private function getLastChanged(string $moduleKey, int $tenantId): ?string
    {
        $row = Database::connect()->table('client_modules')
            ->where('tenant_id',  $tenantId)
            ->where('module_key', $moduleKey)
            ->get()->getRowArray();
        if (!$row) return null;
        return $row['is_enabled'] ? $row['enabled_at'] : $row['disabled_at'];
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}