<?php

namespace App\Controllers\Api;

use App\Models\HomeworkModel;
use App\Models\HomeworkSubmissionModel;
use App\Services\AuditLogger;

/**
 * HomeworkApiController — REST endpoints for homework data.
 *
 * Required scopes:
 *   homework:read   — list + get
 *   homework:write  — create / update / delete submissions
 *
 * Endpoints:
 *   GET  api/v1/homework                          → list (filter by class/section/date)
 *   GET  api/v1/homework/{id}                     → single homework with submission summary
 *   POST api/v1/homework                          → create homework (write scope)
 *   GET  api/v1/homework/{id}/submissions         → all student submissions for a hw
 *   POST api/v1/homework/submissions/mark         → mark done / late / pending (write scope)
 *
 * Query params (list):
 *   class_id    int     required
 *   section_id  int     optional
 *   from        date    YYYY-MM-DD  (default first day of current month)
 *   to          date    YYYY-MM-DD  (default today)
 *   page, per_page
 *
 * File: app/Controllers/Api/HomeworkApiController.php
 */
class HomeworkApiController extends BaseApiController
{
    protected HomeworkModel           $hwModel;
    protected HomeworkSubmissionModel $subModel;

    public function __construct()
    {
        $this->hwModel  = new HomeworkModel();
        $this->subModel = new HomeworkSubmissionModel();
    }

    // ── GET /api/v1/homework ─────────────────────────────────────────────────

    public function index()
    {
        $classId   = (int) ($this->request->getGet('class_id')   ?? 0);
        $sectionId = (int) ($this->request->getGet('section_id') ?? 0);
        $from      = $this->request->getGet('from') ?? date('Y-m-01');
        $to        = $this->request->getGet('to')   ?? date('Y-m-d');

        if (! $classId) {
            return $this->badRequest('class_id is required.');
        }

        $list = $this->hwModel->getAdminList($classId, $sectionId, $from, $to);

        return $this->ok($list, [
            'class_id'   => $classId,
            'section_id' => $sectionId,
            'from'       => $from,
            'to'         => $to,
            'count'      => count($list),
        ]);
    }

    // ── GET /api/v1/homework/{id} ────────────────────────────────────────────

    public function show(int $id)
    {
        $hw = $this->hwModel->getWithSubmissions($id);
        if (! $hw) return $this->notFound("Homework #{$id} not found.");

        // Attach submission summary
        $hw['submission_summary'] = $this->subModel->getSummaryByHomework($id);

        return $this->ok($hw);
    }

    // ── POST /api/v1/homework ────────────────────────────────────────────────

    public function create()
    {
        if (! $this->hasScope('homework:write')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'error'   => ['code' => 403, 'message' => "Required scope: 'homework:write'."],
            ]);
        }

        $body      = $this->request->getJSON(true) ?? $this->request->getPost();
        $classId   = (int) ($body['class_id']    ?? 0);
        $sectionId = (int) ($body['section_id']  ?? 0) ?: null;
        $subjectId = (int) ($body['subject_id']  ?? 0);
        $title     = trim($body['title']         ?? '');
        $dueDate   = trim($body['due_date']      ?? '');
        $assignedDate = trim($body['assigned_date'] ?? date('Y-m-d'));

        $errors = [];
        if (! $classId)                   $errors[] = 'class_id is required.';
        if (! $subjectId)                 $errors[] = 'subject_id is required.';
        if (! $title)                     $errors[] = 'title is required.';
        if (! $this->isValidDate($dueDate)) $errors[] = 'due_date must be a valid YYYY-MM-DD date.';
        if (! empty($errors))             return $this->badRequest('Validation failed.', $errors);

        $newId = $this->hwModel->createWithSubmissions([
            'class_id'      => $classId,
            'section_id'    => $sectionId,
            'subject_id'    => $subjectId,
            'assigned_date' => $assignedDate,
            'due_date'      => $dueDate,
            'title'         => $title,
            'description'   => trim($body['description'] ?? ''),
            'staff_id'      => (int) ($body['staff_id']  ?? 0) ?: null,
            'created_by'    => $this->apiUserId(),
        ]);

        AuditLogger::log('Homework', 'api_create', $newId, null,
            "API created homework '{$title}' class #{$classId}");

        return $this->created(['homework_id' => $newId], 'Homework created and submissions seeded.');
    }

    // ── GET /api/v1/homework/{id}/submissions ────────────────────────────────

    public function submissions(int $id)
    {
        $hw = $this->hwModel->find($id);
        if (! $hw) return $this->notFound("Homework #{$id} not found.");

        $subs = $this->subModel->getByStudent(0, 999); // fallback — use direct query
        // Direct approach scoped to hw
        $db   = \Config\Database::connect();
        $rows = $db->query("
            SELECT sub.*, sd.student_name, sd.reg_num
            FROM homework_submissions sub
            JOIN student_data sd ON sd.student_id = sub.student_id
            WHERE sub.homework_id = ? AND sub.tenant_id = ?
            ORDER BY sd.student_name ASC
        ", [$id, $this->tenantId()])->getResultArray();

        $summary = $this->subModel->getSummaryByHomework($id);

        return $this->ok($rows, ['homework_id' => $id, 'summary' => $summary]);
    }

    // ── POST /api/v1/homework/submissions/mark ───────────────────────────────

    public function markSubmission()
    {
        if (! $this->hasScope('homework:write')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'error'   => ['code' => 403, 'message' => "Required scope: 'homework:write'."],
            ]);
        }

        $body       = $this->request->getJSON(true) ?? $this->request->getPost();
        $homeworkId = (int) ($body['homework_id'] ?? 0);
        $studentId  = (int) ($body['student_id']  ?? 0);
        $status     = trim($body['status']         ?? 'done'); // done | pending | late

        if (! $homeworkId || ! $studentId) {
            return $this->badRequest('homework_id and student_id are required.');
        }
        if (! in_array($status, ['done', 'pending', 'late'], true)) {
            return $this->badRequest("status must be 'done', 'late', or 'pending'.");
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        if ($status === 'pending') {
            $db->table('homework_submissions')
                ->where('homework_id', $homeworkId)
                ->where('student_id',  $studentId)
                ->where('tenant_id',   $this->tenantId())
                ->update(['status' => 'pending', 'submitted_at' => null, 'updated_at' => $now]);
        } else {
            $db->table('homework_submissions')
                ->where('homework_id', $homeworkId)
                ->where('student_id',  $studentId)
                ->where('tenant_id',   $this->tenantId())
                ->update(['status' => $status, 'submitted_at' => $now, 'updated_at' => $now]);
        }

        AuditLogger::log('Homework', 'api_mark_submission', $homeworkId, null,
            "API mark student #{$studentId} as {$status}");

        return $this->ok(['homework_id' => $homeworkId, 'student_id' => $studentId, 'status' => $status],
            'Submission status updated.');
    }
}