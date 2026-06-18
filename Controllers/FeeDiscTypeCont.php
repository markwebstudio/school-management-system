<?php

namespace App\Controllers;

use App\Models\feeDiscTypeModel;

class FeeDiscTypeCont extends BaseController
{
    protected $feeDiscTypeModel;

    public function __construct()
    {
        $this->feeDiscTypeModel = new feeDiscTypeModel();
    }

    // =========================
    // PAGE
    // =========================
    public function manageFeeDiscount()
    {
        $db = db_connect();

        $FeeDiscTypesLevel4 = $db->table('accounts_level4')
            ->select('lvl4_id, lvl4_final_codes, lvl4_names')
            ->where('lvl4_status', 1)
            ->where('lvl3_id', 49)
            ->orderBy('lvl4_names', 'ASC')
            ->get()
            ->getResultArray();

        return view('fee_mngmnt/settings/manage_feedisctype', [
            'title' => 'Fee Discount Type',
            'FeeDiscTypesLevel4' => $FeeDiscTypesLevel4
        ]);
    }

    // =========================
    // DATATABLE
    // =========================
    public function getFeeDiscType()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid Request'
            ]);
        }

        $mainqry = $this->feeDiscTypeModel
            ->select('fee_discount_type.*, accounts_level4.lvl4_final_codes, accounts_level4.lvl4_names')
            ->join('accounts_level4', 'accounts_level4.lvl4_id = fee_discount_type.acc_lvl4_id', 'left')
            ->findAll();

            $data = [];
			$serial = 1;
            foreach ($mainqry as $qryrow) {	
				$data[] = [
					'id'                => $qryrow['fee_disc_type_id'],
					'Fee_DiscType'      => $qryrow['disc_type_name'],   // ✅ match input name
					'Chart_OfAccounts'  => $qryrow['acc_lvl4_id'],      // ✅ match select name
					'disc_type_status'  => $qryrow['disc_type_status'],
					'Code_Disc'         => $qryrow['lvl4_final_codes']." -> ".$qryrow['lvl4_names'],
					'Serial_Num'        => $serial++
				];
				
			}
		

        return $this->response->setJSON(['data' => $data]);
    }

    // =========================
    // ADD / UPDATE
    // =========================
    public function addFeeDiscType()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid Request'
            ]);
        }

        $id = $this->request->getPost('hiddenDbId');

		
        $data = [
            'disc_type_name' => $this->request->getPost('Fee_DiscType'),
            'acc_lvl4_id'    => $this->request->getPost('Chart_OfAccounts')
        ];


		
        if (!empty($id)) {
            $updated = $this->feeDiscTypeModel->update($id, $data);
            $msg = $updated ? 'Updated Successfully' : 'Update Failed';
        } else {
			
			// check if already data added or not
$exists = $this->feeDiscTypeModel
    ->where('acc_lvl4_id', $this->request->getPost('Chart_OfAccounts'))
    ->first();

if ($exists) {
    return $this->response->setJSON([
        'status' => false,
        'message' => 'This Chart of Account already exists'
    ]);
}		
			
			
			
            $data['disc_type_status'] = 1;
            $inserted = $this->feeDiscTypeModel->insert($data);
            $msg = $inserted ? 'Inserted Successfully' : 'Insert Failed';
        }

        return $this->response->setJSON([
            'status' => true,
            'message' => $msg
        ]);
    }

    // =========================
    // STATUS TOGGLE (LIKE YOUR LEVEL STYLE)
    // =========================
    public function changeStatus()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false]);
        }

        $id = $this->request->getPost('id');

        $record = $this->feeDiscTypeModel->find($id);

        if (!$record) {
            return $this->response->setJSON(['status' => false]);
        }

        $newStatus = ($record['disc_type_status'] == 1) ? 0 : 1;

        $updated = $this->feeDiscTypeModel->update($id, [
            'disc_type_status' => $newStatus
        ]);

        return $this->response->setJSON([
            'status' => $updated ? true : false
        ]);
    }


}