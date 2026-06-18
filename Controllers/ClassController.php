<?php

namespace App\Controllers;

use App\Models\classesModel;
use App\Models\sectionsModel;

class ClassController extends BaseController
{
    protected $classModel;
    protected $SecModel;

    public function __construct()
    {
        $this->classModel = new classesModel();
        $this->SecModel   = new sectionsModel();
    }

    public function Manage_NewClass()
    {
        return view('academic_mngmt/settings/manage_class', [
            'title'       => 'Manage Classes',
            'GetSections' => $this->SecModel->getActiveSectionNames(),
        ]);
    }

    // ── Get (DataTable) ───────────────────────────────────────────────────────

    public function Get_Class()
    {
        $rows   = $this->classModel->getClassNames();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'              => $row['class_id'],
                'Serial_Num'      => $serial++,
                'Class_Status'    => $row['class_status'],
                'Class_Name'      => $row['class_name'],
                // 'Sections_Display' = shown in the table column (display text)
                'Sections_Display' => $this->SecModel->getSectionNamesUsingIds($row['class_sec_ids']),
                // 'Section_Ids' = raw "1,2,3" used ONLY by edit form (onEdit handler)
                'Section_Ids'     => $row['class_sec_ids'],
                // NOTE: We do NOT return a key called 'Section_Name' here.
                // If we did, fillForm() would try to set <select name="Section_Name[]">
                // with the display text "A, B" and onEdit would ALSO set it → duplicates.
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ──────────────────────────────────────────────────────────

    public function Add_Class()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $name     = trim($this->request->getPost('Class_Name') ?? '');
        $sections = $this->request->getPost('Section_Name'); // array
        $hiddenId = $this->request->getPost('hiddenDbId');

        if ($name === '') {
            return $this->jsonError('Class name is required.');
        }

        $data = [
            'class_name'    => $name,
            'class_sec_ids' => ! empty($sections) ? implode(',', $sections) : null,
        ];

        if ($hiddenId) {
            $exists = $this->classModel
                ->where('class_name', $name)
                ->where('class_id !=', (int) $hiddenId)
                ->first();
            if ($exists) {
                return $this->jsonError('This class name already exists.');
            }

            $this->classModel->updateClass((int) $hiddenId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Class updated successfully.']);
        }

        $exists = $this->classModel->where('class_name', $name)->first();
        if ($exists) {
            return $this->jsonError('This class name already exists.');
        }

        $data['class_status'] = 1;
        $this->classModel->insertClass($data);
        return $this->response->setJSON(['status' => true, 'message' => 'Class added successfully.']);
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    public function Delete_Class()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $id = (int) $this->request->getPost('id');
        if (! $id) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);
        }

        $deleted = $this->classModel->deleteClass($id);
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
        $record = $this->classModel->getClassName($id);

        if (! $record) {
            return $this->response->setJSON(['status' => false]);
        }

        $updated = $this->classModel->updateClass($id, [
            'class_status' => $record['class_status'] == 1 ? 0 : 1,
        ]);

        return $this->response->setJSON(['status' => (bool) $updated]);
    }

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}