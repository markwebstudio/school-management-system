<?php

namespace App\Models;

use CodeIgniter\Model;

class DeveloperModel extends Model
{
    protected $table      = 'developer_settings';
    protected $primaryKey = 'ds_id';
    protected $allowedFields = [
        'ds_key', 'ds_value', 'ds_group', 'ds_order', 'ds_type', 'ds_description', 'ds_value_default'
    ];

    public function getPagesWithSubCount(): array
    {
        return $this->db->query(
            "SELECT pm.*, COUNT(ps.subpage_id) AS sub_count
             FROM pages_main pm
             LEFT JOIN pages_subpage ps ON ps.page_id = pm.page_id
             GROUP BY pm.page_id
             ORDER BY pm.page_filterid ASC"
        )->getResultArray();
    }

    public function saveSettings(array $settings): void
    {
        foreach ($settings as $key => $value) {
            $this->db->query(
                "INSERT INTO developer_settings (ds_key, ds_value)
                 VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE ds_value = VALUES(ds_value)",
                [$key, $value]
            );
        }
    }

    public function getSubPagesWithInnerCount(int $pageId): array
    {
        return $this->db->query(
            "SELECT ps.*, COUNT(pi.spi_id) AS inner_count
             FROM pages_subpage ps
             LEFT JOIN pages_innersubpage pi ON pi.subpage_id = ps.subpage_id
             WHERE ps.page_id = ?
             GROUP BY ps.subpage_id
             ORDER BY ps.sp_filterid ASC",
            [$pageId]
        )->getResultArray();
    }

    public function getInnerPages(int $subId): array
    {
        return $this->db->query(
            "SELECT * FROM pages_innersubpage
             WHERE subpage_id = ?
             ORDER BY spi_filterid ASC",
            [$subId]
        )->getResultArray();
    }

    public function getSettings(): array
    {
        $rows = $this->db->query(
            "SELECT * FROM developer_settings ORDER BY ds_group, ds_order"
        )->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $out[$row['ds_key']] = $row['ds_value'] ?? '';
        }

        return $out;
    }

    public function getBirthdays(string $today, string $tomorrow): array
    {
        return $this->db->query(
            "SELECT s.student_id, s.student_name, s.father_name,
                    s.date_birth, s.student_pic, s.whatsapp_num,
                    s.fath_num, s.moth_num, s.reg_num,
                    CONCAT(c.class_name, ' (', sec.sec_name, ')') as class_name,
                    DATE_FORMAT(s.date_birth, '%m-%d') as birth_md,
                    YEAR(CURDATE()) - YEAR(s.date_birth) as age
             FROM student_data s
             LEFT JOIN classes_data c    ON c.class_id    = s.class_id
             LEFT JOIN section_data sec  ON sec.section_id = s.section_id
             WHERE s.st_status = 1
               AND DATE_FORMAT(s.date_birth, '%m-%d') IN (?, ?)
             ORDER BY birth_md ASC",
            [$today, $tomorrow]
        )->getResultArray();
    }
}
