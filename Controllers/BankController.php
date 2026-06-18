<?php

namespace App\Controllers;

use App\Models\bankModel;

class BankController extends BaseController
{
    protected $bankDetailModel;

    public function __construct()
    {
        $this->bankDetailModel = new bankModel();
    }

    // ── Get (DataTable) — no isAJAX() guard; DataTables sends GET ────────────

    public function Get_BankDetails()
    {
        $rows   = $this->bankDetailModel->getBanksDetails();
        $data   = [];
        $serial = 1;

        foreach ($rows as $row) {
            $data[] = [
                'id'                => $row['bank_dbid'],
                'Serial_Num'        => $serial++,
                'Ba_Status'         => $row['ba_status'],
                'Bank_Name'         => $row['bank_name'],
                'Account_Title'     => $row['account_title'],
                'Account_Number'    => $row['account_num'],
                'Bank_Address'      => $row['bank_address'],
                'Bank_ContactNum'   => $row['bank_contact_num'],
                'Contact_Person'    => $row['bank_contact_person'],
                'Contact_PersonNum' => $row['bank_person_num'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Add / Update ─────────────────────────────────────────────────────────

    public function Add_BankDetail()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $hiddenId = $this->request->getPost('hiddenDbId');

        $bankName = trim($this->request->getPost('Bank_Name') ?? '');
        $accTitle = trim($this->request->getPost('Account_Title') ?? '');
        $accNum   = trim($this->request->getPost('Account_Number') ?? '');
        $bankAddr = trim($this->request->getPost('Bank_Address') ?? '');

        if ($bankName === '') return $this->jsonError('Bank name is required.');
        if ($accTitle === '') return $this->jsonError('Account title is required.');
        if ($accNum   === '') return $this->jsonError('Account number is required.');
        if ($bankAddr === '') return $this->jsonError('Bank address is required.');

        $data = [
            'bank_name'           => $bankName,
            'account_title'       => $accTitle,
            'account_num'         => $accNum,
            'bank_address'        => $bankAddr,
            'bank_contact_num'    => $this->request->getPost('Bank_ContactNum'),
            'bank_contact_person' => $this->request->getPost('Contact_Person'),
            'bank_person_num'     => $this->request->getPost('Contact_PersonNum'),
        ];

        // ── Update ───────────────────────────────────────────────────────────
        if ($hiddenId) {
            $exists = $this->bankDetailModel
                ->where('account_num', $accNum)
                ->where('bank_dbid !=', (int) $hiddenId)
                ->first();
            if ($exists) return $this->jsonError('This account number already exists.');

            $this->bankDetailModel->updateBankDetail((int) $hiddenId, $data);
            return $this->response->setJSON(['status' => true, 'message' => 'Bank detail updated successfully.']);
        }

        // ── Insert ───────────────────────────────────────────────────────────
        $exists = $this->bankDetailModel->where('account_num', $accNum)->first();
        if ($exists) return $this->jsonError('This account number already exists.');

        $data['ba_status'] = 1;
        $this->bankDetailModel->insertBankDetail($data);
        return $this->response->setJSON(['status' => true, 'message' => 'Bank detail added successfully.']);
    }

    // ── Delete ───────────────────────────────────────────────────────────────

    public function Delete_BankDetail()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $id = (int) $this->request->getPost('id');
        if (! $id) return $this->response->setJSON(['success' => false, 'message' => 'Invalid record.']);

        $deleted = $this->bankDetailModel->deleteBankDetail($id);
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
        $record = $this->bankDetailModel->getBankDetail($id);

        if (! $record) {
            return $this->response->setJSON(['status' => false]);
        }

        $updated = $this->bankDetailModel->updateBankDetail($id, [
            'ba_status' => $record['ba_status'] == 1 ? 0 : 1,
        ]);

        return $this->response->setJSON(['status' => (bool) $updated]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function jsonError(string $message)
    {
        return $this->response->setJSON(['status' => false, 'message' => $message]);
    }
}