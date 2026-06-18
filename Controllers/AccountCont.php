<?php

namespace App\Controllers;

use App\Models\accountLevel1Model;
use App\Models\accountLevel2Model;
use App\Models\accountLevel3Model;
use App\Models\accountLevel4Model;

class AccountCont extends BaseController
{
    protected $accntLevel1Model;
    protected $accntLevel2Model;
    protected $accntLevel3Model;
    protected $accntLevel4Model;

    public function __construct()
    {
        $this->accntLevel1Model = new accountLevel1Model();
        $this->accntLevel2Model = new accountLevel2Model();
        $this->accntLevel3Model = new accountLevel3Model();
        $this->accntLevel4Model = new accountLevel4Model();
    }

    public function index()
    {
        return view('dashboard/index', [
            'title' => 'Dashboard'
        ]);
    }

    // =========================================
    // Manage Chart of Accounts
    // =========================================
    public function Manage_ChartofAccounts()
    {
        $FirstLevelQry = $this->accntLevel1Model->getAccountsLevel1();

        $data = [
            'title'         => 'Manage Chart of Accounts',
            'FirstLevelQry' => $FirstLevelQry
        ];

        return view('account_mngmnt/settings/manage_chartofaccounts', $data);
    }

	// get chart of accounts
	public function getChartOfAccounts(){
		
		// if request not received
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid request for get cities data'
            ]);
        }

            $level1Qry = $this->accntLevel1Model->getAccountsLevel1();

            $data = [];
            foreach ($level1Qry as $qryrow) {
			 $data[] = [
                    'Level_Code'  => $qryrow['level1_codes'],
					'Level_Name'  => $qryrow['lvl1_name'],
				 	'Level1_Name'  => $qryrow['lvl1_name'],
				 	'level'    => 1,
					'view_id'		=> $qryrow['lvl1_id']
                ];
				
				// level 2 query 
			$level2Qry = $this->accntLevel2Model->getAccountLvl2OnBaseLvl1($qryrow['lvl1_id']);	
			foreach ($level2Qry as $qryrow2) {
				$data[] = [
                    'Level_Code'  => $qryrow2['lvl2_final_codes'],
					'Level_Name'  => $qryrow2['lvl2_names'],
					'Level1_Name'  => $qryrow['lvl1_name'],
					'level'    => 2,
                	'lvl1_id'=> $qryrow['lvl1_id'],
					'parent_id'=> $qryrow['lvl1_id'],
					'view_id'		=> $qryrow2['lvl2_id']
                ];
				
			// level 3 query 
			$level3Qry = $this->accntLevel3Model->getAccountLvl3OnBaseLvl2($qryrow2['lvl2_id']);	
			foreach ($level3Qry as $qryrow3) {
				$data[] = [
                    'Level_Code'  => $qryrow3['lvl3_final_codes'],
					'Level_Name'  => $qryrow3['lvl3_names'],
					'Level1_Name'  => $qryrow['lvl1_name'],
					'level'    => 3,
					'lvl1_id'=> $qryrow['lvl1_id'],
					'lvl2_id'=> $qryrow2['lvl2_id'],
                	'parent_id'=> $qryrow2['lvl2_id'],
					'view_id'		=> $qryrow3['lvl3_id']
                ];
			// level 4 query
			$level4Qry = $this->accntLevel4Model->getAccountLvl4OnBaseLvl3($qryrow3['lvl3_id']);	
			foreach ($level4Qry as $qryrow4) {
				$data[] = [
                    'Level_Code'  => $qryrow4['lvl4_final_codes'],
					'Level_Name'  => $qryrow4['lvl4_names'],
					'Level1_Name'  => $qryrow['lvl1_name'],
					'status'  => $qryrow4['lvl4_status'],
					'level'    => 4,
					'lvl1_id'=> $qryrow['lvl1_id'],
					'lvl2_id'=> $qryrow2['lvl2_id'],
					'lvl3_id'=> $qryrow3['lvl3_id'],
                	'parent_id'=> $qryrow3['lvl3_id'],
					'view_id'		=> $qryrow4['lvl4_id']
                ];
				
			}}}}

           // return $this->response->setJSON($data);		
		return $this->response->setJSON([
                'data' => $data
            ]);
	}	
	// change active or inactive status level 4
public function changeLevel4Status()
{
    if (!$this->request->isAJAX()) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Invalid request'
        ]);
    }

    $id = $this->request->getPost('id');
    $status = $this->request->getPost('status');
	$data = [
            'lvl4_status'     => $status
        ];
	
	$updated = $this->accntLevel4Model->updateAccountsLevel4($id, $data);
    return $this->response->setJSON([
        'status'  => $updated ? true : false,
        'message' => $updated ? 'Status updated successfully' : 'Failed to update status'
    ]);
}	
	
	
	
	
    // =========================================
    // Add / Update Level 1
    // =========================================
    public function AddUpdate_FormLevel1()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid request'
            ]);
        }

        $name = trim($this->request->getPost('First_LevelName'));

        $data = [
            'level1_codes' => $this->accntLevel1Model->getNextLevel1Code(),
            'lvl1_name'    => $name
        ];

        if ($this->request->getPost('hiddenDbId1')) {
            $id = $this->request->getPost('hiddenDbId1');
            unset($data['level1_codes']); // do not change code on update
           $AddUpdateRslt= $this->accntLevel1Model->updateAccountsLevel1($id, $data);
            $msg = 'Level 1 updated successfully';
			$msgFail = 'Failed to update Level 1';
        } else {
            $AddUpdateRslt = $this->accntLevel1Model->insertAccountsLevel1($data);
            $id = $this->accntLevel1Model->insertID();
            $msg = 'Level 1 added successfully';
			$msgFail = 'Failed to add Level 1';
        }

        return $this->response->setJSON([
            'status'  => $AddUpdateRslt ? true : false,
            'message' => $AddUpdateRslt ? $msg : $msgFail,
            'newData' => [
                'id'   => $id,
                'name' => $name
            ]
        ]);
    }

    // =========================================
    // Add / Update Level 2
    // =========================================
    public function AddUpdate_FormLevel2()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid request'
            ]);
        }

        $lvl1Id = (int) $this->request->getPost('Second_FirstLevelVal');
        $name   = trim($this->request->getPost('Second_LevelName'));
		
		$Level2Code= $this->accntLevel2Model->getNextLevel2Code($lvl1Id);
		$RangeCode = $lvl1Id.$Level2Code;
		
        $data = [
			'lvl2_names'  => $name,
			'lvl2_codes'  => $Level2Code,
            'lvl1_id'     => $lvl1Id
        ];

        if ($this->request->getPost('hiddenDbId2')) {
            $id = $this->request->getPost('hiddenDbId2');
            unset($data['lvl2_codes']);
			// get level 2 final codes
			$Level2Qry = $this->accntLevel2Model->getAccountLevel2($id);
			$RangeCodeUp = $lvl1Id.$Level2Qry['lvl2_codes'];
			$data['lvl2_final_codes'] = $RangeCodeUp;
			
            $this->accntLevel2Model->updateAccountsLevel2($id, $data);
            $msg = 'Level 2 updated successfully';
        } else {
			// get level 2 final codes
			$data['lvl2_final_codes'] = $RangeCode;
			
            $this->accntLevel2Model->insertAccountsLevel2($data);
            $id = $this->accntLevel2Model->insertID();
            $msg = 'Level 2 added successfully';
        }
		
		
		
        return $this->response->setJSON([
            'status'  => true,
            'message' => $msg,
            'newData' => [
                'id'        => $id,
                'parent_id' => $lvl1Id,
                'name'      => $name
            ]
        ]);
    }

    // =========================================
    // Add / Update Level 3
    // =========================================
    public function AddUpdate_FormLevel3()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid request'
            ]);
        }

        $lvl1Id = (int) $this->request->getPost('Third_LevelDrop1');
        $lvl2Id = (int) $this->request->getPost('Third_LevelDrop2');
        $name   = trim($this->request->getPost('Third_LevelName'));
		
		$NextLevel3Code = $this->accntLevel3Model->getNextLevel3Code($lvl2Id);
		$Level2Qry = $this->accntLevel2Model->getAccountLevel2($lvl2Id);
		$RangeCode = $Level2Qry['lvl2_final_codes'].$NextLevel3Code;
        $data = [
            'lvl2_id'      => $lvl2Id,
            'lvl3_codes' => $NextLevel3Code,
            'lvl3_names'    => $name
        ];

        if ($this->request->getPost('hiddenDbId3')) {
            $id = $this->request->getPost('hiddenDbId3');
            unset($data['lvl3_codes']);
			
			// get level 3 final codes
			$Level3Qry = $this->accntLevel3Model->getAccountLevel3($id);
			$RangeCodeUp = $Level2Qry['lvl2_final_codes'].$Level3Qry['lvl3_codes'];
			$data['lvl3_final_codes'] = $RangeCodeUp;
			
			
            $this->accntLevel3Model->updateAccountsLevel3($id, $data);
            $msg = 'Level 3 updated successfully';
        } else {
			// get level 3 final codes
			$data['lvl3_final_codes'] = $RangeCode;
			
            $this->accntLevel3Model->insertAccountsLevel3($data);
            $id = $this->accntLevel3Model->insertID();
            $msg = 'Level 3 added successfully';
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => $msg,
            'newData' => [
                'id'        => $id,
                'parent_id' => $lvl2Id,
                'name'      => $name
            ]
        ]);
    }

    // =========================================
    // Add / Update Level 4
    // =========================================
    public function AddUpdate_FormLevel4()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid request'
            ]);
        }

        $lvl1Id = (int) $this->request->getPost('Fourth_LevelDrop1');
        $lvl2Id = (int) $this->request->getPost('Fourth_LevelDrop2');
        $lvl3Id = (int) $this->request->getPost('Fourth_LevelDrop3');
        $name   = trim($this->request->getPost('Fourth_LevelName'));
		
		$NextLevel4Code = $this->accntLevel4Model->getNextLevel4Code($lvl3Id);
		$Level3Qry = $this->accntLevel3Model->getAccountLevel3($lvl3Id);
		
		$RangeCode = $Level3Qry['lvl3_final_codes'].$NextLevel4Code;
		
        $data = [
            'lvl3_id'      => $lvl3Id,
            'lvl4_codes' => $NextLevel4Code,
            'lvl4_names'    => $name
        ];

        if ($this->request->getPost('hiddenDbId4')) {
            $id = $this->request->getPost('hiddenDbId4');
            unset($data['lvl4_codes']);
			
			// get level 4 final codes
			$Level4Qry = $this->accntLevel4Model->getAccountLevel4($id);
			$RangeCodeUp = $Level3Qry['lvl3_final_codes'].$Level4Qry['lvl4_codes'];
			$data['lvl4_final_codes'] = $RangeCodeUp;
			
			
            $this->accntLevel4Model->updateAccountsLevel4($id, $data);
            $msg = 'Level 4 updated successfully';
        } else {
			// get level 4 final codes
			$data['lvl4_final_codes'] = $RangeCode;
			
			
			
			$data['lvl4_status']='1';
            $this->accntLevel4Model->insertAccountsLevel4($data);
            $id = $this->accntLevel4Model->insertID();
            $msg = 'Level 4 added successfully';
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => $msg,
            'newData' => [
                'id'   => $id,
                'name' => $name
            ]
        ]);
    }

    // =========================================
    // AJAX: Get Level 1 dropdown latest data
    // For Level 2 tab -> refresh latest Level 1 dropdown
    // =========================================
    public function getFirstLevelDropdown()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'records' => []
            ]);
        }

        $records = $this->accntLevel1Model
            ->orderBy('lvl1_name', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'status'  => true,
            'records' => $records
        ]);
    }

    // =========================================
    // AJAX: Get Level 2 dropdown latest data
    // For Level 3 tab -> refresh latest Level 2 dropdown
    // =========================================
    public function getSecondLevelDropdown()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'records' => []
            ]);
        }

        $records = $this->accntLevel2Model
            ->orderBy('lvl2_names', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'status'  => true,
            'records' => $records
        ]);
    }

    // =========================================
    // AJAX: Get Level 3 dropdown latest data
    // For Level 4 tab -> refresh latest Level 3 dropdown
    // =========================================
    public function getThirdLevelDropdown()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'records' => []
            ]);
        }

        $records = $this->accntLevel3Model
            ->orderBy('lvl3_names', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'status'  => true,
            'records' => $records
        ]);
    }

    // =========================================
    // AJAX: Get Level 2 by Level 1
    // =========================================
    public function getLevel2ByLevel1($lvl1_id = null)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'records' => []
            ]);
        }

        $records = $this->accntLevel2Model
            ->where('lvl1_id', $lvl1_id)
            ->orderBy('lvl2_names', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'status'  => true,
            'records' => $records
        ]);
    }

    // =========================================
    // AJAX: Get Level 3 by Level 2
    // =========================================
    public function getLevel3ByLevel2($lvl2_id = null)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'records' => []
            ]);
        }

        $records = $this->accntLevel3Model
            ->where('lvl2_id', $lvl2_id)
            ->orderBy('lvl3_names', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'status'  => true,
            'records' => $records
        ]);
    }

    // =========================================
    // Other pages
    // =========================================



	
    public function Manage_BankAccDetail()
    {
        $data = [
            'title' => 'Manage Bank Account'
        ];
        return view('account_mngmnt/settings/manage_bankaccount', $data);
    }
}