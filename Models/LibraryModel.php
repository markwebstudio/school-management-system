<?php

namespace App\Models;

/**
 * LibraryModel — Books, members, transactions, fines.
 * File: app/Models/LibraryModel.php
 */
class LibraryModel extends TenantModel
{
    protected $table      = 'library_books';
    protected $primaryKey = 'book_id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id','category_id','title','author','publisher','isbn',
        'edition','language','total_copies','available_copies',
        'rack_location','cover_image','description','published_year',
        'price','is_active','created_by',
    ];

    // ── Books ─────────────────────────────────────────────────────────────────

    public function getAllBooks(int $categoryId = 0, string $search = ''): array
    {
        $q = $this->db->table('library_books b')
            ->select('b.*, lc.category_name,
                      (SELECT COUNT(*) FROM library_transactions t
                       WHERE t.book_id=b.book_id AND t.return_date IS NULL
                         AND t.txn_type="issue" AND t.tenant_id=b.tenant_id) AS issued_count')
            ->join('library_categories lc','lc.category_id=b.category_id','left')
            ->where('b.tenant_id', $this->getTenantId())
            ->where('b.is_active',  1)
            ->orderBy('b.title', 'ASC');

        if ($categoryId) $q->where('b.category_id', $categoryId);
        if ($search) {
            $s = $this->db->escapeLikeString($search);
            $q->groupStart()
              ->like('b.title',  $s)
              ->orLike('b.author',  $s)
              ->orLike('b.isbn', $s)
              ->groupEnd();
        }
        return $q->get()->getResultArray();
    }

    public function getBookById(int $bookId): ?array
    {
        return $this->db->table('library_books b')
            ->select('b.*, lc.category_name')
            ->join('library_categories lc','lc.category_id=b.category_id','left')
            ->where('b.book_id',   $bookId)
            ->where('b.tenant_id', $this->getTenantId())
            ->get()->getRowArray() ?: null;
    }

    /** Save book — insert or update. Adjusts available_copies on total change. */
    public function saveBook(array $data, int $bookId = 0): int
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($bookId) {
            // If total_copies changed, adjust available proportionally
            $existing = $this->find($bookId);
            if ($existing && isset($data['total_copies'])) {
                $diff = (int)$data['total_copies'] - (int)$existing['total_copies'];
                $data['available_copies'] = max(0, (int)$existing['available_copies'] + $diff);
            }
            $this->update($bookId, $data);
            return $bookId;
        }
        $data['available_copies'] = $data['total_copies'] ?? 1;
        return (int) $this->insert($data);
    }

    public function getCategories(): array
    {
        return $this->db->table('library_categories')
            ->where('tenant_id', $this->getTenantId())
            ->where('is_active', 1)
            ->orderBy('category_name')
            ->get()->getResultArray();
    }

    public function saveCategory(string $name, int $catId = 0): void
    {
        $data = ['tenant_id' => $this->getTenantId(), 'category_name' => $name, 'is_active' => 1];
        if ($catId) $this->db->table('library_categories')->where('category_id',$catId)->update($data);
        else        $this->db->table('library_categories')->insert($data);
    }

    // ── Members ───────────────────────────────────────────────────────────────

    public function getMemberByRef(string $type, int $refId): ?array
    {
        return $this->db->table('library_members')
            ->where('tenant_id',   $this->getTenantId())
            ->where('member_type', $type)
            ->where('reference_id',$refId)
            ->get()->getRowArray() ?: null;
    }

    public function enrollMember(string $type, int $refId, int $maxBooks = 3): int
    {
        $existing = $this->getMemberByRef($type, $refId);
        if ($existing) {
            $this->db->table('library_members')->where('member_id',$existing['member_id'])
                ->update(['is_active'=>1,'max_books'=>$maxBooks]);
            return (int) $existing['member_id'];
        }
        $this->db->table('library_members')->insert([
            'tenant_id'    => $this->getTenantId(),
            'member_type'  => $type,
            'reference_id' => $refId,
            'max_books'    => $maxBooks,
            'is_active'    => 1,
            'enrolled_at'  => date('Y-m-d'),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }

    public function getMemberWithDetail(int $memberId): ?array
    {
        $m = $this->db->table('library_members')->where('member_id',$memberId)
                ->where('tenant_id',$this->getTenantId())->get()->getRowArray();
        if (!$m) return null;

        if ($m['member_type'] === 'student') {
            $ref = $this->db->table('student_data sd')
                ->select('sd.student_name AS name, sd.reg_num, c.class_name, sec.sec_name')
                ->join('classes_data c','c.class_id=sd.class_id','left')
                ->join('section_data sec','sec.section_id=sd.section_id','left')
                ->where('sd.student_id',$m['reference_id'])
                ->get()->getRowArray() ?: [];
        } else {
            $ref = $this->db->table('hr_staff')
                ->select('full_name AS name, emp_num AS reg_num')
                ->where('staff_id',$m['reference_id'])->get()->getRowArray() ?: [];
        }
        return array_merge($m, $ref);
    }

    // ── Transactions ──────────────────────────────────────────────────────────

    public function issueBook(int $bookId, int $memberId, string $dueDate, float $finePerDay, int $issuedBy): int
    {
        $settings = $this->getFineSettings();
        $member   = $this->db->table('library_members')->where('member_id',$memberId)->get()->getRowArray();
        $issued   = $this->getIssuedCountForMember($memberId);

        if ($issued >= ($member['max_books'] ?? $settings['max_books_student'])) {
            throw new \RuntimeException('Member has reached maximum book limit.');
        }

        $available = (int) $this->db->table('library_books')
            ->where('book_id',$bookId)->where('tenant_id',$this->getTenantId())
            ->get()->getRowArray()['available_copies'] ?? 0;

        if ($available < 1) throw new \RuntimeException('No copies available for this book.');

        $this->db->transStart();

        $this->db->table('library_transactions')->insert([
            'tenant_id'    => $this->getTenantId(),
            'book_id'      => $bookId,
            'member_id'    => $memberId,
            'txn_type'     => 'issue',
            'issue_date'   => date('Y-m-d'),
            'due_date'     => $dueDate,
            'fine_per_day' => $finePerDay,
            'issued_by'    => $issuedBy,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        $txnId = (int) $this->db->insertID();

        $this->db->table('library_books')
            ->where('book_id',$bookId)->where('tenant_id',$this->getTenantId())
            ->set('available_copies','available_copies - 1', false)
            ->update();

        $this->db->transComplete();
        if (!$this->db->transStatus()) throw new \RuntimeException('Failed to issue book. Please try again.');
        return $txnId;
    }

    public function returnBook(int $txnId, int $returnedTo): array
    {
        $txn = $this->db->table('library_transactions')
            ->where('txn_id',$txnId)->where('tenant_id',$this->getTenantId())
            ->get()->getRowArray();

        if (!$txn || $txn['return_date']) throw new \RuntimeException('Transaction not found or already returned.');

        $returnDate = date('Y-m-d');
        $dueDate    = $txn['due_date'];
        $fineDays   = 0;
        $fineAmount = 0.00;

        if ($returnDate > $dueDate) {
            $fineDays   = (int) floor((strtotime($returnDate) - strtotime($dueDate)) / 86400);
            $fineAmount = round($fineDays * (float)$txn['fine_per_day'], 2);
        }

        $this->db->transStart();

        $this->db->table('library_transactions')->where('txn_id',$txnId)->update([
            'txn_type'     => 'returned',
            'return_date'  => $returnDate,
            'fine_days'    => $fineDays,
            'fine_amount'  => $fineAmount,
            'returned_to'  => $returnedTo,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        $this->db->table('library_books')
            ->where('book_id',$txn['book_id'])->where('tenant_id',$this->getTenantId())
            ->set('available_copies','available_copies + 1', false)->update();

        $this->db->transComplete();
        return ['fine_days'=>$fineDays,'fine_amount'=>$fineAmount,'return_date'=>$returnDate];
    }

    public function getActiveIssuances(int $memberId = 0): array
    {
        $q = $this->db->table('library_transactions t')
            ->select('t.*, b.title, b.isbn, b.rack_location,
                      DATEDIFF(CURDATE(), t.due_date) AS overdue_days,
                      IF(CURDATE()>t.due_date, DATEDIFF(CURDATE(),t.due_date)*t.fine_per_day, 0) AS accrued_fine')
            ->join('library_books b','b.book_id=t.book_id','left')
            ->where('t.tenant_id', $this->getTenantId())
            ->where('t.txn_type',  'issue')
            ->whereNull('t.return_date')
            ->orderBy('t.due_date', 'ASC');
        if ($memberId) $q->where('t.member_id', $memberId);
        return $q->get()->getResultArray();
    }

    public function getIssuedCountForMember(int $memberId): int
    {
        return (int) $this->db->table('library_transactions')
            ->where('tenant_id',$this->getTenantId())
            ->where('member_id',$memberId)
            ->where('txn_type','issue')
            ->whereNull('return_date')
            ->countAllResults();
    }

    public function getTransactionHistory(int $memberId = 0, int $bookId = 0, int $limit = 50): array
    {
        $q = $this->db->table('library_transactions t')
            ->select('t.*, b.title, b.isbn')
            ->join('library_books b','b.book_id=t.book_id','left')
            ->where('t.tenant_id', $this->getTenantId())
            ->orderBy('t.created_at','DESC')->limit($limit);
        if ($memberId) $q->where('t.member_id', $memberId);
        if ($bookId)   $q->where('t.book_id',   $bookId);
        return $q->get()->getResultArray();
    }

    // ── Fine Settings ─────────────────────────────────────────────────────────

    public function getFineSettings(): array
    {
        return $this->db->table('library_fine_settings')
            ->where('tenant_id', $this->getTenantId())
            ->get()->getRowArray() ?: [
                'fine_per_day'       => 5.00,
                'max_borrow_days'    => 14,
                'max_books_student'  => 3,
                'max_books_staff'    => 5,
            ];
    }

    public function saveFineSettings(array $data): void
    {
        $tid      = $this->getTenantId();
        $existing = $this->db->table('library_fine_settings')->where('tenant_id',$tid)->get()->getRowArray();
        $data['tenant_id']  = $tid;
        $data['updated_at'] = date('Y-m-d H:i:s');
        if ($existing) $this->db->table('library_fine_settings')->where('tenant_id',$tid)->update($data);
        else           $this->db->table('library_fine_settings')->insert($data);
    }

    // ── Dashboard Stats ───────────────────────────────────────────────────────

    public function getDashboardStats(): array
    {
        $tid = $this->getTenantId();
        return [
            'total_books'    => (int)$this->db->query("SELECT COUNT(*) c FROM library_books WHERE tenant_id=? AND is_active=1",[$tid])->getRowArray()['c'],
            'available'      => (int)$this->db->query("SELECT COALESCE(SUM(available_copies),0) c FROM library_books WHERE tenant_id=? AND is_active=1",[$tid])->getRowArray()['c'],
            'issued'         => (int)$this->db->query("SELECT COUNT(*) c FROM library_transactions WHERE tenant_id=? AND txn_type='issue' AND return_date IS NULL",[$tid])->getRowArray()['c'],
            'overdue'        => (int)$this->db->query("SELECT COUNT(*) c FROM library_transactions WHERE tenant_id=? AND txn_type='issue' AND return_date IS NULL AND due_date<CURDATE()",[$tid])->getRowArray()['c'],
            'total_members'  => (int)$this->db->query("SELECT COUNT(*) c FROM library_members WHERE tenant_id=? AND is_active=1",[$tid])->getRowArray()['c'],
            'fines_pending'  => (float)$this->db->query("SELECT COALESCE(SUM(fine_amount),0) c FROM library_transactions WHERE tenant_id=? AND fine_paid=0 AND fine_amount>0",[$tid])->getRowArray()['c'],
        ];
    }
}