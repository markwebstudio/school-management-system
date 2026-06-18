<?php

namespace App\Models;

class StudentAttendanceModel extends TenantModel
{
    protected $table      = 'student_attendance';
    protected $primaryKey = 'att_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'student_id', 'class_id', 'section_id',
        'session_id', 'att_date', 'att_status', 'remarks', 'marked_by',
    ];

    public function getAttendanceSheet(int $classId, int $sectionId, string $date): array
    {
        return $this->db->query(
            "SELECT sd.student_id, sd.student_name, sd.reg_num, sd.roll_num,
                    sd.student_pic, sd.father_name,
                    sa.att_status, sa.att_id, sa.remarks
             FROM student_data sd
             LEFT JOIN student_attendance sa
               ON sa.student_id = sd.student_id
              AND sa.att_date   = ?
              AND sa.tenant_id  = ?
             WHERE sd.class_id   = ?
               AND sd.section_id = ?
               AND sd.st_status  = 1
               AND sd.tenant_id  = ?
             ORDER BY sd.roll_num ASC, sd.student_name ASC",
            [$date, $this->getTenantId(), $classId, $sectionId, $this->getTenantId()]
        )->getResultArray();
    }

    public function findExistingAttendance(int $studentId, string $date): ?object
    {
        return $this->db->query(
            "SELECT att_id FROM student_attendance WHERE student_id = ? AND att_date = ? AND tenant_id = ?",
            [$studentId, $date, $this->getTenantId()]
        )->getRow();
    }

    public function saveAttendance(array $data): bool
    {
        if (empty($data['att_id'])) {
            return (bool) $this->insert($data);
        }

        $attId = (int) $data['att_id'];
        unset($data['att_id']);

        return (bool) $this->update($attId, $data);
    }

    public function getMonthlySummary(int $classId, int $sectionId, string $month): array
    {
        return $this->db->query(
            "SELECT
                sd.student_id, sd.student_name, sd.reg_num,
                COUNT(CASE WHEN sa.att_status = 'Present'  THEN 1 END) AS present,
                COUNT(CASE WHEN sa.att_status = 'Absent'   THEN 1 END) AS absent,
                COUNT(CASE WHEN sa.att_status = 'Late'     THEN 1 END) AS late,
                COUNT(CASE WHEN sa.att_status = 'Leave'    THEN 1 END) AS `leave`,
                COUNT(CASE WHEN sa.att_status = 'Half Day' THEN 1 END) AS half_day,
                COUNT(sa.att_id) AS total_marked
             FROM student_data sd
             LEFT JOIN student_attendance sa
               ON sa.student_id = sd.student_id
              AND DATE_FORMAT(sa.att_date, '%Y-%m') = ?
              AND sa.tenant_id = ?
             WHERE sd.class_id   = ?
               AND sd.section_id = ?
               AND sd.st_status  = 1
               AND sd.tenant_id  = ?
             GROUP BY sd.student_id
             ORDER BY sd.student_name ASC",
            [$month, $this->getTenantId(), $classId, $sectionId, $this->getTenantId()]
        )->getResultArray();
    }

    public function getStudentLog(int $studentId, string $month): array
    {
        return $this->db->query(
            "SELECT att_date, att_status, remarks
             FROM student_attendance
             WHERE student_id = ?
               AND DATE_FORMAT(att_date, '%Y-%m') = ?
               AND tenant_id = ?
             ORDER BY att_date ASC",
            [$studentId, $month, $this->getTenantId()]
        )->getResultArray();
    }

    /**
     * Get last N attendance sessions (by date) for a class-section.
     * Each row = one date with aggregated counts + who marked it.
     * Used by the Attendance History Preview Widget.
     */
    public function getAttendanceHistory(int $classId, int $sectionId, int $limit = 10): array
    {
        return $this->db->query(
            "SELECT
                sa.att_date,
                DATE_FORMAT(sa.att_date, '%d-%b-%Y')        AS att_date_fmt,
                sa.created_at                               AS entry_time,
                COUNT(DISTINCT sa.student_id)               AS total_students,
                COUNT(CASE WHEN sa.att_status = 'Present'  THEN 1 END) AS present,
                COUNT(CASE WHEN sa.att_status = 'Absent'   THEN 1 END) AS absent,
                COUNT(CASE WHEN sa.att_status = 'Leave'    THEN 1 END) AS `leave`,
                COUNT(CASE WHEN sa.att_status = 'Late'     THEN 1 END) AS late,
                COUNT(CASE WHEN sa.att_status = 'Half Day' THEN 1 END) AS half_day,
                COUNT(CASE WHEN sa.att_status = 'Holiday'  THEN 1 END) AS holiday,
                u.full_name                                 AS marked_by_name
             FROM student_attendance sa
             LEFT JOIN users u ON u.user_id = sa.marked_by AND u.tenant_id = sa.tenant_id
             WHERE sa.class_id   = ?
               AND sa.section_id = ?
               AND sa.tenant_id  = ?
               AND sa.is_deleted = 0
             GROUP BY sa.att_date, sa.marked_by, u.full_name
             ORDER BY sa.att_date DESC
             LIMIT ?",
            [$classId, $sectionId, $this->getTenantId(), $limit]
        )->getResultArray();
    }
}