<?php

namespace App\Models;

use CodeIgniter\Model;

class accountLevel1Model extends Model
{
    protected $table = 'accounts_level1';
    protected $primaryKey = 'lvl1_id';
	protected $returnType       = 'array';
    protected $allowedFields = ['level1_codes','lvl1_name'];
	// all rows data
    public function getAccountsLevel1()
    {
		
        return $this->orderBy('lvl1_name', 'ASC')->findAll();
    }
		
	
		// single row data
    public function getAccountLevel1($id)
    {
        return $this->where([
                    'lvl1_id'   => $id
                ])
					->first();
    }	
	
	
/*	// Generate the next Level 1 code with 2-digit padding
    public function getNextLevel1Code()
    { 
        // We use $this because we are already inside the Model
        $row = $this->selectMax('level1_codes', 'max_code')
                    ->get()
                    ->getRow();

        // If a code exists, increment it; otherwise start at 1
        $nextValue = ($row && $row->max_code) ? ($row->max_code + 1) : 1;
		// Return as a standard integer (1, 2, 10, 100, etc.)
		return (int)$nextValue;
    }*/
	

    public function getNextLevel1Code()
    {
        $row = $this->selectMax('level1_codes')->first();
        return ($row && !empty($row['level1_codes'])) ? ((int)$row['level1_codes'] + 1) : 1001;
    }
	

	// insert rows
	public function insertAccountsLevel1(array $data)
	{
		return $this->insert($data);
	}
		// update rows
	public function updateAccountsLevel1($id, array $data)
	{
		return $this->where('lvl1_id', $id)
					->set($data)
					->update();
	}

	
	
	
}

