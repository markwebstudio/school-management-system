<?php 
namespace App\Controllers;
use App\Models\feeFineTypeModel;

class FeeFineTypeController extends BaseController
{	
	protected $fineTypeModel;
	
    public function __construct()
    {
        $this->fineTypeModel = new feeFineTypeModel();
    }
	
	// add new record
    public function Add_FeeFineType()
    {	// if request not received
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid request for add data'
            ]);
        }


        $data = [
            'fine_type_name'  => $this->request->getPost('Fee_FineType')
        ];
		
			
		
		// for update record 
		if($this->request->getPost('hiddenDbId')==true){
			$this->fineTypeModel->updateFeeFineType($this->request->getPost('hiddenDbId'),$data);
			$Msg = "Data Updated Successfully";
		}else{
				// check if already data added or not
$exists = $this->fineTypeModel
    ->where('fine_type_name', $this->request->getPost('Fee_FineType'))
    ->first();

if ($exists) {
    return $this->response->setJSON([
        'status' => false,
        'message' => 'This fine type already exists'
    ]);
}	
			$data['active_status'] = 1;
			$this->fineTypeModel->insertFeeFineType($data);
			$Msg = "Data Added Successfully";
		}
		
        return $this->response->setJSON([
            'status'  => true,
            'message' => $Msg
        ]);
    }
	// get complete data
	public function Get_FeeFineType(){
		
		// if request not received
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid request for get data'
            ]);
        }
            $CompleteData = $this->fineTypeModel->getFeeFineTypes();

            $data = [];
			$serial = 1;
            foreach ($CompleteData as $DataRow) {			
				
                $data[] = [
					'id'			  => $DataRow['fee_fine_typeid'],
					'Serial_Num'    => $serial++,
					'Fine_Status'		 => $DataRow['active_status'],
					'Fee_FineType'    => $DataRow['fine_type_name']
					
                ];
			}

           // return $this->response->setJSON($data);		
		return $this->response->setJSON([
                'data' => $data
            ]);
	}
	
		// delete data
	public function Delete_FeeFineType(){
		$id = $this->request->getPost('id');
		// if request not received
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid request for delete data'
            ]);
        }
		
		 if (!$id) {
        return $this->response->setJSON([
            'success' => false,
            'message' => 'Invalid record'
        ]);
    }
		

         $deleted = $this->fineTypeModel->deleteFeeFineType($id);

    return $this->response->setJSON([
        'success' => $deleted,
        'message' => $deleted ? 'Deleted Successfully' : 'Delete Failed'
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

        $record = $this->fineTypeModel->find($id);

        if (!$record) {
            return $this->response->setJSON(['status' => false]);
        }

        $newStatus = ($record['active_status'] == 1) ? 0 : 1;

        $updated = $this->fineTypeModel->update($id, [
            'active_status' => $newStatus
        ]);

        return $this->response->setJSON([
            'status' => $updated ? true : false
        ]);
    }	
	
	
	
}
?>