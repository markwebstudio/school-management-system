<?php
// app/Helpers/license_helper.php
// Call license_status() from any view or controller

if (! function_exists('license_status')) {
    function license_status(): array
    {
        $cached = session()->get('_license_status');
        if ($cached) return $cached;

        $db = \Config\Database::connect();
        $rows = $db->query(
            "SELECT ds_key, ds_value FROM developer_settings
             WHERE ds_key IN ('license_expiry','license_key','client_name')"
        )->getResultArray();

        $data = [];
        foreach ($rows as $r) $data[$r['ds_key']] = $r['ds_value'];

        $expiry   = $data['license_expiry'] ?? '';
        if (empty($expiry)) {
            return ['expired'=>false,'warning'=>false,'days_left'=>null,'expiry'=>'','client'=>''];
        }

        $expiryTime = strtotime($expiry);
        $daysLeft   = (int)(($expiryTime - time()) / 86400);

        return [
            'expired'    => ($expiryTime < time()),
            'warning'    => ($daysLeft >= 0 && $daysLeft <= 7),
            'days_left'  => $daysLeft,
            'expiry'     => $expiry,
            'expiry_fmt' => date('d M Y', $expiryTime),
            'key'        => $data['license_key'] ?? '',
            'client'     => $data['client_name'] ?? '',
        ];
    }
}