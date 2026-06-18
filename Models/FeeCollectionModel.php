<?php

namespace App\Models;

class FeeCollectionModel extends TenantModel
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

    public function getStudentWithClass(int $studentId): ?array
    {
        return $this->db->table('student_data sd')
            ->select('sd.*, c.class_name, sec.sec_name')
            ->join('classes_data c', 'c.class_id = sd.class_id', 'left')
            ->join('section_data sec', 'sec.section_id = sd.section_id', 'left')
            ->where('sd.student_id', $studentId)
            ->where('sd.tenant_id', $this->getTenantId())
            ->get()
            ->getRowArray();
    }

    public function getPendingChallansByStudent(int $studentId): array
    {
        return $this->db->query(
            "SELECT fc.*, GROUP_CONCAT(ft.ftype_name ORDER BY ft.fee_type_id SEPARATOR ', ') AS fee_types
             FROM fee_challans fc
             LEFT JOIN fee_challan_details fcd ON fcd.challan_id = fc.challan_id
             LEFT JOIN fee_type ft ON ft.fee_type_id = fcd.fee_type_id
             WHERE fc.student_id = ? AND fc.tenant_id = ?
               AND fc.status IN ('Pending','Overdue','Partial')
             GROUP BY fc.challan_id
             ORDER BY fc.month ASC",
            [$studentId, $this->getTenantId()]
        )->getResultArray();
    }

    public function markChallanOverdue(int $challanId): bool
    {
        return (bool) $this->db->table('fee_challans')
            ->where('challan_id', $challanId)
            ->where('tenant_id', $this->getTenantId())
            ->update(['status' => 'Overdue']);
    }

    public function getChallanById(int $challanId, int $studentId): ?array
    {
        return $this->db->table('fee_challans')
            ->where('challan_id', $challanId)
            ->where('student_id', $studentId)
            ->where('tenant_id', $this->getTenantId())
            ->get()
            ->getRowArray();
    }

    public function getNextReceiptNumber(): string
    {
        $last = (int) $this->db->table('fee_payments')
            ->select('MAX(CAST(SUBSTRING_INDEX(receipt_number, "-", -1) AS UNSIGNED)) AS last')
            ->where('tenant_id', $this->getTenantId())
            ->get()
            ->getRow()
            ->last;

        return 'RCP-' . date('Y') . '-' . str_pad($last + 1, 5, '0', STR_PAD_LEFT);
    }

    public function insertPayment(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function getTotalPaidForChallan(int $challanId): float
    {
        return (float) $this->db->table('fee_payments')
            ->select('COALESCE(SUM(amount_paid),0) AS total')
            ->where('challan_id', $challanId)
            ->where('tenant_id', $this->getTenantId())
            ->get()
            ->getRow()
            ->total;
    }

    public function updateChallanPayment(int $challanId, string $status, float $fineAmount): bool
    {
        return (bool) $this->db->table('fee_challans')
            ->where('challan_id', $challanId)
            ->where('tenant_id', $this->getTenantId())
            ->update(['status' => $status, 'fine_amount' => $fineAmount]);
    }

    public function getReceipt(int $paymentId): ?array
    {
        return $this->db->query(
            "SELECT fp.*, fc.challan_number, fc.month, fc.net_payable, fc.due_date,
                    fc.status AS challan_status,
                    fc.total_amount AS challan_total, fc.fine_amount AS challan_fine,
                    fc.discount_amount AS challan_discount,
                    sd.student_name, sd.reg_num, sd.roll_num, sd.father_name, sd.fath_num,
                    sd.whatsapp_num, c.class_name, sec.sec_name,
                    ba.bank_name, ba.account_num, ba.account_title,
                    u.full_name AS collected_by_name,
                    sr.currency_symbol
             FROM fee_payments fp
             JOIN fee_challans fc ON fc.challan_id = fp.challan_id
             JOIN student_data sd ON sd.student_id = fp.student_id
             LEFT JOIN classes_data c ON c.class_id = sd.class_id
             LEFT JOIN section_data sec ON sec.section_id = sd.section_id
             LEFT JOIN bank_account ba ON ba.bank_dbid = fp.bank_dbid
             LEFT JOIN users u ON u.user_id = fp.collected_by
             LEFT JOIN school_regist sr ON sr.tenant_id = fp.tenant_id
             WHERE fp.payment_id = ? AND fp.tenant_id = ?",
            [$paymentId, $this->getTenantId()]
        )->getRowArray();
    }

    public function getChallanDetails(int $challanId): array
    {
        return $this->db->query(
            "SELECT fcd.*, ft.ftype_name
             FROM fee_challan_details fcd
             JOIN fee_type ft ON ft.fee_type_id = fcd.fee_type_id
             WHERE fcd.challan_id = ? AND fcd.tenant_id = ?",
            [$challanId, $this->getTenantId()]
        )->getResultArray();
    }

    public function getPaymentHistory(?int $studentId, string $fromDate, string $toDate): array
    {
        $builder = $this->db->table('fee_payments fp')
            ->select("fp.*, fc.challan_number, fc.month,
                      sd.student_name, sd.reg_num, c.class_name, sec.sec_name,
                      u.full_name AS collected_by_name")
            ->join('fee_challans fc', 'fc.challan_id = fp.challan_id', 'left')
            ->join('student_data sd', 'sd.student_id = fp.student_id', 'left')
            ->join('classes_data c', 'c.class_id = sd.class_id', 'left')
            ->join('section_data sec', 'sec.section_id = sd.section_id', 'left')
            ->join('users u', 'u.user_id = fp.collected_by', 'left')
            ->where('fp.tenant_id', $this->getTenantId())
            ->where('fp.payment_date >=', $fromDate)
            ->where('fp.payment_date <=', $toDate)
            ->orderBy('fp.created_at', 'DESC');

        if ($studentId) {
            $builder->where('fp.student_id', $studentId);
        }

        return $builder->get()->getResultArray();
    }
}
