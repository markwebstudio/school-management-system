<?php
namespace App\Services;
use Config\Database;

/**
 * FeatureFlagService — Per-Tenant Module Enable/Disable
 * File: app/Services/FeatureFlagService.php
 *
 * USAGE:
 *   // In any controller:
 *   if (!FeatureFlagService::isEnabled('transport')) {
 *       return redirect()->to(base_url('mws-dashboard'))->with('error','Module not available.');
 *   }
 *
 *   // In any view:
 *   <?php if (feature('transport')): ?>  ...  <?php endif ?>
 *
 *   // Sidebar (one line before foreach):
 *   $pages = FeatureFlagService::filterPages($pages);
 */
class FeatureFlagService
{
    private static array $cache = [];

    public const ALL_MODULES = [
        ['key'=>'dashboard',     'label'=>'Dashboard',           'icon'=>'ti tabler-dashboard',      'is_core'=>true],
        ['key'=>'students',      'label'=>'Students',            'icon'=>'ti tabler-users',           'is_core'=>true],
        ['key'=>'fees',          'label'=>'Fee Management',      'icon'=>'ti tabler-cash',            'is_core'=>true],
        ['key'=>'academics',     'label'=>'Academics',           'icon'=>'ti tabler-school',          'is_core'=>false],
        ['key'=>'exams',         'label'=>'Exams & Results',     'icon'=>'ti tabler-writing',         'is_core'=>false],
        ['key'=>'hr',            'label'=>'HR / Staff',          'icon'=>'ti tabler-id-badge',        'is_core'=>false],
        ['key'=>'payroll',       'label'=>'Payroll',             'icon'=>'ti tabler-receipt',         'is_core'=>false],
        ['key'=>'accounts',      'label'=>'Accounts',            'icon'=>'ti tabler-chart-pie',       'is_core'=>false],
        ['key'=>'timetable',     'label'=>'Timetable',           'icon'=>'ti tabler-calendar-time',   'is_core'=>false],
        ['key'=>'transport',     'label'=>'Transport',           'icon'=>'ti tabler-bus',             'is_core'=>false],
        ['key'=>'communication', 'label'=>'Communication Hub',   'icon'=>'ti tabler-brand-whatsapp',  'is_core'=>false],
        ['key'=>'reports',       'label'=>'Reports & Analytics', 'icon'=>'ti tabler-report',          'is_core'=>false],
        ['key'=>'settings',      'label'=>'Settings',            'icon'=>'ti tabler-settings',        'is_core'=>true],
        // ── P3 Growth modules ────────────────────────────────────────────────
        ['key'=>'library',       'label'=>'Library',             'icon'=>'ti tabler-books',           'is_core'=>false],
        ['key'=>'inventory',     'label'=>'Inventory',           'icon'=>'ti tabler-package',         'is_core'=>false],
        ['key'=>'admissions',    'label'=>'Online Admissions',   'icon'=>'ti tabler-school-bell',     'is_core'=>false],
        ['key'=>'sms_gateway',   'label'=>'SMS Gateway',         'icon'=>'ti tabler-message-2',       'is_core'=>false],
    ];

    // ── Core check ─────────────────────────────────────────────────────────────
    public static function isEnabled(string $moduleKey, ?int $tenantId = null): bool
    {
        if (session()->get('is_developer') || session()->get('role') === 'developer') return true;
        $tid = $tenantId ?? (int) session()->get('tenant_id');
        if (!$tid) return true;
        $cacheKey = "ff_{$tid}_{$moduleKey}";
        if (array_key_exists($cacheKey, static::$cache)) return static::$cache[$cacheKey];
        $cached = cache($cacheKey);
        if ($cached !== null) return static::$cache[$cacheKey] = (bool)$cached;
        $row = Database::connect()->table('client_modules')->select('is_enabled')
            ->where('tenant_id', $tid)->where('module_key', $moduleKey)->get()->getRowArray();
        $result = ($row === null) ? true : (bool)$row['is_enabled'];
        cache()->save($cacheKey, $result ? 1 : 0, 300);
        return static::$cache[$cacheKey] = $result;
    }

    public static function getAllForTenant(int $tenantId): array
    {
        $rows = Database::connect()->table('client_modules')->where('tenant_id', $tenantId)->get()->getResultArray();
        $result = [];
        foreach ($rows as $row) $result[$row['module_key']] = (bool)$row['is_enabled'];
        return $result;
    }

    public static function enable(string $moduleKey, int $tenantId, int $byUserId): void
    { static::upsert($moduleKey, $tenantId, true,  $byUserId); static::clearCache($tenantId, $moduleKey); }

    public static function disable(string $moduleKey, int $tenantId, int $byUserId): void
    { static::upsert($moduleKey, $tenantId, false, $byUserId); static::clearCache($tenantId, $moduleKey); }

    public static function setAll(array $modules, int $tenantId, int $byUserId): void
    {
        $coreKeys = array_column(array_filter(static::ALL_MODULES, fn($m) => $m['is_core']), 'key');
        foreach ($modules as $key => $enabled) {
            $finalValue = in_array($key, $coreKeys) ? true : (bool)$enabled;
            static::upsert($key, $tenantId, $finalValue, $byUserId);
        }
        foreach ($coreKeys as $key) {
            if (!isset($modules[$key])) static::upsert($key, $tenantId, true, $byUserId);
        }
        static::clearAllCacheForTenant($tenantId);
    }

    public static function seedForTenant(int $tenantId, int $byUserId = 1): void
    {
        $db = Database::connect();
        foreach (static::ALL_MODULES as $m) {
            $exists = $db->table('client_modules')->where('tenant_id', $tenantId)->where('module_key', $m['key'])->countAllResults();
            if (!$exists) $db->table('client_modules')->insert(['tenant_id'=>$tenantId,'module_key'=>$m['key'],'is_enabled'=>1,'enabled_by'=>$byUserId,'enabled_at'=>date('Y-m-d H:i:s')]);
        }
    }

    public static function filterPages(array $pages): array
    {
        return array_values(array_filter($pages, function (array $page): bool {
            $key = $page['module_key'] ?? null;
            if (!$key) return true;
            return static::isEnabled($key);
        }));
    }

    public static function clearCache(int $tenantId, string $moduleKey): void
    { cache()->delete("ff_{$tenantId}_{$moduleKey}"); unset(static::$cache["ff_{$tenantId}_{$moduleKey}"]); }

    public static function clearAllCacheForTenant(int $tenantId): void
    { foreach (static::ALL_MODULES as $m) static::clearCache($tenantId, $m['key']); }

    private static function upsert(string $moduleKey, int $tenantId, bool $enabled, int $byUserId): void
    {
        $db = Database::connect();
        $now = date('Y-m-d H:i:s');
        $existing = $db->table('client_modules')->where('tenant_id', $tenantId)->where('module_key', $moduleKey)->get()->getRowArray();
        $data = ['is_enabled'=>$enabled?1:0,'enabled_by'=>$byUserId,'enabled_at'=>$enabled?$now:null,'disabled_at'=>!$enabled?$now:null];
        if ($existing) $db->table('client_modules')->where('cm_id',$existing['cm_id'])->update($data);
        else $db->table('client_modules')->insert(array_merge($data,['tenant_id'=>$tenantId,'module_key'=>$moduleKey]));
    }
}