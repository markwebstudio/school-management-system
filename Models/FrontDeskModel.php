<?php

namespace App\Models;

/**
 * FrontDeskModel — All Front Desk DB operations.
 *
 * Extends TenantModel so every query is automatically scoped to the
 * current tenant — no cross-tenant data leaks possible.
 *
 * Covers 4 tables:
 *   fd_visitors       → visitor register
 *   fd_complaints     → complaint register
 *   fd_applications   → applications & forms
 *   fd_gate_log       → daily gate entry/exit log
 *
 * File: app/Models/FrontDeskModel.php
 */
class FrontDeskModel extends TenantModel
{
    // Primary table (used for visitor register — the default CRUD target)
    protected $table      = 'fd_visitors';
    protected $primaryKey = 'visitor_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'visit_date', 'visitor_name', 'visitor_cnic', 'visitor_phone',
        'visitor_type', 'purpose', 'whom_to_meet', 'student_id', 'check_in', 'check_out',
        'id_card_type', 'vehicle_num', 'items_brought', 'items_taken', 'remarks',
        'badge_issued', 'badge_num', 'status', 'created_by',
    ];

    // =========================================================================
    //  VISITOR REGISTER
    // =========================================================================

    public function getVisitors(string $date = '', string $status = '', string $search = ''): array
    {
        $query = $this->db->table('fd_visitors fv')
            ->select('fv.*, sd.student_name, sd.reg_num')
            ->join('student_data sd', 'sd.student_id = fv.student_id', 'left')
            ->where('fv.tenant_id', $this->getTenantId())
            ->orderBy('fv.visit_date', 'DESC')
            ->orderBy('fv.check_in',   'DESC');

        if ($date)   $query->where('fv.visit_date', $date);
        if ($status) $query->where('fv.status', $status);
        if ($search) {
            $s = $this->db->escapeLikeString($search);
            $query->groupStart()
                  ->like('fv.visitor_name', $s)
                  ->orLike('fv.visitor_phone', $s)
                  ->orLike('fv.purpose', $s)
                  ->orLike('fv.visitor_cnic', $s)
                  ->groupEnd();
        }

        return $query->get()->getResultArray();
    }

    public function getVisitor(int $id): ?array
    {
        return $this->db->table('fd_visitors fv')
            ->select('fv.*, sd.student_name, sd.reg_num')
            ->join('student_data sd', 'sd.student_id = fv.student_id', 'left')
            ->where('fv.visitor_id', $id)
            ->where('fv.tenant_id',  $this->getTenantId())
            ->get()->getRowArray() ?: null;
    }

    public function saveVisitor(array $data, int $id = 0): int|bool
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($id) {
            return (bool) $this->db->table('fd_visitors')
                ->where('visitor_id', $id)
                ->where('tenant_id', $this->getTenantId())
                ->update($data);
        }
        $data['created_by'] = session()->get('user_id') ?? 0;
        $this->db->table('fd_visitors')->insert($data);
        return $this->db->insertID();
    }

    public function checkOutVisitor(int $id, string $checkOut): bool
    {
        return (bool) $this->db->table('fd_visitors')
            ->where('visitor_id', $id)
            ->where('tenant_id',  $this->getTenantId())
            ->update(['check_out' => $checkOut, 'status' => 'Checked Out']);
    }

    public function deleteVisitor(int $id): bool
    {
        return (bool) $this->db->table('fd_visitors')
            ->where('visitor_id', $id)
            ->where('tenant_id',  $this->getTenantId())
            ->delete();
    }

    public function getVisitorStats(string $date): array
    {
        $row = $this->db->query(
            "SELECT
               COUNT(*) AS total,
               SUM(status='Checked In')  AS checked_in,
               SUM(status='Checked Out') AS checked_out,
               SUM(status='Cancelled')   AS cancelled
             FROM fd_visitors
             WHERE tenant_id = ? AND visit_date = ?",
            [$this->getTenantId(), $date]
        )->getRowArray();
        return $row ?: ['total'=>0,'checked_in'=>0,'checked_out'=>0,'cancelled'=>0];
    }

    // =========================================================================
    //  COMPLAINT REGISTER
    // =========================================================================

    public function getNextComplaintNum(): string
    {
        $row = $this->db->query(
            "SELECT MAX(CAST(SUBSTRING_INDEX(complaint_num, '-', -1) AS UNSIGNED)) AS last
             FROM fd_complaints WHERE tenant_id = ?",
            [$this->getTenantId()]
        )->getRowArray();
        return 'CMP-' . date('Y') . '-' . str_pad(((int)($row['last'] ?? 0)) + 1, 5, '0', STR_PAD_LEFT);
    }

    public function getComplaints(array $filters = []): array
    {
        $query = $this->db->table('fd_complaints fc')
            ->select('fc.*, sd.student_name, sd.reg_num, u.full_name AS resolved_by_name')
            ->join('student_data sd', 'sd.student_id = fc.student_id', 'left')
            ->join('users u',         'u.user_id = fc.resolved_by',     'left')
            ->where('fc.tenant_id', $this->getTenantId())
            ->orderBy('fc.complaint_date', 'DESC')
            ->orderBy('fc.complaint_id',   'DESC');

        if (! empty($filters['status']))   $query->where('fc.status', $filters['status']);
        if (! empty($filters['category'])) $query->where('fc.category', $filters['category']);
        if (! empty($filters['priority'])) $query->where('fc.priority', $filters['priority']);
        if (! empty($filters['date_from']))$query->where('fc.complaint_date >=', $filters['date_from']);
        if (! empty($filters['date_to']))  $query->where('fc.complaint_date <=', $filters['date_to']);
        if (! empty($filters['search'])) {
            $s = $this->db->escapeLikeString($filters['search']);
            $query->groupStart()
                  ->like('fc.complainant_name', $s)
                  ->orLike('fc.subject', $s)
                  ->orLike('fc.complaint_num', $s)
                  ->groupEnd();
        }

        return $query->get()->getResultArray();
    }

    public function getComplaint(int $id): ?array
    {
        return $this->db->table('fd_complaints fc')
            ->select('fc.*, sd.student_name, sd.reg_num, u.full_name AS resolved_by_name')
            ->join('student_data sd', 'sd.student_id = fc.student_id', 'left')
            ->join('users u',         'u.user_id = fc.resolved_by',     'left')
            ->where('fc.complaint_id', $id)
            ->where('fc.tenant_id',    $this->getTenantId())
            ->get()->getRowArray() ?: null;
    }

    public function saveComplaint(array $data, int $id = 0): int|bool
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($id) {
            return (bool) $this->db->table('fd_complaints')
                ->where('complaint_id', $id)
                ->where('tenant_id',    $this->getTenantId())
                ->update($data);
        }
        $data['complaint_num'] = $this->getNextComplaintNum();
        $data['created_by']    = session()->get('user_id') ?? 0;
        $this->db->table('fd_complaints')->insert($data);
        return $this->db->insertID();
    }

    public function resolveComplaint(int $id, string $actionTaken, ?int $resolvedBy): bool
    {
        return (bool) $this->db->table('fd_complaints')
            ->where('complaint_id', $id)
            ->where('tenant_id',    $this->getTenantId())
            ->update([
                'action_taken' => $actionTaken,
                'resolved_by'  => $resolvedBy,
                'resolved_at'  => date('Y-m-d H:i:s'),
                'status'       => 'Resolved',
            ]);
    }

    public function deleteComplaint(int $id): bool
    {
        return (bool) $this->db->table('fd_complaints')
            ->where('complaint_id', $id)
            ->where('tenant_id',    $this->getTenantId())
            ->delete();
    }

    public function getComplaintStats(): array
    {
        $rows = $this->db->query(
            "SELECT status, COUNT(*) AS cnt
             FROM fd_complaints
             WHERE tenant_id = ?
             GROUP BY status",
            [$this->getTenantId()]
        )->getResultArray();

        $stats = ['Open'=>0,'In Progress'=>0,'Resolved'=>0,'Closed'=>0,'Dismissed'=>0,'total'=>0];
        foreach ($rows as $r) {
            $stats[$r['status']] = (int) $r['cnt'];
            $stats['total']     += (int) $r['cnt'];
        }
        return $stats;
    }

    // =========================================================================
    //  APPLICATIONS & FORMS
    // =========================================================================

    public function getNextAppNum(): string
    {
        $row = $this->db->query(
            "SELECT MAX(CAST(SUBSTRING_INDEX(app_num, '-', -1) AS UNSIGNED)) AS last
             FROM fd_applications WHERE tenant_id = ?",
            [$this->getTenantId()]
        )->getRowArray();
        return 'APP-' . date('Y') . '-' . str_pad(((int)($row['last'] ?? 0)) + 1, 5, '0', STR_PAD_LEFT);
    }

    public function getApplications(array $filters = []): array
    {
        $query = $this->db->table('fd_applications fa')
            ->select('fa.*, sd.student_name, sd.reg_num, u.full_name AS processed_by_name')
            ->join('student_data sd', 'sd.student_id = fa.student_id', 'left')
            ->join('users u',         'u.user_id = fa.processed_by',   'left')
            ->where('fa.tenant_id', $this->getTenantId())
            ->orderBy('fa.app_date', 'DESC')
            ->orderBy('fa.application_id', 'DESC');

        if (! empty($filters['status']))    $query->where('fa.status', $filters['status']);
        if (! empty($filters['form_type'])) $query->where('fa.form_type', $filters['form_type']);
        if (! empty($filters['date_from'])) $query->where('fa.app_date >=', $filters['date_from']);
        if (! empty($filters['date_to']))   $query->where('fa.app_date <=', $filters['date_to']);
        if (! empty($filters['search'])) {
            $s = $this->db->escapeLikeString($filters['search']);
            $query->groupStart()
                  ->like('fa.applicant_name', $s)
                  ->orLike('fa.app_num', $s)
                  ->orLike('fa.applicant_phone', $s)
                  ->groupEnd();
        }
        return $query->get()->getResultArray();
    }

    public function getApplication(int $id): ?array
    {
        return $this->db->table('fd_applications fa')
            ->select('fa.*, sd.student_name, sd.reg_num, u.full_name AS processed_by_name')
            ->join('student_data sd', 'sd.student_id = fa.student_id', 'left')
            ->join('users u',         'u.user_id = fa.processed_by',   'left')
            ->where('fa.application_id', $id)
            ->where('fa.tenant_id',       $this->getTenantId())
            ->get()->getRowArray() ?: null;
    }

    public function saveApplication(array $data, int $id = 0): int|bool
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($id) {
            return (bool) $this->db->table('fd_applications')
                ->where('application_id', $id)
                ->where('tenant_id',      $this->getTenantId())
                ->update($data);
        }
        $data['app_num']    = $this->getNextAppNum();
        $data['created_by'] = session()->get('user_id') ?? 0;
        $this->db->table('fd_applications')->insert($data);
        return $this->db->insertID();
    }

    public function updateApplicationStatus(int $id, string $status, ?int $userId = null): bool
    {
        $data = ['status' => $status];
        if ($status === 'Ready' || $status === 'Approved') {
            $data['processed_by'] = $userId ?? session()->get('user_id');
            $data['processed_at'] = date('Y-m-d H:i:s');
        }
        if ($status === 'Collected') {
            $data['collected_at'] = date('Y-m-d H:i:s');
        }
        return (bool) $this->db->table('fd_applications')
            ->where('application_id', $id)
            ->where('tenant_id',      $this->getTenantId())
            ->update($data);
    }

    public function deleteApplication(int $id): bool
    {
        return (bool) $this->db->table('fd_applications')
            ->where('application_id', $id)
            ->where('tenant_id',      $this->getTenantId())
            ->delete();
    }

    // =========================================================================
    //  GATE LOG
    // =========================================================================

    public function getGateLog(string $date, string $personType = '', string $search = ''): array
    {
        $query = $this->db->table('fd_gate_log gl')
            ->select('gl.*')
            ->where('gl.tenant_id', $this->getTenantId())
            ->where('gl.log_date',  $date)
            ->orderBy('gl.entry_time', 'DESC');

        if ($personType) $query->where('gl.person_type', $personType);
        if ($search) {
            $s = $this->db->escapeLikeString($search);
            $query->groupStart()
                  ->like('gl.person_name', $s)
                  ->orLike('gl.person_ref', $s)
                  ->orLike('gl.vehicle_num', $s)
                  ->groupEnd();
        }
        return $query->get()->getResultArray();
    }

    public function saveGateEntry(array $data, int $id = 0): int|bool
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($id) {
            return (bool) $this->db->table('fd_gate_log')
                ->where('log_id',    $id)
                ->where('tenant_id', $this->getTenantId())
                ->update($data);
        }
        $data['marked_by'] = session()->get('user_id') ?? 0;
        $this->db->table('fd_gate_log')->insert($data);
        return $this->db->insertID();
    }


    public function getGateEntry(int $id): ?array
    {
        return $this->db->table('fd_gate_log')
            ->where('log_id',    $id)
            ->where('tenant_id', $this->getTenantId())
            ->get()->getRowArray() ?: null;
    }

    public function markGateExit(int $id, string $exitTime): bool
    {
        return (bool) $this->db->table('fd_gate_log')
            ->where('log_id',    $id)
            ->where('tenant_id', $this->getTenantId())
            ->update(['exit_time' => $exitTime]);
    }

    public function deleteGateEntry(int $id): bool
    {
        return (bool) $this->db->table('fd_gate_log')
            ->where('log_id',    $id)
            ->where('tenant_id', $this->getTenantId())
            ->delete();
    }

    public function getGateStats(string $date): array
    {
        $row = $this->db->query(
            "SELECT
               COUNT(*) AS total,
               SUM(person_type='Student')  AS students,
               SUM(person_type='Staff')    AS staff,
               SUM(person_type='Visitor')  AS visitors,
               SUM(person_type='Vehicle')  AS vehicles,
               SUM(exit_time IS NULL)      AS still_inside
             FROM fd_gate_log
             WHERE tenant_id = ? AND log_date = ?",
            [$this->getTenantId(), $date]
        )->getRowArray();

        return $row ?: ['total'=>0,'students'=>0,'staff'=>0,'visitors'=>0,'vehicles'=>0,'still_inside'=>0];
    }
}