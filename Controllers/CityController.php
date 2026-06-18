<?php

namespace App\Controllers;

use App\Models\cityNamesModel;

class CityController extends BaseController
{
    protected $cityModel;

    public function __construct()
    {
        $this->cityModel = new cityNamesModel();
    }

    // ── Get (DataTable) — no isAJAX() guard; DataTables sends GET ────────────

    public function Get_City()
    {
        $rows   = $this->cityModel->getCityNames();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'          => $row['city_id'],
                'Serial_Num'  => $serial++,
                'City_Status' => $row['city_status'],
                'City_Name'   => $row['city_name'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ─────────────────────────────────────────────────────────

    public function Add_city()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $name     = trim($this->request->getPost('City_Name') ?? '');
        $hiddenId = $this->request->getPost('hiddenDbId');

        if ($name === '') {
            return $this->jsonError('City name is required.');
        }

        $data = ['city_name' => $name];

        if ($hiddenId) {
            // Duplicate check excluding self
            $exists = $this->cityModel
                ->where('city_name', $name)
                ->where('city_id !=', (int) $hiddenId)
                ->first();
            if ($exists) return $this->jsonError('This city already exists.');

            $this->cityModel->updateCity((int) $hiddenId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'City updated successfully.']);
        }

        // Duplicate check on insert
        $exists = $this->cityModel->where('city_name', $name)->first();
        if ($exists) return $this->jsonError('This city already exists.');

        $data['city_status'] = 1;
        $this->cityModel->insertCity($data);
        return $this->response->setJSON(['status' => true, 'message' => 'City added successfully.']);
    }

    // ── Delete ───────────────────────────────────────────────────────────────

    public function Delete_city()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $id = (int) $this->request->getPost('id');
        if (! $id) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);
        }

        $deleted = $this->cityModel->deleteCity($id);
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
        $record = $this->cityModel->getCityName($id);

        if (! $record) {
            return $this->response->setJSON(['status' => false]);
        }

        $updated = $this->cityModel->updateCity($id, [
            'city_status' => $record['city_status'] == 1 ? 0 : 1,
        ]);

        return $this->response->setJSON(['status' => (bool) $updated]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}