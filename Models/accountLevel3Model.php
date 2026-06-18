<?php

namespace App\Models;

use CodeIgniter\Model;

class accountLevel3Model extends Model
{
    protected $table = 'accounts_level3';
    protected $primaryKey = 'lvl3_id';
	protected $returnType       = 'array';
    protected $allowedFields = ['lvl3_names','lvl3_codes','lvl3_final_codes','lvl2_id'];
	// all rows data
    public function getAccountsLevel3()
    {
		
        return $this->findAll();
    }
		
	
		// single row data
    public function getAccountLevel3($id)
    {
        return $this->where([
                    'lvl3_id'   => $id
                ])
					->first();
    }	
	
			// select level 3 query on base level 2 id
    public function getAccountLvl3OnBaseLvl2($lvl2Id)
    {
        return $this->where([
                    'lvl2_id'   => $lvl2Id
                ])
					->findAll();
    }	
	
	
	// Generate the next Level 3 code with 2-digit padding
	public function getNextLevel3Code($lvl2_id)
	{
		$row = $this->select('MAX(CAST(lvl3_codes AS UNSIGNED)) as max_code')
					->where('lvl2_id', $lvl2_id)
					->first();

		$maxCode = isset($row['max_code']) ? (int)$row['max_code'] : 0;
		$nextCode = $maxCode + 1;

		return sprintf('%03d', $nextCode);
	}	
	


	

	// insert rows
	public function insertAccountsLevel3(array $data)
	{
		return $this->insert($data);
	}
		// update rows
	public function updateAccountsLevel3($id, array $data)
	{
		return $this->where('lvl3_id', $id)
					->set($data)
					->update();
	}



	
	
	
	
	
	
	
	
}

