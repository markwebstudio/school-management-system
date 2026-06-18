<?php

namespace App\Models;

use CodeIgniter\Model;

class DashboardModel extends Model
{
    public function getSchoolInfo(): array
    {
        return $this->db
            ->query('SELECT schl_name, schl_logo, currency_symbol FROM school_regist LIMIT 1')
            ->getRowArray() ?: [];
    }

    public function getKpis(string $role): array
    {
        $db = $this->db;
        $kpis = [];

        if (! in_array($role, ['parent', 'student'])) {
            $kpis['total_students'] = (int) $db->query(
                "SELECT COUNT(*) AS cnt FROM student_data WHERE st_status = 1"
            )->getRow()->cnt;

            $kpis['new_this_month'] = (int) $db->query(
                "SELECT COUNT(*) AS cnt FROM student_data
                 WHERE st_status = 1
                   AND MONTH(admisn_date) = MONTH(NOW())
                   AND YEAR(admisn_date) = YEAR(NOW())"
            )->getRow()->cnt;

            $kpis['withdrawn'] = (int) $db->query(
                "SELECT COUNT(*) AS cnt FROM student_data WHERE st_status = 0"
            )->getRow()->cnt;
        }

        if (in_array($role, ['developer', 'superadmin', 'principal'])) {
            $kpis['total_staff'] = (int) $db->query(
                "SELECT COUNT(*) AS cnt FROM hr_staff WHERE status = 'Active'"
            )->getRow()->cnt;
        }

        if (in_array($role, ['developer', 'superadmin', 'principal', 'accountant', 'cashier'])) {
            $kpis['fee_assigned'] = (int) $db->query(
                "SELECT COALESCE(SUM(actual_fee), 0) AS total FROM student_fee_system"
            )->getRow()->total;

            $kpis['fee_this_month'] = (int) $db->query(
                "SELECT COALESCE(SUM(actual_fee), 0) AS total
                 FROM student_fee_system sfs
                 JOIN student_data sd ON sd.student_id = sfs.student_id
                 WHERE MONTH(sfs.created_at) = MONTH(NOW())
                   AND YEAR(sfs.created_at) = YEAR(NOW())"
            )->getRow()->total;
        }

        $kpis['total_classes'] = (int) $db->query(
            "SELECT COUNT(*) AS cnt FROM classes_data WHERE class_status = 1"
        )->getRow()->cnt;

        if (in_array($role, ['developer', 'superadmin'])) {
            $kpis['logins_today'] = (int) $db->query(
                "SELECT COUNT(*) AS cnt FROM login_attempts
                 WHERE success = 1 AND DATE(attempted_at) = CURDATE()"
            )->getRow()->cnt;

            $kpis['failed_today'] = (int) $db->query(
                "SELECT COUNT(*) AS cnt FROM login_attempts
                 WHERE success = 0 AND DATE(attempted_at) = CURDATE()"
            )->getRow()->cnt;
        }

        return $kpis;
    }

    public function getAdmissionTrend(): array
    {
        $rows = $this->db->query(
            "SELECT
                DATE_FORMAT(admisn_date, '%b %Y') AS month_label,
                DATE_FORMAT(admisn_date, '%Y-%m') AS month_key,
                COUNT(*) AS total
             FROM student_data
             WHERE admisn_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
               AND st_status = 1
             GROUP BY month_key, month_label
             ORDER BY month_key ASC"
        )->getResultArray();

        return [
            'labels' => array_column($rows, 'month_label'),
            'data'   => array_map('intval', array_column($rows, 'total')),
        ];
    }

    public function getStaffBreakdown(): array
    {
        $rows = $this->db->query(
            "SELECT status, COUNT(*) AS cnt
             FROM hr_staff
             GROUP BY status"
        )->getResultArray();

        $labels = [];
        $data   = [];
        foreach ($rows as $row) {
            $labels[] = $row['status'];
            $data[]   = (int) $row['cnt'];
        }

        return ['labels' => $labels, 'data' => $data];
    }

    public function getFeeCollectionTrend(): array
    {
        $rows = $this->db->query(
            "SELECT
                DATE_FORMAT(created_at, '%b %Y') AS month_label,
                DATE_FORMAT(created_at, '%Y-%m') AS month_key,
                COALESCE(SUM(actual_fee), 0) AS total
             FROM student_fee_system
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
             GROUP BY month_key, month_label
             ORDER BY month_key ASC"
        )->getResultArray();

        return [
            'labels' => array_column($rows, 'month_label'),
            'data'   => array_map('intval', array_column($rows, 'total')),
        ];
    }

    public function getRecentLogins(): array
    {
        return $this->db->query(
            "SELECT la.identifier, la.ip_address, la.success,
                    la.attempted_at, u.full_name, u.role
             FROM login_attempts la
             LEFT JOIN users u ON u.username = la.identifier OR u.email = la.identifier
             ORDER BY la.attempted_at DESC
             LIMIT 8"
        )->getResultArray();
    }

    public function getRecentStudents(): array
    {
        return $this->db->query(
            "SELECT sd.student_id, sd.student_name, sd.reg_num,
                    sd.admisn_date, sd.student_pic,
                    c.class_name
             FROM student_data sd
             LEFT JOIN classes_data c ON c.class_id = sd.class_id
             WHERE sd.st_status = 1
             ORDER BY sd.student_id DESC
             LIMIT 5"
        )->getResultArray();
    }

    public function getQuickStats(): array
    {
        $db = $this->db;

        return [
            'total_students' => (int) $db->query("SELECT COUNT(*) AS c FROM student_data WHERE st_status = 1")->getRow()->c,
            'total_staff'    => (int) $db->query("SELECT COUNT(*) AS c FROM hr_staff WHERE status = 'Active'")->getRow()->c,
            'total_classes'  => (int) $db->query("SELECT COUNT(*) AS c FROM classes_data WHERE class_status = 1")->getRow()->c,
            'total_fee'      => (int) $db->query("SELECT COALESCE(SUM(actual_fee),0) AS c FROM student_fee_system")->getRow()->c,
        ];
    }
}
