<?php
namespace App\Controllers;

use App\Models\classesModel;
use App\Services\AuditLogger;

class FeeCont extends BaseController
{
    protected classesModel $classModel;

    public function __construct()
    {
        $this->classModel = new classesModel();
    }

    public function index()
    {
        return view('dashboard/index', ['title' => 'Dashboard']);
    }

    // ── Fee Fine Type page ────────────────────────────────────────────────────
    public function Manage_FeeFineType()
    {
        return view('fee_mngmnt/settings/manage_feefinetype', ['title' => 'Manage Fee Fine Type']);
    }

    // ── Remove Fee Discount page ──────────────────────────────────────────────
    public function Manage_RemFeeDiscount()
    {
        $db      = db_connect();
        $tenantId = (int) session()->get('tenant_id');
        $classes  = $this->classModel->getActiveClasses();

        // Build sections map: {class_id: [{id, name}...]}
        $sectionsMap = [];
        foreach ($classes as $c) {
            $secs = $db->table('section_data sec')
                ->select('sec.section_id, sec.sec_name')
                ->join('classes_data cd', "FIND_IN_SET(sec.section_id, cd.class_sec_ids) > 0")
                ->where('cd.class_id', $c['class_id'])
                ->where('sec.tenant_id', $tenantId)
                ->where('sec.sec_status', 1)
                ->get()->getResultArray();
            $sectionsMap[$c['class_id']] = array_map(
                fn($s) => ['id' => $s['section_id'], 'name' => $s['sec_name']],
                $secs
            );
        }

        return view('fee_mngmnt/settings/manage_remfeedisc', [
            'title'       => 'Remove Fee Discount',
            'classes'     => $classes,
            'sectionsMap' => $sectionsMap,
        ]);
    }

    // ── AJAX: Get discount summary by class ───────────────────────────────────
    // GET mws-remove-fee-discount/summary?class_id=N&section_id=N
    public function GetDiscountSummary()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid request.']);
        }

        $db        = db_connect();
        $tenantId  = (int) session()->get('tenant_id');
        $classId   = (int) ($this->request->getGet('class_id')   ?? 0);
        $sectionId = (int) ($this->request->getGet('section_id') ?? 0);

        $builder = $db->table('student_fee_system sfs')
            ->select("
                sd.student_id,
                sd.student_name,
                sd.reg_num,
                sd.gender_id,
                sd.father_name,
                c.class_name,
                sec.sec_name,
                c.class_id,
                sec.section_id,
                COUNT(sfs.fee_system_id)                            AS total_fee_types,
                SUM(CASE WHEN sfs.discount_amt > 0 THEN 1 ELSE 0 END) AS discounted_count,
                SUM(sfs.standard_fee)                               AS total_standard,
                SUM(sfs.discount_amt)                               AS total_discount,
                SUM(sfs.actual_fee)                                 AS total_actual,
                GROUP_CONCAT(
                    CASE WHEN sfs.discount_amt > 0
                    THEN CONCAT(ft.ftype_name,'|',sfs.discount_amt,'|',COALESCE(fdt.disc_type_name,'—'),'|',sfs.fee_system_id)
                    END
                    ORDER BY ft.ftype_name SEPARATOR ';;'
                ) AS discount_details
            ")
            ->join('student_data sd',        'sd.student_id  = sfs.student_id',         'left')
            ->join('classes_data c',          'c.class_id     = sd.class_id',             'left')
            ->join('section_data sec',        'sec.section_id = sd.section_id',           'left')
            ->join('fee_type ft',             'ft.fee_type_id = sfs.fee_type_id',         'left')
            ->join('fee_discount_type fdt',   'fdt.fee_disc_type_id = sfs.disc_type_id', 'left')
            ->where('sfs.tenant_id', $tenantId)
            ->where('sd.st_status', 1)
            ->where('sd.tenant_id', $tenantId);

        if ($classId)   $builder->where('sd.class_id', $classId);
        if ($sectionId) $builder->where('sd.section_id', $sectionId);

        $builder->groupBy('sd.student_id')
                ->orderBy('c.class_id ASC, sec.sec_name ASC, sd.student_name ASC');

        $rows = $builder->get()->getResultArray();

        $data    = [];
        $serial  = 1;

        foreach ($rows as $row) {
            // Only include students with at least one discount
            if ((int)$row['discounted_count'] === 0) continue;

            // Parse GROUP_CONCAT discount_details
            $discountItems = [];
            if (!empty($row['discount_details'])) {
                foreach (explode(';;', $row['discount_details']) as $item) {
                    if (!$item) continue;
                    [$feeName, $discAmt, $discType, $sysId] = explode('|', $item);
                    $discountItems[] = [
                        'fee_system_id' => (int) $sysId,
                        'fee_name'      => $feeName,
                        'discount_amt'  => (int) $discAmt,
                        'disc_type'     => $discType,
                    ];
                }
            }

            $data[] = [
                'serial'           => $serial++,
                'student_id'       => (int) $row['student_id'],
                'student_name'     => $row['student_name'],
                'reg_num'          => $row['reg_num'],
                'gender_id'        => (int) ($row['gender_id'] ?? 1),
                'father_name'      => $row['father_name'] ?? '',
                'class_name'       => $row['class_name'] ?? '—',
                'sec_name'         => $row['sec_name']   ?? '—',
                'class_id'         => (int) $row['class_id'],
                'section_id'       => (int) $row['section_id'],
                'discounted_count' => (int) $row['discounted_count'],
                'total_standard'   => (int) $row['total_standard'],
                'total_discount'   => (int) $row['total_discount'],
                'total_actual'     => (int) $row['total_actual'],
                'discount_items'   => $discountItems,
            ];
        }

        return $this->response->setJSON([
            'status' => true,
            'data'   => $data,
            'total'  => count($data),
        ]);
    }

    // ── AJAX: Remove discounts for specific student or fee_system_ids ─────────
    // POST mws-remove-fee-discount/remove
    public function RemoveDiscount()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid request.']);
        }

        $db        = db_connect();
        $tenantId  = (int) session()->get('tenant_id');
        $userId    = (int) session()->get('user_id');
        $studentId = (int) ($this->request->getPost('student_id') ?? 0);
        $idsRaw    = $this->request->getPost('fee_system_ids');   // array or comma-string

        if (! $studentId) {
            return $this->response->setJSON(['status' => false, 'message' => 'Student ID required.']);
        }

        // Build list of fee_system_ids to reset
        if (is_array($idsRaw) && count($idsRaw)) {
            $ids = array_map('intval', $idsRaw);
        } else {
            // Remove ALL discounts for this student
            $ids = $db->table('student_fee_system')
                ->select('fee_system_id')
                ->where('student_id', $studentId)
                ->where('tenant_id', $tenantId)
                ->where('discount_amt >', 0)
                ->get()->getResultArray();
            $ids = array_column($ids, 'fee_system_id');
        }

        if (empty($ids)) {
            return $this->response->setJSON(['status' => false, 'message' => 'No discounts found to remove.']);
        }

        // Reset: discount_amt = 0, disc_type_id = NULL, actual_fee = standard_fee
        $db->query("
            UPDATE student_fee_system
            SET discount_amt = 0,
                disc_type_id = NULL,
                actual_fee   = standard_fee,
                updated_at   = NOW()
            WHERE fee_system_id IN (" . implode(',', $ids) . ")
              AND tenant_id = ?
        ", [$tenantId]);

        $affected = $db->affectedRows();

        AuditLogger::log(
            'Remove Fee Discount',
            "Removed {$affected} discount(s) for student_id={$studentId}",
            $userId
        );

        return $this->response->setJSON([
            'status'   => true,
            'message'  => "Removed {$affected} discount(s) successfully.",
            'affected' => $affected,
        ]);
    }

    // ── AJAX: Bulk remove discounts for entire class/section ──────────────────
    // POST mws-remove-fee-discount/remove-bulk
    public function RemoveDiscountBulk()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid request.']);
        }

        $db        = db_connect();
        $tenantId  = (int) session()->get('tenant_id');
        $userId    = (int) session()->get('user_id');
        $classId   = (int) ($this->request->getPost('class_id')   ?? 0);
        $sectionId = (int) ($this->request->getPost('section_id') ?? 0);
        $studentIds = $this->request->getPost('student_ids');   // array of student IDs

        if (empty($studentIds) || ! is_array($studentIds)) {
            return $this->response->setJSON(['status' => false, 'message' => 'No students selected.']);
        }

        $ids = implode(',', array_map('intval', $studentIds));

        $db->query("
            UPDATE student_fee_system
            SET discount_amt = 0,
                disc_type_id = NULL,
                actual_fee   = standard_fee,
                updated_at   = NOW()
            WHERE student_id IN ({$ids})
              AND tenant_id  = ?
              AND discount_amt > 0
        ", [$tenantId]);

        $affected = $db->affectedRows();

        AuditLogger::log(
            'Remove Fee Discount Bulk',
            "Bulk removed discounts for " . count($studentIds) . " students (class_id={$classId})",
            $userId
        );

        return $this->response->setJSON([
            'status'   => true,
            'message'  => "Discounts removed for " . count($studentIds) . " student(s). ({$affected} fee rows updated)",
            'affected' => $affected,
        ]);
    }

}