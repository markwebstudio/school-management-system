<?php

namespace App\Controllers;

use App\Models\FeeCollectionModel;
use App\Models\classesModel;
use App\Models\studentModel;
use App\Models\schoolRegModel;
use App\Models\bankModel;
use App\Services\AuditLogger;

/**
 * FeeCollectionCont — Fee Collection & Receipt Issuance
 *
 * ✅ AuditLogger added:
 *    - CollectPayment() → logs 'fee_collected' with receipt number and amount
 *
 * Routes:
 *   GET  mws-fee-collection               → Manage()
 *   GET  mws-fee-collection/get-pending   → GetPendingChallans() (AJAX)
 *   POST mws-fee-collection/collect       → CollectPayment() (AJAX)
 *   GET  mws-fee-collection/receipt/(:num)→ PrintReceipt()
 *   GET  mws-fee-collection/history       → GetPaymentHistory() (AJAX)
 */
class FeeCollectionCont extends BaseController
{
    protected classesModel       $classModel;
    protected studentModel       $studentModel;
    protected schoolRegModel     $schoolModel;
    protected bankModel          $bankModel;
    protected FeeCollectionModel $feeCollectionModel;

    public function __construct()
    {
        $this->classModel         = new classesModel();
        $this->studentModel       = new studentModel();
        $this->schoolModel        = new schoolRegModel();
        $this->bankModel          = new bankModel();
        $this->feeCollectionModel = new FeeCollectionModel();
    }

    // ── Fee Collection Page ───────────────────────────────────────────────────

    public function Manage()
    {
        return view('fee_mngmnt/collection/fee_collection', [
            'title'   => 'Fee Collection',
            'classes' => $this->classModel->getActiveClassesWithActiveSections(),
            'banks'   => $this->bankModel->getBanksDetails(),
            'school'  => $this->schoolModel->getSchoolRegistrations(),
        ]);
    }

    // ── Get Pending Challans for a Student (AJAX) ─────────────────────────────

    public function GetPendingChallans()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentId = (int) $this->request->getGet('student_id');

        if (!$studentId) return $this->jsonError('Student ID required.');

        $student = $this->feeCollectionModel->getStudentWithClass($studentId);
        if (!$student) return $this->jsonError('Student not found.');

        $challans = $this->feeCollectionModel->getPendingChallansByStudent($studentId);

        $today = date('Y-m-d');
        foreach ($challans as &$ch) {
            if ($ch['status'] === 'Pending' && $ch['due_date'] < $today) {
                $this->feeCollectionModel->markChallanOverdue((int) $ch['challan_id']);
                $ch['status'] = 'Overdue';
            }
        }
        unset($ch);

        return $this->response->setJSON([
            'status'   => true,
            'student'  => $student,
            'challans' => $challans,
        ]);
    }

    // ── Collect Payment (AJAX) ────────────────────────────────────────────────

    public function CollectPayment()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $challanId     = (int) $this->request->getPost('challan_id');
        $studentId     = (int) $this->request->getPost('student_id');
        $amountPaid    = (float) $this->request->getPost('amount_paid');
        $fineAmount    = (float) ($this->request->getPost('fine_amount') ?? 0);
        $discountGiven = (float) ($this->request->getPost('discount_given') ?? 0);
        $paymentDate   = $this->request->getPost('payment_date') ?? date('Y-m-d');
        $paymentMethod = $this->request->getPost('payment_method') ?? 'Cash';
        $bankId        = (int) ($this->request->getPost('bank_id') ?? 0) ?: null;
        $chequeNum     = trim($this->request->getPost('cheque_number') ?? '');
        $remarks       = trim($this->request->getPost('remarks') ?? '');
        $userId        = (int) session()->get('user_id');

        if (!$challanId || !$studentId) return $this->jsonError('Challan and student required.');
        if ($amountPaid <= 0) return $this->jsonError('Payment amount must be greater than 0.');

        $challan = $this->feeCollectionModel->getChallanById($challanId, $studentId);
        if (!$challan) return $this->jsonError('Challan not found.');
        if ($challan['status'] === 'Paid') return $this->jsonError('Challan is already fully paid.');
        if ($challan['status'] === 'Cancelled') return $this->jsonError('Cannot collect for a cancelled challan.');

        $receiptNum = $this->feeCollectionModel->getNextReceiptNumber();

        $paymentId = $this->feeCollectionModel->insertPayment([
            'challan_id'     => $challanId,
            'student_id'     => $studentId,
            'receipt_number' => $receiptNum,
            'payment_date'   => $paymentDate,
            'amount_paid'    => $amountPaid,
            'fine_collected' => $fineAmount,
            'discount_given' => $discountGiven,
            'payment_method' => $paymentMethod,
            'bank_dbid'      => $bankId,
            'cheque_number'  => $chequeNum ?: null,
            'collected_by'   => $userId,
            'remarks'        => $remarks,
        ]);

        $netPayable = (float) $challan['net_payable'];
        $totalPaid  = $this->feeCollectionModel->getTotalPaidForChallan($challanId);
        $newStatus  = $totalPaid >= $netPayable ? 'Paid' : 'Partial';

        $this->feeCollectionModel->updateChallanPayment(
            $challanId,
            $newStatus,
            (float) $challan['fine_amount'] + $fineAmount
        );

        // ── AUDIT: fee collected ──────────────────────────────────────────────
        AuditLogger::fee(
            'fee_collected',
            $paymentId,
            $receiptNum,
            'Rs. ' . number_format($amountPaid, 0) . ' collected via ' . $paymentMethod
              . ' | Challan #' . $challanId . ' | Student #' . $studentId
        );

        return $this->response->setJSON([
            'status'         => true,
            'message'        => 'Payment recorded successfully.',
            'receipt_number' => $receiptNum,
            'payment_id'     => $paymentId,
            'challan_status' => $newStatus,
        ]);
    }

    // ── Print Receipt ─────────────────────────────────────────────────────────

    public function PrintReceipt(int $paymentId)
    {
        $payment = $this->feeCollectionModel->getReceipt($paymentId);
        if (!$payment) return redirect()->to(base_url('mws-fee-collection'))
            ->with('error', 'Receipt not found.');

        $details = $this->feeCollectionModel->getChallanDetails((int) $payment['challan_id']);
        $school  = $this->schoolModel->getSchoolRegistrations();

        return view('fee_mngmnt/collection/print_receipt', [
            'title'   => 'Receipt — ' . $payment['receipt_number'],
            'payment' => $payment,
            'details' => $details,
            'school'  => $school,
        ]);
    }

    // ── Payment History (AJAX) ────────────────────────────────────────────────

    public function GetPaymentHistory()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentId = (int) ($this->request->getGet('student_id') ?? 0);
        $fromDate  = $this->request->getGet('from_date') ?? date('Y-m-01');
        $toDate    = $this->request->getGet('to_date')   ?? date('Y-m-d');

        $rows = $this->feeCollectionModel->getPaymentHistory($studentId ?: null, $fromDate, $toDate);

        $totalCollected = array_sum(array_column($rows, 'amount_paid'));
        $totalFine      = array_sum(array_column($rows, 'fine_collected'));

        return $this->response->setJSON([
            'status'          => true,
            'data'            => $rows,
            'total_collected' => $totalCollected,
            'total_fine'      => $totalFine,
            'count'           => count($rows),
        ]);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}