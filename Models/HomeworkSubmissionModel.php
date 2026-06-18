<?php

namespace App\Models;

/**
 * HomeworkSubmissionModel
 *
 * Handles homework_submissions table: marking done/late, bulk auto-mark.
 *
 * File: app/Models/HomeworkSubmissionModel.php
 */
class HomeworkSubmissionModel extends TenantModel
{
    protected $table      = 'homework_submissions';
    protected $primaryKey = 'submission_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'homework_id', 'student_id', 'tenant_id',
        'status', 'submitted_at', 'remarks',
    ];

    // =========================================================================
    //  MARK DONE / LATE
    // =========================================================================

    /**
     * markDone() — Student marks a homework as done.
     *
     * Business rule: if due_date < today → status = 'late', else 'done'.
     */
    public function markDone(int $homeworkId, int $studentId): bool
    {
        $tenantId = $this->getTenantId();
        $now      = date('Y-m-d H:i:s');

        // Determine if late
        $hw = $this->db->query(
            "SELECT due_date FROM homework WHERE homework_id=? AND tenant_id=? LIMIT 1",
            [$homeworkId, $tenantId]
        )->getRowArray();

        if (! $hw) return false;

        $status = (date('Y-m-d') > $hw['due_date']) ? 'late' : 'done';

        return $this->db->table('homework_submissions')
            ->where('homework_id', $homeworkId)
            ->where('student_id',  $studentId)
            ->where('tenant_id',   $tenantId)
            ->where('status',      'pending')   // can only mark pending items
            ->update([
                'status'       => $status,
                'submitted_at' => $now,
                'updated_at'   => $now,
            ]);
    }

    /**
     * undoSubmission() — Reset back to pending (student accidentally clicked).
     */
    public function undoSubmission(int $submissionId, int $studentId): bool
    {
        return $this->db->table('homework_submissions')
            ->where('submission_id', $submissionId)
            ->where('student_id',    $studentId)
            ->where('tenant_id',     $this->getTenantId())
            ->update([
                'status'       => 'pending',
                'submitted_at' => null,
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
    }

    /**
     * autoMarkLate() — Cron-callable: sets all past-due pending rows to 'late'.
     * Run from a spark command or cron job daily.
     */
    public function autoMarkLate(): int
    {
        $this->db->query("
            UPDATE homework_submissions sub
            JOIN homework h ON h.homework_id = sub.homework_id
            SET sub.status = 'late', sub.updated_at = NOW()
            WHERE sub.status  = 'pending'
              AND h.due_date  < CURDATE()
        ");

        return $this->db->affectedRows();
    }

    // =========================================================================
    //  READ
    // =========================================================================

    /**
     * getByStudent() — All submissions for one student (with homework detail joined).
     */
    public function getByStudent(int $studentId, int $limit = 30): array
    {
        return $this->db->query("
            SELECT sub.*,
                   h.title, h.description, h.due_date, h.assigned_date,
                   h.attachment,
                   s.subj_name AS subject_name,
                   c.class_name
            FROM homework_submissions sub
            JOIN homework h ON h.homework_id = sub.homework_id
            LEFT JOIN subjects_data s ON s.subject_id = h.subject_id
            LEFT JOIN classes_data  c ON c.class_id   = h.class_id
            WHERE sub.student_id = ?
              AND sub.tenant_id  = ?
            ORDER BY h.due_date DESC
            LIMIT ?
        ", [$studentId, $this->getTenantId(), $limit])->getResultArray();
    }

    /**
     * getSummaryByHomework() — Count by status for a homework.
     * Used on admin / teacher dashboard.
     */
    public function getSummaryByHomework(int $homeworkId): array
    {
        $rows = $this->db->query("
            SELECT status, COUNT(*) AS cnt
            FROM homework_submissions
            WHERE homework_id = ? AND tenant_id = ?
            GROUP BY status
        ", [$homeworkId, $this->getTenantId()])->getResultArray();

        $out = ['pending' => 0, 'done' => 0, 'late' => 0, 'total' => 0];
        foreach ($rows as $r) {
            if (isset($out[$r['status']])) $out[$r['status']] = (int) $r['cnt'];
            $out['total'] += (int) $r['cnt'];
        }
        return $out;
    }

    /**
     * getPendingCountForStudent() — How many homework items are still pending.
     * Used on student portal dashboard.
     */
    public function getPendingCountForStudent(int $studentId): int
    {
        return (int) $this->db->query("
            SELECT COUNT(*) AS cnt
            FROM homework_submissions sub
            JOIN homework h ON h.homework_id = sub.homework_id AND h.is_active = 1
            WHERE sub.student_id = ?
              AND sub.tenant_id  = ?
              AND sub.status     = 'pending'
        ", [$studentId, $this->getTenantId()])->getRowArray()['cnt'] ?? 0;
    }
}