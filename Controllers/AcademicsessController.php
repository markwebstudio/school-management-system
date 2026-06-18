<?php

namespace App\Controllers;

use App\Models\academicSessionModel;

class AcademicsessController extends BaseController
{
    protected academicSessionModel $academicSessModel;

    public function __construct()
    {
        $this->academicSessModel = new academicSessionModel();
    }

    // ── Get (DataTable) ───────────────────────────────────────────────────────

    public function Get_AcademicSessions()
    {
        $rows   = $this->academicSessModel->getAcademicSessions();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'              => $row['academicsess_id'],
                'Serial_Num'      => $serial++,
                'Acadsess_Status' => $row['acadsess_status'],
                'Year_Name'       => $row['acadsess_name'],
                'Start_Date'      => $row['acadsess_startdate'],
                'End_Date'        => $row['acadsess_enddate'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ──────────────────────────────────────────────────────────

    public function Add_AcademicSession()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $name     = trim($this->request->getPost('Year_Name') ?? '');
        // Hidden fields use lowercase names in the form
        $from     = $this->request->getPost('start_date');
        $to       = $this->request->getPost('end_date');
        $hiddenId = $this->request->getPost('hiddenDbId');

        if ($name === '')      return $this->jsonError('Session name is required.');
        if (! $from || ! $to) return $this->jsonError('Please select a date range.');

        // Date overlap check (exclude self on update)
        $conflict = $this->academicSessModel->getCompareDatesDB($from, $to, $hiddenId ?: null);
        if (! empty($conflict)) {
            return $this->jsonError('The selected date range overlaps with an existing session.');
        }

        $data = [
            'acadsess_name'      => $name,
            'acadsess_startdate' => $from,
            'acadsess_enddate'   => $to,
        ];

        // ── Update ───────────────────────────────────────────────────────────
        if ($hiddenId) {
            $exists = $this->academicSessModel
                ->where('acadsess_name', $name)
                ->where('academicsess_id !=', (int) $hiddenId)
                ->first();
            if ($exists) return $this->jsonError('This session name already exists.');

            $this->academicSessModel->updateAcademicSession((int) $hiddenId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Academic session updated successfully.']);
        }

        // ── Insert ───────────────────────────────────────────────────────────
        $exists = $this->academicSessModel->where('acadsess_name', $name)->first();
        if ($exists) return $this->jsonError('This session name already exists.');

        $this->academicSessModel->deactivateAll();
        $data['acadsess_status'] = 1;
        $this->academicSessModel->insertAcademicSession($data);

        return $this->response->setJSON(['status' => true, 'message' => 'Academic session added successfully.']);
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    public function Delete_AcademicSession()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) $this->request->getPost('id');
        if (! $id) return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);

        $deleted = $this->academicSessModel->deleteAcademicSession($id);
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
        $record = $this->academicSessModel->getAcademicSession($id);
        if (! $record) return $this->response->setJSON(['status' => false]);

        $newStatus = $record['acadsess_status'] == 1 ? 0 : 1;

        if ($newStatus === 1) {
            $this->academicSessModel->deactivateAll();
            $this->academicSessModel->updateAcademicSession($id, ['acadsess_status' => 1]);
        } else {
            $this->academicSessModel->updateAcademicSession($id, ['acadsess_status' => 0]);
        }

        return $this->response->setJSON(['status' => true]);
    }

    // ── Date conflict check ───────────────────────────────────────────────────

    public function DBDates_AcademicSession($fromDate, $toDate)
    {
        $conflict = $this->academicSessModel->getCompareDatesDB($fromDate, $toDate);

        return $this->response->setJSON(
            ! empty($conflict)
                ? ['success' => true,  'message' => 'This date range overlaps with an existing academic session.']
                : ['success' => false]
        );
    }

    // ── Used dates for flatpickr ──────────────────────────────────────────────

    public function getUsedDates()
    {
        $rows   = $this->academicSessModel->getAcademicSessions();
        $ranges = [];

        foreach ($rows as $row) {
            $ranges[] = [
                'Start_Date' => $row['acadsess_startdate'],
                'End_Date'   => $row['acadsess_enddate'],
            ];
        }

        return $this->response->setJSON($ranges);
    }

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}