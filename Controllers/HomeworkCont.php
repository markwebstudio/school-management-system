<?php

namespace App\Controllers;

use App\Models\HomeworkModel;
use App\Models\HomeworkSubmissionModel;
use App\Models\classesModel;
use App\Models\sectionsModel;
use App\Models\subjectsModel;
use App\Models\HrStaffModel;
use App\Models\schoolRegModel;
use App\Models\studentModel;
use App\Services\AuditLogger;
use App\Services\WhatsAppNotificationService;

/**
 * HomeworkCont — Admin / Teacher Homework Management
 * CHANGED: Added WA parent notification on homework creation.
 * File: app/Controllers/HomeworkCont.php
 */
class HomeworkCont extends BaseController
{
    protected HomeworkModel           $hwModel;
    protected HomeworkSubmissionModel $subModel;
    protected classesModel            $classModel;
    protected sectionsModel           $sectionModel;
    protected subjectsModel           $subjectModel;
    protected HrStaffModel            $staffModel;
    protected schoolRegModel          $schoolModel;
    protected studentModel            $studentModel;

    public function __construct()
    {
        $this->hwModel      = new HomeworkModel();
        $this->subModel     = new HomeworkSubmissionModel();
        $this->classModel   = new classesModel();
        $this->sectionModel = new sectionsModel();
        $this->subjectModel = new subjectsModel();
        $this->staffModel   = new HrStaffModel();
        $this->schoolModel  = new schoolRegModel();
        $this->studentModel = new studentModel();
        helper(['url', 'general']);
    }

    public function Manage()
    {
        return view('homework/manage_homework', [
            'title'    => 'Homework Management',
            'classes'  => $this->classModel->getActiveClasses(),
            'subjects' => $this->subjectModel->getActiveSubjects(),
        ]);
    }

    public function GetHomework()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $classId   = (int) ($this->request->getGet('class_id')   ?? 0);
        $sectionId = (int) ($this->request->getGet('section_id') ?? 0);
        $from      = $this->request->getGet('from') ?? date('Y-m-01');
        $to        = $this->request->getGet('to')   ?? date('Y-m-d');
        return $this->response->setJSON(['status' => true, 'data' => $this->hwModel->getAdminList($classId, $sectionId, $from, $to)]);
    }

    public function SaveHomework()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $homeworkId  = (int) ($this->request->getPost('homework_id') ?? 0);
        $classId     = (int) ($this->request->getPost('class_id')    ?? 0);
        $sectionId   = (int) ($this->request->getPost('section_id')  ?? 0) ?: null;
        $subjectId   = (int) ($this->request->getPost('subject_id')  ?? 0);
        $title       = trim($this->request->getPost('title')         ?? '');
        $description = trim($this->request->getPost('description')   ?? '');
        $assignedDate= trim($this->request->getPost('assigned_date') ?? date('Y-m-d'));
        $dueDate     = trim($this->request->getPost('due_date')      ?? '');
        $userId      = (int) session()->get('user_id');

        if (! $classId)   return $this->jsonError('Class is required.');
        if (! $subjectId) return $this->jsonError('Subject is required.');
        if (! $title)     return $this->jsonError('Title is required.');
        if (! $dueDate)   return $this->jsonError('Due date is required.');
        if ($dueDate < $assignedDate) return $this->jsonError('Due date cannot be before assigned date.');

        $staffId = null;
        if (session()->get('role') === 'teacher') {
            $staffRow = $this->staffModel->where('user_id', $userId)->first();
            $staffId  = $staffRow ? (int) $staffRow['staff_id'] : null;
        }

        $attachment = null;
        $file       = $this->request->getFile('attachment');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $allowed = ['pdf','doc','docx','jpg','jpeg','png','mp4'];
            if (! in_array(strtolower($file->getClientExtension()), $allowed))
                return $this->jsonError('Invalid file type. Allowed: PDF, DOC, DOCX, JPG, PNG, MP4.');
            if ($file->getSize() > 5 * 1024 * 1024)
                return $this->jsonError('File size must not exceed 5 MB.');
            $newName = $file->getRandomName();
            $file->move(WRITEPATH . 'uploads/homework/', $newName);
            $attachment = $newName;
        }

        $data = compact('classId','sectionId','subjectId','staffId','assignedDate','dueDate','title','description');
        $data = [
            'class_id'      => $classId,
            'section_id'    => $sectionId,
            'subject_id'    => $subjectId,
            'staff_id'      => $staffId,
            'assigned_date' => $assignedDate,
            'due_date'      => $dueDate,
            'title'         => $title,
            'description'   => $description,
            'created_by'    => $userId,
        ];
        if ($attachment) $data['attachment'] = $attachment;

        if ($homeworkId) {
            $this->hwModel->where('homework_id', $homeworkId)->update($data);
            AuditLogger::log('Homework', 'update', $homeworkId, null, "Updated: {$title}");
            return $this->response->setJSON(['status' => true, 'message' => 'Homework updated.']);
        }

        $newId = $this->hwModel->createWithSubmissions($data);
        AuditLogger::log('Homework', 'create', $newId, null, "Created: {$title} | Class #{$classId}");

        // ── WA notifications to parents (fire-and-forget) ─────────────────────
        $this->notifyParentsHw($newId, $data);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Homework assigned and students notified.',
            'id'      => $newId,
        ]);
    }

    public function DeleteHomework()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id = (int) ($this->request->getPost('homework_id') ?? 0);
        if (! $id) return $this->jsonError('ID required.');
        $this->hwModel->softDelete($id);
        AuditLogger::log('Homework', 'delete', $id, null, 'Soft deleted');
        return $this->response->setJSON(['status' => true, 'message' => 'Homework deleted.']);
    }

    public function GetSubmissions(int $homeworkId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $hw = $this->hwModel->getWithSubmissions($homeworkId);
        if (! $hw) return $this->jsonError('Homework not found.', 404);
        return $this->response->setJSON(['status' => true, 'homework' => $hw]);
    }

    private function notifyParentsHw(int $hwId, array $hwData): void
    {
        try {
            $db        = \Config\Database::connect();
            $tenantId  = (int) session()->get('tenant_id');
            $classId   = (int) $hwData['class_id'];
            $sectionId = (int) ($hwData['section_id'] ?? 0);

            $q      = "SELECT sd.student_id, sd.student_name, sd.father_name,
                              sd.whatsapp_num, sd.fath_num, c.class_name
                       FROM student_data sd
                       LEFT JOIN classes_data c ON c.class_id=sd.class_id
                       WHERE sd.class_id=? AND sd.tenant_id=? AND sd.st_status=1";
            $params = [$classId, $tenantId];
            if ($sectionId) { $q .= ' AND sd.section_id=?'; $params[] = $sectionId; }

            $students = $db->query($q, $params)->getResultArray();

            $subRow      = $db->query("SELECT subj_name FROM subjects_data WHERE subject_id=? LIMIT 1",
                               [$hwData['subject_id']])->getRowArray();
            $hw          = array_merge($hwData, [
                'homework_id'  => $hwId,
                'subject_name' => $subRow['subj_name'] ?? '',
            ]);

            $sent = [];
            foreach ($students as $student) {
                $phone = $student['whatsapp_num'] ?: ($student['fath_num'] ?? '');
                if (empty($phone) || isset($sent[$phone])) continue;
                $sent[$phone] = true;
                WhatsAppNotificationService::homeworkAssigned($hw, $student, $phone);
            }
        } catch (\Throwable $e) {
            log_message('error', '[HomeworkCont::notifyParentsHw] ' . $e->getMessage());
        }
    }

    private function jsonError(string $msg, int $code = 400)
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => false, 'message' => $msg]);
    }
}