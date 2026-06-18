<?php

namespace App\Models;

/**
 * TimetableModel — Timetable & Periods DB operations with automatic tenant scoping.
 *
 * Replaces all raw Database::connect() calls in TimetableCont.
 * Extends TenantModel — every query is automatically filtered by tenant_id.
 *
 * File: app/Models/TimetableModel.php
 */
class TimetableModel extends TenantModel
{
    protected $table      = 'timetable';
    protected $primaryKey = 'tt_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'session_id', 'class_id', 'section_id',
        'day_of_week', 'period_id', 'subject_id', 'staff_id',
        'room_num', 'created_by',
    ];

    // ── Timetable Slots ───────────────────────────────────────────────────────

    public function getForClassSection(int $classId, int $sectionId): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT tt.*,
                   s.subj_name  AS subject_name, s.subj_type AS sub_code,
                   st.full_name AS teacher_name,
                   tp.period_name, tp.start_time, tp.end_time,
                   tp.period_type, tp.sort_order
            FROM timetable tt
            LEFT JOIN subjects_data     s  ON s.subject_id = tt.subject_id
            LEFT JOIN hr_staff          st ON st.staff_id  = tt.staff_id
            LEFT JOIN timetable_periods tp ON tp.period_id = tt.period_id
            WHERE tt.class_id   = ?
              AND tt.section_id = ?
              AND tt.tenant_id  = ?
            ORDER BY FIELD(tt.day_of_week,
                'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
                     tp.sort_order ASC
        ", [$classId, $sectionId, $tid])->getResultArray();
    }

    public function getForTeacher(int $staffId): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT tt.*,
                   s.subj_name AS subject_name,
                   c.class_name, sec.sec_name,
                   tp.period_name, tp.start_time, tp.end_time, tp.sort_order
            FROM timetable tt
            LEFT JOIN subjects_data     s   ON s.subject_id  = tt.subject_id
            LEFT JOIN classes_data      c   ON c.class_id    = tt.class_id
            LEFT JOIN section_data      sec ON sec.section_id = tt.section_id
            LEFT JOIN timetable_periods tp  ON tp.period_id  = tt.period_id
            WHERE tt.staff_id  = ?
              AND tt.tenant_id = ?
            ORDER BY FIELD(tt.day_of_week,
                'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
                     tp.sort_order ASC
        ", [$staffId, $tid])->getResultArray();
    }

    /**
     * Check if a teacher already has another class in the same period on the same day.
     * Excludes the current class/section so existing slots can be updated.
     */
    public function hasTeacherConflict(
        int    $staffId,
        string $dayOfWeek,
        int    $periodId,
        int    $excludeClassId,
        int    $excludeSectionId
    ): bool {
        return (bool) $this->db->table('timetable')
            ->where('staff_id',   $staffId)
            ->where('day_of_week',$dayOfWeek)
            ->where('period_id',  $periodId)
            ->where('tenant_id',  $this->getTenantId())
            ->groupStart()
                ->where('class_id !=',   $excludeClassId)
                ->orWhere('section_id !=', $excludeSectionId)
            ->groupEnd()
            ->countAllResults();
    }

    /**
     * Upsert a slot — inserts if new, updates if an entry already exists
     * for this class/section/day/period.
     */
    public function upsertSlot(array $data): int|bool
    {
        $tid  = $this->getTenantId();
        $data['tenant_id'] = $tid;

        $existing = $this->db->table('timetable')
            ->where('class_id',   $data['class_id'])
            ->where('section_id', $data['section_id'])
            ->where('day_of_week',$data['day_of_week'])
            ->where('period_id',  $data['period_id'])
            ->where('tenant_id',  $tid)
            ->get()->getRowArray();

        if ($existing) {
            $this->db->table('timetable')
                ->where('tt_id', $existing['tt_id'])
                ->update($data);
            return (int) $existing['tt_id'];
        }

        return $this->db->table('timetable')->insert($data) ? $this->db->insertID() : false;
    }

    public function deleteSlot(int $ttId): bool
    {
        return (bool) $this->db->table('timetable')
            ->where('tt_id',    $ttId)
            ->where('tenant_id',$this->getTenantId())
            ->delete();
    }

    // ── Periods ───────────────────────────────────────────────────────────────

    public function getPeriods(): array
    {
        return $this->db->table('timetable_periods')
            ->where('tenant_id', $this->getTenantId())
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();
    }

    public function savePeriod(array $data, int $periodId = 0): bool
    {
        $data['tenant_id'] = $this->getTenantId();

        if ($periodId) {
            return (bool) $this->db->table('timetable_periods')
                ->where('period_id', $periodId)
                ->where('tenant_id', $this->getTenantId())
                ->update($data);
        }
        return (bool) $this->db->table('timetable_periods')->insert($data);
    }

    public function deletePeriod(int $periodId): array
    {
        $tid = $this->getTenantId();

        // Check if this period is used in any timetable slot
        $inUse = $this->db->table('timetable')
            ->where('period_id', $periodId)
            ->where('tenant_id', $tid)
            ->countAllResults();

        if ($inUse) {
            return ['ok' => false, 'message' => "Cannot delete: period is used in {$inUse} timetable slot(s)."];
        }

        $this->db->table('timetable_periods')
            ->where('period_id', $periodId)
            ->where('tenant_id', $tid)
            ->delete();

        return ['ok' => true, 'message' => 'Period deleted.'];
    }

    // ── Subjects (tenant-scoped for timetable dropdowns) ─────────────────────

    public function getActiveSubjects(): array
    {
        return $this->db->table('subjects_data')
            ->where('subj_status', 1)
            ->where('tenant_id', $this->getTenantId())
            ->orderBy('subj_name', 'ASC')
            ->get()->getResultArray();
    }

    // ── Teachers (tenant-scoped for timetable dropdowns) ─────────────────────

    public function getActiveTeachers(): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT s.staff_id, s.full_name, s.emp_num, d.dept_name
            FROM hr_staff s
            LEFT JOIN hr_departments d ON d.dept_id = s.dept_id
            WHERE s.status    = 'Active'
              AND s.tenant_id = ?
            ORDER BY s.full_name ASC
        ", [$tid])->getResultArray();
    }
}