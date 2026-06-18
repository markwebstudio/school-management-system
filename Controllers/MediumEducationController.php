<?php

namespace App\Controllers;

use App\Models\MediumEducationModel;

class MediumEducationController extends BaseController
{
    protected MediumEducationModel $mediumEducationModel;

    public function __construct()
    {
        $this->mediumEducationModel = new MediumEducationModel();
    }

    // ── View ─────────────────────────────────────────────────────────────────

    public function Manage_MediumEducation()
    {
        return view('student_mngmt/settings/manage_medium_education', [
            'title' => 'Manage Medium of Education',
        ]);
    }

    // ── Get (DataTable) ──────────────────────────────────────────────────────
    // No isAJAX() guard — DataTables sends GET requests without XMLHttpRequest
    // header, matching the pattern of ClassController::Get_Class() and others.

    public function Get_MediumEducation()
    {
        $rows   = $this->mediumEducationModel->getMediumEducations();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'            => $row['med_id'],
                'Serial_Num'    => $serial++,
                'Active_Status' => $row['active_status'],
                'Med_Name'      => $row['med_name'],
                // Raw value used by edit form pre-fill
                'med_name'      => $row['med_name'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ─────────────────────────────────────────────────────────

    public function Add_MediumEducation()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $name     = trim($this->request->getPost('med_name') ?? '');
        $hiddenId = $this->request->getPost('hiddenDbId');

        if ($name === '') {
            return $this->jsonError('Medium of Education name is required.');
        }

        $data = ['med_name' => $name];

        // ── Update ───────────────────────────────────────────────────────────
        if ($hiddenId) {
            $exists = $this->mediumEducationModel
                ->where('med_name', $name)
                ->where('med_id !=', (int) $hiddenId)
                ->first();

            if ($exists) {
                return $this->jsonError('This medium of education already exists.');
            }

            $this->mediumEducationModel->updateMediumEducation((int) $hiddenId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Medium of Education updated successfully.']);
        }

        // ── Insert ───────────────────────────────────────────────────────────
        $exists = $this->mediumEducationModel->where('med_name', $name)->first();
        if ($exists) {
            return $this->jsonError('This medium of education already exists.');
        }

        $data['active_status'] = 1;
        $this->mediumEducationModel->insertMediumEducation($data);

        return $this->response->setJSON(['status' => true, 'message' => 'Medium of Education added successfully.']);
    }

    // ── Delete ───────────────────────────────────────────────────────────────

    public function Delete_MediumEducation()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $id = (int) $this->request->getPost('id');

        if (! $id) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);
        }

        $deleted = $this->mediumEducationModel->deleteMediumEducation($id);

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
        $record = $this->mediumEducationModel->find($id);

        if (! $record) {
            return $this->response->setJSON(['status' => false]);
        }

        $updated = $this->mediumEducationModel->update($id, [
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