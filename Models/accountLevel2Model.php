<?php

namespace App\Models;

use CodeIgniter\Model;

class accountLevel2Model extends Model
{
    protected $table = 'accounts_level2';
    protected $primaryKey = 'lvl2_id';
	protected $returnType       = 'array';
    protected $allowedFields = ['lvl2_names','lvl2_codes','lvl2_final_codes','lvl1_id'];
	// all rows data
    public function getAccountsLevel2()
    {
		
        return $this->findAll();
    }
		
	
		// single row data
    public function getAccountLevel2($id)
    {
        return $this->where([
                    'lvl2_id'   => $id
                ])
					->first();
    }	
	
	
		// select level 2 query on base level 1 id
    public function getAccountLvl2OnBaseLvl1($lvl1Id)
    {
        return $this->where([
                    'lvl1_id'   => $lvl1Id
                ])
					->findAll();
    }		
	
	
	
	// Generate the next Level 1 code with 2-digit padding
	public function getNextLevel2Code($lvl1Id)
	{
		$row = $this->select('MAX(CAST(lvl2_codes AS UNSIGNED)) as max_code')
					->where('lvl1_id', $lvl1Id)
					->first();

		$maxCode = isset($row['max_code']) ? (int)$row['max_code'] : 0;
		$nextCode = $maxCode + 1;

		return sprintf('%02d', $nextCode);
	}
		

	

	// insert rows
	public function insertAccountsLevel2(array $data)
	{
		return $this->insert($data);
	}
		// update rows
	public function updateAccountsLevel2($id, array $data)
	{
		return $this->where('lvl2_id', $id)
					->set($data)
					->update();
	}

	
	
	
}

