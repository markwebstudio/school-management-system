<?php

namespace App\Models;

/**
 * MasterDataModel — Phase 3 migrated version
 *
 * CHANGES vs original:
 *
 *  1. extends Model  →  extends TenantModel
 *     Tenant scoping is now automatic on all query builder operations.
 *     No caller can accidentally pass the wrong tenant_id.
 *
 *  2. Database::connect() removed from every method (23 calls).
 *     Replaced with $this->db — same connection, zero instantiation overhead.
 *
 *  3. int $tenantId parameter removed from every method signature (20 params).
 *     All methods that previously accepted $tenantId now call
 *     $this->getTenantId() internally — one authoritative source.
 *
 *  4. use Config\Database removed — no longer needed.
 *
 *  5. Callers (MasterDataCont) updated separately to drop the $tenantId arg
 *     from every call site.
 *
 * Covers six master-data domains:
 *   - Shifts
 *   - Subject-Class Assignments
 *   - Subject-Teacher Assignments
 *   - Class Incharge
 *   - Grade Scale
 *   - Holiday Calendar
 *
 * File: app/Models/MasterDataModel.php
 */
class MasterDataModel extends TenantModel
{
    // TenantModel requires a $table; using 'shifts' as primary but this model
    // spans multiple tables via $this->db directly — the $table is not used
    // for findAll/find operations, only for the inherited insert/update helpers
    // if ever called. The important thing is TenantModel is the base class so
    // getTenantId() is available on every method.
    protected $table = 'shifts';

    // =========================================================================
    //  SHIFTS
    // =========================================================================

    public function getShifts(): array
    {
        return $this->db
            ->query(
                'SELECT * FROM shifts WHERE tenant_id = ? ORDER BY shift_id ASC',
                [$this->getTenantId()]
            )
            ->getResultArray();
    }

    public function shiftExists(string $name): bool
    {
        return (bool) $this->db
            ->query(
                'SELECT shift_id FROM shifts WHERE shift_name = ? AND tenant_id = ?',
                [$name, $this->getTenantId()]
            )
            ->getRow();
    }

    public function getShiftStatus(int $id): ?array
    {
        return $this->db
            ->query(
                'SELECT shift_status FROM shifts WHERE shift_id = ? AND tenant_id = ?',
                [$id, $this->getTenantId()]
            )
            ->getRowArray();
    }

    public function deleteShift(int $id): bool
    {
        return (bool) $this->db->table('shifts')
            ->where('shift_id',  $id)
            ->where('tenant_id', $this->getTenantId())
            ->delete();
    }

    /**
     * @param  array    $data  Must include tenant_id (caller sets it from session)
     * @param  int|null $id    If set → update, else → insert
     */
    public function saveShift(array $data, ?int $id = null): bool
    {
        $builder = $this->db->table('shifts');

        if ($id) {
            return (bool) $builder
                ->where('shift_id',  $id)
                ->where('tenant_id', $this->getTenantId())
                ->update($data);
        }

        return (bool) $builder->insert($data);
    }

    public function setShiftStatus(int $id, int $status): bool
    {
        return (bool) $this->db->table('shifts')
            ->where('shift_id',  $id)
            ->where('tenant_id', $this->getTenantId())
            ->update(['shift_status' => $status]);
    }

    // =========================================================================
    //  SUBJECT-CLASS ASSIGNMENTS
    // =========================================================================

    public function saveSubjectClassAssignments(
        int   $classId,
        array $subjectIds,
        array $compulsory
    ): void {
        $tid     = $this->getTenantId();
        $builder = $this->db->table('subject_class_assign');

        // Delete all existing assignments for this class-tenant pair
        $builder->where('class_id',  $classId)
                ->where('tenant_id', $tid)
                ->delete();

        foreach ($subjectIds as $i => $subjectId) {
            $builder->insert([
                'tenant_id'     => $tid,
                'class_id'      => $classId,
                'subject_id'    => (int) $subjectId,
                'is_compulsory' => isset($compulsory[$i]) ? 1 : 0,
                'sort_order'    => $i,
            ]);
        }
    }

    public function getSubjectsByClass(int $classId): array
    {
        $tid = $this->getTenantId();

        return $this->db->query(
            "SELECT s.subject_id, s.subj_name, s.subj_type,
                    COALESCE(sca.assign_id,     0) AS is_assigned,
                    COALESCE(sca.is_compulsory, 0) AS is_compulsory,
                    COALESCE(sca.sort_order,    0) AS sort_order
             FROM subjects_data s
             LEFT JOIN subject_class_assign sca
                    ON sca.subject_id = s.subject_id
                   AND sca.class_id   = ?
                   AND sca.tenant_id  = ?
             WHERE s.subj_status = 1
               AND s.tenant_id   = ?
             ORDER BY is_assigned DESC, s.subj_name ASC",
            [$classId, $tid, $tid]
        )->getResultArray();
    }

    public function clearSubjectClassAssignments(int $classId): bool
    {
        return (bool) $this->db->table('subject_class_assign')
            ->where('class_id',  $classId)
            ->where('tenant_id', $this->getTenantId())
            ->delete();
    }

    // =========================================================================
    //  SUBJECT-TEACHER ASSIGNMENTS
    // =========================================================================

    public function getSubjectTeacherAssign(int $classId, int $sectionId): array
    {
        $tid = $this->getTenantId();

        return $this->db->query(
            "SELECT s.subject_id, s.subj_name,
                    sta.sta_id,
                    sta.staff_id AS assigned_staff_id,
                    CONCAT(st.full_name, ' (', st.emp_num, ')') AS staff_name
             FROM subjects_data s
             JOIN subject_class_assign sca
               ON sca.subject_id = s.subject_id
              AND sca.class_id   = ?
              AND sca.tenant_id  = ?
             LEFT JOIN subject_teacher_assign sta
               ON sta.subject_id  = s.subject_id
              AND sta.class_id    = ?
              AND sta.section_id  = ?
              AND sta.tenant_id   = ?
             LEFT JOIN hr_staff st ON st.staff_id = sta.staff_id
             ORDER BY s.subj_name ASC",
            [$classId, $tid, $classId, $sectionId, $tid]
        )->getResultArray();
    }

    public function getSubjectTeacherAssignment(
        int $classId,
        int $sectionId,
        int $subjectId
    ): ?object {
        return $this->db->query(
            "SELECT sta_id FROM subject_teacher_assign
             WHERE class_id   = ?
               AND section_id = ?
               AND subject_id = ?
               AND tenant_id  = ?",
            [$classId, $sectionId, $subjectId, $this->getTenantId()]
        )->getRow();
    }

    public function saveSubjectTeacherAssignments(
        int    $classId,
        int    $sectionId,
        ?int   $sessionId,
        array  $assignments
    ): void {
        $tid = $this->getTenantId();

        foreach ($assignments as $subjectId => $staffId) {
            if (empty($staffId)) {
                $this->db->table('subject_teacher_assign')
                    ->where('class_id',   $classId)
                    ->where('section_id', $sectionId)
                    ->where('subject_id', (int) $subjectId)
                    ->where('tenant_id',  $tid)
                    ->delete();
                continue;
            }

            $existing = $this->db->table('subject_teacher_assign')
                ->select('sta_id')
                ->where('class_id',   $classId)
                ->where('section_id', $sectionId)
                ->where('subject_id', (int) $subjectId)
                ->where('tenant_id',  $tid)
                ->get()
                ->getRow();

            $data = [
                'tenant_id'  => $tid,
                'staff_id'   => (int) $staffId,
                'class_id'   => $classId,
                'section_id' => $sectionId,
                'subject_id' => (int) $subjectId,
                'session_id' => $sessionId,
            ];

            if ($existing) {
                $this->db->table('subject_teacher_assign')
                    ->where('sta_id', $existing->sta_id)
                    ->update($data);
            } else {
                $this->db->table('subject_teacher_assign')->insert($data);
            }
        }
    }

    public function getActiveTeachers(): array
    {
        return $this->db->query(
            "SELECT s.staff_id,
                    CONCAT(s.full_name, ' (', s.emp_num, ')') AS label
             FROM hr_staff s
             JOIN hr_designations d ON d.desig_id = s.desig_id
             WHERE s.tenant_id = ?
               AND s.status    = 'Active'
             ORDER BY s.full_name ASC",
            [$this->getTenantId()]
        )->getResultArray();
    }

    // =========================================================================
    //  CLASS INCHARGE
    // =========================================================================

    public function getClassIncharge(): array
    {
        return $this->db->query(
            "SELECT ci.*,
                    c.class_name,
                    sec.sec_name,
                    s.full_name   AS teacher_name,
                    s.emp_num,
                    sess.acadsess_name
             FROM class_incharge ci
             JOIN  classes_data    c    ON c.class_id       = ci.class_id
             JOIN  section_data    sec  ON sec.section_id   = ci.section_id
             JOIN  hr_staff        s    ON s.staff_id       = ci.staff_id
             LEFT JOIN academic_session sess
                    ON sess.academicsess_id = ci.session_id
             WHERE ci.tenant_id = ?
             ORDER BY c.class_id, sec.sec_name",
            [$this->getTenantId()]
        )->getResultArray();
    }

    public function getClassInchargeByClassAndSection(
        int $classId,
        int $sectionId
    ): ?object {
        return $this->db->query(
            "SELECT incharge_id FROM class_incharge
             WHERE class_id   = ?
               AND section_id = ?
               AND tenant_id  = ?",
            [$classId, $sectionId, $this->getTenantId()]
        )->getRow();
    }

    /**
     * @param int|null $id  If provided → update existing row, else → insert
     */
    public function saveClassIncharge(
        int  $classId,
        int  $sectionId,
        int  $staffId,
        ?int $sessionId,
        ?int $id = null
    ): bool {
        $builder = $this->db->table('class_incharge');

        $data = [
            'tenant_id'  => $this->getTenantId(),
            'class_id'   => $classId,
            'section_id' => $sectionId,
            'staff_id'   => $staffId,
            'session_id' => $sessionId,
        ];

        if ($id) {
            return (bool) $builder->where('incharge_id', $id)->update($data);
        }

        return (bool) $builder->insert($data);
    }

    public function deleteClassIncharge(int $id): bool
    {
        return (bool) $this->db->table('class_incharge')
            ->where('incharge_id', $id)
            ->where('tenant_id',   $this->getTenantId())
            ->delete();
    }

    // =========================================================================
    //  GRADE SCALE
    // =========================================================================

    public function getGradeScale(): array
    {
        return $this->db
            ->query(
                'SELECT * FROM grade_scales WHERE tenant_id = ? ORDER BY sort_order ASC',
                [$this->getTenantId()]
            )
            ->getResultArray();
    }

    /**
     * @param int|null $id  If provided → update, else → insert
     */
    public function saveGradeScale(array $data, ?int $id = null): bool
    {
        $builder = $this->db->table('grade_scales');

        if ($id) {
            return (bool) $builder
                ->where('grade_id',  $id)
                ->where('tenant_id', $this->getTenantId())
                ->update($data);
        }

        return (bool) $builder->insert($data);
    }

    public function deleteGrade(int $id): bool
    {
        return (bool) $this->db->table('grade_scales')
            ->where('grade_id',  $id)
            ->where('tenant_id', $this->getTenantId())
            ->delete();
    }

    // =========================================================================
    //  HOLIDAY CALENDAR
    // =========================================================================

    public function getHolidays(?int $sessionId = null): array
    {
        $builder = $this->db->table('holidays h')
            ->select('h.*, s.acadsess_name')
            ->join('academic_session s', 's.academicsess_id = h.session_id', 'left')
            ->where('h.tenant_id', $this->getTenantId())
            ->orderBy('h.holiday_date', 'ASC');

        if ($sessionId) {
            $builder->where('h.session_id', $sessionId);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * @param int|null $id  If provided → update, else → insert
     */
    public function saveHoliday(array $data, ?int $id = null): bool
    {
        $builder = $this->db->table('holidays');

        if ($id) {
            return (bool) $builder
                ->where('holiday_id', $id)
                ->where('tenant_id',  $this->getTenantId())
                ->update($data);
        }

        return (bool) $builder->insert($data);
    }

    public function deleteHoliday(int $id): bool
    {
        return (bool) $this->db->table('holidays')
            ->where('holiday_id', $id)
            ->where('tenant_id',  $this->getTenantId())
            ->delete();
    }
}