<?php

namespace App\Controllers;

use App\Models\studentModel;
use App\Models\StudentDocumentModel;

/**
 * StudentDocumentCont
 *
 * Handles student document uploads: B-Form, CNIC, results, certificates, etc.
 *
 * Routes:
 *   GET  mws-student-documents              → Manage()
 *   GET  mws-student-documents/(:num)       → GetByStudent()
 *   POST mws-student-documents/upload       → Upload()
 *   POST mws-student-documents/verify       → Verify()
 *   GET  mws-student-documents/download/(:num) → Download()
 *   POST mws-student-documents/delete       → Delete()
 *
 * File path: app/Controllers/StudentDocumentCont.php
 */
class StudentDocumentCont extends BaseController
{
    protected studentModel         $studentModel;
    protected StudentDocumentModel $documentModel;

    protected const DOC_TYPES = [
        'CNIC Copy', 'B-Form Copy', 'Birth Certificate',
        'Previous Result', 'School Leaving Certificate',
        'Medical Certificate', 'Domicile', 'Passport',
        'Photograph', 'Other',
    ];

    protected const UPLOAD_DIR = ROOTPATH . 'public/uploads/student-docs/';

    public function __construct()
    {
        $this->studentModel = new studentModel();
        $this->documentModel = new StudentDocumentModel();
    }

    // ── Main view (student selector + recent uploads list) ────────────────────

    public function Manage()
    {
        return view('student_mngmt/manage_student_documents', [
            'title'    => 'Student Documents',
            'docTypes' => self::DOC_TYPES,
        ]);
    }

    // ── Get documents for a student ───────────────────────────────────────────

    public function GetByStudent(int $studentId = 0)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        // $studentId comes from URI segment (:num) via Routes.php
        if (! $studentId) {
            $studentId = (int) $this->request->getGet('student_id');
        }

        $student   = $this->studentModel->getStudentData($studentId);

        if (! $student) return $this->jsonError('Student not found.');

        $docs = $this->documentModel->getDocumentsByStudent($studentId);

        foreach ($docs as &$doc) {
            $doc['view_url']     = base_url('mws-student-documents/download/' . $doc['doc_id']);
            $doc['file_exists']  = file_exists(self::UPLOAD_DIR . $doc['doc_file']);
            $ext                 = strtolower(pathinfo($doc['doc_file'], PATHINFO_EXTENSION));
            $doc['is_image']     = in_array($ext, ['jpg','jpeg','png','webp']);
            $doc['is_pdf']       = $ext === 'pdf';
        }
        unset($doc);

        return $this->response->setJSON([
            'status'  => true,
            'student' => $student,
            'docs'    => $docs,
        ]);
    }

    // ── Upload document ───────────────────────────────────────────────────────

    public function Upload()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        try {
            $studentId = (int) $this->request->getPost('student_id');
            $docType   = $this->request->getPost('doc_type')  ?? 'Other';
            $docTitle  = trim($this->request->getPost('doc_title') ?? '');
            $docNotes  = trim($this->request->getPost('doc_notes') ?? '');
            $userId    = (int) session()->get('user_id');

            if (! $studentId) return $this->jsonError('Student ID required.');
            if (empty($docTitle)) return $this->jsonError('Document title is required.');

            $file = $this->request->getFile('doc_file');
            if (! $file || ! $file->isValid() || $file->hasMoved()) {
                return $this->jsonError('Please select a valid file to upload.');
            }

            // Validate: max 5MB, allowed types
            if ($file->getSize() > 5 * 1024 * 1024) {
                return $this->jsonError('File size must be less than 5MB.');
            }
            $allowed = ['jpg','jpeg','png','webp','pdf','doc','docx'];
            $ext     = strtolower($file->getClientExtension()); // getClientExtension() is more reliable
            if (empty($ext)) {
                $ext = strtolower(pathinfo($file->getClientFilename(), PATHINFO_EXTENSION));
            }
            if (! in_array($ext, $allowed)) {
                return $this->jsonError('Allowed types: JPG, PNG, PDF, DOC, DOCX. Got: ' . $ext);
            }

            // Create upload directory if it does not exist
            if (! is_dir(self::UPLOAD_DIR)) {
                if (! mkdir(self::UPLOAD_DIR, 0755, true)) {
                    return $this->jsonError('Upload directory could not be created. Please check server permissions.');
                }
            }

            if (! is_writable(self::UPLOAD_DIR)) {
                return $this->jsonError('Upload directory is not writable. Please check server permissions.');
            }

            $newName = 'doc_' . $studentId . '_' . time() . '_' . random_int(1000, 9999) . '.' . $ext;
            $file->move(self::UPLOAD_DIR, $newName);

            $this->documentModel->insertDocument([
                'student_id'  => $studentId,
                'doc_type'    => $docType,
                'doc_title'   => $docTitle,
                'doc_file'    => $newName,
                'doc_notes'   => $docNotes,
                'is_verified' => 0,
                'uploaded_by' => $userId,
            ]);

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Document uploaded successfully.',
            ]);

        } catch (\Throwable $e) {
            log_message('error', '[StudentDocumentCont::Upload] ' . $e->getMessage());
            return $this->jsonError('Upload failed: ' . $e->getMessage());
        }
    }

    // ── Verify document ───────────────────────────────────────────────────────

    public function Verify()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $docId  = (int) $this->request->getPost('doc_id');
        $userId = (int) session()->get('user_id');

        $doc = $this->documentModel->getDocumentById($docId);
        if (! $doc) return $this->jsonError('Document not found.');

        $this->documentModel->verifyDocument($docId, $userId);

        return $this->response->setJSON(['status' => true, 'message' => 'Document verified.']);
    }

    // ── Download / view document ──────────────────────────────────────────────

    public function Download(int $docId)
    {
        $doc = $this->documentModel->getDocumentById($docId);

        if (! $doc) {
            return $this->response->setStatusCode(404)->setBody('Document not found.');
        }

        $filePath = self::UPLOAD_DIR . $doc['doc_file'];
        if (! file_exists($filePath)) {
            return $this->response->setStatusCode(404)->setBody('File not found on disk.');
        }

        $ext  = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf'  => 'application/pdf',
            'jpg','jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            default => 'application/octet-stream',
        };

        // Inline view for images and PDFs, download for others
        $disposition = in_array($ext, ['pdf','jpg','jpeg','png','webp']) ? 'inline' : 'attachment';
        $filename    = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $doc['doc_title']) . '.' . $ext;

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $filename . '"')
            ->setHeader('Content-Length', filesize($filePath))
            ->setBody(file_get_contents($filePath));
    }

    // ── Delete document ───────────────────────────────────────────────────────

    public function Delete()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $docId = (int) $this->request->getPost('doc_id');
        $doc   = $this->documentModel->getDocumentById($docId);

        if (! $doc) return $this->jsonError('Document not found.');

        $filePath = self::UPLOAD_DIR . $doc['doc_file'];
        if (file_exists($filePath)) unlink($filePath);

        $this->documentModel->deleteDocument($docId);

        return $this->response->setJSON(['status' => true, 'message' => 'Document deleted.']);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}