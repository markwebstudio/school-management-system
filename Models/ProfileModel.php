<?php

namespace App\Models;

/**
 * ProfileModel — Phase 3 migrated version
 *
 * CHANGES vs original:
 *
 *  1. extends Model  →  extends TenantModel
 *     Gives access to getTenantId() for the queries that need it.
 *
 *  2. use Config\Database removed.
 *     All 12 Database::connect() calls replaced with $this->db.
 *     $this->db reuses the connection CI4 already opened — no overhead.
 *
 *  3. Tenant scoping applied where it belongs, intentionally skipped where it
 *     would be wrong:
 *
 *     SCOPED (per-tenant data):
 *       getUserProfile()    — users table has tenant_id
 *       getParentChildren() — student_data + parent_student_link are per-tenant
 *       getStudentRecord()  — student_data is per-tenant
 *       getStaffRecord()    — hr_staff is per-tenant
 *
 *     NOT SCOPED (cross-tenant / global data — intentional):
 *       getLoginStats()           — login_attempts has no tenant_id by design
 *       getRecentLogins()         — same
 *       countLoginHistory()       — same
 *       getLoginHistory()         — same
 *       getActiveSessions()       — user_sessions spans all tenants (auth layer)
 *       revokeSession()           — same; user_id is the correct isolation key
 *       getNotifPrefs()           — user_notification_prefs is per-user not per-tenant
 *       saveNotificationPrefs()   — same
 *
 * No method signatures changed — ProfileCont requires no updates.
 *
 * File: app/Models/ProfileModel.php
 */
class ProfileModel extends TenantModel
{
    protected $table      = 'users';
    protected $primaryKey = 'user_id';

    // =========================================================================
    //  USER PROFILE  (tenant-scoped)
    // =========================================================================

    public function getUserProfile(int $userId): ?array
    {
        return $this->db->table('users u')
            ->select('u.*, c.campus_name')
            ->join('campuses c', 'c.campus_id = u.campus_id', 'left')
            ->where('u.user_id',   $userId)
            ->where('u.tenant_id', $this->getTenantId())   // ← tenant scope added
            ->get()
            ->getRowArray();
    }

    // =========================================================================
    //  LOGIN HISTORY  (NOT tenant-scoped — login_attempts has no tenant_id)
    // =========================================================================

    public function getLoginStats(string $identifier): array
    {
        return $this->db->table('login_attempts')
            ->select('COUNT(*) AS total_logins, SUM(success = 0) AS failed_logins, MAX(attempted_at) AS last_attempt')
            ->groupStart()
                ->where('identifier', $identifier)
                ->orWhere('identifier', $identifier)
            ->groupEnd()
            ->get()
            ->getRowArray() ?: ['total_logins' => 0, 'failed_logins' => 0, 'last_attempt' => null];
    }

    public function getRecentLogins(string $identifier, int $limit = 5): array
    {
        return $this->db->query(
            "SELECT ip_address, user_agent, attempted_at
             FROM login_attempts
             WHERE identifier = ? OR identifier = ?
             ORDER BY attempted_at DESC
             LIMIT ?",
            [$identifier, $identifier, $limit]
        )->getResultArray();
    }

    public function countLoginHistory(string $identifier): int
    {
        return (int) $this->db->table('login_attempts')
            ->groupStart()
                ->where('identifier', $identifier)
                ->orWhere('identifier', $identifier)
            ->groupEnd()
            ->countAllResults();
    }

    public function getLoginHistory(string $identifier, int $limit, int $offset): array
    {
        return $this->db->query(
            "SELECT ip_address, user_agent, success, attempted_at
             FROM login_attempts
             WHERE identifier = ? OR identifier = ?
             ORDER BY attempted_at DESC
             LIMIT ? OFFSET ?",
            [$identifier, $identifier, $limit, $offset]
        )->getResultArray();
    }

    // =========================================================================
    //  SESSIONS  (NOT tenant-scoped — user_sessions spans all tenants)
    //
    //  user_id is the correct isolation key here, not tenant_id.
    //  A user belongs to exactly one tenant — filtering by user_id is already
    //  implicitly tenant-safe without adding a redundant WHERE tenant_id = ?.
    // =========================================================================

    public function getActiveSessions(int $userId): array
    {
        return $this->db->table('user_sessions')
            ->select('session_id, ip_address, user_agent, last_activity, created_at')
            ->where('user_id',  $userId)
            ->where('is_valid', 1)
            ->orderBy('last_activity', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function revokeSession(int $userId, string $sessionId): bool
    {
        $session = $this->db->table('user_sessions')
            ->select('session_id')
            ->where('session_id', $sessionId)
            ->where('user_id',    $userId)
            ->get()
            ->getRow();

        if (! $session) {
            return false;
        }

        return (bool) $this->db->table('user_sessions')
            ->where('session_id', $sessionId)
            ->where('user_id',    $userId)
            ->update(['is_valid' => 0]);
    }

    // =========================================================================
    //  NOTIFICATION PREFERENCES  (per-user, not per-tenant)
    //
    //  user_notification_prefs is keyed on user_id only — no tenant_id column.
    //  user_id is sufficient isolation (same reasoning as sessions above).
    // =========================================================================

    public function getNotifPrefs(int $userId): array
    {
        return $this->db->table('user_notification_prefs')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray() ?: [];
    }

    public function saveNotificationPrefs(int $userId, array $data): bool
    {
        $exists = $this->db->table('user_notification_prefs')
            ->select('np_id')
            ->where('user_id', $userId)
            ->get()
            ->getRow();

        if ($exists) {
            return (bool) $this->db->table('user_notification_prefs')
                ->where('user_id', $userId)
                ->update($data);
        }

        return (bool) $this->db->table('user_notification_prefs')
            ->insert($data);
    }

    // =========================================================================
    //  PORTAL LOOKUPS  (tenant-scoped — student/staff are per-tenant)
    // =========================================================================

    public function getParentChildren(int $userId): array
    {
        return $this->db->query(
            "SELECT sd.student_id, sd.student_name, sd.reg_num, sd.student_pic,
                    sd.class_id, c.class_name, psl.relation
             FROM parent_student_link psl
             JOIN student_data sd ON sd.student_id = psl.student_id
             LEFT JOIN classes_data c ON c.class_id = sd.class_id
             WHERE psl.user_id  = ?
               AND sd.st_status = 1
               AND sd.tenant_id = ?",   // ← tenant scope added
            [$userId, $this->getTenantId()]
        )->getResultArray();
    }

    public function getStudentRecord(int $userId): ?array
    {
        return $this->db->query(
            "SELECT sd.*, c.class_name
             FROM student_data sd
             LEFT JOIN classes_data c ON c.class_id = sd.class_id
             WHERE (sd.portal_user_id = ? OR sd.user_id = ?)
               AND sd.tenant_id = ?
             LIMIT 1",
            [$userId, $userId, $this->getTenantId()]   // ← tenant scope added
        )->getRowArray();
    }

    public function getStaffRecord(string $email): ?array
    {
        return $this->db->query(
            "SELECT s.*, d.dept_name, des.desig_name
             FROM hr_staff s
             LEFT JOIN hr_departments  d   ON d.dept_id   = s.dept_id
             LEFT JOIN hr_designations des ON des.desig_id = s.desig_id
             WHERE (s.email = ? OR s.cnic = ?)
               AND s.tenant_id = ?
             LIMIT 1",
            [$email, $email, $this->getTenantId()]   // ← tenant scope added
        )->getRowArray();
    }
}