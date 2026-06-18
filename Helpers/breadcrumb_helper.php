<?php

/**
 * breadcrumb_helper.php
 *
 * Builds the breadcrumb trail using icons stored directly in the database.
 *
 * DB icon columns store raw HTML, e.g.:
 *   <i class="menu-icon icon-base ti tabler-smart-home"></i>
 *
 * The helper strips the HTML and extracts only the class string so the
 * breadcrumb renderer in header.php can output a clean <i class="..."></i>
 * without any duplicated keyword-to-icon mapping.
 *
 * Column mapping:
 *   pages_mainpage      →  img_path
 *   pages_subpage       →  sp_imgpath
 *   pages_innersubpage  →  spi_image
 */

use App\Models\MainPagesModel;
use App\Models\SubPagesModel;
use App\Models\InnerSubPagesModel;

if (! function_exists('extract_icon_class')) {

    /**
     * Extract the CSS class string from a stored HTML icon tag.
     *
     * Input:  '<i class="menu-icon icon-base ti tabler-smart-home"></i>'
     * Output: 'menu-icon icon-base ti tabler-smart-home'
     *
     * Falls back to a neutral icon if the column is empty or malformed.
     *
     * @param  string|null $html  Raw HTML stored in the DB icon column.
     * @return string             CSS class string ready for class="...".
     */
    function extract_icon_class(?string $html): string
    {
        if (empty($html)) {
            return 'icon-base ti tabler-point';
        }

        // Match the class attribute inside any tag — works for <i>, <span>, etc.
        if (preg_match('/class=["\']([^"\']+)["\']/', $html, $matches)) {
            return trim($matches[1]);
        }

        // If the value is already a plain class string (no HTML), return it directly.
        if (strpos($html, '<') === false) {
            return trim($html);
        }

        return 'icon-base ti tabler-point';
    }
}

if (! function_exists('resolve_crumb_icon')) {

    /**
     * resolve_crumb_icon() is kept for the badge icon in header.php.
     * It now delegates to extract_icon_class() when given a raw DB value,
     * or falls back gracefully for the hardcoded Dashboard crumb.
     *
     * @param  string $rawOrLabel  Either a raw DB HTML string or a plain label.
     * @return string              CSS class string.
     */
    function resolve_crumb_icon(string $rawOrLabel): string
    {
        // If it looks like HTML, extract the class directly.
        if (strpos($rawOrLabel, '<') !== false) {
            return extract_icon_class($rawOrLabel);
        }

        // Plain label — return a generic icon (used only for hardcoded crumbs).
        return 'icon-base ti tabler-layout-grid';
    }
}

if (! function_exists('get_breadcrumb_trail')) {

    /**
     * Build and return the full breadcrumb trail for the current page.
     *
     * Each item in the returned array:
     *   [
     *     'label'  => string   — display name
     *     'url'    => string   — CI4 route segment (passed to base_url())
     *     'active' => bool     — true only for the last (current) crumb
     *     'icon'   => string   — CSS class string, ready for class="..."
     *   ]
     *
     * @return array
     */
    function get_breadcrumb_trail(): array
    {
        $uri        = service('uri');
        $segments   = $uri->getSegments();
        $currentSeg = end($segments) ?: '';

        // ── Dashboard: handle explicitly — never needs a DB lookup ───────────
        if ($currentSeg === 'mws-dashboard' || $currentSeg === '') {
            return [[
                'label'  => 'Dashboard',
                'url'    => 'mws-dashboard',
                'active' => true,
                'icon'   => 'icon-base ti tabler-layout-dashboard',
            ]];
        }

        // ── All other pages start with a Dashboard home crumb ────────────────
        $trail = [[
            'label'  => 'Dashboard',
            'url'    => 'mws-dashboard',
            'active' => false,
            'icon'   => 'icon-base ti tabler-home',
        ]];

        // ── Instantiate models ───────────────────────────────────────────────
        $mainModel  = new MainPagesModel();
        $subModel   = new SubPagesModel();
        $innerModel = new InnerSubPagesModel();
        $mainPages  = $mainModel->getPages();

        // ── Walk the 3-level menu tree ───────────────────────────────────────
        foreach ($mainPages as $page) {

            $pageUrl  = esc($page['page_url']);
            $pageName = esc($page['page_name']);
            // Extract icon class from the DB HTML column (img_path)
            $pageIcon = extract_icon_class($page['img_path'] ?? '');

            // ── Level 1 match ─────────────────────────────────────────────
            if ($pageUrl === $currentSeg) {
                $trail[] = [
                    'label'  => $pageName,
                    'url'    => $pageUrl,
                    'active' => true,
                    'icon'   => $pageIcon,
                ];
                return $trail;
            }

            // ── Level 2: sub-pages ────────────────────────────────────────
            $subPages = $subModel->getSubPages(esc($page['page_id']));

            foreach ($subPages as $sub) {
                $subUrl  = esc($sub['sp_url']);
                $subName = esc($sub['sp_name']);
                // Extract icon class from sp_imgpath
                $subIcon = extract_icon_class($sub['sp_imgpath'] ?? '');

                if ($subUrl === $currentSeg) {
                    $trail[] = [
                        'label'  => $pageName,
                        'url'    => $pageUrl,
                        'active' => false,
                        'icon'   => $pageIcon,
                    ];
                    $trail[] = [
                        'label'  => $subName,
                        'url'    => $subUrl,
                        'active' => true,
                        'icon'   => $subIcon,
                    ];
                    return $trail;
                }

                // ── Level 3: inner sub-pages ──────────────────────────────
                $innerPages = $innerModel->getInnerSubPages(esc($sub['subpage_id']));

                foreach ($innerPages as $inner) {
                    $innerUrl  = esc($inner['spi_url']);
                    $innerName = esc($inner['spi_name']);
                    // Extract icon class from spi_image
                    $innerIcon = extract_icon_class($inner['spi_image'] ?? '');

                    if ($innerUrl === $currentSeg) {
                        $trail[] = [
                            'label'  => $pageName,
                            'url'    => $pageUrl,
                            'active' => false,
                            'icon'   => $pageIcon,
                        ];
                        $trail[] = [
                            'label'  => $subName,
                            'url'    => $subUrl,
                            'active' => false,
                            'icon'   => $subIcon,
                        ];
                        $trail[] = [
                            'label'  => $innerName,
                            'url'    => $innerUrl,
                            'active' => true,
                            'icon'   => $innerIcon,
                        ];
                        return $trail;
                    }
                }
            }
        }

        // ── Fallback: segment not matched in DB ──────────────────────────────
        // Convert slug to a readable label: 'mws-fee-structure' → 'Fee Structure'
        $fallbackLabel = ucwords(trim(str_replace(['-', '_', 'mws'], [' ', ' ', ''], $currentSeg)));
        $trail[] = [
            'label'  => $fallbackLabel,
            'url'    => $currentSeg,
            'active' => true,
            'icon'   => 'icon-base ti tabler-point',
        ];
        return $trail;
    }
}