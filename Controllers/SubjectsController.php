<?php

namespace App\Controllers;

use App\Models\subjectsModel;

class SubjectsController extends BaseController
{
    protected $subjectModel;

    public function __construct()
    {
        $this->subjectModel = new subjectsModel();
    }

    public function Manage_NewSubject()
    {
        return view('academic_mngmt/settings/manage_subject', ['title' => 'Manage Subjects']);
    }

    // ── Get (DataTable) — no isAJAX() guard; DataTables sends GET ────────────

    public function Get_Subject()
    {
        $rows   = $this->subjectModel->getSubjectNames();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'             => $row['subject_id'],
                'Serial_Num'     => $serial++,
                'Subject_Status' => $row['subj_status'],
                'Subject_Name'   => $row['subj_name'],
                'Subject_Type'   => $row['subj_type'],
                // ── No duplicate keys. PHP silently overwrites duplicate
                // array keys, and fillForm() would also double-set the
                // selectpicker on repeated edit clicks if duplicates exist.
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ─────────────────────────────────────────────────────────

    public function Add_Subject()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $name     = trim($this->request->getPost('Subject_Name') ?? '');
        $type     = $this->request->getPost('Subject_Type');
        $hiddenId = $this->request->getPost('hiddenDbId');

        if ($name === '') return $this->jsonError('Subject name is required.');
        if (! $type)      return $this->jsonError('Subject type is required.');

        $data = ['subj_name' => $name, 'subj_type' => $type];

        if ($hiddenId) {
            $exists = $this->subjectModel
                ->where('subj_name', $name)
                ->where('subject_id !=', (int) $hiddenId)
                ->first();
            if ($exists) return $this->jsonError('This subject already exists.');

            $this->subjectModel->updateSubject((int) $hiddenId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Subject updated successfully.']);
        }

        $exists = $this->subjectModel->where('subj_name', $name)->first();
        if ($exists) return $this->jsonError('This subject already exists.');

        $data['subj_status'] = 1;
        $this->subjectModel->insertSubject($data);
        return $this->response->setJSON(['status' => true, 'message' => 'Subject added successfully.']);
    }

    // ── Delete ───────────────────────────────────────────────────────────────

    public function Delete_Subject()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) $this->request->getPost('id');
        if (! $id) return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);

        $deleted = $this->subjectModel->deleteSubject($id);
        return $this->response->setJSON([
            'success' => $deleted,
            'message' => $deleted ? 'Deleted successfully.' : 'Delete failed.',
        ]);
    }

    // ── Status Toggle ─────────────────────────────────────────────────────────

    public function changeStatus()
    {
        if (! $this->request->isAJAX()) return $this->response->setJSON(['status' => false]);

        $id     = (int) $this->request->getPost('id');
        $record = $this->subjectModel->getSubjectName($id); // uses your own method, safe with any PK

        if (! $record) return $this->response->setJSON(['status' => false]);

        $updated = $this->subjectModel->updateSubject($id, [
            'subj_status' => $record['subj_status'] == 1 ? 0 : 1,
        ]);

        return $this->response->setJSON(['status' => (bool) $updated]);
    }

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}