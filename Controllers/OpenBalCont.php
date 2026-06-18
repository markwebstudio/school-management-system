<?php

namespace App\Controllers;

use App\Models\openBalModel;
use App\Models\financialYearModel;
use App\Models\accountLevel4Model;

class OpenBalCont extends BaseController
{
    protected $openBalModel;
    protected $financialYearModel;
    protected $accntLevel4Model;

    public function __construct()
    {
        $this->openBalModel = new openBalModel();
        $this->financialYearModel = new financialYearModel();
        $this->accntLevel4Model = new accountLevel4Model();
    }

    public function index()
    {
        return view('dashboard/index', [
            'title' => 'Dashboard'
        ]);
    }

    // =========================================
    // Manage Opening Balance
    // =========================================
	    public function Manage_OpeningBal()
    {
			$FinalcialYears = $this->financialYearModel->getFinancialYears();
        $data = [
            'title' => 'Manage Opening Balance',
			'FinalcialYears' => $FinalcialYears
        ];
        return view('account_mngmnt/settings/manage_openbalance', $data);
    }
	

// =========================================
// Get Level 4 Accounts for Opening Balance
// =========================================
public function getOpeningBalanceAccounts($id)
{
    if (!$this->request->isAJAX()) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Invalid request'
        ]);
    }

    $records = $this->accntLevel4Model->getLevel4WithOpeningBalance($id);
    return $this->response->setJSON([
        'status'  => true,
        'records' => $records
    ]);
}	
	// save opening balance
	public function saveOpeningBalance()
{
    $Financial_Year = $this->request->getPost('Financial_Year');
    $accounts = $this->request->getPost('accounts');

    foreach ($accounts as $acc) {

        $exists = $this->openBalModel
            ->where('lvl4_id', $acc['id'])
            ->where('fin_yr_id', $Financial_Year)
            ->first();

        $data = [
            'lvl4_id' => $acc['id'],
			'lvl4_final_codes' => $acc['finalcode'],
			'fin_yr_id' => $Financial_Year,
            'dr_bal' => $acc['debit'] ?: 0,
            'cr_bal' => $acc['credit'] ?: 0
        ];

        if ($exists) {
            $this->openBalModel->update($exists['open_bal_id'], $data);
        } else {
            $this->openBalModel->insert($data);
        }
    }

    return $this->response->setJSON([
        'status' => true,
        'message' => 'Opening Balance Saved Successfully'
    ]);
}
	
}