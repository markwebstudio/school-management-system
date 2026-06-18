<?php

namespace App\Controllers;

use App\Models\sectionsModel;
use App\Services\AuditLogger;

class SectionController extends BaseController
{
    protected $sectionModel;

    public function __construct()
    {
        $this->sectionModel = new sectionsModel();
    }

    /**
     * GET mws-add-section/
     * Renders the Manage Sections page.
     * Route calls Manage_NewSection — this is the correct method name.
     */
    public function Manage_NewSection()
    {
        return view('academic_mngmt/settings/manage_section', ['title' => 'Manage Sections']);
    }

    // ── Get (DataTable) — no isAJAX() guard; DataTables sends GET ────────────

    public function Get_Section()
    {
        $rows   = $this->sectionModel->getSectionNames();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'            => $row['section_id'],
                'Serial_Num'    => $serial++,
                'Active_Status' => $row['sec_status'],
                'Section_Name'  => $row['sec_name'],
                // ── DO NOT add a second key like 'section_name' (lowercase). ──
                // fillForm() matches form field [name="Section_Name"] to the
                // 'Section_Name' key above — adding a duplicate lowercase key
                // causes fillForm() to run twice and append text on repeated edits.
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ─────────────────────────────────────────────────────────

    public function Add_Section()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $name     = trim($this->request->getPost('Section_Name') ?? '');
        $hiddenId = $this->request->getPost('hiddenDbId');

        if ($name === '') {
            return $this->jsonError('Section name is required.');
        }

        $data = ['sec_name' => $name];

        if ($hiddenId) {
            $exists = $this->sectionModel
                ->where('sec_name', $name)
                ->where('section_id !=', (int) $hiddenId)
                ->first();
            if ($exists) return $this->jsonError('This section already exists.');

            $this->sectionModel->updateSection((int) $hiddenId, $data);
            AuditLogger::log('Academics', 'section_updated', (int) $hiddenId, $name, "Section '{$name}' updated.");
            return $this->response->setJSON(['status' => true, 'message' => 'Section updated successfully.']);
        }

        $exists = $this->sectionModel->where('sec_name', $name)->first();
        if ($exists) return $this->jsonError('This section already exists.');

        $data['sec_status'] = 1;
        $this->sectionModel->insertSection($data);
        AuditLogger::log('Academics', 'section_created', 0, $name, "Section '{$name}' created.");
        return $this->response->setJSON(['status' => true, 'message' => 'Section added successfully.']);
    }

    // ── Delete ───────────────────────────────────────────────────────────────

    public function Delete_Section()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $id = (int) $this->request->getPost('id');
        if (! $id) return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);

        $deleted = $this->sectionModel->deleteSection($id);
        if ($deleted) {
            AuditLogger::log('Academics', 'section_deleted', $id, '', "Section ID #{$id} deleted.");
        }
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
        $record = $this->sectionModel->find($id);   // use CI4 find() — getSectionName() not defined in model

        if (! $record) return $this->response->setJSON(['status' => false]);

        $newStatus = $record['sec_status'] == 1 ? 0 : 1;
        $updated = $this->sectionModel->updateSection($id, [
            'sec_status' => $newStatus,
        ]);

        if ($updated) {
            AuditLogger::log('Academics', 'section_status_changed', $id,
                $record['sec_name'], "Section '{$record['sec_name']}' " . ($newStatus ? 'activated' : 'deactivated') . ".");
        }

        return $this->response->setJSON(['status' => (bool) $updated]);
    }

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}