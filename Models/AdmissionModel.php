<?php

namespace App\Models;

/**
 * AdmissionModel — Online admission applications.
 * File: app/Models/AdmissionModel.php
 */
class AdmissionModel extends TenantModel
{
    protected $table      = 'admission_applications';
    protected $primaryKey = 'application_id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id','app_number','academic_year','status',
        'student_name','date_birth','gender','applying_class',
        'father_name','father_cnic','father_phone','mother_name',
        'whatsapp_num','email','address','prev_school','prev_grade',
        'prev_percentage','notes','admin_remarks','test_score',
        'test_date','interview_date','converted_student_id',
        'converted_at','converted_by','submitted_at','reviewed_by','ip_address',
    ];

    // ── Application CRUD ──────────────────────────────────────────────────────

    public function getAll(string $status = '', int $classId = 0, string $search = ''): array
    {
        $q = $this->db->table('admission_applications a')
            ->select('a.*, c.class_name')
            ->join('classes_data c','c.class_id=a.applying_class','left')
            ->where('a.tenant_id', $this->getTenantId())
            ->orderBy('a.submitted_at','DESC');

        if ($status)  $q->where('a.status',  $status);
        if ($classId) $q->where('a.applying_class', $classId);
        if ($search) {
            $s = $this->db->escapeLikeString($search);
            $q->groupStart()
              ->like('a.student_name',$s)
              ->orLike('a.app_number',$s)
              ->orLike('a.father_phone',$s)
              ->groupEnd();
        }
        return $q->get()->getResultArray();
    }

    public function getById(int $id): ?array
    {
        $app = $this->find($id);
        if (!$app) return null;
        $app['documents'] = $this->db->table('admission_documents')
            ->where('application_id',$id)->where('tenant_id',$this->getTenantId())
            ->get()->getResultArray();
        return $app;
    }

    /** Generate unique application number: ADM-2025-00042 */
    public function generateAppNumber(): string
    {
        $year = date('Y');
        $last = $this->db->query(
            "SELECT app_number FROM admission_applications
             WHERE tenant_id=? AND app_number LIKE ?
             ORDER BY application_id DESC LIMIT 1",
            [$this->getTenantId(), "ADM-{$year}-%"]
        )->getRowArray();

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last['app_number']);
            $seq   = (int)($parts[2] ?? 0) + 1;
        }
        return sprintf('ADM-%s-%05d', $year, $seq);
    }

    public function submit(array $data): int
    {
        $data['tenant_id']    = $this->getTenantId();
        $data['app_number']   = $this->generateAppNumber();
        $data['status']       = 'submitted';
        $data['submitted_at'] = date('Y-m-d H:i:s');
        $data['ip_address']   = service('request')->getIPAddress();
        return (int) $this->insert($data);
    }

    public function updateStatus(int $id, string $status, string $remarks = '', int $byUserId = 0): bool
    {
        $data = ['status' => $status, 'admin_remarks' => $remarks, 'reviewed_by' => $byUserId ?: null];
        if ($status === 'admitted') {
            $data['converted_at'] = date('Y-m-d H:i:s');
            $data['converted_by'] = $byUserId;
        }
        return $this->update($id, $data);
    }

    public function convertToStudent(int $applicationId, int $studentId, int $byUserId): void
    {
        $this->update($applicationId, [
            'status'               => 'admitted',
            'converted_student_id' => $studentId,
            'converted_at'         => date('Y-m-d H:i:s'),
            'converted_by'         => $byUserId,
        ]);
    }

    public function addDocument(int $applicationId, string $docType, string $filePath, string $fileName): void
    {
        $this->db->table('admission_documents')->insert([
            'application_id' => $applicationId,
            'tenant_id'      => $this->getTenantId(),
            'doc_type'       => $docType,
            'file_path'      => $filePath,
            'file_name'      => $fileName,
            'uploaded_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    // ── Stats ─────────────────────────────────────────────────────────────────

    public function getDashboardStats(): array
    {
        $tid = $this->getTenantId();
        $row = $this->db->query("
            SELECT
                COUNT(*) AS total,
                COUNT(CASE WHEN status='submitted'   THEN 1 END) AS submitted,
                COUNT(CASE WHEN status='reviewing'   THEN 1 END) AS reviewing,
                COUNT(CASE WHEN status='shortlisted' THEN 1 END) AS shortlisted,
                COUNT(CASE WHEN status='admitted'    THEN 1 END) AS admitted,
                COUNT(CASE WHEN status='rejected'    THEN 1 END) AS rejected,
                COUNT(CASE WHEN status='draft'       THEN 1 END) AS drafts
            FROM admission_applications WHERE tenant_id=?
        ", [$tid])->getRowArray();
        return $row ?: [];
    }
}