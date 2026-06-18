<?php

namespace App\Models;

class FeeChallanModel extends TenantModel
{
    protected $table      = 'fee_challans';
    protected $primaryKey = 'challan_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'challan_number', 'student_id', 'class_id', 'section_id',
        'session_id', 'fin_year_id', 'month', 'due_date', 'total_amount',
        'discount_amount', 'fine_amount', 'net_payable', 'status', 'bank_dbid',
        'generated_by', 'remarks',
    ];

    public function getPreviewStudents(int $classId, int $sectionId, string $month): array
    {
        return $this->db->query(
            "SELECT sd.student_id, sd.student_name, sd.reg_num,
                    COALESCE(SUM(sfs.actual_fee), 0) AS monthly_fee,
                    ch.challan_id, ch.status AS challan_status
             FROM student_data sd
             LEFT JOIN student_fee_system sfs ON sfs.student_id = sd.student_id
                    AND sfs.tenant_id = ?
             LEFT JOIN fee_challans ch ON ch.student_id = sd.student_id
                    AND ch.month = ? AND ch.tenant_id = ?
             WHERE sd.class_id = ? AND sd.section_id = ?
               AND sd.st_status = 1 AND sd.tenant_id = ?
             GROUP BY sd.student_id
             ORDER BY sd.student_name ASC",
            [$this->getTenantId(), $month, $this->getTenantId(), $classId, $sectionId, $this->getTenantId()]
        )->getResultArray();
    }

    public function getStudentsByClassSection(int $classId, int $sectionId): array
    {
        return $this->db->table('student_data')
            ->select('student_id, student_name, reg_num')
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->where('st_status', 1)
            ->where('tenant_id', $this->getTenantId())
            ->get()
            ->getResultArray();
    }

    public function getNextChallanNumber(): string
    {
        $lastNum = (int) $this->db->table('fee_challans')
            ->select('MAX(CAST(SUBSTRING_INDEX(challan_number, "-", -1) AS UNSIGNED)) AS last_num')
            ->where('tenant_id', $this->getTenantId())
            ->get()
            ->getRow()
            ->last_num;

        return 'CHN-' . date('Y') . '-' . str_pad($lastNum + 1, 5, '0', STR_PAD_LEFT);
    }

    public function findExistingChallan(int $studentId, string $month): ?object
    {
        return $this->db->table('fee_challans')
            ->select('challan_id')
            ->where('student_id', $studentId)
            ->where('month', $month)
            ->where('tenant_id', $this->getTenantId())
            ->get()
            ->getRow();
    }

    public function getFeeRowsForStudent(int $studentId): array
    {
        return $this->db->query(
            "SELECT sfs.*, ft.ftype_name, ft.ftype_timeperiod
             FROM student_fee_system sfs
             JOIN fee_type ft ON ft.fee_type_id = sfs.fee_type_id
             WHERE sfs.student_id = ? AND sfs.tenant_id = ?
               AND ft.ftype_status = 1",
            [$studentId, $this->getTenantId()]
        )->getResultArray();
    }

    public function insertChallan(array $data): int
    {
        return (int) $this->db->table('fee_challans')->insert($data) ? $this->db->insertID() : 0;
    }

    public function insertChallanDetails(array $rows): bool
    {
        if (empty($rows)) {
            return false;
        }

        $builder = $this->db->table('fee_challan_details');
        foreach ($rows as $row) {
            $builder->insert($row);
        }

        return true;
    }

    public function getChallansForTable(int $classId, int $sectionId, string $month, string $status, string $challanNum): array
    {
        $builder = $this->db->table('fee_challans fc')
            ->select("fc.*, sd.student_name, sd.reg_num, sd.father_name, sd.student_id,
                      c.class_name, sec.sec_name,
                      (SELECT COALESCE(SUM(fp2.amount_paid),0) FROM fee_payments fp2 WHERE fp2.challan_id = fc.challan_id) AS received,
                      (fc.net_payable - (SELECT COALESCE(SUM(fp3.amount_paid),0) FROM fee_payments fp3 WHERE fp3.challan_id = fc.challan_id)) AS balance")
            ->join('student_data sd', 'sd.student_id = fc.student_id', 'left')
            ->join('classes_data c', 'c.class_id = fc.class_id', 'left')
            ->join('section_data sec', 'sec.section_id = fc.section_id', 'left')
            ->where('fc.tenant_id', $this->getTenantId())
            ->where('fc.month', $month);

        if ($classId) {
            $builder->where('fc.class_id', $classId);
        }
        if ($sectionId) {
            $builder->where('fc.section_id', $sectionId);
        }
        if ($status) {
            // FIX: Support comma-separated multiple statuses (e.g. "Pending,Overdue")
            // Previously used ->where('fc.status', $status) which generated:
            //   WHERE status = 'Pending,Overdue'  ← matches nothing
            // Now uses whereIn() so it generates:
            //   WHERE status IN ('Pending','Overdue')  ← correct
            $statuses = array_map('trim', explode(',', $status));
            if (count($statuses) === 1) {
                $builder->where('fc.status', $statuses[0]);
            } else {
                $builder->whereIn('fc.status', $statuses);
            }
        }
        if ($challanNum) {
            $builder->like('fc.challan_number', $challanNum, 'both');
        }

        return $builder->orderBy('sd.student_name', 'ASC')->get()->getResultArray();
    }

    public function getChallan(int $challanId): ?array
    {
        return $this->db->query(
            "SELECT fc.*, sd.student_name, sd.reg_num, sd.roll_num,
                    sd.father_name, sd.fath_cnic, sd.fath_num, sd.whatsapp_num,
                    sd.st_address, c.class_name, sec.sec_name,
                    ba.bank_name, ba.account_num, ba.account_title
             FROM fee_challans fc
             JOIN student_data sd ON sd.student_id = fc.student_id
             LEFT JOIN classes_data c ON c.class_id = fc.class_id
             LEFT JOIN section_data sec ON sec.section_id = fc.section_id
             LEFT JOIN bank_account ba ON ba.bank_dbid = fc.bank_dbid
             WHERE fc.challan_id = ? AND fc.tenant_id = ?",
            [$challanId, $this->getTenantId()]
        )->getRowArray();
    }

    public function getChallanDetails(int $challanId): array
    {
        return $this->db->query(
            "SELECT fcd.*, ft.ftype_name, fdt.disc_type_name
             FROM fee_challan_details fcd
             JOIN fee_type ft ON ft.fee_type_id = fcd.fee_type_id
             LEFT JOIN fee_discount_type fdt ON fdt.fee_disc_type_id = fcd.disc_type_id
             WHERE fcd.challan_id = ? AND fcd.tenant_id = ?
             ORDER BY ft.fee_type_id ASC",
            [$challanId, $this->getTenantId()]
        )->getResultArray();
    }

    public function cancelChallan(int $challanId, string $reason): bool
    {
        return (bool) $this->db->table('fee_challans')
            ->where('challan_id', $challanId)
            ->where('tenant_id', $this->getTenantId())
            ->update([
                'status'  => 'Cancelled',
                'remarks' => $reason,
            ]);
    }

    public function getChallanStatus(int $challanId): ?array
    {
        return $this->db->table('fee_challans')
            ->select('status')
            ->where('challan_id', $challanId)
            ->where('tenant_id', $this->getTenantId())
            ->get()
            ->getRowArray();
    }

    public function getOutstanding(int $classId): array
    {
        $builder = $this->db->table('fee_challans fc')
            ->select("sd.student_name, sd.reg_num, sd.father_name, sd.fath_num,
                      c.class_name, sec.sec_name,
                      COUNT(fc.challan_id) AS pending_challans,
                      SUM(fc.net_payable) AS total_outstanding")
            ->join('student_data sd', 'sd.student_id = fc.student_id', 'left')
            ->join('classes_data c', 'c.class_id = fc.class_id', 'left')
            ->join('section_data sec', 'sec.section_id = fc.section_id', 'left')
            ->whereIn('fc.status', ['Pending', 'Overdue', 'Partial'])
            ->where('fc.tenant_id', $this->getTenantId())
            ->groupBy('fc.student_id')
            ->orderBy('total_outstanding', 'DESC');

        if ($classId) {
            $builder->where('fc.class_id', $classId);
        }

        return $builder->get()->getResultArray();
    }
	
	 public function getDefaultersForReminder(
        int    $tenantId,
        string $month,
        int    $classId   = 0,
        int    $sectionId = 0
    ): array {
        $builder = $this->db->table('fee_challans fc')
            ->select("fc.challan_id, fc.challan_number, fc.month, fc.net_payable,
                      fc.due_date, fc.status,
                      sd.student_id, sd.student_name, sd.reg_num, sd.father_name,
                      sd.fath_num, sd.whatsapp_num,
                      c.class_name, sec.sec_name,
                      (SELECT COALESCE(SUM(fp.amount_paid), 0)
                       FROM fee_payments fp
                       WHERE fp.challan_id = fc.challan_id) AS paid_amount")
            ->join('student_data sd',  'sd.student_id  = fc.student_id',  'left')
            ->join('classes_data c',   'c.class_id     = sd.class_id',    'left')
            ->join('section_data sec', 'sec.section_id = sd.section_id',  'left')
            ->where('fc.tenant_id', $tenantId)
            ->whereIn('fc.status', ['Pending', 'Overdue', 'Partial'])
            ->where('fc.month', $month)
            ->orderBy('sd.student_name', 'ASC');
 
        if ($classId)   $builder->where('fc.class_id',   $classId);
        if ($sectionId) $builder->where('fc.section_id', $sectionId);
 
        return $builder->get()->getResultArray();
    }
 
    /**
     * Fetch a single challan with its student, class, and section details.
     * Used to build personalised reminder messages.
     *
     * Used by: CommunicationCont::SendReminders()
     */
    public function getChallanWithStudent(int $challanId, int $tenantId): ?array
    {
        return $this->db->query(
            "SELECT fc.*, sd.student_name, sd.father_name, sd.fath_num, sd.whatsapp_num,
                    c.class_name, sec.sec_name
             FROM fee_challans fc
             JOIN student_data sd ON sd.student_id = fc.student_id
             LEFT JOIN classes_data c   ON c.class_id     = sd.class_id
             LEFT JOIN section_data sec ON sec.section_id = sd.section_id
             WHERE fc.challan_id = ? AND fc.tenant_id = ?",
            [$challanId, $tenantId]
        )->getRowArray() ?: null;
    }
	
	
	
	
	
	
}