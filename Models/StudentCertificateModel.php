<?php

namespace App\Models;

class StudentCertificateModel extends TenantModel
{
    protected $table      = 'student_certificates';
    protected $primaryKey = 'cert_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'student_id', 'cert_type', 'cert_number',
        'issue_date', 'reason', 'remarks', 'issued_by', 'printed_at',
    ];

    public function getAllCertificates(): array
    {
        return $this->db->query(
            "SELECT sc.*, sd.student_name, sd.reg_num, sd.father_name,
                    c.class_name,
                    u.full_name AS issued_by_name
             FROM student_certificates sc
             JOIN student_data sd ON sd.student_id = sc.student_id
             LEFT JOIN classes_data c ON c.class_id = sd.class_id
             LEFT JOIN users u ON u.user_id = sc.issued_by
             WHERE sc.tenant_id = ?
             ORDER BY sc.created_at DESC",
            [$this->getTenantId()]
        )->getResultArray();
    }

    public function getLastCertificateNumber(string $certType): ?string
    {
        $row = $this->db->query(
            "SELECT cert_number FROM student_certificates
             WHERE tenant_id = ? AND cert_type = ?
             ORDER BY cert_id DESC LIMIT 1",
            [$this->getTenantId(), $certType]
        )->getRowArray();

        return $row['cert_number'] ?? null;
    }

    public function issueCertificate(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function getCertificateById(int $certId): ?array
    {
        return $this->db->query(
            "SELECT sc.*, sd.student_name, sd.reg_num, sd.roll_num,
                    sd.father_name, sd.fath_cnic, sd.fath_num,
                    sd.date_birth, sd.admisn_date, sd.disch_date,
                    sd.b_form, sd.religion_id, sd.gender_id,
                    sd.st_address, sd.whatsapp_num, sd.class_id, sd.section_id,
                    c.class_name,
                    u.full_name AS issued_by_name
             FROM student_certificates sc
             JOIN student_data sd ON sd.student_id = sc.student_id
             LEFT JOIN classes_data c ON c.class_id = sd.class_id
             LEFT JOIN users u ON u.user_id = sc.issued_by
             WHERE sc.cert_id = ? AND sc.tenant_id = ?",
            [$certId, $this->getTenantId()]
        )->getRowArray();
    }

    public function markPrinted(int $certId): bool
    {
        return (bool) $this->update($certId, [
            'printed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function deleteCertificate(int $certId): bool
    {
        return (bool) $this->delete($certId);
    }
}
