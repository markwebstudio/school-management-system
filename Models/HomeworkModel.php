<?php

namespace App\Models;

/**
 * HomeworkModel
 *
 * Handles all DB operations for the `homework` table.
 * Extends TenantModel so every query is automatically scoped to tenant_id.
 *
 * File: app/Models/HomeworkModel.php
 */
class HomeworkModel extends TenantModel
{
    protected $table      = 'homework';
    protected $primaryKey = 'homework_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'class_id', 'section_id', 'subject_id',
        'staff_id', 'assigned_date', 'due_date',
        'title', 'description', 'attachment',
        'is_active', 'created_by',
    ];

    // =========================================================================
    //  READ
    // =========================================================================

    /**
     * getForClass() — All homework for a class/section, newest first.
     * Used by admin homework list and student portal.
     */
    public function getForClass(int $classId, int $sectionId = 0, int $limit = 50): array
    {
        $q = $this->db->table('homework h')
            ->select('h.*, s.subj_name AS subject_name,
                      CONCAT(hs.full_name) AS teacher_name,
                      c.class_name, sec.sec_name')
            ->join('subjects_data s',  's.subject_id = h.subject_id', 'left')
            ->join('hr_staff hs',       'hs.staff_id  = h.staff_id',  'left')
            ->join('classes_data c',    'c.class_id   = h.class_id',  'left')
            ->join('section_data sec',  'sec.section_id = h.section_id', 'left')
            ->where('h.tenant_id', $this->getTenantId())
            ->where('h.class_id',  $classId)
            ->where('h.is_active', 1)
            ->orderBy('h.due_date', 'DESC')
            ->limit($limit);

        if ($sectionId) {
            $q->groupStart()
              ->where('h.section_id', $sectionId)
              ->orWhere('h.section_id IS NULL')
              ->groupEnd();
        }

        return $q->get()->getResultArray();
    }

    /**
     * getForStudent() — Homework for a student with their submission status joined.
     * Used by student portal and parent portal.
     */
    public function getForStudent(int $studentId, int $classId, int $sectionId, int $limit = 30): array
    {
        return $this->db->query("
            SELECT h.*,
                   s.subj_name  AS subject_name,
                   hs.full_name AS teacher_name,
                   COALESCE(sub.status, 'pending') AS submission_status,
                   sub.submitted_at,
                   sub.submission_id
            FROM homework h
            LEFT JOIN subjects_data s  ON s.subject_id  = h.subject_id
            LEFT JOIN hr_staff hs      ON hs.staff_id   = h.staff_id
            LEFT JOIN homework_submissions sub
                   ON sub.homework_id = h.homework_id
                  AND sub.student_id  = ?
                  AND sub.tenant_id   = h.tenant_id
            WHERE h.tenant_id  = ?
              AND h.class_id   = ?
              AND h.is_active  = 1
              AND (h.section_id = ? OR h.section_id IS NULL)
            ORDER BY h.due_date DESC
            LIMIT ?
        ", [$studentId, $this->getTenantId(), $classId, $sectionId, $limit])->getResultArray();
    }

    /**
     * getByTeacher() — All homework assigned by a specific staff member.
     * Used by teacher (staff portal) manage view.
     */
    public function getByTeacher(int $staffId, int $limit = 60): array
    {
        return $this->db->table('homework h')
            ->select('h.*, s.subj_name AS subject_name, c.class_name, sec.sec_name,
                      (SELECT COUNT(*) FROM homework_submissions hs2
                       WHERE hs2.homework_id=h.homework_id AND hs2.status="done")   AS done_count,
                      (SELECT COUNT(*) FROM homework_submissions hs2
                       WHERE hs2.homework_id=h.homework_id AND hs2.status="late")   AS late_count,
                      (SELECT COUNT(*) FROM homework_submissions hs2
                       WHERE hs2.homework_id=h.homework_id)                         AS total_count')
            ->join('subjects_data s', 's.subject_id = h.subject_id', 'left')
            ->join('classes_data c',  'c.class_id   = h.class_id',  'left')
            ->join('section_data sec','sec.section_id = h.section_id','left')
            ->where('h.tenant_id', $this->getTenantId())
            ->where('h.staff_id',  $staffId)
            ->where('h.is_active', 1)
            ->orderBy('h.assigned_date', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    /**
     * getWithSubmissions() — Single homework with all student submissions.
     * Used by teacher to see who submitted.
     */
    public function getWithSubmissions(int $homeworkId): ?array
    {
        $hw = $this->db->table('homework h')
            ->select('h.*, s.subj_name AS subject_name, c.class_name, sec.sec_name')
            ->join('subjects_data s','s.subject_id=h.subject_id','left')
            ->join('classes_data c','c.class_id=h.class_id','left')
            ->join('section_data sec','sec.section_id=h.section_id','left')
            ->where('h.homework_id', $homeworkId)
            ->where('h.tenant_id',   $this->getTenantId())
            ->get()->getRowArray();

        if (! $hw) return null;

        $hw['submissions'] = $this->db->query("
            SELECT sub.*, sd.student_name, sd.reg_num
            FROM homework_submissions sub
            JOIN student_data sd ON sd.student_id = sub.student_id
            WHERE sub.homework_id = ? AND sub.tenant_id = ?
            ORDER BY sd.student_name ASC
        ", [$homeworkId, $this->getTenantId()])->getResultArray();

        return $hw;
    }

    /**
     * getAdminList() — All homework for admin management page.
     */
    public function getAdminList(int $classId = 0, int $sectionId = 0, string $from = '', string $to = ''): array
    {
        $q = $this->db->table('homework h')
            ->select('h.*,
                      s.subj_name  AS subject_name,
                      c.class_name, sec.sec_name,
                      hs.full_name AS teacher_name,
                      (SELECT COUNT(*) FROM homework_submissions sub
                       WHERE sub.homework_id=h.homework_id AND sub.status="done") AS done_count,
                      (SELECT COUNT(*) FROM homework_submissions sub
                       WHERE sub.homework_id=h.homework_id) AS total_count')
            ->join('subjects_data s','s.subject_id = h.subject_id','left')
            ->join('classes_data c', 'c.class_id   = h.class_id',  'left')
            ->join('section_data sec','sec.section_id = h.section_id','left')
            ->join('hr_staff hs',    'hs.staff_id  = h.staff_id',  'left')
            ->where('h.tenant_id', $this->getTenantId())
            ->where('h.is_active', 1)
            ->orderBy('h.due_date', 'DESC');

        if ($classId)   $q->where('h.class_id', $classId);
        if ($sectionId) $q->where('h.section_id', $sectionId);
        if ($from)      $q->where('h.due_date >=', $from);
        if ($to)        $q->where('h.due_date <=', $to);

        return $q->get()->getResultArray();
    }

    // =========================================================================
    //  WRITE
    // =========================================================================

    /**
     * createWithSubmissions()
     *
     * Inserts one homework row and auto-creates a homework_submissions row
     * (status=pending) for every active student in the class/section.
     * Wrapped in a transaction.
     *
     * @return int  The new homework_id
     */
    public function createWithSubmissions(array $data): int
    {
        $tenantId  = $this->getTenantId();
        $data['tenant_id'] = $tenantId;

        $this->db->transStart();

        $this->insert($data);
        $homeworkId = $this->db->insertID();

        // Find all students in the class/section
        $q = $this->db->table('student_data')
            ->select('student_id')
            ->where('tenant_id', $tenantId)
            ->where('class_id',  $data['class_id'])
            ->where('st_status', 1);

        if (! empty($data['section_id'])) {
            $q->where('section_id', $data['section_id']);
        }

        $students = $q->get()->getResultArray();
        $now      = date('Y-m-d H:i:s');

        foreach ($students as $st) {
            $this->db->table('homework_submissions')->insert([
                'homework_id'  => $homeworkId,
                'student_id'   => $st['student_id'],
                'tenant_id'    => $tenantId,
                'status'       => 'pending',
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }

        $this->db->transComplete();

        return $homeworkId;
    }

    /**
     * softDelete() — Sets is_active=0 rather than deleting.
     */
    public function softDelete(int $homeworkId): bool
    {
        return $this->db->table('homework')
            ->where('homework_id', $homeworkId)
            ->where('tenant_id',   $this->getTenantId())
            ->update(['is_active' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
    }
}