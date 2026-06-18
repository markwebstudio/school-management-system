<?php

namespace App\Controllers;

use App\Models\schoolRegModel;
use App\Models\StudentFeeHistoryModel;

/**
 * StudentFeeHistoryCont
 *
 * Routes:
 *   GET  mws-student-fee-history              → Manage()
 *   GET  mws-student-fee-history/get          → GetHistory()       AJAX
 *   GET  mws-student-fee-history/challan/(:num) → GetChallanDetail() AJAX
 *   GET  mws-student-fee-history/print/(:num) → PrintHistory()
 *
 * File: app/Controllers/StudentFeeHistoryCont.php
 */
class StudentFeeHistoryCont extends BaseController
{
    protected schoolRegModel         $schoolModel;
    protected StudentFeeHistoryModel $historyModel;

    public function __construct()
    {
        $this->schoolModel  = new schoolRegModel();
        $this->historyModel = new StudentFeeHistoryModel();
    }

    // ── Main page ─────────────────────────────────────────────────────────────

    public function Manage()
    {
        return view('fee_mngmnt/student_fee_history', [
            'title' => 'Student Fee History',
        ]);
    }

    // ── Get complete history for a student (AJAX) ─────────────────────────────

    public function GetHistory()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentId = (int) $this->request->getGet('student_id');
        if (! $studentId) return $this->jsonError('Student ID required.');

        $student = $this->historyModel->getStudentWithDetails($studentId);
        if (! $student) return $this->jsonError('Student not found.');

        $challans  = $this->historyModel->getChallansByStudent($studentId);
        $payments  = $this->historyModel->getPaymentsByStudent($studentId);
        $summary   = $this->historyModel->getSummaryByStudent($studentId);
        $school    = $this->schoolModel->getSchoolRegistrations();

        return $this->response->setJSON([
            'status'   => true,
            'student'  => $student,
            'challans' => $challans,
            'payments' => $payments,
            'summary'  => $summary,
            'currency' => $school['currency_symbol'] ?? 'Rs.',
        ]);
    }

    // ── Challan detail (AJAX — for modal) ─────────────────────────────────────

    public function GetChallanDetail(int $challanId)
    {
        $this->response->setContentType('application/json');
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid request.']);
        }

        try {
            $challan = $this->historyModel->getChallanWithDetails($challanId);
            if (! $challan) {
                return $this->response->setJSON(['status' => false, 'message' => 'Challan not found.']);
            }
            return $this->response->setJSON(['status' => true, 'challan' => $challan]);
        } catch (\Throwable $e) {
            log_message('error', 'GetChallanDetail error: ' . $e->getMessage());
            return $this->response->setJSON(['status' => false, 'message' => 'Server error loading challan.']);
        }
    }

    // ── Print fee history ledger (standalone page) ────────────────────────────

    public function PrintHistory(int $studentId)
    {
        $student = $this->historyModel->getStudentWithDetails($studentId);
        if (! $student) {
            return redirect()->to(base_url('mws-student-fee-history'))
                ->with('error', 'Student not found.');
        }

        $challans      = $this->historyModel->getPrintableChallansByStudent($studentId);
        $summary       = $this->historyModel->getSummaryByStudent($studentId);
        $school        = $this->schoolModel->getSchoolRegistrations();
        $currency      = $school['currency_symbol'] ?? 'Rs.';

        return view('fee_mngmnt/print_fee_history', [
            'title'         => 'Fee History — ' . $student['student_name'],
            'student'       => $student,
            'challans'      => $challans,
            'school'        => $school,
            'currency'      => $currency,
            'totalBilled'   => $summary['total_billed'],
            'totalReceived' => $summary['total_received'],
            'totalBalance'  => $summary['total_balance'],
            'totalFine'     => $summary['total_fine'],
            'totalDiscount' => $summary['total_discount'],
            'summary'       => $summary,
        ]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function jsonError(string $msg, int $code = 200)
    {
        return $this->response->setStatusCode($code)
            ->setJSON(['status' => false, 'message' => $msg]);
    }
}