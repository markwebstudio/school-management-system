<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: SecurityHardening (Phase 6)
 *
 * Three schema changes in one migration, all in the 'security' domain:
 *
 *  1. users.locked_until DATETIME NULL
 *     Enables time-based account lockout without permanently deactivating the
 *     account. Preferred over flipping is_active=0 because:
 *       - Auto-expires (no admin intervention needed after lockout period)
 *       - Distinguishable from admin-deactivated accounts in audit logs
 *       - is_active=0 stays reserved for permanent admin disable
 *
 *  2. rate_limit_log table
 *     Tracks per-token, per-IP API request counts for the sliding-window
 *     rate limiter in ApiAuthFilter. Separate from login_attempts because:
 *       - Different identifier (token_id vs username)
 *       - Different window (seconds not minutes)
 *       - Different cleanup cadence (pruned every request, not daily)
 *
 *  3. system_settings seeds
 *     Inserts the three new settings used by Phase 6 code:
 *       api_rate_limit_requests  — max requests per token per window (default 60)
 *       api_rate_limit_window    — window size in seconds (default 60)
 *       pwd_min_length           — minimum password length (default 8)
 *     Uses ON DUPLICATE KEY so safe to re-run.
 *
 * Run:   php spark migrate
 * Undo:  php spark migrate:rollback
 *
 * File: app/Database/Migrations/2026-06-07-120000_SecurityHardening.php
 */
class SecurityHardening extends Migration
{
    public function up(): void
    {
        // ── 1. users.locked_until ─────────────────────────────────────────────
        $userCols = $this->db->getFieldNames('users') ?? [];

        if (! in_array('locked_until', $userCols)) {
            $this->forge->addColumn('users', [
                'locked_until' => [
                    'type'    => 'DATETIME',
                    'null'    => true,
                    'default' => null,
                    'after'   => 'is_active',
                    'comment' => 'Null = not locked. Set to future datetime on lockout.',
                ],
            ]);
        }

        // ── 2. rate_limit_log ─────────────────────────────────────────────────
        if (! $this->db->tableExists('rate_limit_log')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                // Who made the request — at least one of these will be set.
                'token_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true,
                                 'comment' => 'FK api_tokens.token_id — null for unauthenticated attempts'],
                'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => false, 'default' => '',
                                 'comment' => 'IPv4 or IPv6 of caller'],
                'endpoint'   => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => false, 'default' => '',
                                 'comment' => 'URI path of the API request'],
                'requested_at' => ['type' => 'DATETIME', 'null' => false,
                                   'comment' => 'Timestamp of the request — used for sliding-window calculation'],
            ]);
            $this->forge->addKey('id', true);
            // Composite index for the typical WHERE clause:
            //   WHERE token_id = ? AND requested_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
            $this->forge->addKey(['token_id', 'requested_at']);
            // Secondary index for IP-based limiting (unauthenticated abuse)
            $this->forge->addKey(['ip_address', 'requested_at']);

            $this->forge->createTable('rate_limit_log');
        }

        // ── 3. system_settings seeds ──────────────────────────────────────────
        $seeds = [
            // key                         value  group       label                                 type
            ['api_rate_limit_requests', '60',    'security', 'API Rate Limit (requests per window)', 'number'],
            ['api_rate_limit_window',   '60',    'security', 'API Rate Limit Window (seconds)',       'number'],
            ['pwd_min_length',          '8',     'security', 'Minimum Password Length',              'number'],
        ];

        foreach ($seeds as [$key, $val, $group, $label, $type]) {
            $this->db->query(
                "INSERT INTO system_settings (ss_key, ss_value, ss_group, ss_label, ss_type)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE ss_group = VALUES(ss_group), ss_label = VALUES(ss_label), ss_type = VALUES(ss_type)",
                [$key, $val, $group, $label, $type]
            );
        }
    }

    public function down(): void
    {
        // Drop rate_limit_log
        $this->forge->dropTable('rate_limit_log', true);

        // Remove locked_until from users
        $userCols = $this->db->getFieldNames('users') ?? [];
        if (in_array('locked_until', $userCols)) {
            $this->forge->dropColumn('users', 'locked_until');
        }

        // Remove seeded settings
        foreach (['api_rate_limit_requests', 'api_rate_limit_window', 'pwd_min_length'] as $key) {
            $this->db->query("DELETE FROM system_settings WHERE ss_key = ?", [$key]);
        }
    }
}