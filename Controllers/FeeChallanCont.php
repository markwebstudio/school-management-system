<?php

namespace App\Controllers;

use App\Models\FeeChallanModel;
use App\Models\classesModel;
use App\Models\studentModel;
use App\Models\studentFeeModel;
use App\Models\academicSessionModel;
use App\Models\financialYearModel;
use App\Models\schoolRegModel;
use App\Models\bankModel;

/**
 * FeeChallanCont — Fee Challan Generation & Management
 *
 * Routes:
 *   GET  mws-generate-fee-challan              → ManageGenerate()
 *   GET  mws-generate-fee-challan/preview      → PreviewChallan()  (AJAX)
 *   POST mws-generate-fee-challan/generate     → GenerateChallans() (AJAX)
 *   GET  mws-manage-fee-challans               → ManageChallans()
 *   GET  mws-manage-fee-challans/get           → GetChallans() (AJAX)
 *   GET  mws-manage-fee-challans/print/(:num)  → PrintChallan()
 *   POST mws-manage-fee-challans/cancel        → CancelChallan() (AJAX)
 *   GET  mws-manage-fee-challans/outstanding   → GetOutstanding() (AJAX)
 *
 * File: app/Controllers/FeeChallanCont.php
 */
class FeeChallanCont extends BaseController
{
    protected classesModel         $classModel;
    protected studentModel         $studentModel;
    protected studentFeeModel      $feeModel;
    protected academicSessionModel $sessionModel;
    protected financialYearModel   $fyModel;
    protected schoolRegModel       $schoolModel;
    protected bankModel            $bankModel;
    protected FeeChallanModel      $feeChallanModel;

    public function __construct()
    {
        $this->classModel        = new classesModel();
        $this->studentModel      = new studentModel();
        $this->feeModel          = new studentFeeModel();
        $this->sessionModel      = new academicSessionModel();
        $this->fyModel           = new financialYearModel();
        $this->schoolModel       = new schoolRegModel();
        $this->bankModel         = new bankModel();
        $this->feeChallanModel   = new FeeChallanModel();
    }

    // ── Generate Challans Page ────────────────────────────────────────────────

    public function ManageGenerate()
    {
        $activeSession = $this->sessionModel->where('acadsess_status', 1)->first();
        $activeFy      = $this->fyModel->getActiveFinancialYear();

        return view('fee_mngmnt/challan/generate_challans', [
            'title'         => 'Generate Fee Challans',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'activeSession' => $activeSession,
            'activeFy'      => $activeFy,
            'banks'         => $this->bankModel->getBanksDetails(),
            'currentMonth'  => date('Y-m'),
        ]);
    }

    // ── Preview students who will get challans (AJAX) ─────────────────────────

    public function PreviewChallan()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) $this->request->getGet('class_id');
        $sectionId = (int) $this->request->getGet('section_id');
        $month     = $this->request->getGet('month') ?? date('Y-m');

        $students = $this->feeChallanModel->getPreviewStudents($classId, $sectionId, $month);

        return $this->response->setJSON([
            'status'   => true,
            'students' => $students,
            'count'    => count($students),
            'existing' => count(array_filter($students, fn($s) => !empty($s['challan_id']))),
        ]);
    }

    // ── Generate Challans (AJAX) ──────────────────────────────────────────────

    public function GenerateChallans()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId    = (int) $this->request->getPost('class_id');
        $sectionId  = (int) $this->request->getPost('section_id');
        $month      = $this->request->getPost('month') ?? date('Y-m');
        $dueDate    = $this->request->getPost('due_date') ?? date('Y-m-10');
        $bankId     = (int) ($this->request->getPost('bank_id') ?? 0) ?: null;
        $sessionId  = (int) ($this->request->getPost('session_id') ?? 0) ?: null;
        $fyId       = (int) ($this->request->getPost('fy_id') ?? 0) ?: null;
        $skipExist  = (bool) $this->request->getPost('skip_existing');
        $userId     = (int) session()->get('user_id');

        if (!$classId || !$sectionId) return $this->jsonError('Class and section required.');

        $students = $this->feeChallanModel->getStudentsByClassSection($classId, $sectionId);
        $nextChallanNumber = $this->feeChallanModel->getNextChallanNumber();
        $lastNum = (int) substr($nextChallanNumber, strrpos($nextChallanNumber, '-') + 1);

        $generated = 0;
        $skipped   = 0;

        foreach ($students as $student) {
            $existing = $this->feeChallanModel->findExistingChallan($student['student_id'], $month);
            if ($existing) {
                $skipped++;
                continue;
            }

            $feeRows = $this->feeChallanModel->getFeeRowsForStudent($student['student_id']);
            if (empty($feeRows)) {
                $skipped++;
                continue;
            }

            $totalAmt    = array_sum(array_column($feeRows, 'standard_fee'));
            $discountAmt = array_sum(array_column($feeRows, 'discount_amt'));
            $netPayable  = array_sum(array_column($feeRows, 'actual_fee'));

            $lastNum++;
            $challanNum = 'CHN-' . date('Y', strtotime($month . '-01')) . '-' . str_pad($lastNum, 5, '0', STR_PAD_LEFT);

            $challanId = $this->feeChallanModel->insertChallan([
                'tenant_id'       => $this->feeChallanModel->getTenantId(),
                'challan_number'  => $challanNum,
                'student_id'      => $student['student_id'],
                'class_id'        => $classId,
                'section_id'      => $sectionId,
                'session_id'      => $sessionId,
                'fin_year_id'     => $fyId,
                'month'           => $month,
                'due_date'        => $dueDate,
                'total_amount'    => $totalAmt,
                'discount_amount' => $discountAmt,
                'fine_amount'     => 0,
                'net_payable'     => $netPayable,
                'status'          => 'Pending',
                'bank_dbid'       => $bankId,
                'generated_by'    => $userId,
            ]);

            $details = [];
            foreach ($feeRows as $fr) {
                $details[] = [
                    'tenant_id'       => $this->feeChallanModel->getTenantId(),
                    'challan_id'      => $challanId,
                    'fee_type_id'     => $fr['fee_type_id'],
                    'standard_amount' => $fr['standard_fee'],
                    'discount_amount' => $fr['discount_amt'],
                    'disc_type_id'    => $fr['disc_type_id'],
                    'net_amount'      => $fr['actual_fee'],
                    'is_paid'         => 0,
                ];
            }

            $this->feeChallanModel->insertChallanDetails($details);
            $generated++;
        }

        return $this->response->setJSON([
            'status'    => true,
            'message'   => "Generated {$generated} challan(s). Skipped {$skipped} (existing or no fee).",
            'generated' => $generated,
            'skipped'   => $skipped,
        ]);
    }

    // ── Cancel Fee Challans Page (dedicated) ─────────────────────────────────

    public function ManageCancelChallans()
    {
        return view('fee_mngmnt/challan/cancel_fee_challans', [
            'title'         => 'Cancel Fee Challans',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'currentMonth'  => date('Y-m'),
        ]);
    }

    // ── Manage/View Challans Page ─────────────────────────────────────────────

    public function ManageChallans()
    {
        return view('fee_mngmnt/challan/manage_challans', [
            'title'         => 'Manage Fee Challans',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'currentMonth'  => date('Y-m'),
        ]);
    }

    // ── Get Challans for DataTable (AJAX) ─────────────────────────────────────

    public function GetChallans()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId    = (int) ($this->request->getGet('class_id') ?? 0);
        $sectionId  = (int) ($this->request->getGet('section_id') ?? 0);
        $month      = $this->request->getGet('month') ?? date('Y-m');
        $status     = $this->request->getGet('status') ?? '';
        $challanNum = trim($this->request->getGet('challan_number') ?? '');

        $rows = $this->feeChallanModel->getChallansForTable($classId, $sectionId, $month, $status, $challanNum);

        $data   = [];
        $serial = 1;
        foreach ($rows as $row) {
            $statusColor = match($row['status']) {
                'Paid'      => 'success',
                'Pending'   => 'warning',
                'Partial'   => 'info',
                'Overdue'   => 'danger',
                'Cancelled' => 'secondary',
                default     => 'secondary',
            };
            $data[] = [
                'Serial_Num'    => $serial++,
                'challan_id'    => $row['challan_id'],
                'challan_number'=> $row['challan_number'],
                'student_name'  => $row['student_name'],
                'reg_num'       => $row['reg_num'],
                'student_id'    => $row['student_id'],
                'father_name'   => $row['father_name'],
                'class_section' => ($row['class_name'] ?? '—') . ' (' . ($row['sec_name'] ?? '—') . ')',
                'month'         => $row['month'],
                'due_date'      => $row['due_date'],
                'net_payable'   => number_format($row['net_payable'], 0),
                'received'      => number_format($row['received'] ?? 0, 0),
                'balance'       => number_format(max(0, $row['balance'] ?? 0), 0),
                'status'        => $row['status'],
                'status_color'  => $statusColor,
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Print Challan ─────────────────────────────────────────────────────────

    public function PrintChallan(int $challanId)
    {
        $challan = $this->feeChallanModel->getChallan($challanId);

        if (!$challan) return redirect()->to(base_url('mws-manage-fee-challans'))
            ->with('error', 'Challan not found.');

        $details = $this->feeChallanModel->getChallanDetails($challanId);
        $school  = $this->schoolModel->getSchoolRegistrations();

        return view('fee_mngmnt/challan/print_challan', [
            'title'   => 'Fee Challan — ' . $challan['challan_number'],
            'challan' => $challan,
            'details' => $details,
            'school'  => $school,
        ]);
    }

    // ── Get Challan Details for fee collection (AJAX) ────────────────────────

    public function GetChallanDetails(int $challanId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        // getChallan() now JOINs fee_payments and returns received + balance
        $challan = $this->feeChallanModel->getChallan($challanId);
        if (!$challan) return $this->jsonError('Challan not found.');

        $details  = $this->feeChallanModel->getChallanDetails($challanId);
        $payments = $this->feeChallanModel->getChallanPayments($challanId);

        return $this->response->setJSON([
            'status'   => true,
            'challan'  => $challan,
            'details'  => $details,
            'payments' => $payments,   // payment history for the UI timeline
        ]);
    }

    // ── Cancel Challan ────────────────────────────────────────────────────────

    public function CancelChallan()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $challanId = (int) $this->request->getPost('challan_id');
        $reason    = trim($this->request->getPost('reason') ?? '');
        $cancelledBy = session()->get('full_name') ?? 'admin';

        $ch = $this->feeChallanModel->getChallanStatus($challanId);
        if (!$ch) return $this->jsonError('Challan not found.');
        if ($ch['status'] === 'Paid') return $this->jsonError('Cannot cancel a paid challan.');
        if ($ch['status'] === 'Cancelled') return $this->jsonError('Challan is already cancelled.');

        $this->feeChallanModel->cancelChallan(
            $challanId,
            $reason ?: 'Cancelled by ' . $cancelledBy
        );

        return $this->response->setJSON(['status' => true, 'message' => 'Challan cancelled.']);
    }

    // ── Outstanding Fee Report (AJAX) ─────────────────────────────────────────

    public function GetOutstanding()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId = (int) ($this->request->getGet('class_id') ?? 0);

        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->feeChallanModel->getOutstanding($classId),
        ]);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}