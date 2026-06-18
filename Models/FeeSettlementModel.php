<?php

namespace App\Models;

class FeeSettlementModel extends TenantModel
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

    public function getChallan(int $challanId, int $studentId): ?array
    {
        return $this->db->query(
            "SELECT * FROM fee_challans
             WHERE challan_id = ?
               AND student_id = ?
               AND tenant_id = ?",
            [$challanId, $studentId, $this->getTenantId()]
        )->getRowArray();
    }

    public function getNextReceiptNumber(): string
    {
        $row = $this->db->query(
            "SELECT MAX(CAST(SUBSTRING_INDEX(receipt_number, '-', -1) AS UNSIGNED)) AS last
             FROM fee_payments
             WHERE tenant_id = ?",
            [$this->getTenantId()]
        )->getRowArray();

        $last = (int) ($row['last'] ?? 0);
        return 'STL-' . date('Y') . '-' . str_pad($last + 1, 5, '0', STR_PAD_LEFT);
    }

    public function applySettlement(int $challanId, int $studentId, float $amount, string $settleType, string $reason, string $authorizedBy, int $userId): array
    {
        $challan = $this->getChallan($challanId, $studentId);
        if (! $challan) {
            return ['status' => false, 'message' => 'Challan not found.'];
        }

        if ($challan['status'] === 'Paid') {
            return ['status' => false, 'message' => 'Challan is already paid.'];
        }

        if ($challan['status'] === 'Cancelled') {
            return ['status' => false, 'message' => 'Challan is cancelled.'];
        }

        $netPayable = (float) $challan['net_payable'];
        if ($amount > $netPayable) {
            return ['status' => false, 'message' => "Settlement amount (Rs. {$amount}) cannot exceed outstanding amount (Rs. {$netPayable})."];
        }

        $receiptNum = $this->getNextReceiptNumber();
        $this->insert([
            'challan_id'     => $challanId,
            'student_id'     => $studentId,
            'receipt_number' => $receiptNum,
            'payment_date'   => date('Y-m-d'),
            'amount_paid'    => $amount,
            'fine_collected' => 0,
            'discount_given' => $amount,
            'payment_method' => 'Other',
            'collected_by'   => $userId,
            'remarks'        => ucfirst($settleType) . ': ' . $reason . ($authorizedBy ? ' | Auth: ' . $authorizedBy : ''),
        ]);

        $newNet    = $netPayable - $amount;
        $newStatus = $newNet <= 0 ? 'Paid' : 'Partial';

        $this->db->table('fee_challans')
            ->where('challan_id', $challanId)
            ->where('tenant_id', $this->getTenantId())
            ->update([
                'net_payable'     => max(0, $newNet),
                'discount_amount' => (float) $challan['discount_amount'] + $amount,
                'status'          => $newStatus,
            ]);

        return [
            'status' => true,
            'message' => ($this->getSettlementLabel($settleType) ?? 'Settlement') . ' of Rs. ' . number_format($amount, 0) . ' applied successfully.',
        ];
    }

    private function getSettlementLabel(string $type): string
    {
        return match ($type) {
            'discount'       => 'Additional discount',
            'waiver'         => 'Full fee waiver',
            'partial_waiver' => 'Partial waiver',
            'write_off'      => 'Write-off',
            default          => 'Settlement',
        };
    }
}
