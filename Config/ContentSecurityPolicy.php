<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * ContentSecurityPolicy — EduERP Production Policy
 *
 * ┌─────────────────────────────────────────────────────────────────────────┐
 * │  DEPLOYMENT STRATEGY — TWO PHASES                                        │
 * │                                                                           │
 * │  Phase 1 (NOW):   $reportOnly = true                                      │
 * │    → CSP header is Content-Security-Policy-Report-Only                    │
 * │    → Violations appear in browser DevTools Console → NO pages break       │
 * │    → Run for 1–2 weeks, check console for any missed sources              │
 * │                                                                           │
 * │  Phase 2 (AFTER review):   $reportOnly = false                            │
 * │    → CSP header becomes Content-Security-Policy                           │
 * │    → Violations are BLOCKED by the browser                               │
 * │    → Full XSS protection active                                           │
 * └─────────────────────────────────────────────────────────────────────────┘
 *
 * WHAT THIS POLICY ALLOWS (mapped to actual app assets):
 *
 *  Scripts (scriptSrc):
 *    - 'self'                       → public/assets/js/* (jQuery, Bootstrap, main.js, etc.)
 *    - cdnjs.cloudflare.com         → Font Awesome JS (if used), cropperjs CDN
 *    - 'nonce-{auto}'               → CI4 auto-nonce for any inline <script> blocks
 *    - 'unsafe-eval' REMOVED        → DataTables & SweetAlert2 don't need it
 *
 *  Styles (styleSrc):
 *    - 'self'                       → public/assets/css/*, vendor CSS
 *    - fonts.googleapis.com         → Google Fonts stylesheet link in main.php
 *    - cdnjs.cloudflare.com         → Font Awesome CSS, cropperjs CSS from CDN
 *    - 'nonce-{auto}'               → inline <style> blocks in view files
 *                                     (manage_staff.php, manage_promotion.php,
 *                                      login.php, superadmin_settings.php, etc.)
 *
 *  Fonts (fontSrc):
 *    - 'self'                       → public/assets/fonts/* (iconify-icons, flag-icons)
 *    - fonts.gstatic.com            → Google Fonts binary files (woff2, etc.)
 *    - cdnjs.cloudflare.com         → Font Awesome font files from CDN
 *    - data:                        → Bootstrap icon fonts embedded as data URIs
 *
 *  Images (imageSrc):
 *    - 'self'                       → public/uploads/*, public/assets/img/*
 *    - data:                        → Base64-encoded images (profile pics, ID cards,
 *                                     DataTables processing spinner, cropper.js preview)
 *    - blob:                        → cropper.js creates blob: URLs for image cropping
 *
 *  Connect (connectSrc):
 *    - 'self'                       → All AJAX calls go to same origin (no external APIs)
 *
 *  Form actions (formAction):
 *    - 'self'                       → All forms POST to same origin
 *
 *  Frame ancestors (frameAncestors):
 *    - 'none'                       → Blocks clickjacking (replaces X-Frame-Options: DENY)
 *
 *  Object/plugin (objectSrc):
 *    - 'none'                       → No Flash, no plugins
 *
 * INLINE SCRIPTS & STYLES — THE NONCE APPROACH:
 *   CI4 sets $autoNonce = true, which means it automatically inserts a random
 *   nonce attribute into any <script> or <style> tag that contains the
 *   placeholder tokens {csp-script-nonce} or {csp-style-nonce}.
 *
 *   In your layout (main.php), add the nonce tags to ALL inline blocks:
 *     <style {csp-style-nonce}>   ... your inline CSS ...   </style>
 *     <script {csp-script-nonce}> ... your inline JS  ... </script>
 *
 *   CI4 replaces the placeholder with: nonce="abc123xyz" at render time,
 *   and adds that same nonce to the CSP header automatically.
 *
 *   Views that use inline <style> blocks (identified from codebase audit):
 *     - manage_staff.php
 *     - manage_promotion.php
 *     - manage_currentstudent.php
 *     - manage_studentwithdrawal.php (uses inline style)
 *     - superadmin_settings.php
 *     - login.php (large inline style block)
 *     - student_id_card.php
 *     - view_student.php
 *     - view_staff.php
 */
class ContentSecurityPolicy extends BaseConfig
{
    // ── Phase control ─────────────────────────────────────────────────────────

    /**
     * TRUE  = Report-Only mode  (observe, nothing breaks)
     * FALSE = Enforce mode      (violations are blocked)
     *
     * START WITH TRUE. Switch to false after 1-2 weeks with no console errors.
     */
    public bool $reportOnly = true;

    /**
     * Browser will POST violation reports here (optional).
     * Set to your own logging endpoint, or leave null.
     * Example: '/mws-csp-report'  (add a route + controller method to receive)
     */
    public ?string $reportURI = null;

    /**
     * Upgrade HTTP sub-resources to HTTPS.
     * Set to true once you have HTTPS configured on your server.
     */
    public bool $upgradeInsecureRequests = false;

    // ── Nonce configuration ───────────────────────────────────────────────────

    /** Placeholder replaced in view output with nonce="xyz" for <style> tags */
    public string $styleNonceTag  = '{csp-style-nonce}';

    /** Placeholder replaced in view output with nonce="xyz" for <script> tags */
    public string $scriptNonceTag = '{csp-script-nonce}';

    /**
     * CI4 auto-generates a unique nonce per request and injects it into
     * the CSP header AND replaces the placeholder tokens in rendered HTML.
     * Keep this true — it's the safest option.
     */
    public bool $autoNonce = true;

    // ── Source directives ─────────────────────────────────────────────────────

    /**
     * default-src — fallback for any directive not explicitly set.
     * 'self' only: unknown resource types cannot load from external origins.
     */
    public $defaultSrc = "'self'";

    /**
     * script-src — controls JS execution.
     *
     * Sources in use:
     *   'self'                  → public/assets/js/* (all local JS files)
     *   cdnjs.cloudflare.com    → cropperjs from CDN (manage_currentstudent.php)
     *
     * NOTE: 'unsafe-inline' is NOT listed here.
     *   Any inline <script> blocks in views MUST use {csp-script-nonce}.
     *   The nonce is added automatically by $autoNonce = true.
     *
     * NOTE: 'unsafe-eval' is NOT needed.
     *   DataTables, SweetAlert2, jQuery, Bootstrap — none require eval().
     */
    public $scriptSrc = [
        "'self'",
        'https://cdnjs.cloudflare.com',
    ];

    /**
     * style-src — controls CSS loading.
     *
     * Sources in use:
     *   'self'                  → public/assets/css/*, vendor CSS
     *   fonts.googleapis.com    → Google Fonts stylesheet (main.php header)
     *   cdnjs.cloudflare.com    → cropperjs CSS, Font Awesome CSS from CDN
     *
     * Inline <style> blocks are allowed via nonce only (not 'unsafe-inline').
     */
    public $styleSrc = [
        "'self'",
        'https://fonts.googleapis.com',
        'https://cdnjs.cloudflare.com',
    ];

    /**
     * font-src — controls font file loading.
     *
     * Sources in use:
     *   'self'                  → public/assets/fonts/* (iconify, flag-icons)
     *   fonts.gstatic.com       → Google Fonts binary files (woff2)
     *   cdnjs.cloudflare.com    → Font Awesome font files
     *   data:                   → Bootstrap inline font data URIs
     */
    public $fontSrc = [
        "'self'",
        'https://fonts.gstatic.com',
        'https://cdnjs.cloudflare.com',
        'data:',
    ];

    /**
     * img-src — controls image loading.
     *
     * Sources in use:
     *   'self'                  → public/uploads/*, public/assets/img/*
     *   data:                   → Base64 images (profile pics, ID card generation,
     *                             DataTables spinner gif, cropper.js canvas output)
     *   blob:                   → cropper.js creates blob: URLs during image crop
     */
    public $imageSrc = [
        "'self'",
        'data:',
        'blob:',
    ];

    /**
     * connect-src — controls XHR/fetch/WebSocket destinations.
     * All AJAX calls in this app go to the same origin.
     */
    public $connectSrc = "'self'";

    /**
     * form-action — restricts where forms can POST.
     * All forms submit to same origin only.
     */
    public $formAction = "'self'";

    /**
     * frame-ancestors — prevents clickjacking.
     * 'none' means this app cannot be embedded in any iframe anywhere.
     * This replaces the old X-Frame-Options: DENY header.
     */
    public $frameAncestors = "'none'";

    /**
     * frame-src — controls what can be loaded in iframes within this app.
     * No iframes are used in EduERP.
     */
    public $frameSrc = "'none'";

    /**
     * object-src — disables Flash and legacy plugins entirely.
     */
    public $objectSrc = "'none'";

    /**
     * media-src — no audio/video content in this app.
     */
    public $mediaSrc = "'none'";

    /**
     * base-uri — restricts <base href> manipulation (base tag injection attack).
     * 'self' means only same-origin base URIs are allowed.
     */
    public $baseURI = "'self'";

    /**
     * child-src — controls Web Workers and nested browsing contexts.
     * No workers used in this app.
     */
    public $childSrc = "'self'";
}