<?php

namespace App\Controllers;

use App\Models\DashboardModel;

/**
 * Dashboard Controller
 *
 * Provides live KPI data for the main dashboard.
 * All queries are role-aware â€” each role sees only relevant data.
 * No new tables needed â€” reads from existing student_data, hr_staff,
 * student_fee_system, login_attempts, user_sessions.
 *
 * File path: app/Controllers/Dashboard.php
 */
class Dashboard extends BaseController
{
    protected DashboardModel $dashboardModel;

    public function __construct()
    {
        $this->dashboardModel = new DashboardModel();
    }

    public function index()
    {
        $role   = session()->get('role') ?? 'staff';
        $school = $this->dashboardModel->getSchoolInfo();

        $currency = $school['currency_symbol'] ?? 'Rs.';

        // â”€â”€ KPI data built once, shown role-filtered in the view â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $kpis = $this->dashboardModel->getKpis($role);

        // â”€â”€ Monthly admissions for bar chart (last 6 months) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $admissionChart = $this->dashboardModel->getAdmissionTrend();

        // â”€â”€ Staff breakdown by status for donut chart â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $staffChart = $this->dashboardModel->getStaffBreakdown();

        // â”€â”€ Fee collection trend (last 6 months) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $feeChart = $this->dashboardModel->getFeeCollectionTrend();

        // â”€â”€ Recent login activity (last 10 logins) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $recentLogins = $this->dashboardModel->getRecentLogins();

        // â”€â”€ Recent students added (last 5) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $recentStudents = $this->dashboardModel->getRecentStudents();

        // â”€â”€ Quick stats for top bar â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
        $quickStats = $this->dashboardModel->getQuickStats();

        return view('dashboard/index', [
            'title'          => 'Dashboard',
            'role'           => $role,
            'school'         => $school,
            'currency'       => $currency,
            'kpis'           => $kpis,
            'admissionChart' => $admissionChart,
            'staffChart'     => $staffChart,
            'feeChart'       => $feeChart,
            'recentLogins'   => $recentLogins,
            'recentStudents' => $recentStudents,
            'quickStats'     => $quickStats,
        ]);
    }

    // â”€â”€ AJAX endpoint for refreshing KPIs without page reload â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    public function getStats()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }

        $role = session()->get('role') ?? 'staff';

        return $this->response->setJSON([
            'status' => true,
            'kpis'   => $this->dashboardModel->getKpis($role),
            'quick'  => $this->dashboardModel->getQuickStats(),
        ]);
    }
}

