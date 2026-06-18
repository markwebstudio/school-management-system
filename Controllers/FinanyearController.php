<?php

namespace App\Controllers;

use App\Models\financialYearModel;

class FinanyearController extends BaseController
{
    protected financialYearModel $fYearModel;

    public function __construct()
    {
        $this->fYearModel = new financialYearModel();
    }

    // ── Get (DataTable) ───────────────────────────────────────────────────────

    public function Get_FinancialYears()
    {
        $rows   = $this->fYearModel->getFinancialYears();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'            => $row['financialyear_id'],
                'Serial_Num'    => $serial++,
                'Active_Status' => $row['active_status'],
                'Year_Name'     => $row['fy_name'],
                'Start_Date'    => $row['fy_startdate'],
                'End_Date'      => $row['fy_enddate'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ──────────────────────────────────────────────────────────

    public function Add_FinancialYear()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $name      = trim($this->request->getPost('Year_Name') ?? '');
        $startDate = $this->request->getPost('Start_Date');
        $endDate   = $this->request->getPost('End_Date');
        $hiddenId  = $this->request->getPost('hiddenDbId');

        if ($name === '')           return $this->jsonError('Year name is required.');
        if (! $startDate || ! $endDate) return $this->jsonError('Please select a date range.');

        // Date overlap check (exclude self on update)
        $conflict = $this->fYearModel->getCompareDatesDB($startDate, $endDate, $hiddenId ?: null);
        if (! empty($conflict)) {
            return $this->jsonError('The selected date range overlaps with an existing financial year.');
        }

        $data = [
            'fy_name'      => $name,
            'fy_startdate' => $startDate,
            'fy_enddate'   => $endDate,
        ];

        // ── Update ───────────────────────────────────────────────────────────
        if ($hiddenId) {
            $exists = $this->fYearModel
                ->where('fy_name', $name)
                ->where('financialyear_id !=', (int) $hiddenId)
                ->first();
            if ($exists) return $this->jsonError('This financial year name already exists.');

            $this->fYearModel->updateFinancialYear((int) $hiddenId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Financial year updated successfully.']);
        }

        // ── Insert ───────────────────────────────────────────────────────────
        $exists = $this->fYearModel->where('fy_name', $name)->first();
        if ($exists) return $this->jsonError('This financial year already exists.');

        // Deactivate ALL existing records before inserting new Active one
        $this->fYearModel->deactivateAll();
        $data['active_status'] = 1;
        $this->fYearModel->insertFinancialYear($data);

        return $this->response->setJSON(['status' => true, 'message' => 'Financial year added successfully.']);
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    public function Delete_FinancialYear()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) $this->request->getPost('id');
        if (! $id) return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);

        $deleted = $this->fYearModel->deleteFinancialYear($id);
        return $this->response->setJSON([
            'success' => $deleted,
            'message' => $deleted ? 'Deleted successfully.' : 'Delete failed.',
        ]);
    }

    // ── Status Toggle ─────────────────────────────────────────────────────────
    // Rule: only ONE financial year active at any time.
    // Activating  → deactivate ALL first, then activate the clicked one.
    // Deactivating → just set it to 0, no other rows change.

    public function changeStatus()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false]);
        }

        $id     = (int) $this->request->getPost('id');
        $record = $this->fYearModel->getFinancialYear($id);

        if (! $record) {
            return $this->response->setJSON(['status' => false]);
        }

        $newStatus = $record['active_status'] == 1 ? 0 : 1;

        if ($newStatus === 1) {
            // Step 1: set ALL rows to Inactive (including this one)
            $this->fYearModel->deactivateAll();
            // Step 2: set only this row to Active
            $this->fYearModel->updateFinancialYear($id, ['active_status' => 1]);
        } else {
            // Just deactivate this row
            $this->fYearModel->updateFinancialYear($id, ['active_status' => 0]);
        }

        return $this->response->setJSON(['status' => true]);
    }

    // ── Date conflict check ───────────────────────────────────────────────────

    public function DBDates_FinancialYear($fromDate, $toDate)
    {
        $conflict = $this->fYearModel->getCompareDatesDB($fromDate, $toDate);

        return $this->response->setJSON(
            ! empty($conflict)
                ? ['success' => true,  'message' => 'This date range overlaps with an existing financial year.']
                : ['success' => false]
        );
    }

    // ── Used dates for flatpickr ──────────────────────────────────────────────

    public function getUsedDates()
    {
        $rows   = $this->fYearModel->getFinancialYears();
        $ranges = [];

        foreach ($rows as $row) {
            $ranges[] = [
                'Start_Date' => $row['fy_startdate'],
                'End_Date'   => $row['fy_enddate'],
            ];
        }

        return $this->response->setJSON($ranges);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}