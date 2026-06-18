<?php

namespace App\Models;

/**
 * StudentFeeHistoryModel
 *
 * Handles all fee history queries for a student.
 * Data sources: fee_challans (invoices) + fee_payments (receipts)
 *
 * File: app/Models/StudentFeeHistoryModel.php
 */
class StudentFeeHistoryModel extends TenantModel
{
    protected $table      = 'fee_payments';
    protected $primaryKey = 'payment_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'challan_id', 'student_id', 'receipt_number',
        'payment_date', 'amount_paid', 'fine_collected', 'discount_given',
        'payment_method', 'bank_dbid', 'cheque_number', 'collected_by', 'remarks',
    ];

    // ── Student basic info ────────────────────────────────────────────────────

    public function getStudentWithDetails(int $studentId): ?array
    {
        return $this->db->query(
            "SELECT sd.*, c.class_name, sec.sec_name, f.family_num
             FROM student_data sd
             LEFT JOIN classes_data  c   ON c.class_id     = sd.class_id
             LEFT JOIN section_data  sec ON sec.section_id = sd.section_id
             LEFT JOIN family_codes  f   ON f.family_id    = sd.family_id
             WHERE sd.student_id = ? AND sd.tenant_id = ?
             LIMIT 1",
            [$studentId, $this->getTenantId()]
        )->getRowArray();
    }

    // ── All challans with aggregated payment totals ───────────────────────────
    // Returns every challan for a student with:
    //   received      = SUM of all payments against that challan
    //   fine_received = SUM of fine collected
    //   balance       = net_payable - received (can be negative if overpaid)
    //   payment_method = last payment method used
    //   last_receipt  = last receipt number
    //   collected_by  = last collector name
    //   last_payment_date = latest payment date

    public function getChallansByStudent(int $studentId): array
    {
        return $this->db->query(
            "SELECT
                fc.challan_id,
                fc.challan_number,
                fc.month,
                fc.due_date,
                fc.total_amount,
                fc.discount_amount,
                fc.fine_amount,
                fc.net_payable,
                fc.status,
                fc.remarks,
                fc.created_at,
                COALESCE(SUM(fp.amount_paid),    0) AS received,
                COALESCE(SUM(fp.fine_collected), 0) AS fine_received,
                COALESCE(SUM(fp.discount_given), 0) AS discount_received,
                (fc.net_payable - COALESCE(SUM(fp.amount_paid), 0)) AS balance,
                MAX(fp.payment_method)              AS payment_method,
                MAX(fp.receipt_number)              AS last_receipt,
                MAX(fp.payment_date)                AS last_payment_date,
                MAX(u.full_name)                    AS collected_by
             FROM fee_challans fc
             LEFT JOIN fee_payments fp ON  fp.challan_id = fc.challan_id
                                       AND fp.tenant_id  = fc.tenant_id
                                       AND fp.is_deleted = 0
             LEFT JOIN users u          ON u.user_id     = fp.collected_by
             WHERE fc.student_id = ?
               AND fc.tenant_id  = ?
               AND fc.is_deleted = 0
             GROUP BY fc.challan_id
             ORDER BY fc.month DESC, fc.challan_id DESC",
            [$studentId, $this->getTenantId()]
        )->getResultArray();
    }

    // ── All individual payment receipts for a student ─────────────────────────

    public function getPaymentsByStudent(int $studentId): array
    {
        return $this->db->query(
            "SELECT
                fp.payment_id,
                fp.receipt_number,
                fp.payment_date,
                fp.amount_paid,
                fp.fine_collected,
                fp.discount_given,
                fp.payment_method,
                fp.cheque_number,
                fp.remarks,
                fp.created_at,
                fc.challan_number,
                fc.month,
                u.full_name AS collected_by_name,
                ba.bank_name
             FROM fee_payments fp
             LEFT JOIN fee_challans fc ON fc.challan_id = fp.challan_id
             LEFT JOIN users        u  ON u.user_id     = fp.collected_by
             LEFT JOIN bank_account ba ON ba.bank_dbid  = fp.bank_dbid
             WHERE fp.student_id = ?
               AND fp.tenant_id  = ?
               AND fp.is_deleted = 0
             ORDER BY fp.payment_date DESC, fp.payment_id DESC",
            [$studentId, $this->getTenantId()]
        )->getResultArray();
    }

    // ── Summary statistics for a student ─────────────────────────────────────

    public function getSummaryByStudent(int $studentId): array
    {
        $challans = $this->getChallansByStudent($studentId);

        $totalBilled     = 0;
        $totalReceived   = 0;
        $totalFine       = 0;
        $totalDiscount   = 0;
        $paidCount       = 0;
        $partialCount    = 0;
        $pendingCount    = 0;
        $overdueCount    = 0;
        $cancelledCount  = 0;
        $freeCount       = 0;
        $lastPayDate     = null;

        foreach ($challans as $c) {
            $totalBilled   += (float) ($c['net_payable']   ?? 0);
            $totalReceived += (float) ($c['received']      ?? 0);
            $totalFine     += (float) ($c['fine_received'] ?? 0);
            $totalDiscount += (float) ($c['discount_amount'] ?? 0);

            if ($c['last_payment_date'] && ($lastPayDate === null || $c['last_payment_date'] > $lastPayDate)) {
                $lastPayDate = $c['last_payment_date'];
            }

            switch ($c['status']) {
                case 'Paid':      $paidCount++;      break;
                case 'Partial':   $partialCount++;   break;
                case 'Pending':   $pendingCount++;   break;
                case 'Overdue':   $overdueCount++;   break;
                case 'Cancelled': $cancelledCount++; break;
            }

            // Free = challan where net_payable is 0 (full waiver)
            if ((float)($c['net_payable'] ?? 0) == 0) {
                $freeCount++;
            }
        }

        return [
            'total_billed'      => $totalBilled,
            'total_received'    => $totalReceived,
            'total_balance'     => max(0, $totalBilled - $totalReceived),
            'total_fine'        => $totalFine,
            'total_discount'    => $totalDiscount,
            'total_challans'    => count($challans),
            'paid_challans'     => $paidCount,
            'partial_challans'  => $partialCount,
            'pending_challans'  => $pendingCount,
            'overdue_challans'  => $overdueCount,
            'cancelled_challans'=> $cancelledCount,
            'free_challans'     => $freeCount,
            'last_payment_date' => $lastPayDate,
        ];
    }

    // ── Single challan full detail (for detail modal / print) ─────────────────

    public function getChallanWithDetails(int $challanId): ?array
    {
        $challan = $this->db->query(
            "SELECT fc.*,
                    sd.student_name, sd.reg_num, sd.father_name, sd.fath_num,
                    sd.whatsapp_num, sd.student_pic,
                    c.class_name, sec.sec_name,
                    sr.schl_name, sr.schl_address, sr.schl_cont_primary,
                    sr.schl_logo, sr.currency_symbol,
                    sr.dir1_name, sr.dir1_desig_name
             FROM fee_challans fc
             LEFT JOIN student_data  sd  ON sd.student_id  = fc.student_id
             LEFT JOIN classes_data  c   ON c.class_id     = fc.class_id
             LEFT JOIN section_data  sec ON sec.section_id = fc.section_id
             LEFT JOIN school_regist sr  ON sr.tenant_id   = fc.tenant_id
             WHERE fc.challan_id = ? AND fc.tenant_id = ?
             LIMIT 1",
            [$challanId, $this->getTenantId()]
        )->getRowArray();

        if (! $challan) return null;

        // Line items
        $challan['details'] = $this->db->query(
            "SELECT fcd.*, ft.ftype_name
             FROM fee_challan_details fcd
             JOIN fee_type ft ON ft.fee_type_id = fcd.fee_type_id
             WHERE fcd.challan_id = ? AND fcd.tenant_id = ? AND fcd.is_deleted = 0",
            [$challanId, $this->getTenantId()]
        )->getResultArray();

        // Payments received against this challan
        $challan['payments'] = $this->db->query(
            "SELECT fp.*, u.full_name AS collected_by_name, ba.bank_name
             FROM fee_payments fp
             LEFT JOIN users        u  ON u.user_id    = fp.collected_by
             LEFT JOIN bank_account ba ON ba.bank_dbid = fp.bank_dbid
             WHERE fp.challan_id = ? AND fp.tenant_id = ? AND fp.is_deleted = 0
             ORDER BY fp.payment_date ASC, fp.payment_id ASC",
            [$challanId, $this->getTenantId()]
        )->getResultArray();

        $challan['total_received'] = array_sum(
            array_column($challan['payments'], 'amount_paid')
        );
        $challan['remaining_balance'] = max(0,
            (float)($challan['net_payable'] ?? 0) - (float)$challan['total_received']
        );

        return $challan;
    }

    // ── Printable challans (includes receipts concatenated) ───────────────────

    public function getPrintableChallansByStudent(int $studentId): array
    {
        return $this->db->query(
            "SELECT fc.*,
                    COALESCE(SUM(fp.amount_paid),    0) AS received,
                    COALESCE(SUM(fp.fine_collected), 0) AS fine_received,
                    (fc.net_payable - COALESCE(SUM(fp.amount_paid), 0)) AS balance,
                    GROUP_CONCAT(fp.receipt_number ORDER BY fp.payment_date SEPARATOR ', ') AS receipts,
                    MAX(fp.payment_method)           AS payment_method,
                    MAX(u.full_name)                 AS collected_by
             FROM fee_challans fc
             LEFT JOIN fee_payments fp ON  fp.challan_id = fc.challan_id
                                       AND fp.tenant_id  = fc.tenant_id
                                       AND fp.is_deleted = 0
             LEFT JOIN users u          ON u.user_id     = fp.collected_by
             WHERE fc.student_id = ?
               AND fc.tenant_id  = ?
               AND fc.is_deleted = 0
             GROUP BY fc.challan_id
             ORDER BY fc.month ASC, fc.challan_id ASC",
            [$studentId, $this->getTenantId()]
        )->getResultArray();
    }
}