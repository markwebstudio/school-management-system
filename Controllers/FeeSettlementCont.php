<?php

namespace App\Controllers;

use App\Models\schoolRegModel;
use App\Models\FeeSettlementModel;

/**
 * FeeSettlementCont — Apply discounts / waivers / write-offs to outstanding challans
 *
 * Routes:
 *   GET  mws-fee-settlement         → Manage()
 *   POST mws-fee-settlement/apply   → ApplySettlement()
 *
 * File: app/Controllers/FeeSettlementCont.php
 */
class FeeSettlementCont extends BaseController
{
    protected FeeSettlementModel $settlementModel;

    public function __construct()
    {
        $this->settlementModel = new FeeSettlementModel();
    }

    public function Manage()
    {
        return view('fee_mngmnt/collection/fee_settlement', [
            'title' => 'Fee Settlement',
        ]);
    }

    public function ApplySettlement()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid request.']);
        }

        $challanId    = (int) $this->request->getPost('challan_id');
        $studentId    = (int) $this->request->getPost('student_id');
        $settleType   = $this->request->getPost('settle_type') ?? 'discount';
        $amount       = (float) $this->request->getPost('amount');
        $reason       = trim($this->request->getPost('reason') ?? '');
        $authorizedBy = trim($this->request->getPost('authorized_by') ?? '');
        $userId       = (int) session()->get('user_id');

        if (! $challanId || ! $studentId) return $this->jsonError('Challan and student required.');
        if ($amount <= 0)  return $this->jsonError('Settlement amount must be greater than 0.');
        if (empty($reason)) return $this->jsonError('Reason is required.');

        $result = $this->settlementModel->applySettlement(
            $challanId,
            $studentId,
            $amount,
            $settleType,
            $reason,
            $authorizedBy,
            $userId
        );

        if (! $result['status']) {
            return $this->jsonError($result['message']);
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => $result['message'],
        ]);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}


// ============================================================================
// ROUTES FIX — Replace in Routes.php
//
// REMOVE this wrong route:
//   $routes->get('mws-fee-settlement', function() {
//       return redirect()->to(base_url('mws-fee-collection'));
//   });
//
// ADD these correct routes:
//   $routes->get('mws-fee-settlement',          'FeeSettlementCont::Manage');
//   $routes->post('mws-fee-settlement/apply',   'FeeSettlementCont::ApplySettlement');
// ============================================================================