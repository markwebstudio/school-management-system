<?php

namespace App\Controllers;

use App\Models\StudentCategoryModel;

class StudentCategoryController extends BaseController
{
    protected StudentCategoryModel $studentCategoryModel;

    public function __construct()
    {
        $this->studentCategoryModel = new StudentCategoryModel();
    }

    // ── View ─────────────────────────────────────────────────────────────────

    public function Manage_StudentCategory()
    {
        return view('student_mngmt/settings/manage_student_category', [
            'title' => 'Manage Student Categories',
        ]);
    }

    // ── Get (DataTable) ──────────────────────────────────────────────────────
    // No isAJAX() guard — DataTables sends GET requests without XMLHttpRequest
    // header, matching the pattern of ClassController::Get_Class() and others.

    public function Get_StudentCategory()
    {
        $rows   = $this->studentCategoryModel->getStudentCategories();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'            => $row['st_cat_id'],
                'Serial_Num'    => $serial++,
                'Active_Status' => $row['active_status'],
                'St_Cat_Name'   => $row['st_cat_name'],
                // Raw value used by edit form pre-fill
                'st_cat_name'   => $row['st_cat_name'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ─────────────────────────────────────────────────────────

    public function Add_StudentCategory()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $name     = trim($this->request->getPost('st_cat_name') ?? '');
        $hiddenId = $this->request->getPost('hiddenDbId');

        if ($name === '') {
            return $this->jsonError('Student Category name is required.');
        }

        $data = ['st_cat_name' => $name];

        // ── Update ───────────────────────────────────────────────────────────
        if ($hiddenId) {
            $exists = $this->studentCategoryModel
                ->where('st_cat_name', $name)
                ->where('st_cat_id !=', (int) $hiddenId)
                ->first();

            if ($exists) {
                return $this->jsonError('This student category already exists.');
            }

            $this->studentCategoryModel->updateStudentCategory((int) $hiddenId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Student Category updated successfully.']);
        }

        // ── Insert ───────────────────────────────────────────────────────────
        $exists = $this->studentCategoryModel->where('st_cat_name', $name)->first();
        if ($exists) {
            return $this->jsonError('This student category already exists.');
        }

        $data['active_status'] = 1;
        $this->studentCategoryModel->insertStudentCategory($data);

        return $this->response->setJSON(['status' => true, 'message' => 'Student Category added successfully.']);
    }

    // ── Delete ───────────────────────────────────────────────────────────────

    public function Delete_StudentCategory()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $id = (int) $this->request->getPost('id');

        if (! $id) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);
        }

        $deleted = $this->studentCategoryModel->deleteStudentCategory($id);

        return $this->response->setJSON([
            'success' => $deleted,
            'message' => $deleted ? 'Deleted successfully.' : 'Delete failed.',
        ]);
    }

    // ── Status Toggle ────────────────────────────────────────────────────────

    public function changeStatus()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false]);
        }

        $id     = (int) $this->request->getPost('id');
        $record = $this->studentCategoryModel->find($id);

        if (! $record) {
            return $this->response->setJSON(['status' => false]);
        }

        $updated = $this->studentCategoryModel->update($id, [
            'active_status' => $record['active_status'] == 1 ? 0 : 1,
        ]);

        return $this->response->setJSON(['status' => (bool) $updated]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}