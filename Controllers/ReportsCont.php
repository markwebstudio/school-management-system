<?php

namespace App\Controllers;

use App\Models\classesModel;
use App\Models\schoolRegModel;
use App\Models\academicSessionModel;
use App\Models\ReportsModel;

/**
 * ReportsCont — Reports & Analytics
 *
 * ┌─────────────────────────────────────────────────────────────────────────────┐
 * │  PHASE 3 REFACTOR — Database::connect() eliminated                         │
 * │                                                                             │
 * │  BEFORE: 6 Database::connect() calls, 28 raw queries spread across         │
 * │          DashboardData, StudentData, FeeData, HrData, ExamReports,         │
 * │          and ExamData. Controller mixed HTTP logic with SQL.               │
 * │                                                                             │
 * │  AFTER:  All 28 queries live in ReportsModel, grouped by module section.   │
 * │          The controller is now HTTP-only: read input → call model →        │
 * │          return JSON. Zero Database::connect() calls remain.               │
 * └─────────────────────────────────────────────────────────────────────────────┘
 *
 * Routes (unchanged):
 *   GET  mws-reports-dashboard              → Dashboard()
 *   GET  mws-reports-dashboard/data         → DashboardData()        AJAX
 *
 *   GET  mws-reports-students               → StudentReports()
 *   GET  mws-reports-students/data          → StudentData()          AJAX
 *
 *   GET  mws-reports-fees                   → FeeReports()
 *   GET  mws-reports-fees/data              → FeeData()              AJAX
 *
 *   GET  mws-reports-hr                     → HrReports()
 *   GET  mws-reports-hr/data                → HrData()               AJAX
 *
 *   GET  mws-reports-exams                  → ExamReports()
 *   GET  mws-reports-exams/data             → ExamData()             AJAX
 *
 * File: app/Controllers/ReportsCont.php
 */
class ReportsCont extends BaseController
{
    protected classesModel        $classModel;
    protected schoolRegModel      $schoolModel;
    protected academicSessionModel $sessionModel;
    protected ReportsModel        $reportsModel;

    public function __construct()
    {
        $this->classModel   = new classesModel();
        $this->schoolModel  = new schoolRegModel();
        $this->sessionModel = new academicSessionModel();
        $this->reportsModel = new ReportsModel();
    }

    // =========================================================================
    //  OVERALL DASHBOARD
    // =========================================================================

    public function Dashboard()
    {
        return view('reports/dashboard', [
            'title'         => 'Reports & Analytics',
            'school'        => $this->schoolModel->getSchoolRegistrations(),
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    public function DashboardData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tid = session()->get('tenant_id') ?? 1;

        return $this->response->setJSON([
            'status'        => true,
            'students'      => $this->reportsModel->getDashboardStudentKpi($tid),
            'fees'          => $this->reportsModel->getDashboardFeeKpi($tid),
            'staff'         => $this->reportsModel->getDashboardStaffKpi($tid),
            'today_att'     => $this->reportsModel->getDashboardTodayAttendance($tid),
            'monthly_fees'  => $this->reportsModel->getDashboardMonthlyFees($tid),
            'class_distrib' => $this->reportsModel->getDashboardClassDistribution($tid),
            'weekly_att'    => $this->reportsModel->getDashboardWeeklyAttendance($tid),
            'recent_fees'   => $this->reportsModel->getDashboardRecentFees($tid),
        ]);
    }

    // =========================================================================
    //  STUDENT REPORTS
    // =========================================================================

    public function StudentReports()
    {
        return view('reports/students', [
            'title'         => 'Student Reports',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    public function StudentData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tid = session()->get('tenant_id') ?? 1;

        return $this->response->setJSON([
            'status'      => true,
            'enrollment'  => $this->reportsModel->getStudentEnrollmentByClass($tid),
            'admissions'  => $this->reportsModel->getStudentMonthlyAdmissions($tid),
            'age_distrib' => $this->reportsModel->getStudentAgeDistribution($tid),
            'religion'    => $this->reportsModel->getStudentReligionDistribution($tid),
            'withdrawals' => $this->reportsModel->getStudentWithdrawalsByMonth($tid),
        ]);
    }

    // =========================================================================
    //  FEE REPORTS
    // =========================================================================

    public function FeeReports()
    {
        return view('reports/fees', [
            'title'         => 'Fee Reports',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'currentMonth'  => date('Y-m'),
        ]);
    }

    public function FeeData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tid   = session()->get('tenant_id') ?? 1;
        $month = $this->request->getGet('month') ?? date('Y-m');

        return $this->response->setJSON([
            'status'     => true,
            'monthly'    => $this->reportsModel->getFeeMonthlyCollection($tid),
            'by_type'    => $this->reportsModel->getFeeByType($tid, $month),
            'by_class'   => $this->reportsModel->getFeeByClass($tid, $month),
            'pay_mode'   => $this->reportsModel->getFeePaymentModeBreakdown($tid, $month),
            'defaulters' => $this->reportsModel->getFeeTopDefaulters($tid),
        ]);
    }

    // =========================================================================
    //  HR REPORTS
    // =========================================================================

    public function HrReports()
    {
        return view('reports/hr', [
            'title'        => 'HR Reports',
            'currentMonth' => date('Y-m'),
        ]);
    }

    public function HrData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tid   = session()->get('tenant_id') ?? 1;
        $month = $this->request->getGet('month') ?? date('Y-m');

        return $this->response->setJSON([
            'status'      => true,
            'by_dept'     => $this->reportsModel->getHrStaffByDepartment($tid),
            'by_gender'   => $this->reportsModel->getHrStaffByGender($tid),
            'att_summary' => $this->reportsModel->getHrAttendanceSummary($tid, $month),
            'att_by_day'  => $this->reportsModel->getHrAttendanceByDayOfWeek($tid, $month),
            'payroll'     => $this->reportsModel->getHrPayrollSummary($tid, $month),
            'leave_stats' => $this->reportsModel->getHrLeaveStats($tid),
        ]);
    }

    // =========================================================================
    //  EXAM REPORTS
    // =========================================================================

    public function ExamReports()
    {
        $tid = session()->get('tenant_id') ?? 1;

        return view('reports/exams', [
            'title'         => 'Exam Reports',
            'exams'         => $this->reportsModel->getExamSchedules($tid),
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    public function ExamData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $tid     = session()->get('tenant_id') ?? 1;
        $examId  = (int) ($this->request->getGet('exam_id')  ?? 0);
        $classId = (int) ($this->request->getGet('class_id') ?? 0);

        if (! $examId) return $this->jsonError('Select an exam.');

        return $this->response->setJSON([
            'status'        => true,
            'class_summary' => $this->reportsModel->getExamClassSummary($tid, $examId, $classId),
            'grades'        => $this->reportsModel->getExamGradeDistribution($tid, $examId),
            'subject_avg'   => $this->reportsModel->getExamSubjectAverages($tid, $examId),
            'top_students'  => $this->reportsModel->getExamTopStudents($tid, $examId),
        ]);
    }

    // =========================================================================
    //  PRIVATE HELPERS
    // =========================================================================

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}