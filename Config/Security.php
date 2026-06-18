<?php
namespace Config;

use CodeIgniter\Config\BaseConfig;

class Security extends BaseConfig
{
    /**
     * CSRF Protection Method — 'cookie' or 'session'
     */
    public string $csrfProtection = 'cookie';

    /**
     * Randomize the CSRF Token for extra security.
     */
    public bool $tokenRandomize = false;

    /**
     * CSRF Token Name — used as the POST field name.
     * JS must append this name when posting via FormData body.
     */
    public string $tokenName = 'csrf_test_name';

    /**
     * CSRF Header Name — used by JS fetch/XHR that send token as a header.
     * Student inquiry form uses: 'X-CSRF-TOKEN': getCsrfToken()
     * This must match exactly.
     */
    public string $headerName = 'X-CSRF-TOKEN';

    /**
     * CSRF Cookie Name — JS reads document.cookie to get this.
     * getCsrfToken() in mws-add-student-inquiry.js reads 'csrf_cookie_name'.
     */
    public string $cookieName = 'csrf_cookie_name';

    /**
     * CSRF Expiration — 2 hours (in seconds).
     */
    public int $expires = 7200;

    /**
     * CSRF Regenerate — false means token stays valid for the session.
     * Keep false: regenerate=true causes "action not allowed" on rapid
     * AJAX calls because the old token is already invalidated.
     */
    public bool $regenerate = false;

    /**
     * Redirect on failure (production only).
     * In production a failed CSRF check redirects instead of showing error.
     */
    public bool $redirect = (ENVIRONMENT === 'production');

    /**
     * Excluded URIs — these routes skip CSRF check entirely.
     * Only exclude AJAX-only endpoints that verify isAJAX() themselves.
     * DO NOT exclude form-submission routes.
     */
    public array $excludeURIs = [];
}