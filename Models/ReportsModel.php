<?php

namespace App\Models;

/**
 * ReportsModel
 *
 * Owns every database query for the Reports & Analytics module.
 * Extracted from ReportsCont as part of Phase 3 refactor.
 *
 * Organised into five sections that mirror the controller:
 *   1. Dashboard
 *   2. Student Reports
 *   3. Fee Reports
 *   4. HR Reports
 *   5. Exam Reports
 *
 * All methods accept $tenantId explicitly — no silent session reads —
 * keeping the model layer stateless and unit-testable.
 *
 * File: app/Models/ReportsModel.php
 */
class ReportsModel extends TenantModel
{
    // ReportsModel is read-only analytics; it has no single primary table.
    // TenantModel base gives us $this->db (tenant-scoped connection) for free.
    protected $table      = 'student_data'; // required by CI4 Model; not used directly here
    protected $primaryKey = 'student_id';

    // =========================================================================
    //  1. DASHBOARD
    // =========================================================================

    /**
     * KPI: student counts — total, active, withdrawn, boys, girls, today-new.
     *
     * Used by: ReportsCont::DashboardData()
     */
    public function getDashboardStudentKpi(int $tenantId): array
    {
        return $this->db->query("
            SELECT COUNT(*) AS total,
                   COUNT(CASE WHEN st_status=1 THEN 1 END)                          AS active,
                   COUNT(CASE WHEN st_status=0 THEN 1 END)                          AS withdrawn,
                   COUNT(CASE WHEN gender='Male'   AND st_status=1 THEN 1 END)      AS boys,
                   COUNT(CASE WHEN gender='Female' AND st_status=1 THEN 1 END)      AS girls,
                   COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END)         AS today_new
            FROM student_data
            WHERE tenant_id = ?
        ", [$tenantId])->getRowArray() ?? [];
    }

    /**
     * KPI: fee totals — challan counts by status, total billed, total collected.
     *
     * Used by: ReportsCont::DashboardData()
     */
    public function getDashboardFeeKpi(int $tenantId): array
    {
        return $this->db->query("
            SELECT COUNT(*)                                                          AS total_challans,
                   COUNT(CASE WHEN status='Paid'    THEN 1 END)                     AS paid,
                   COUNT(CASE WHEN status='Pending' THEN 1 END)                     AS pending,
                   COUNT(CASE WHEN status='Overdue' THEN 1 END)                     AS overdue,
                   COALESCE(SUM(net_payable), 0)                                    AS total_billed,
                   COALESCE((SELECT SUM(fp.amount_paid)
                              FROM fee_payments fp
                              JOIN fee_challans fc2 ON fc2.challan_id = fp.challan_id
                              WHERE fc2.tenant_id = ?), 0)                          AS total_collected
            FROM fee_challans
            WHERE tenant_id = ?
        ", [$tenantId, $tenantId])->getRowArray() ?? [];
    }

    /**
     * KPI: staff counts — total and active.
     *
     * Used by: ReportsCont::DashboardData()
     */
    public function getDashboardStaffKpi(int $tenantId): array
    {
        return $this->db->query("
            SELECT COUNT(*)                                          AS total,
                   COUNT(CASE WHEN status='Active' THEN 1 END)      AS active
            FROM hr_staff
            WHERE tenant_id = ?
        ", [$tenantId])->getRowArray() ?? [];
    }

    /**
     * KPI: today's HR attendance — marked, present, absent.
     *
     * Used by: ReportsCont::DashboardData()
     */
    public function getDashboardTodayAttendance(int $tenantId): array
    {
        return $this->db->query("
            SELECT COUNT(*)                                              AS total_marked,
                   COUNT(CASE WHEN status='Present' THEN 1 END)         AS present,
                   COUNT(CASE WHEN status='Absent'  THEN 1 END)         AS absent
            FROM hr_attendance
            WHERE tenant_id = ? AND att_date = ?
        ", [$tenantId, date('Y-m-d')])->getRowArray() ?? [];
    }

    /**
     * Monthly fee collection trend — last 12 months.
     *
     * Used by: ReportsCont::DashboardData()
     */
    public function getDashboardMonthlyFees(int $tenantId): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(fp.paid_date, '%b %Y') AS month_label,
                   DATE_FORMAT(fp.paid_date, '%Y-%m') AS month_key,
                   COALESCE(SUM(fp.amount_paid), 0)   AS collected
            FROM fee_payments fp
            JOIN fee_challans fc ON fc.challan_id = fp.challan_id
            WHERE fc.tenant_id = ?
              AND fp.paid_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY month_key, month_label
            ORDER BY month_key ASC
        ", [$tenantId])->getResultArray();
    }

    /**
     * Class-wise active student distribution (boys / girls / total).
     *
     * Used by: ReportsCont::DashboardData()
     */
    public function getDashboardClassDistribution(int $tenantId): array
    {
        return $this->db->query("
            SELECT c.class_name,
                   COUNT(CASE WHEN sd.gender='Male'   AND sd.st_status=1 THEN 1 END) AS boys,
                   COUNT(CASE WHEN sd.gender='Female' AND sd.st_status=1 THEN 1 END) AS girls,
                   COUNT(CASE WHEN sd.st_status=1 THEN 1 END)                        AS total
            FROM classes_data c
            LEFT JOIN student_data sd ON sd.class_id = c.class_id AND sd.tenant_id = ?
            GROUP BY c.class_id, c.class_name
            HAVING total > 0
            ORDER BY c.class_id ASC
        ", [$tenantId])->getResultArray();
    }

    /**
     * HR attendance counts per day for the last 7 days (present / absent).
     *
     * Used by: ReportsCont::DashboardData()
     */
    public function getDashboardWeeklyAttendance(int $tenantId): array
    {
        return $this->db->query("
            SELECT att_date, status, COUNT(*) AS cnt
            FROM hr_attendance
            WHERE tenant_id = ? AND att_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY att_date, status
            ORDER BY att_date ASC
        ", [$tenantId])->getResultArray();
    }

    /**
     * Eight most-recent fee payment rows (for activity feed).
     *
     * Used by: ReportsCont::DashboardData()
     */
    public function getDashboardRecentFees(int $tenantId): array
    {
        return $this->db->query("
            SELECT fp.paid_date, fp.amount_paid, fp.payment_mode,
                   sd.student_name, sd.reg_num, c.class_name
            FROM fee_payments fp
            JOIN fee_challans fc  ON fc.challan_id  = fp.challan_id
            JOIN student_data sd  ON sd.student_id  = fc.student_id
            LEFT JOIN classes_data c ON c.class_id  = sd.class_id
            WHERE fc.tenant_id = ?
            ORDER BY fp.payment_id DESC
            LIMIT 8
        ", [$tenantId])->getResultArray();
    }

    // =========================================================================
    //  2. STUDENT REPORTS
    // =========================================================================

    /**
     * Per-class enrollment: active, withdrawn, boys, girls.
     *
     * Used by: ReportsCont::StudentData()
     */
    public function getStudentEnrollmentByClass(int $tenantId): array
    {
        return $this->db->query("
            SELECT c.class_name, c.class_id,
                   COUNT(CASE WHEN sd.st_status=1 THEN 1 END)                          AS active,
                   COUNT(CASE WHEN sd.st_status=0 THEN 1 END)                          AS withdrawn,
                   COUNT(CASE WHEN sd.gender='Male'   AND sd.st_status=1 THEN 1 END)   AS boys,
                   COUNT(CASE WHEN sd.gender='Female' AND sd.st_status=1 THEN 1 END)   AS girls
            FROM classes_data c
            LEFT JOIN student_data sd ON sd.class_id = c.class_id AND sd.tenant_id = ?
            GROUP BY c.class_id, c.class_name
            ORDER BY c.class_id
        ", [$tenantId])->getResultArray();
    }

    /**
     * Monthly new admissions for the last 12 months.
     *
     * Used by: ReportsCont::StudentData()
     */
    public function getStudentMonthlyAdmissions(int $tenantId): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(created_at, '%b %Y') AS month_label,
                   DATE_FORMAT(created_at, '%Y-%m') AS month_key,
                   COUNT(*) AS count
            FROM student_data
            WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY month_key, month_label
            ORDER BY month_key ASC
        ", [$tenantId])->getResultArray();
    }

    /**
     * Age-group distribution of active students.
     *
     * Used by: ReportsCont::StudentData()
     */
    public function getStudentAgeDistribution(int $tenantId): array
    {
        return $this->db->query("
            SELECT
                CASE
                    WHEN TIMESTAMPDIFF(YEAR, date_birth, CURDATE()) < 5  THEN 'Under 5'
                    WHEN TIMESTAMPDIFF(YEAR, date_birth, CURDATE()) < 8  THEN '5-7'
                    WHEN TIMESTAMPDIFF(YEAR, date_birth, CURDATE()) < 11 THEN '8-10'
                    WHEN TIMESTAMPDIFF(YEAR, date_birth, CURDATE()) < 14 THEN '11-13'
                    WHEN TIMESTAMPDIFF(YEAR, date_birth, CURDATE()) < 17 THEN '14-16'
                    ELSE '17+'
                END AS age_group,
                COUNT(*) AS count
            FROM student_data
            WHERE tenant_id = ? AND st_status = 1
              AND date_birth IS NOT NULL AND date_birth != '0000-00-00'
            GROUP BY age_group
            ORDER BY age_group
        ", [$tenantId])->getResultArray();
    }

    /**
     * Religion distribution among active students.
     *
     * Used by: ReportsCont::StudentData()
     */
    public function getStudentReligionDistribution(int $tenantId): array
    {
        return $this->db->query("
            SELECT COALESCE(religion, 'Unknown') AS religion, COUNT(*) AS count
            FROM student_data
            WHERE tenant_id = ? AND st_status = 1
            GROUP BY religion
            ORDER BY count DESC
        ", [$tenantId])->getResultArray();
    }

    /**
     * Monthly student withdrawals for the last 12 months.
     *
     * Used by: ReportsCont::StudentData()
     */
    public function getStudentWithdrawalsByMonth(int $tenantId): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(disch_date, '%b %Y') AS month_label,
                   DATE_FORMAT(disch_date, '%Y-%m') AS month_key,
                   COUNT(*) AS count
            FROM student_data
            WHERE tenant_id = ? AND st_status = 0
              AND disch_date IS NOT NULL
              AND disch_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY month_key, month_label
            ORDER BY month_key
        ", [$tenantId])->getResultArray();
    }

    // =========================================================================
    //  3. FEE REPORTS
    // =========================================================================

    /**
     * Monthly collection trend by payment mode — last 12 months.
     *
     * Used by: ReportsCont::FeeData()
     */
    public function getFeeMonthlyCollection(int $tenantId): array
    {
        return $this->db->query("
            SELECT DATE_FORMAT(fp.paid_date, '%b %Y') AS month_label,
                   DATE_FORMAT(fp.paid_date, '%Y-%m') AS month_key,
                   COALESCE(SUM(fp.amount_paid), 0)   AS collected,
                   fp.payment_mode,
                   COUNT(DISTINCT fp.challan_id)       AS receipts
            FROM fee_payments fp
            JOIN fee_challans fc ON fc.challan_id = fp.challan_id
            WHERE fc.tenant_id = ?
              AND fp.paid_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY month_key, month_label, fp.payment_mode
            ORDER BY month_key ASC, collected DESC
        ", [$tenantId])->getResultArray();
    }

    /**
     * Fee-type breakdown (billed vs collected) for a given month.
     *
     * Used by: ReportsCont::FeeData()
     */
    public function getFeeByType(int $tenantId, string $month): array
    {
        return $this->db->query("
            SELECT ft.ftype_name,
                   COALESCE(SUM(fcd.actual_amount), 0)                                                      AS billed,
                   COALESCE(SUM(CASE WHEN fc.status='Paid' THEN fcd.actual_amount ELSE 0 END), 0)           AS collected
            FROM fee_challan_details fcd
            JOIN fee_challans fc ON fc.challan_id  = fcd.challan_id
            JOIN fee_type ft     ON ft.fee_type_id = fcd.fee_type_id
            WHERE fc.tenant_id = ? AND DATE_FORMAT(fc.month, '%Y-%m') = ?
            GROUP BY ft.fee_type_id, ft.ftype_name
            ORDER BY billed DESC
        ", [$tenantId, $month])->getResultArray();
    }

    /**
     * Class-wise fee collection (billed, collected, pending count) for a given month.
     *
     * Used by: ReportsCont::FeeData()
     */
    public function getFeeByClass(int $tenantId, string $month): array
    {
        return $this->db->query("
            SELECT c.class_name,
                   COUNT(DISTINCT fc.challan_id)                                                             AS challans,
                   COALESCE(SUM(fc.net_payable), 0)                                                         AS billed,
                   COALESCE(SUM(CASE WHEN fc.status='Paid' THEN fc.net_payable ELSE 0 END), 0)              AS collected,
                   COUNT(CASE WHEN fc.status='Pending' THEN 1 END)                                          AS pending_count
            FROM fee_challans fc
            JOIN student_data sd ON sd.student_id = fc.student_id
            JOIN classes_data c  ON c.class_id    = sd.class_id
            WHERE fc.tenant_id = ? AND DATE_FORMAT(fc.month, '%Y-%m') = ?
            GROUP BY c.class_id, c.class_name
            ORDER BY billed DESC
        ", [$tenantId, $month])->getResultArray();
    }

    /**
     * Payment-mode distribution (count + total) for a given month.
     *
     * Used by: ReportsCont::FeeData()
     */
    public function getFeePaymentModeBreakdown(int $tenantId, string $month): array
    {
        return $this->db->query("
            SELECT fp.payment_mode,
                   COUNT(*) AS cnt,
                   COALESCE(SUM(fp.amount_paid), 0) AS total
            FROM fee_payments fp
            JOIN fee_challans fc ON fc.challan_id = fp.challan_id
            WHERE fc.tenant_id = ? AND DATE_FORMAT(fp.paid_date, '%Y-%m') = ?
            GROUP BY fp.payment_mode
        ", [$tenantId, $month])->getResultArray();
    }

    /**
     * Top 10 fee defaulters (pending + overdue challans, total due).
     *
     * Used by: ReportsCont::FeeData()
     */
    public function getFeeTopDefaulters(int $tenantId): array
    {
        return $this->db->query("
            SELECT sd.student_name, sd.reg_num, c.class_name,
                   COUNT(fc.challan_id)              AS pending_challans,
                   COALESCE(SUM(fc.net_payable), 0) AS total_due
            FROM fee_challans fc
            JOIN student_data sd    ON sd.student_id = fc.student_id
            LEFT JOIN classes_data c ON c.class_id   = sd.class_id
            WHERE fc.tenant_id = ? AND fc.status IN ('Pending', 'Overdue')
            GROUP BY sd.student_id, sd.student_name, sd.reg_num, c.class_name
            ORDER BY total_due DESC
            LIMIT 10
        ", [$tenantId])->getResultArray();
    }

    // =========================================================================
    //  4. HR REPORTS
    // =========================================================================

    /**
     * Staff count by department (active, inactive, terminated).
     *
     * Used by: ReportsCont::HrData()
     */
    public function getHrStaffByDepartment(int $tenantId): array
    {
        return $this->db->query("
            SELECT d.dept_name,
                   COUNT(CASE WHEN s.status='Active'     THEN 1 END) AS active,
                   COUNT(CASE WHEN s.status='Inactive'   THEN 1 END) AS inactive,
                   COUNT(CASE WHEN s.status='Terminated' THEN 1 END) AS terminated
            FROM hr_departments d
            LEFT JOIN hr_staff s ON s.dept_id = d.dept_id AND s.tenant_id = ?
            WHERE d.tenant_id = ?
            GROUP BY d.dept_id, d.dept_name
            ORDER BY active DESC
        ", [$tenantId, $tenantId])->getResultArray();
    }

    /**
     * Active staff count by gender.
     *
     * Used by: ReportsCont::HrData()
     */
    public function getHrStaffByGender(int $tenantId): array
    {
        return $this->db->query("
            SELECT gender, COUNT(*) AS count
            FROM hr_staff
            WHERE tenant_id = ? AND status = 'Active' AND gender != ''
            GROUP BY gender
        ", [$tenantId])->getResultArray();
    }

    /**
     * Monthly attendance summary per staff member for a given month.
     * Columns: present, absent, late, on_leave.
     *
     * Used by: ReportsCont::HrData()
     */
    public function getHrAttendanceSummary(int $tenantId, string $month): array
    {
        return $this->db->query("
            SELECT s.full_name, s.emp_num, d.dept_name,
                   COUNT(CASE WHEN a.status='Present' THEN 1 END) AS present,
                   COUNT(CASE WHEN a.status='Absent'  THEN 1 END) AS absent,
                   COUNT(CASE WHEN a.status='Late'    THEN 1 END) AS late,
                   COUNT(CASE WHEN a.status='Leave'   THEN 1 END) AS on_leave
            FROM hr_staff s
            LEFT JOIN hr_departments d ON d.dept_id   = s.dept_id
            LEFT JOIN hr_attendance  a ON a.staff_id  = s.staff_id
                                      AND DATE_FORMAT(a.att_date, '%Y-%m') = ?
            WHERE s.tenant_id = ? AND s.status = 'Active'
            GROUP BY s.staff_id, s.full_name, s.emp_num, d.dept_name
            ORDER BY d.dept_name, s.full_name
        ", [$month, $tenantId])->getResultArray();
    }

    /**
     * Attendance rate by day-of-week for a given month.
     *
     * Used by: ReportsCont::HrData()
     */
    public function getHrAttendanceByDayOfWeek(int $tenantId, string $month): array
    {
        return $this->db->query("
            SELECT DAYNAME(att_date) AS day_name,
                   COUNT(CASE WHEN status='Present' THEN 1 END) AS present,
                   COUNT(CASE WHEN status='Absent'  THEN 1 END) AS absent
            FROM hr_attendance
            WHERE tenant_id = ? AND DATE_FORMAT(att_date, '%Y-%m') = ?
            GROUP BY day_name, DAYOFWEEK(att_date)
            ORDER BY DAYOFWEEK(att_date)
        ", [$tenantId, $month])->getResultArray();
    }

    /**
     * Payroll summary for a given month (totals and paid/pending counts).
     *
     * Used by: ReportsCont::HrData()
     */
    public function getHrPayrollSummary(int $tenantId, string $month): array
    {
        return $this->db->query("
            SELECT COUNT(*)                                          AS total_staff,
                   COUNT(CASE WHEN status='Paid'    THEN 1 END)     AS paid,
                   COUNT(CASE WHEN status='Pending' THEN 1 END)     AS pending,
                   COALESCE(SUM(net_salary),   0)                   AS total_net,
                   COALESCE(SUM(gross_salary), 0)                   AS total_gross,
                   COALESCE(SUM(deductions),   0)                   AS total_deductions
            FROM hr_payroll
            WHERE tenant_id = ? AND DATE_FORMAT(pay_month, '%Y-%m') = ?
        ", [$tenantId, $month])->getRowArray() ?? [];
    }

    /**
     * Leave-type stats: applications and approved days for the current year.
     *
     * Used by: ReportsCont::HrData()
     */
    public function getHrLeaveStats(int $tenantId): array
    {
        return $this->db->query("
            SELECT lt.leave_name, lt.max_days,
                   COUNT(l.leave_id) AS applications,
                   COALESCE(SUM(CASE WHEN l.status='Approved' THEN l.total_days ELSE 0 END), 0) AS approved_days
            FROM hr_leave_types lt
            LEFT JOIN hr_leaves l ON l.leave_type_id = lt.leave_type_id
                                 AND YEAR(l.from_date) = YEAR(CURDATE())
            WHERE lt.tenant_id = ? AND lt.leave_status = 1
            GROUP BY lt.leave_type_id, lt.leave_name, lt.max_days
            ORDER BY applications DESC
        ", [$tenantId])->getResultArray();
    }

    // =========================================================================
    //  5. EXAM REPORTS
    // =========================================================================

    /**
     * All exam schedules for the tenant, newest first.
     *
     * Used by: ReportsCont::ExamReports()
     */
    public function getExamSchedules(int $tenantId): array
    {
        return $this->db->query("
            SELECT *
            FROM exam_schedules
            WHERE tenant_id = ?
            ORDER BY start_date DESC
        ", [$tenantId])->getResultArray();
    }

    /**
     * Class/section pass-fail summary for an exam, optionally filtered to one class.
     *
     * Used by: ReportsCont::ExamData()
     */
    public function getExamClassSummary(int $tenantId, int $examId, int $classId = 0): array
    {
        $builder = $this->db->table('exam_results er')
            ->select('c.class_name, sec.sec_name,
                      COUNT(*) AS total,
                      COUNT(CASE WHEN er.status="Pass" THEN 1 END)                              AS passed,
                      COUNT(CASE WHEN er.status="Fail" THEN 1 END)                              AS failed,
                      ROUND(AVG(er.percentage), 1)                                              AS avg_pct,
                      MAX(er.percentage)                                                         AS top_pct,
                      MIN(CASE WHEN er.status="Pass" THEN er.percentage END)                    AS min_pass_pct')
            ->join('student_data sd',  'sd.student_id  = er.student_id',  'left')
            ->join('classes_data c',   'c.class_id     = er.class_id',    'left')
            ->join('section_data sec', 'sec.section_id = er.section_id',  'left')
            ->where('er.exam_id',   $examId)
            ->where('er.tenant_id', $tenantId)
            ->groupBy('er.class_id, er.section_id, c.class_name, sec.sec_name')
            ->orderBy('c.class_id');

        if ($classId) $builder->where('er.class_id', $classId);

        return $builder->get()->getResultArray();
    }

    /**
     * Grade distribution for an exam.
     *
     * Used by: ReportsCont::ExamData()
     */
    public function getExamGradeDistribution(int $tenantId, int $examId): array
    {
        return $this->db->query("
            SELECT grade, COUNT(*) AS count
            FROM exam_results
            WHERE exam_id = ? AND tenant_id = ?
              AND grade IS NOT NULL AND grade != ''
            GROUP BY grade
            ORDER BY count DESC
        ", [$examId, $tenantId])->getResultArray();
    }

    /**
     * Subject-wise average percentage, pass/fail/absent counts for an exam.
     *
     * Used by: ReportsCont::ExamData()
     */
    public function getExamSubjectAverages(int $tenantId, int $examId): array
    {
        return $this->db->query("
            SELECT s.subj_name AS subject_name,
                   ROUND(AVG(sm.obtained_marks / sm.total_marks * 100), 1)                                          AS avg_pct,
                   COUNT(CASE WHEN sm.is_absent=0 AND sm.obtained_marks >= sm.total_marks * 0.33 THEN 1 END)        AS passed,
                   COUNT(CASE WHEN sm.is_absent=0 AND sm.obtained_marks <  sm.total_marks * 0.33 THEN 1 END)        AS failed,
                   COUNT(CASE WHEN sm.is_absent=1 THEN 1 END)                                                       AS absent
            FROM student_marks sm
            JOIN subjects_data s ON s.subject_id = sm.subject_id
            WHERE sm.exam_id = ? AND sm.tenant_id = ?
            GROUP BY sm.subject_id, s.subj_name
            ORDER BY avg_pct DESC
        ", [$examId, $tenantId])->getResultArray();
    }

    /**
     * Top 10 passing students for an exam, sorted by percentage.
     *
     * Used by: ReportsCont::ExamData()
     */
    public function getExamTopStudents(int $tenantId, int $examId): array
    {
        return $this->db->query("
            SELECT sd.student_name, sd.reg_num,
                   c.class_name, sec.sec_name,
                   er.percentage, er.grade, er.position
            FROM exam_results er
            JOIN student_data sd     ON sd.student_id  = er.student_id
            LEFT JOIN classes_data c  ON c.class_id    = er.class_id
            LEFT JOIN section_data sec ON sec.section_id = er.section_id
            WHERE er.exam_id = ? AND er.tenant_id = ? AND er.status = 'Pass'
            ORDER BY er.percentage DESC
            LIMIT 10
        ", [$examId, $tenantId])->getResultArray();
    }
}