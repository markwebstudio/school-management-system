<?php

namespace App\Models;

use CodeIgniter\Model;

class accountLevel4Model extends Model
{
    protected $table        = 'accounts_level4';
    protected $primaryKey   = 'lvl4_id';
    protected $returnType   = 'array';
    protected $allowedFields = [
        'lvl4_names',
        'lvl4_codes',
        'lvl4_final_codes',
        'lvl3_id',
        'lvl4_status',
    ];

    // ── Generic queries ──────────────────────────────────────────────────────

    public function getAccountsLevel4(): array
    {
        return $this->findAll();
    }

    public function getAccountLevel4(int $id): ?array
    {
        return $this->find($id);
    }

    public function getAccountLvl4OnBaseLvl3(int $lvl3Id): array
    {
        return $this->where('lvl3_id', $lvl3Id)->findAll();
    }

    public function getNextLevel4Code(int $lvl3Id): string
    {
        $row     = $this->select('MAX(CAST(lvl4_codes AS UNSIGNED)) as max_code')
                        ->where('lvl3_id', $lvl3Id)
                        ->first();
        $maxCode = isset($row['max_code']) ? (int) $row['max_code'] : 0;
        return sprintf('%05d', $maxCode + 1);
    }

    // ── CRUD helpers ─────────────────────────────────────────────────────────

    public function insertAccountsLevel4(array $data)
    {
        return $this->insert($data);
    }

    public function updateAccountsLevel4(int $id, array $data)
    {
        return $this->where('lvl4_id', $id)->set($data)->update();
    }

    // ── Opening balance join ──────────────────────────────────────────────────

    public function getLevel4WithOpeningBalance(?int $financialYearId = null): array
    {
        $builder = $this->db->table('accounts_level4 a')
            ->select('a.lvl4_id, a.lvl4_names, a.lvl4_final_codes');

        if ($financialYearId) {
            $builder->select('ob.dr_bal as debit, ob.cr_bal as credit')
                    ->join(
                        'opening_balance ob',
                        'ob.lvl4_id = a.lvl4_id AND ob.fin_yr_id = ' . (int) $financialYearId,
                        'left'
                    );
        } else {
            $builder->select('NULL as debit, NULL as credit');
        }

        $builder->join('accounts_level3 b', 'b.lvl3_id = a.lvl3_id')
                ->join('accounts_level2 c', 'c.lvl2_id = b.lvl2_id')
                ->join('accounts_level1 d', 'd.lvl1_id = c.lvl1_id')
                ->whereIn('d.lvl1_id', [1, 2, 3])
                ->where('a.lvl4_status', 1)
                ->orderBy('a.lvl4_final_codes', 'ASC');

        return $builder->get()->getResultArray();
    }

    // ── Fee Type account lookups ──────────────────────────────────────────────

    /**
     * Assets accounts for Student Fee Receivable (lvl3_id = 17).
     * Used in the Assets dropdown of the Fee Type form.
     */
    public function getStudentFeeRecAssets(): array
    {
        return $this->where('lvl3_id', 17)->findAll();
    }

    /**
     * Liability accounts (lvl3_id = 22 — adjust to your actual chart of accounts).
     * Used in the Liability dropdown of the Fee Type form.
     */
    public function getStudentFeeRecLiability(): array
    {
        return $this->where('lvl3_id', 22)->findAll();
    }

    /**
     * Revenue accounts (lvl3_id = 32 — adjust to your actual chart of accounts).
     * Used in the Revenue dropdown of the Fee Type form.
     */
    public function getStudentFeeRecRevenue(): array
    {
        return $this->where('lvl3_id', 32)->findAll();
    }
}