<?php

namespace App\Controllers\Api;

use App\Models\FeeCollectionModel;
use App\Models\studentModel;

/**
 * FeesApiController — REST endpoints for fee data.
 *
 * Required scope: fees:read
 *
 * Endpoints:
 *   GET  api/v1/fees/challans                    → all challans (paginated, filterable)
 *   GET  api/v1/fees/student/{student_id}        → all challans for one student
 *   GET  api/v1/fees/student/{student_id}/summary→ outstanding/paid summary for a student
 *   GET  api/v1/fees/history                     → payment history (date-range filter)
 *
 * Query parameters:
 *   (challans)  status    string    Pending|Paid|Partial|Overdue|Cancelled
 *               month     string    YYYY-MM
 *               class_id  int
 *   (history)   student_id int
 *               from_date  date    YYYY-MM-DD
 *               to_date    date    YYYY-MM-DD
 *               page, per_page
 *
 * File: app/Controllers/Api/FeesApiController.php
 */
class FeesApiController extends BaseApiController
{
    protected FeeCollectionModel $feeModel;
    protected studentModel       $studentModel;

    public function __construct()
    {
        $this->feeModel      = new FeeCollectionModel();
        $this->studentModel  = new studentModel();
    }

    // ── GET /api/v1/fees/challans ─────────────────────────────────────────────

    public function challans()
    {
        [$limit, $offset, $page] = $this->paginate();

        $status   = $this->request->getGet('status')   ?? '';
        $month    = $this->request->getGet('month')    ?? '';
        $classId  = (int) ($this->request->getGet('class_id') ?? 0);

        $db = $this->feeModel->db;

        $builder = $db->table('fee_challans fc')
            ->select('fc.*, sd.student_name, sd.reg_num, sd.father_name,
                      c.class_name, sec.sec_name')
            ->join('student_data sd',  'sd.student_id  = fc.student_id',  'left')
            ->join('classes_data c',   'c.class_id     = sd.class_id',    'left')
            ->join('section_data sec', 'sec.section_id = sd.section_id',  'left')
            ->where('fc.tenant_id', $this->tenantId());

        if ($status)  $builder->where('fc.status', $status);
        if ($month && $this->isValidMonth($month)) {
            $builder->where('fc.month', $month);
        }
        if ($classId) $builder->where('sd.class_id', $classId);

        $total = $builder->countAllResults(false);
        $rows  = $builder->orderBy('fc.created_at', 'DESC')
                         ->limit($limit, $offset)
                         ->get()->getResultArray();

        return $this->ok(
            array_map([$this, 'formatChallan'], $rows),
            $this->paginationMeta($total, $page, $limit)
        );
    }

    // ── GET /api/v1/fees/student/{student_id} ─────────────────────────────────

    public function studentChallans(int $studentId)
    {
        // Confirm student belongs to this tenant
        $student = $this->studentModel->where('student_id', $studentId)->first();
        if (! $student) {
            return $this->notFound("Student #{$studentId} not found.");
        }

        $db = $this->feeModel->db;

        $rows = $db->query(
            "SELECT fc.*,
                    GROUP_CONCAT(ft.ftype_name ORDER BY ft.fee_type_id SEPARATOR ', ') AS fee_types,
                    COALESCE(SUM(fp.amount_paid), 0) AS total_paid
             FROM fee_challans fc
             LEFT JOIN fee_challan_details fcd ON fcd.challan_id = fc.challan_id
             LEFT JOIN fee_type ft ON ft.fee_type_id = fcd.fee_type_id
             LEFT JOIN fee_payments fp ON fp.challan_id = fc.challan_id
                                      AND fp.tenant_id = fc.tenant_id
             WHERE fc.student_id = ?
               AND fc.tenant_id  = ?
             GROUP BY fc.challan_id
             ORDER BY fc.month DESC",
            [$studentId, $this->tenantId()]
        )->getResultArray();

        return $this->ok(array_map([$this, 'formatChallan'], $rows));
    }

    // ── GET /api/v1/fees/student/{student_id}/summary ─────────────────────────

    public function studentSummary(int $studentId)
    {
        $student = $this->studentModel->where('student_id', $studentId)->first();
        if (! $student) {
            return $this->notFound("Student #{$studentId} not found.");
        }

        $db  = $this->feeModel->db;
        $tid = $this->tenantId();

        $row = $db->query(
            "SELECT
               COUNT(*)                                                          AS total_challans,
               SUM(fc.net_payable)                                              AS total_billed,
               COALESCE(SUM(fp.amount_paid),0)                                  AS total_paid,
               SUM(fc.net_payable) - COALESCE(SUM(fp.amount_paid),0)           AS outstanding,
               SUM(CASE WHEN fc.status='Pending'  THEN 1 ELSE 0 END)           AS pending_count,
               SUM(CASE WHEN fc.status='Overdue'  THEN 1 ELSE 0 END)           AS overdue_count,
               SUM(CASE WHEN fc.status='Paid'     THEN 1 ELSE 0 END)           AS paid_count,
               SUM(CASE WHEN fc.status='Partial'  THEN 1 ELSE 0 END)           AS partial_count
             FROM fee_challans fc
             LEFT JOIN fee_payments fp ON fp.challan_id = fc.challan_id
                                       AND fp.tenant_id = fc.tenant_id
             WHERE fc.student_id = ? AND fc.tenant_id = ?
             GROUP BY fc.student_id",
            [$studentId, $tid]
        )->getRowArray();

        if (! $row) {
            $row = [
                'total_challans' => 0, 'total_billed' => 0, 'total_paid' => 0,
                'outstanding' => 0, 'pending_count' => 0, 'overdue_count' => 0,
                'paid_count'  => 0, 'partial_count' => 0,
            ];
        }

        // Cast numerics
        foreach ($row as $k => $v) {
            $row[$k] = is_numeric($v) ? (float) $v : $v;
        }

        return $this->ok([
            'student_id'   => $studentId,
            'student_name' => $student['student_name'],
            'reg_num'      => $student['reg_num'],
            'summary'      => $row,
        ]);
    }

    // ── GET /api/v1/fees/history ──────────────────────────────────────────────

    public function history()
    {
        [$limit, $offset, $page] = $this->paginate();

        $studentId = (int) ($this->request->getGet('student_id') ?? 0);
        $fromDate  = $this->request->getGet('from_date') ?? date('Y-m-01');
        $toDate    = $this->request->getGet('to_date')   ?? date('Y-m-d');

        if (! $this->isValidDate($fromDate)) $fromDate = date('Y-m-01');
        if (! $this->isValidDate($toDate))   $toDate   = date('Y-m-d');

        $db = $this->feeModel->db;

        $builder = $db->table('fee_payments fp')
            ->select("fp.payment_id, fp.receipt_number, fp.payment_date,
                      fp.amount_paid, fp.fine_collected, fp.discount_given,
                      fp.payment_method, fp.remarks,
                      sd.student_name, sd.reg_num,
                      fc.challan_number, fc.month AS challan_month,
                      u.full_name AS collected_by_name")
            ->join('fee_challans fc', 'fc.challan_id = fp.challan_id',   'left')
            ->join('student_data sd', 'sd.student_id = fp.student_id',   'left')
            ->join('users u',         'u.user_id     = fp.collected_by', 'left')
            ->where('fp.tenant_id', $this->tenantId())
            ->where('fp.payment_date >=', $fromDate)
            ->where('fp.payment_date <=', $toDate);

        if ($studentId) $builder->where('fp.student_id', $studentId);

        $total = $builder->countAllResults(false);
        $rows  = $builder->orderBy('fp.payment_date', 'DESC')
                         ->limit($limit, $offset)
                         ->get()->getResultArray();

        $totalCollected = array_sum(array_column($rows, 'amount_paid'));

        return $this->ok(
            $rows,
            array_merge(
                $this->paginationMeta($total, $page, $limit),
                ['total_collected' => round((float) $totalCollected, 2)]
            )
        );
    }

    // ── Format helper ─────────────────────────────────────────────────────────

    private function formatChallan(array $c): array
    {
        return [
            'challan_id'     => (int) $c['challan_id'],
            'challan_number' => $c['challan_number'],
            'student_id'     => (int) $c['student_id'],
            'student_name'   => $c['student_name']  ?? null,
            'reg_num'        => $c['reg_num']        ?? null,
            'class_name'     => isset($c['class_name'], $c['sec_name'])
                                    ? $c['class_name'] . ' — ' . $c['sec_name']
                                    : null,
            'month'          => $c['month'],
            'due_date'       => $c['due_date'],
            'total_amount'   => (float) $c['total_amount'],
            'fine_amount'    => (float) ($c['fine_amount'] ?? 0),
            'discount_amount'=> (float) ($c['discount_amount'] ?? 0),
            'net_payable'    => (float) $c['net_payable'],
            'total_paid'     => (float) ($c['total_paid'] ?? 0),
            'status'         => $c['status'],
            'fee_types'      => $c['fee_types'] ?? null,
        ];
    }
}