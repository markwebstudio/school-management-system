<?php

namespace App\Models;

class StudentDocumentModel extends TenantModel
{
    protected $table      = 'student_documents';
    protected $primaryKey = 'doc_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'student_id', 'doc_type', 'doc_title', 'doc_file',
        'doc_notes', 'is_verified', 'uploaded_by', 'verified_by', 'verified_at',
    ];

    public function getDocumentsByStudent(int $studentId): array
    {
        return $this->db->query(
            "SELECT d.*, u.full_name AS uploader_name, v.full_name AS verifier_name
             FROM student_documents d
             LEFT JOIN users u ON u.user_id = d.uploaded_by
             LEFT JOIN users v ON v.user_id = d.verified_by
             WHERE d.student_id = ? AND d.tenant_id = ?
             ORDER BY d.created_at DESC",
            [$studentId, $this->getTenantId()]
        )->getResultArray();
    }

    public function insertDocument(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function getDocumentById(int $docId): ?array
    {
        return $this->where('doc_id', $docId)->first();
    }

    public function verifyDocument(int $docId, int $userId): bool
    {
        return (bool) $this->update($docId, [
            'is_verified' => 1,
            'verified_by' => $userId,
            'verified_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function deleteDocument(int $docId): bool
    {
        return (bool) $this->delete($docId);
    }
}
