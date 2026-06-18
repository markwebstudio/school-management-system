<?php

namespace App\Models;

class studentModel extends TenantModel
{
    protected $table      = 'student_data';
    protected $primaryKey = 'student_id';

    // ── Phase 5: opt-in to campus_id auto-stamp & scope ──────────────────────
    protected bool $hasCampusId = true;

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id',          // multi-tenant scope
        'campus_id',          // FK → campuses (migration 2026-06-07)
        'portal_user_id',     // FK → users (migration 2025-06-05)
        'reg_num', 'family_id', 'roll_num', 'student_pic', 'student_name',
        'gender_id', 'date_birth', 'admisn_date', 'class_id', 'section_id', 'shift_id',
        'b_form', 'whatsapp_num', 'religion_id', 'st_disability', 'city_id',
        'st_address', 'father_name', 'fath_cnic', 'fath_num', 'fath_occup',
        'mother_name', 'moth_cnic', 'moth_num', 'moth_occup', 'guardian_name',
        'guard_cnic', 'guard_num', 'guard_occup', 'fath_pic', 'moth_pic',
        'guard_pic', 'st_documents', 'family_add', 'prev_classid',
        'prev_section_id', 'prev_school', 'heard_about_us', 'docum_attached',
        'test_marks', 'any_reference', 'st_remarks', 'disch_date',
        'disch_reason', 'readmission_date', 'st_status', 'session_id', 'user_id',
    ];

    public function getAllowedFields(): array
    {
        return $this->allowedFields;
    }

    public function getStudentsData(): array
    {
        return $this->findAll();
    }

    public function getActiveStudentsData(): array
    {
        return $this->where('st_status', 1)->findAll();
    }

    public function getStudentData(int $id): ?array
    {
        return $this->where('student_id', $id)->first();
    }

    public function getNextStudentId(): int
    {
        // withoutTenantScope so we get the global MAX — prevents reg number collisions
        $row = $this->withoutTenantScope()->selectMax('student_id')->first();
        return $row ? ((int)($row['student_id'] ?? 0) + 1) : 1;
    }

    public function getCNICBasedStudentData(string $cnic): ?array
    {
        return $this->where('fath_cnic', $cnic)
                    ->orWhere('moth_cnic', $cnic)
                    ->first();
    }

    public function searchActiveStudents(string $query, int $limit = 10): array
    {
        $q = trim($query);
        if (strlen($q) < 2) {
            return [];
        }

        return $this->db->table('student_data sd')
            ->select("sd.student_id, sd.student_name, sd.reg_num, sd.father_name, sd.gender_id,
                      CONCAT(c.class_name, ' (', sec.sec_name, ')') AS class_name")
            ->join('classes_data c', 'c.class_id = sd.class_id', 'left')
            ->join('section_data sec', 'sec.section_id = sd.section_id', 'left')
            ->where('sd.tenant_id', $this->getTenantId())
            ->where('sd.st_status', 1)
            ->groupStart()
                ->like('sd.student_name', $q)
                ->orLike('sd.reg_num', $q)
                ->orLike('sd.father_name', $q)
            ->groupEnd()
            ->orderBy('sd.student_name', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function advancedSearch(array $criteria, int $limit = 12): array
    {
        try {
            $b = $this->db->table('student_data sd')
                ->select("sd.student_id, sd.student_name, sd.reg_num, sd.father_name,
                          sd.fath_cnic, sd.fath_num, sd.moth_num, sd.guard_num,
                          c.class_name, sec.sec_name, sd.admisn_date, sd.student_pic")
                ->join('classes_data c', 'c.class_id = sd.class_id', 'left')
                ->join('section_data sec', 'sec.section_id = sd.section_id', 'left')
                ->where('sd.tenant_id', $this->getTenantId())
                ->where('sd.st_status', 1);

            $q = trim($criteria['query'] ?? '');

            if (! empty($q)) {
                $b->groupStart()
                    ->like('sd.student_name', $q)
                    ->orLike('sd.reg_num', $q)
                    ->orLike('sd.father_name', $q)
                    ->orLike('sd.fath_cnic', $q)
                    ->orLike('sd.moth_cnic', $q)
                    ->orLike('sd.guard_cnic', $q)
                    ->orLike('sd.fath_num', $q)
                    ->orLike('sd.moth_num', $q)
                    ->orLike('sd.guard_num', $q)
                    ->orLike('sd.whatsapp_num', $q)
                    ->orLike('sd.roll_num', $q)
                    ->orLike('sd.b_form', $q)
                    ->orLike('c.class_name', $q);

                // Only search family_id if query is numeric — orLike with 0 crashes CI4
                if (is_numeric($q) && (int) $q > 0) {
                    $b->orWhere('sd.family_id', (int) $q);
                }

                $b->groupEnd();
            }

            if (! empty($criteria['class_id'])) {
                $b->where('sd.class_id', (int) $criteria['class_id']);
            }

            return $b->orderBy('sd.student_name', 'ASC')
                     ->limit($limit)
                     ->get()
                     ->getResultArray();

        } catch (\Throwable $e) {
            log_message('error', 'advancedSearch error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * quickFilterSearch — handles the Quick Filter buttons in the header search overlay.
     * Called by StudentCont::AdvancedSearch() when ?filter= param is set.
     * Types: recent | defaulter | new | class (fallback = latest students)
     */
    public function quickFilterSearch(string $filterType, int $limit = 20): array
    {
        try {
            $tenantId = $this->getTenantId();

            $baseSelect = "SELECT sd.student_id, sd.student_name, sd.reg_num,
                                  sd.father_name, sd.fath_num, sd.student_pic,
                                  sd.admisn_date,
                                  c.class_name, sec.sec_name
                           FROM student_data sd
                           LEFT JOIN classes_data  c   ON c.class_id     = sd.class_id
                           LEFT JOIN section_data  sec ON sec.section_id = sd.section_id
                           WHERE sd.tenant_id = ? AND sd.st_status = 1";

            switch ($filterType) {
                case 'recent':
                    // Admitted in the last 30 days, newest first
                    return $this->db->query(
                        $baseSelect . " AND sd.admisn_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                         ORDER BY sd.admisn_date DESC LIMIT ?",
                        [$tenantId, $limit]
                    )->getResultArray();

                case 'new':
                    // Admitted in the last 7 days, newest first
                    return $this->db->query(
                        $baseSelect . " AND sd.admisn_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                         ORDER BY sd.admisn_date DESC LIMIT ?",
                        [$tenantId, $limit]
                    )->getResultArray();

                case 'defaulter':
                    // Students with at least one unpaid or partial fee challan
                    return $this->db->query(
                        $baseSelect . " AND sd.student_id IN (
                                SELECT DISTINCT student_id FROM fee_challans
                                WHERE tenant_id = ? AND status IN ('Pending','Overdue','Partial')
                                  AND is_deleted = 0
                            )
                         ORDER BY sd.student_name ASC LIMIT ?",
                        [$tenantId, $tenantId, $limit]
                    )->getResultArray();

                default:
                    // Fallback: latest active students by ID
                    return $this->db->query(
                        $baseSelect . " ORDER BY sd.student_id DESC LIMIT ?",
                        [$tenantId, $limit]
                    )->getResultArray();
            }
        } catch (\Throwable $e) {
            log_message('error', 'quickFilterSearch error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * getStudentFullProfile — returns a student row with class, section,
     * city and academic session names resolved via JOINs.
     */
    public function getStudentFullProfile(int $studentId): ?array
    {
        try {
            // Only JOIN tables that actually exist in the schema.
            // religion_data, gender_types, sessions_data do NOT exist —
            // they are resolved via PHP arrays below.
            $student = $this->db->query(
                "SELECT sd.*,
                        c.class_name,
                        sec.sec_name,
                        ct.city_name,
                        acs.acadsess_name AS session_name
                 FROM student_data sd
                 LEFT JOIN classes_data    c   ON c.class_id          = sd.class_id
                 LEFT JOIN section_data    sec ON sec.section_id      = sd.section_id
                 LEFT JOIN city_namedata   ct  ON ct.city_id          = sd.city_id
                 LEFT JOIN academic_session acs ON acs.academicsess_id = sd.session_id
                 WHERE sd.student_id = ?
                 LIMIT 1",
                [$studentId]
            )->getRowArray();

            if (! $student) return null;

            // Resolve gender and religion from PHP arrays (no lookup tables in DB)
            $genders   = [1 => 'Male', 2 => 'Female', 3 => 'Other'];
            $religions = [1 => 'Islam', 2 => 'Christian', 3 => 'Hindu', 4 => 'Ahmadi', 5 => 'Other'];
            $student['gender_name']   = $genders[(int)($student['gender_id']   ?? 0)] ?? '—';
            $student['religion_name'] = $religions[(int)($student['religion_id'] ?? 0)] ?? '—';

            return $student;
        } catch (\Throwable $e) {
            log_message('error', 'getStudentFullProfile error: ' . $e->getMessage());
            throw $e; // re-throw so controller can show meaningful error
        }
    }

    public function getStudentFeeHistory(int $studentId, int $limit = 50): array
    {
        try {
            // student_fee_system: fee structure assignments (no fee_months table exists)
            return $this->db->query(
                "SELECT sfs.fee_system_id, sfs.standard_fee, sfs.discount_amt, sfs.actual_fee,
                        ft.ftype_name, fdt.disc_type_name
                 FROM student_fee_system sfs
                 LEFT JOIN fee_type          ft  ON ft.fee_type_id       = sfs.fee_type_id
                 LEFT JOIN fee_discount_type fdt ON fdt.fee_disc_type_id = sfs.disc_type_id
                 WHERE sfs.student_id = ? AND sfs.tenant_id = ?
                 ORDER BY sfs.fee_system_id DESC
                 LIMIT ?",
                [$studentId, $this->getTenantId(), $limit]
            )->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'getStudentFeeHistory error: ' . $e->getMessage());
            return [];
        }
    }

    public function getStudentLoginHistory(int $studentId): array
    {
        try {
            // Get the student's reg_num (= portal username) and portal_user_id
            $student = $this->db->query(
                "SELECT reg_num, portal_user_id FROM student_data WHERE student_id = ? LIMIT 1",
                [$studentId]
            )->getRowArray();

            if (empty($student)) return [];

            $history = [];

            // Priority 1: login_attempts by reg_num (student portal username)
            $regNum = trim($student['reg_num'] ?? '');
            if ($regNum !== '') {
                $history = $this->db->query(
                    "SELECT identifier, ip_address, success, attempted_at, user_agent
                     FROM login_attempts
                     WHERE identifier = ?
                     ORDER BY attempted_at DESC
                     LIMIT 30",
                    [$regNum]
                )->getResultArray();
            }

            // Priority 2: user_sessions via portal_user_id (successful logins)
            if (empty($history) && ! empty($student['portal_user_id'])) {
                $portalUserId = (int) $student['portal_user_id'];
                $sessions = $this->db->query(
                    "SELECT ip_address, user_agent, created_at AS attempted_at,
                            1 AS success, 'session' AS identifier
                     FROM user_sessions
                     WHERE user_id = ?
                     ORDER BY created_at DESC
                     LIMIT 30",
                    [$portalUserId]
                )->getResultArray();
                if (! empty($sessions)) {
                    $history = $sessions;
                }
            }

            return $history;
        } catch (\Throwable $e) {
            log_message('error', 'getStudentLoginHistory error: ' . $e->getMessage());
            return [];
        }
    }

    public function getAllStudentsByFamilyCnic(string $cnic): array
    {
        return $this->where('fath_cnic', $cnic)
                    ->orWhere('moth_cnic', $cnic)
                    ->orWhere('guard_cnic', $cnic)
                    ->findAll();
    }

    public function getSiblingsByFamilyId(int $familyId, int $excludeStudentId = 0): array
    {
        if ($familyId <= 0) {
            return [];
        }

        // Use raw query builder instead of findAll() — findAll() only returns
        // allowedFields columns which excludes class_id, section_id, etc.
        // The ViewStudent page needs class_id and section_id to look up the
        // class name; returning them here prevents "Undefined array key" errors.
        $b = $this->db->table('student_data sd')
            ->select('sd.*, c.class_name, sec.sec_name')
            ->join('classes_data  c',   'c.class_id     = sd.class_id',   'left')
            ->join('section_data  sec', 'sec.section_id = sd.section_id', 'left')
            ->where('sd.family_id',  $familyId)
            ->where('sd.tenant_id',  $this->getTenantId())
            ->where('sd.st_status',  1);

        if ($excludeStudentId > 0) {
            $b->where('sd.student_id !=', $excludeStudentId);
        }

        return $b->orderBy('sd.student_name', 'ASC')->get()->getResultArray();
    }

    public function getWithdrawnStudents(): array
    {
        return $this->where('st_status', 0)
                    ->where('disch_date IS NOT NULL')
                    ->findAll();
    }

    public function insertStudentData(array $data): bool
    {
        return (bool) $this->insert($data);
    }

    public function updateStudentData(int $id, array $data): bool
    {
        return $this->update($id, $data);
    }
}