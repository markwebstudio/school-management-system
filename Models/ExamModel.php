<?php

namespace App\Models;

/**
 * ExamModel — All exam-related DB operations with automatic tenant scoping.
 *
 * Replaces all raw Database::connect() calls in ExamCont.
 * Extends TenantModel so every SELECT/INSERT/UPDATE/DELETE is automatically
 * filtered by the current session tenant_id — no cross-tenant data leaks possible.
 *
 * File: app/Models/ExamModel.php
 */
class ExamModel extends TenantModel
{
    protected $table      = 'exam_schedules';
    protected $primaryKey = 'exam_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'session_id', 'exam_name', 'exam_type',
        'start_date', 'end_date', 'total_marks', 'passing_marks',
        'status', 'remarks', 'created_by',
    ];

    // ── Exam Schedule ─────────────────────────────────────────────────────────

    public function getExams(int $sessionId = 0): array
    {
        if ($sessionId) $this->where('session_id', $sessionId);
        return $this->orderBy('start_date', 'DESC')->findAll();
    }

    public function getActiveExams(): array
    {
        return $this->where('status', 'Active')->orderBy('start_date', 'DESC')->findAll();
    }

    public function hasMarks(int $examId): bool
    {
        return (bool) $this->db->table('student_marks')
            ->where('exam_id',   $examId)
            ->where('tenant_id', $this->getTenantId())
            ->countAllResults();
    }

    // ── Exam Subjects ─────────────────────────────────────────────────────────

    public function getExamWithSubjects(int $examId): ?array
    {
        return $this->where('exam_id', $examId)->first();   // tenant scope auto-applied
    }

    public function getExamSubjects(int $examId): array
    {
        return $this->db->table('exam_subjects es')
            ->select('es.*, s.subj_name AS subject_name, c.class_name')
            ->join('subjects_data s', 's.subject_id = es.subject_id')
            ->join('classes_data  c', 'c.class_id   = es.class_id')
            ->where('es.exam_id',   $examId)
            ->where('es.tenant_id', $this->getTenantId())
            ->orderBy('c.class_id')
            ->orderBy('es.exam_date')
            ->get()->getResultArray();
    }

    /**
     * getDatesheetSubjects — All scheduled papers for one exam,
     * joined with subject name and class name, ordered by class then date.
     * Used by ManageDatesheet (AJAX) and PrintDatesheet (view).
     */
    public function getDatesheetSubjects(int $examId): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT es.exsub_id,
                   es.exam_id,
                   es.class_id,
                   es.subject_id,
                   es.exam_date,
                   es.start_time,
                   es.end_time,
                   es.total_marks,
                   es.passing_marks,
                   es.theory_marks,
                   es.practical_marks,
                   s.subj_name  AS subject_name,
                   c.class_name
            FROM exam_subjects es
            JOIN subjects_data s ON s.subject_id = es.subject_id
            JOIN classes_data  c ON c.class_id   = es.class_id
            WHERE es.exam_id   = ?
              AND es.tenant_id = ?
            ORDER BY c.class_id ASC, es.exam_date ASC, s.subj_name ASC
        ", [$examId, $tid])->getResultArray();
    }

    public function getExamSubject(int $examId, int $classId, int $subjectId): ?array
    {
        return $this->db->table('exam_subjects')
            ->where('exam_id',   $examId)
            ->where('class_id',  $classId)
            ->where('subject_id',$subjectId)
            ->where('tenant_id', $this->getTenantId())
            ->get()->getRowArray() ?: null;
    }

    public function saveExamSubject(array $data, int $exsubId = 0): bool
    {
        $tid = $this->getTenantId();
        $data['tenant_id'] = $tid;

        if ($exsubId) {
            return (bool) $this->db->table('exam_subjects')
                ->where('exsub_id', $exsubId)
                ->where('tenant_id', $tid)
                ->update($data);
        }
        return (bool) $this->db->table('exam_subjects')->insert($data);
    }

    public function deleteExamSubject(int $exsubId): bool
    {
        return (bool) $this->db->table('exam_subjects')
            ->where('exsub_id',  $exsubId)
            ->where('tenant_id', $this->getTenantId())
            ->delete();
    }

    // ── Marks ─────────────────────────────────────────────────────────────────

    /**
     * Students in a class/section with any existing marks LEFT JOINed.
     */
    public function getStudentsWithMarks(int $examId, int $classId, int $sectionId, int $subjectId): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT sd.student_id, sd.student_name, sd.reg_num, sd.roll_num,
                   sm.mark_id, sm.theory_marks, sm.practical_marks,
                   sm.obtained_marks, sm.is_absent, sm.grade, sm.remarks
            FROM student_data sd
            LEFT JOIN student_marks sm
                   ON sm.student_id = sd.student_id
                  AND sm.exam_id    = ?
                  AND sm.subject_id = ?
                  AND sm.tenant_id  = ?
            WHERE sd.class_id   = ?
              AND sd.section_id = ?
              AND sd.st_status  = 1
              AND sd.tenant_id  = ?
            ORDER BY sd.roll_num, sd.student_name
        ", [$examId, $subjectId, $tid, $classId, $sectionId, $tid])->getResultArray();
    }

    public function getExamSubjectsForClass(int $examId, int $classId): array
    {
        return $this->db->query("
            SELECT es.*, s.subj_name AS subject_name, s.subj_type AS sub_code
            FROM exam_subjects es
            JOIN subjects_data s ON s.subject_id = es.subject_id
            WHERE es.exam_id   = ?
              AND es.class_id  = ?
              AND es.tenant_id = ?
            ORDER BY s.subj_name
        ", [$examId, $classId, $this->getTenantId()])->getResultArray();
    }

    public function getExistingMark(int $examId, int $studentId, int $subjectId): ?array
    {
        return $this->db->table('student_marks')
            ->where('exam_id',   $examId)
            ->where('student_id',$studentId)
            ->where('subject_id',$subjectId)
            ->where('tenant_id', $this->getTenantId())
            ->get()->getRowArray() ?: null;
    }

    public function upsertMark(array $data, ?int $markId): bool
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($markId) {
            return (bool) $this->db->table('student_marks')
                ->where('mark_id', $markId)
                ->update($data);
        }
        return (bool) $this->db->table('student_marks')->insert($data);
    }

    // ── Results ───────────────────────────────────────────────────────────────

    public function getResultsForClass(int $examId, int $classId): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT sd.student_id, sd.student_name, sd.reg_num, sd.roll_num,
                   sd.section_id,
                   ROUND(SUM(sm.obtained_marks), 2)                                        AS total_obtained,
                   SUM(sm.total_marks)                                                     AS total_marks,
                   ROUND(SUM(sm.obtained_marks) / NULLIF(SUM(sm.total_marks),0) * 100, 2) AS percentage,
                   MAX(CASE WHEN sm.is_absent = 1 THEN 1 ELSE 0 END)                      AS has_absent,
                   er.status,
                   er.position,
                   er.grade,
                   er.is_published
            FROM student_data sd
            JOIN student_marks sm ON sm.student_id = sd.student_id
                                 AND sm.exam_id    = ?
                                 AND sm.tenant_id  = ?
            LEFT JOIN exam_results er ON er.student_id = sd.student_id
                                     AND er.exam_id    = ?
                                     AND er.tenant_id  = ?
            WHERE sd.class_id  = ?
              AND sd.tenant_id = ?
            GROUP BY sd.student_id, sd.student_name, sd.reg_num,
                     sd.roll_num, sd.section_id,
                     er.status, er.position, er.grade, er.is_published
            ORDER BY total_obtained DESC
        ", [$examId, $tid, $examId, $tid, $classId, $tid])->getResultArray();
    }

    public function upsertResult(array $data): bool
    {
        $tid = $this->getTenantId();
        $data['tenant_id'] = $tid;

        // Ensure only valid exam_results columns are passed
        // DB columns: result_id, tenant_id, campus_id, exam_id, student_id, class_id,
        //             section_id, total_obtained, total_marks, percentage, grade,
        //             position, status, is_published
        $allowed = ['tenant_id','exam_id','student_id','class_id','section_id',
                    'total_obtained','total_marks','percentage','grade',
                    'position','status','is_published'];
        $data = array_intersect_key($data, array_flip($allowed));

        $existing = $this->db->table('exam_results')
            ->where('exam_id',    $data['exam_id'])
            ->where('student_id', $data['student_id'])
            ->where('tenant_id',  $tid)
            ->get()->getRowArray();

        if ($existing) {
            return (bool) $this->db->table('exam_results')
                ->where('result_id', $existing['result_id'])
                ->update($data);
        }
        return (bool) $this->db->table('exam_results')->insert($data);
    }

    public function publishResults(int $examId, int $classId): bool
    {
        return (bool) $this->db->table('exam_results')
            ->where('exam_id',   $examId)
            ->where('class_id',  $classId)
            ->where('tenant_id', $this->getTenantId())
            ->update(['is_published' => 1]);
    }

    // ── Grade Scale ───────────────────────────────────────────────────────────

    public function getGradeScale(): array
    {
        return $this->db->table('grade_scales')
            ->where('tenant_id', $this->getTenantId())
            ->orderBy('min_marks', 'DESC')   // highest marks first so first match wins
            ->get()->getResultArray();
    }

    // ── Report Card ───────────────────────────────────────────────────────────

    public function getReportCardData(int $examId, int $studentId): array
    {
        $tid = $this->getTenantId();
        // GROUP BY subject_id to prevent duplicates when exam_subjects has
        // entries for multiple classes with the same subject
        return $this->db->query("
            SELECT sm.mark_id, sm.subject_id, sm.theory_marks, sm.practical_marks,
                   sm.obtained_marks, sm.total_marks, sm.is_absent, sm.grade, sm.remarks,
                   s.subj_name      AS subject_name,
                   MAX(es.total_marks)    AS max_marks,
                   MAX(es.passing_marks)  AS pass_marks
            FROM student_marks sm
            JOIN subjects_data  s  ON s.subject_id  = sm.subject_id
            LEFT JOIN exam_subjects es ON es.exam_id    = sm.exam_id
                                      AND es.subject_id = sm.subject_id
                                      AND es.tenant_id  = ?
            WHERE sm.exam_id    = ?
              AND sm.student_id = ?
              AND sm.tenant_id  = ?
            GROUP BY sm.mark_id, sm.subject_id, sm.theory_marks, sm.practical_marks,
                     sm.obtained_marks, sm.total_marks, sm.is_absent, sm.grade, sm.remarks,
                     s.subj_name
            ORDER BY s.subj_name
        ", [$tid, $examId, $studentId, $tid])->getResultArray();
    }

    public function getClassReportData(int $examId, int $classId, int $sectionId): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT sd.student_id, sd.student_name, sd.reg_num, sd.roll_num,
                   er.status,       -- correct column name (not result_status)
                   er.position,     -- correct column name (not position_in_class)
                   er.grade,
                   ROUND(SUM(sm.obtained_marks) / NULLIF(SUM(sm.total_marks),0) * 100, 2) AS percentage
            FROM student_data sd
            JOIN student_marks sm ON sm.student_id = sd.student_id
                                 AND sm.exam_id    = ?
                                 AND sm.tenant_id  = ?
            LEFT JOIN exam_results er ON er.student_id = sd.student_id
                                     AND er.exam_id    = ?
                                     AND er.tenant_id  = ?
            WHERE sd.class_id   = ?
              AND sd.section_id = ?
              AND sd.tenant_id  = ?
            GROUP BY sd.student_id
            ORDER BY er.position, sd.roll_num
        ", [$examId, $tid, $examId, $tid, $classId, $sectionId, $tid])->getResultArray();
    }
}