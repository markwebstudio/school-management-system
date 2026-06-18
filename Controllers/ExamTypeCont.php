<?php

namespace App\Controllers;

use App\Models\ExamTypeModel;

/**
 * ExamTypeCont — Manage Exam Types (1st Term, 2nd Term, 3rd Term, etc.)
 *
 * Routes:
 *   GET  mws-exam-settings/exam-types          → Manage()
 *   GET  mws-exam-settings/exam-types/get      → Get()      (DataTable AJAX)
 *   POST mws-exam-settings/exam-types/save     → Save()
 *   POST mws-exam-settings/exam-types/delete   → Delete()
 *   POST mws-exam-settings/exam-types/status   → ToggleStatus()
 *   GET  mws-exam-settings/exam-types/list     → GetList()  (dropdown AJAX)
 *
 * File: app/Controllers/ExamTypeCont.php
 */
class ExamTypeCont extends BaseController
{
    protected ExamTypeModel $model;

    public function __construct()
    {
        $this->model = new ExamTypeModel();
    }

    // ── Manage Page ───────────────────────────────────────────────────────────

    public function Manage()
    {
        return view('exams/settings/manage_exam_type', [
            'title' => 'Exam Types',
        ]);
    }

    // ── Get (DataTable) ───────────────────────────────────────────────────────

    public function Get()
    {
        $rows   = $this->model->getExamTypes();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'             => $row['exam_type_id'],
                'Serial_Num'     => $serial++,
                'Active_Status'  => $row['is_active'],
                'Exam_Type_Name' => $row['exam_type_name'],
                'Exam_Type_Code' => $row['exam_type_code'] ?? '—',
                'Description'    => $row['description']    ?? '—',
                'Sort_Order'     => $row['sort_order']     ?? 0,
                // raw fields for edit form pre-fill
                'exam_type_name' => $row['exam_type_name'],
                'exam_type_code' => $row['exam_type_code'] ?? '',
                'description'    => $row['description']    ?? '',
                'sort_order'     => $row['sort_order']     ?? 0,
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Save (Add / Update) ───────────────────────────────────────────────────

    public function Save()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id        = (int) ($this->request->getPost('hiddenDbId') ?? 0);
        $name      = trim($this->request->getPost('exam_type_name') ?? '');
        $code      = trim($this->request->getPost('exam_type_code') ?? '');
        $desc      = trim($this->request->getPost('description')    ?? '');
        $sortOrder = (int) ($this->request->getPost('sort_order')   ?? 0);

        if ($name === '') return $this->jsonError('Exam Type name is required.');

        $data = [
            'exam_type_name' => $name,
            'exam_type_code' => $code ?: null,
            'description'    => $desc ?: null,
            'sort_order'     => $sortOrder,
        ];

        if ($id) {
            // Check for duplicate name (exclude self)
            $exists = $this->model
                ->where('exam_type_name', $name)
                ->where('exam_type_id !=', $id)
                ->first();
            if ($exists) return $this->jsonError('This exam type already exists.');

            $this->model->updateExamType($id, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Exam Type updated successfully.']);
        }

        // Duplicate check for new
        $exists = $this->model->where('exam_type_name', $name)->first();
        if ($exists) return $this->jsonError('This exam type already exists.');

        $data['is_active'] = 1;
        $this->model->insertExamType($data);
        return $this->response->setJSON(['status' => true, 'message' => 'Exam Type added successfully.']);
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    public function Delete()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) $this->request->getPost('id');
        if (!$id) return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);

        // Prevent delete if used in existing exam schedules
        if ($this->model->isUsedInExam($id)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cannot delete: this exam type is used in existing exam schedules.',
            ]);
        }

        $deleted = $this->model->deleteExamType($id);
        return $this->response->setJSON([
            'success' => $deleted,
            'message' => $deleted ? 'Deleted successfully.' : 'Delete failed.',
        ]);
    }

    // ── Toggle Status ─────────────────────────────────────────────────────────

    public function ToggleStatus()
    {
        if (! $this->request->isAJAX()) return $this->response->setJSON(['status' => false]);

        $id     = (int) $this->request->getPost('id');
        $record = $this->model->find($id);
        if (!$record) return $this->response->setJSON(['status' => false]);

        $updated = $this->model->updateExamType($id, [
            'is_active' => $record['is_active'] == 1 ? 0 : 1,
        ]);

        return $this->response->setJSON(['status' => (bool) $updated]);
    }

    // ── Dropdown List (used by Exam Schedule modal AJAX) ──────────────────────

    public function GetList()
    {
        $types = $this->model->getActiveExamTypes();
        return $this->response->setJSON([
            'status' => true,
            'data'   => array_map(fn($t) => [
                'id'   => $t['exam_type_id'],
                'name' => $t['exam_type_name'],
                'code' => $t['exam_type_code'] ?? '',
            ], $types),
        ]);
    }

    // ── Helper ────────────────────────────────────────────────────────────────

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}