<?php
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class LicenseFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Skip AJAX requests
        if ($request->isAJAX()) return null;

        $uri        = service('uri');
        $currentUrl = implode('/', $uri->getSegments());
        $session    = session();

        // Skip if not logged in (AuthFilter handles that)
        if (! $session->get('logged_in')) return null;

        // Developer always bypasses license check
        if ($session->get('is_developer')) return null;

        // Get license status (cached in session for 5 min)
        $licCache = $session->get('_license_cache_time');
        if (! $licCache || $licCache < (time() - 300)) {
            $db   = Database::connect();
            $rows = $db->query(
                "SELECT ds_key, ds_value FROM developer_settings
                 WHERE ds_key IN ('license_expiry','license_key','client_name')"
            )->getResultArray();
            $data = [];
            foreach ($rows as $r) $data[$r['ds_key']] = $r['ds_value'];
            $session->set('_license_data',      $data);
            $session->set('_license_cache_time', time());
        } else {
            $data = $session->get('_license_data') ?? [];
        }

        $expiry = $data['license_expiry'] ?? '';

        // No expiry set = no restriction
        if (empty($expiry)) return null;

        $expiryTime = strtotime($expiry);
        $now        = time();
        $daysLeft   = (int)(($expiryTime - $now) / 86400);

        // Store for banner display
        $session->set('_license_status', [
            'expiry'    => $expiry,
            'expiry_fmt'=> date('d M Y', $expiryTime),
            'days_left' => $daysLeft,
            'expired'   => ($expiryTime < $now),
            'warning'   => ($daysLeft >= 0 && $daysLeft <= 7),
            'client'    => $data['client_name'] ?? '',
            'key'       => $data['license_key']  ?? '',
        ]);

        // Handle warning banner dismiss
        if (service('request')->getGet('dismiss_lic') == '1') {
            $session->set('_lic_warn_dismissed_until', time() + 86400);
        }

        // LICENSE EXPIRED:
        // Do NOT block URLs — just set a session flag.
        // AuthCont::DoLogin() will check this and show popup instead of logging in.
        // Already-logged-in users: show expired banner but let them stay
        // (they will be logged out on next session expiry naturally)
        if ($expiryTime < $now) {
            $session->set('_license_expired', true);
            // If they are somehow already in, just let the banner warn them
            // New logins are blocked in AuthCont::DoLogin()
        } else {
            $session->set('_license_expired', false);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}