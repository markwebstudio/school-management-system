<?php

namespace App\Controllers;

use App\Models\feeTypeModel;
use App\Models\accountLevel4Model;

class FeeTypeController extends BaseController
{
    protected feeTypeModel      $feetypeModel;
    protected accountLevel4Model $accountLevel4Model;

    public function __construct()
    {
        $this->feetypeModel       = new feeTypeModel();
        $this->accountLevel4Model = new accountLevel4Model();
    }

    // ── View ─────────────────────────────────────────────────────────────────

    public function Manage_FeeType()
    {
        return view('fee_mngmnt/settings/manage_feetype', [
            'title'           => 'Manage Fee Type',
            'FeeTypeAssets'   => $this->accountLevel4Model->getStudentFeeRecAssets(),
            'FeeTypeLiability'=> $this->accountLevel4Model->getStudentFeeRecLiability(),
            'FeeTypeRevenue'  => $this->accountLevel4Model->getStudentFeeRecRevenue(),
        ]);
    }

    // ── Add / Update ─────────────────────────────────────────────────────────

    public function Add_FeeType()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $name       = trim($this->request->getPost('Fee_TypeName') ?? '');
        $timePeriod = $this->request->getPost('Time_Period');
        $assets     = $this->request->getPost('COA_Assets')    ?: null;
        $liability  = $this->request->getPost('COA_Liability') ?: null;
        $revenue    = $this->request->getPost('COA_Revenue')   ?: null;
        $hiddenId   = $this->request->getPost('hiddenDbId');

        // ✅ Only read fees_freq from POST when Periodic (timePeriod == 1).
        // For all other types force null so the DB column never gets an empty string.
        $freqRaw = ($timePeriod == 1)
            ? $this->request->getPost('fees_freq')
            : null;

        // ── Validation ───────────────────────────────────────────────────────
        if ($name === '') {
            return $this->jsonError('Fee Type name is required.');
        }

        if ($timePeriod === '' || $timePeriod === null) {
            return $this->jsonError('Time Period is required.');
        }

        if (! $assets) {
            return $this->jsonError('Assets account is required.');
        }

        if (! $liability) {
            return $this->jsonError('Liability account is required.');
        }

        if (! $revenue) {
            return $this->jsonError('Revenue account is required.');
        }

        // Month selection required only for Periodic (value = 1)
        if ($timePeriod == 1 && (empty($freqRaw) || ! is_array($freqRaw))) {
            return $this->jsonError('Please select at least one month for Periodic fee type.');
        }

        // Encode selected months as comma-separated string (e.g. "1,3,7,12")
        // For non-periodic types store null so the column stays clean.
        $feesFreq = ($timePeriod == 1 && ! empty($freqRaw))
            ? implode(',', array_map('intval', $freqRaw))
            : null;

        $data = [
            'ftype_name'              => $name,
            'ftype_timeperiod'        => (int) $timePeriod,
            'acc_lvl4_id_assets'      => (int) $assets,
            'acc_lvl4_id_liability'   => (int) $liability,
            'acc_lvl4_id_revenue'     => (int) $revenue,
            'fees_freq'               => $feesFreq,
        ];

        // ── Update ───────────────────────────────────────────────────────────
        if ($hiddenId) {
            $this->feetypeModel->updateFeeType((int) $hiddenId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Fee Type updated successfully.']);
        }

        // ── Duplicate check ──────────────────────────────────────────────────
        $exists = $this->feetypeModel->where('ftype_name', $name)->first();
        if ($exists) {
            return $this->jsonError('This fee type already exists.');
        }

        $data['ftype_status'] = 1;
        $this->feetypeModel->insertFeeType($data);

        return $this->response->setJSON(['status' => true, 'message' => 'Fee Type added successfully.']);
    }

    // ── Get (DataTable) ──────────────────────────────────────────────────────

    public function Get_FeeType()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $timePeriodMap = [
            1 => 'Periodic',
            2 => 'At Admission Time',
            3 => 'Any Time',
            4 => 'System Defined',
        ];

        $monthNames = [
            1=>'January',2=>'February',3=>'March',4=>'April',
            5=>'May',6=>'June',7=>'July',8=>'August',
            9=>'September',10=>'October',11=>'November',12=>'December',
        ];

        $rows   = $this->feetypeModel->getFeeTypesWithAccounts();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {

            // Convert stored "1,3,7" to "January, March, July" for display
            $freqDisplay = null;
            if (! empty($row['fees_freq']) && $row['ftype_timeperiod'] == 1) {
                $freqDisplay = implode(', ', array_map(
                    fn($m) => $monthNames[(int) trim($m)] ?? trim($m),
                    explode(',', $row['fees_freq'])
                ));
            }

            $data[] = [
                'id'             => $row['fee_type_id'],
                'Serial_Num'     => $serial++,
                'Fee_Status'     => $row['ftype_status'],
                'Fee_TypeName'   => $row['ftype_name'],
                'Assets_Name'    => $row['assets_name']    ?? '—',
                'Liability_Name' => $row['liability_name'] ?? '—',
                'Revenue_Name'   => $row['revenue_name']   ?? '—',
                'Time_Period'    => $timePeriodMap[$row['ftype_timeperiod']] ?? '—',
                'Fee_Frequency'  => $freqDisplay,
                // Raw IDs and values — used by edit form pre-fill
                'COA_Assets'      => $row['acc_lvl4_id_assets'],
                'COA_Liability'   => $row['acc_lvl4_id_liability'],
                'COA_Revenue'     => $row['acc_lvl4_id_revenue'],
                'Time_Period_Val' => $row['ftype_timeperiod'],
                'fees_freq'       => $row['fees_freq'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Delete ───────────────────────────────────────────────────────────────

    public function Delete_FeeType()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $id = (int) $this->request->getPost('id');

        if (! $id) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);
        }

        $deleted = $this->feetypeModel->deleteFeeType($id);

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
        $record = $this->feetypeModel->find($id);

        if (! $record) {
            return $this->response->setJSON(['status' => false]);
        }

        $updated = $this->feetypeModel->update($id, [
            'ftype_status' => $record['ftype_status'] == 1 ? 0 : 1,
        ]);

        return $this->response->setJSON(['status' => (bool) $updated]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}