<?php

namespace App\Controllers;

use App\Models\SubjectGroupModel;

/**
 * SubjectGroupController
 *
 * Manages subject groups (e.g. Science, Arts, Commerce, General).
 * Follows the same pattern as MediumEducationController.
 *
 * Routes:
 *   GET  mws-subject-group                       → Manage_SubjectGroup()
 *   GET  mws-subject-group/get-subject-group     → Get_SubjectGroup()
 *   POST mws-subject-group/add-update-group      → Add_SubjectGroup()
 *   POST mws-subject-group/delete-group          → Delete_SubjectGroup()
 *   POST mws-subject-group/change-status         → changeStatus()
 *
 * File: app/Controllers/SubjectGroupController.php
 */
class SubjectGroupController extends BaseController
{
    protected SubjectGroupModel $subjectGroupModel;

    public function __construct()
    {
        $this->subjectGroupModel = new SubjectGroupModel();
    }

    // ── View ──────────────────────────────────────────────────────────────────

    public function Manage_SubjectGroup()
    {
        return view('academic_mngmt/settings/manage_subject_group', [
            'title' => 'Manage Subject Groups',
        ]);
    }

    // ── Get (DataTable) ───────────────────────────────────────────────────────
    // No isAJAX() guard — DataTables sends GET without XMLHttpRequest header.

    public function Get_SubjectGroup()
    {
        try {
            $rows   = $this->subjectGroupModel->getSubjectGroups();
        } catch (\Throwable $e) {
            log_message('error', '[SubjectGroupController::Get_SubjectGroup] ' . $e->getMessage());
            return $this->response->setJSON(['data' => []]);
        }

        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'            => $row['group_id'],
                'Serial_Num'    => $serial++,
                'Active_Status' => $row['active_status'],
                'Group_Name'    => $row['group_name'],
                'Group_Code'    => $row['group_code'] ?? '—',
                'Description'   => $row['description'] ?? '—',
                // raw keys for edit form pre-fill
                'group_name'    => $row['group_name'],
                'group_code'    => $row['group_code'] ?? '',
                'description'   => $row['description'] ?? '',
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ──────────────────────────────────────────────────────────

    public function Add_SubjectGroup()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $name     = trim($this->request->getPost('group_name') ?? '');
        $code     = strtoupper(trim($this->request->getPost('group_code') ?? ''));
        $desc     = trim($this->request->getPost('description') ?? '');
        $hiddenId = $this->request->getPost('hiddenDbId');

        if ($name === '') {
            return $this->jsonError('Subject Group name is required.');
        }

        $data = [
            'group_name'  => $name,
            'group_code'  => $code ?: null,
            'description' => $desc ?: null,
        ];

        // ── Update ────────────────────────────────────────────────────────────
        if ($hiddenId) {
            $exists = $this->subjectGroupModel
                ->where('group_name', $name)
                ->where('group_id !=', (int) $hiddenId)
                ->first();

            if ($exists) {
                return $this->jsonError('This subject group name already exists.');
            }

            $this->subjectGroupModel->updateSubjectGroup((int) $hiddenId, $data);
            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Subject Group updated successfully.',
            ]);
        }

        // ── Insert ────────────────────────────────────────────────────────────
        $exists = $this->subjectGroupModel->where('group_name', $name)->first();
        if ($exists) {
            return $this->jsonError('This subject group already exists.');
        }

        $data['active_status'] = 1;
        $this->subjectGroupModel->insertSubjectGroup($data);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Subject Group added successfully.',
        ]);
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    public function Delete_SubjectGroup()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $id = (int) $this->request->getPost('id');

        if (! $id) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);
        }

        $deleted = $this->subjectGroupModel->deleteSubjectGroup($id);

        return $this->response->setJSON([
            'success' => $deleted,
            'message' => $deleted ? 'Deleted successfully.' : 'Delete failed.',
        ]);
    }

    // ── Status Toggle ─────────────────────────────────────────────────────────

    public function changeStatus()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false]);
        }

        $id     = (int) $this->request->getPost('id');
        $record = $this->subjectGroupModel->find($id);

        if (! $record) {
            return $this->response->setJSON(['status' => false]);
        }

        $updated = $this->subjectGroupModel->update($id, [
            'active_status' => $record['active_status'] == 1 ? 0 : 1,
        ]);

        return $this->response->setJSON(['status' => (bool) $updated]);
    }

    // ── Private helper ────────────────────────────────────────────────────────

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}