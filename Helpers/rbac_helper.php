<?php

/**
 * RBAC View Helpers
 *
 * Use these in any view or controller to conditionally show/hide
 * UI elements based on the current user's role.
 *
 * File path: app/Helpers/rbac_helper.php
 *
 * Load in BaseController::initController() or per-view:
 *   helper('rbac');
 *
 * Or add 'rbac' to BaseController::$helpers array.
 */

use Config\RbacConfig;

if (! function_exists('can_access')) {
    /**
     * Returns TRUE if the current user's role is allowed to access
     * the given route prefix.
     *
     * Examples:
     *   can_access('mws-add-class')         // can this role manage classes?
     *   can_access('mws-super-admin-settings')
     *
     * @param string $routePrefix  The URI prefix from RbacConfig::$permissions
     */
    function can_access(string $routePrefix): bool
    {
        $role = (string) (session()->get('role') ?? '');

        // Developer always has access
        if (session()->get('is_developer') || $role === 'developer') {
            return true;
        }

        $rbac = new RbacConfig();

        // Not in the map → accessible to all authenticated users
        if (! isset($rbac->permissions[$routePrefix])) {
            return true;
        }

        return in_array($role, $rbac->permissions[$routePrefix], true);
    }
}

if (! function_exists('can_write')) {
    /**
     * Returns TRUE if the current user's role can perform write
     * operations (POST/DELETE) on the given route prefix.
     *
     * Falls back to can_access() if no write-specific rule exists.
     *
     * Examples:
     *   can_write('mws-add-fee-structure')
     *   can_write('mws-chart-of-accounts')
     */
    function can_write(string $routePrefix): bool
    {
        $role = (string) (session()->get('role') ?? '');

        if (session()->get('is_developer') || $role === 'developer') {
            return true;
        }

        $rbac = new RbacConfig();

        // Check write-specific rule first
        if (isset($rbac->writePermissions[$routePrefix])) {
            return in_array($role, $rbac->writePermissions[$routePrefix], true);
        }

        // Fall back to general access rule
        return can_access($routePrefix);
    }
}

if (! function_exists('current_role')) {
    /**
     * Returns the current user's role string.
     * Returns 'guest' if not logged in.
     */
    function current_role(): string
    {
        return (string) (session()->get('role') ?? 'guest');
    }
}

if (! function_exists('role_in')) {
    /**
     * Returns TRUE if the current user's role is in the given list.
     *
     * Example:
     *   role_in(['superadmin', 'principal'])
     */
    function role_in(array $roles): bool
    {
        $role = current_role();
        if (session()->get('is_developer')) return true;
        return in_array($role, $roles, true);
    }
}

if (! function_exists('show_if_can')) {
    /**
     * Outputs $html only if the current user can access $routePrefix.
     * Use for menu items, action buttons, etc.
     *
     * Example in a view:
     *   <?= show_if_can('mws-add-class', '<a href="...">Manage Classes</a>') ?>
     */
    function show_if_can(string $routePrefix, string $html): string
    {
        return can_access($routePrefix) ? $html : '';
    }
}

if (! function_exists('disabled_if_cannot_write')) {
    /**
     * Returns ' disabled' HTML attribute string if the user cannot
     * write to the given route.
     *
     * Example:
     *   <button <?= disabled_if_cannot_write('mws-add-fee-structure') ?>>Save</button>
     */
    function disabled_if_cannot_write(string $routePrefix): string
    {
        return can_write($routePrefix) ? '' : ' disabled title="You do not have permission to make changes here."';
    }
}

if (! function_exists('rbac_meta')) {
    /**
     * Outputs a hidden <meta> tag consumed by enterprise-crud.js.
     * Tells the JS layer whether the current user can write, so that
     * Add/Edit/Delete buttons can be hidden without a round-trip.
     *
     * Place once in your layout's <head>, or per-page in the view:
     *   <?= rbac_meta('mws-add-class') ?>
     *
     * In JS:
     *   const canWrite = document.querySelector('meta[name="rbac-can-write"]')
     *                           ?.content === 'true';
     */
    function rbac_meta(string $routePrefix): string
    {
        $access = can_access($routePrefix) ? 'true' : 'false';
        $write  = can_write($routePrefix)  ? 'true' : 'false';
        return '<meta name="rbac-can-access" content="' . $access . '">'
             . '<meta name="rbac-can-write"  content="' . $write  . '">';
    }
}