<?php

namespace App\Controllers;

use App\Models\LibraryModel;
use App\Models\schoolRegModel;
use App\Models\studentModel;
use App\Models\HrStaffModel;
use App\Services\AuditLogger;

/**
 * LibraryCont — Library Management
 *
 * Routes (add to Routes.php):
 *   $routes->group('mws-library', function ($routes) {
 *       $routes->get('/',                       'LibraryCont::Manage');
 *       $routes->get('books',                   'LibraryCont::GetBooks');
 *       $routes->post('save-book',              'LibraryCont::SaveBook');
 *       $routes->post('delete-book',            'LibraryCont::DeleteBook');
 *       $routes->get('categories',              'LibraryCont::GetCategories');
 *       $routes->post('save-category',          'LibraryCont::SaveCategory');
 *       $routes->get('issue',                   'LibraryCont::ManageIssue');
 *       $routes->post('issue-book',             'LibraryCont::IssueBook');
 *       $routes->post('return-book',            'LibraryCont::ReturnBook');
 *       $routes->get('active-issues',           'LibraryCont::GetActiveIssues');
 *       $routes->get('history',                 'LibraryCont::GetHistory');
 *       $routes->get('member/search',           'LibraryCont::SearchMember');
 *       $routes->get('settings',                'LibraryCont::ManageSettings');
 *       $routes->post('save-settings',          'LibraryCont::SaveSettings');
 *       $routes->get('stats',                   'LibraryCont::GetStats');
 *   });
 *
 * File: app/Controllers/LibraryCont.php
 */
class LibraryCont extends BaseController
{
    protected LibraryModel  $libModel;
    protected schoolRegModel $schoolModel;
    protected studentModel  $studentModel;
    protected HrStaffModel  $staffModel;

    public function __construct()
    {
        if (!\App\Services\FeatureFlagService::isEnabled('library')) {
            redirect()->to(base_url('mws-dashboard'))->with('error','Library module is not enabled.')->send();
            exit;
        }
        $this->libModel    = new LibraryModel();
        $this->schoolModel = new schoolRegModel();
        $this->studentModel= new studentModel();
        $this->staffModel  = new HrStaffModel();
        helper(['url','general']);
    }

    // ── Main Page ─────────────────────────────────────────────────────────────

    public function Manage()
    {
        return view('library/manage_library', [
            'title'       => 'Library Management',
            'stats'       => $this->libModel->getDashboardStats(),
            'categories'  => $this->libModel->getCategories(),
            'settings'    => $this->libModel->getFineSettings(),
        ]);
    }

    // ── Books ─────────────────────────────────────────────────────────────────

    public function GetBooks()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $catId  = (int)($this->request->getGet('category_id') ?? 0);
        $search = trim($this->request->getGet('search') ?? '');
        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->libModel->getAllBooks($catId, $search),
        ]);
    }

    public function SaveBook()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $bookId  = (int)($this->request->getPost('book_id') ?? 0);
        $title   = trim($this->request->getPost('title') ?? '');
        if (!$title) return $this->jsonError('Book title is required.');

        // Handle cover image upload
        $coverImage = null;
        $file = $this->request->getFile('cover_image');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            if (!in_array(strtolower($file->getClientExtension()), ['jpg','jpeg','png','webp']))
                return $this->jsonError('Only JPG, PNG or WEBP images allowed.');
            $name = $file->getRandomName();
            $file->move(WRITEPATH . 'uploads/library/covers/', $name);
            $coverImage = $name;

        }

        $data = [
            'category_id'   => (int)($this->request->getPost('category_id') ?? 0) ?: null,
            'title'         => $title,
            'author'        => trim($this->request->getPost('author')      ?? ''),
            'publisher'     => trim($this->request->getPost('publisher')   ?? ''),
            'isbn'          => trim($this->request->getPost('isbn')        ?? ''),
            'edition'       => trim($this->request->getPost('edition')     ?? ''),
            'language'      => $this->request->getPost('language') ?? 'English',
            'total_copies'  => max(1,(int)($this->request->getPost('total_copies') ?? 1)),
            'rack_location' => trim($this->request->getPost('rack_location') ?? ''),
            'description'   => trim($this->request->getPost('description')  ?? ''),
            'published_year'=> $this->request->getPost('published_year') ?: null,
            'price'         => (float)($this->request->getPost('price') ?? 0),
            'created_by'    => (int)session()->get('user_id'),
        ];
        if ($coverImage) $data['cover_image'] = $coverImage;

        $newId = $this->libModel->saveBook($data, $bookId);
        AuditLogger::log('Library', $bookId ? 'book_updated' : 'book_added', $newId, $title);
        return $this->response->setJSON(['status'=>true,'message'=>$bookId?'Book updated.':'Book added successfully.','id'=>$newId]);
    }

    public function DeleteBook()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id = (int)($this->request->getPost('book_id') ?? 0);
        if (!$id) return $this->jsonError('Book ID required.');

        // Check no active issues
        $issues = $this->libModel->getActiveIssuances(0);
        $active = array_filter($issues, fn($i) => (int)$i['book_id'] === $id);
        if (!empty($active)) return $this->jsonError('Cannot delete — this book has active issues. Return all copies first.');

        $this->libModel->update($id, ['is_active' => 0]);
        AuditLogger::log('Library','book_deleted',$id);
        return $this->response->setJSON(['status'=>true,'message'=>'Book removed from catalogue.']);
    }

    public function GetCategories()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON(['status'=>true,'data'=>$this->libModel->getCategories()]);
    }

    public function SaveCategory()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $name  = trim($this->request->getPost('category_name') ?? '');
        $catId = (int)($this->request->getPost('category_id') ?? 0);
        if (!$name) return $this->jsonError('Category name required.');
        $this->libModel->saveCategory($name, $catId);
        return $this->response->setJSON(['status'=>true,'message'=>$catId?'Category updated.':'Category added.']);
    }

    // ── Issue / Return ────────────────────────────────────────────────────────

    public function ManageIssue()
    {
        return view('library/manage_issue', [
            'title'          => 'Book Issue & Return',
            'activeIssuances'=> $this->libModel->getActiveIssuances(),
            'settings'       => $this->libModel->getFineSettings(),
        ]);
    }

    public function IssueBook()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $bookId     = (int)($this->request->getPost('book_id')     ?? 0);
        $memberType = $this->request->getPost('member_type')        ?? 'student';
        $refId      = (int)($this->request->getPost('reference_id') ?? 0);
        $dueDays    = (int)($this->request->getPost('due_days')     ?? 14);

        if (!$bookId || !$refId) return $this->jsonError('Book and member are required.');

        // Enroll member if not already
        $settings = $this->libModel->getFineSettings();
        $maxBooks = $memberType === 'staff'
            ? ($settings['max_books_staff'] ?? 5)
            : ($settings['max_books_student'] ?? 3);

        $memberId = $this->libModel->enrollMember($memberType, $refId, $maxBooks);
        $dueDate  = date('Y-m-d', strtotime("+{$dueDays} days"));

        try {
            $txnId = $this->libModel->issueBook(
                $bookId, $memberId, $dueDate,
                (float)($settings['fine_per_day'] ?? 5),
                (int)session()->get('user_id')
            );
            AuditLogger::log('Library','book_issued',$txnId,"Book#{$bookId} → Member#{$memberId}");
            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Book issued successfully. Due: ' . date('d M Y', strtotime($dueDate)),
                'txn_id'  => $txnId,
                'due_date'=> $dueDate,
            ]);
        } catch (\RuntimeException $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    public function ReturnBook()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $txnId = (int)($this->request->getPost('txn_id') ?? 0);
        if (!$txnId) return $this->jsonError('Transaction ID required.');

        try {
            $result = $this->libModel->returnBook($txnId, (int)session()->get('user_id'));
            AuditLogger::log('Library','book_returned',$txnId);
            return $this->response->setJSON([
                'status'      => true,
                'message'     => 'Book returned successfully.' . ($result['fine_amount'] > 0 ? " Fine: PKR {$result['fine_amount']}" : ''),
                'fine_days'   => $result['fine_days'],
                'fine_amount' => $result['fine_amount'],
            ]);
        } catch (\RuntimeException $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    public function GetActiveIssues()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $memberId = (int)($this->request->getGet('member_id') ?? 0);
        return $this->response->setJSON(['status'=>true,'data'=>$this->libModel->getActiveIssuances($memberId)]);
    }

    public function GetHistory()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $memberId = (int)($this->request->getGet('member_id') ?? 0);
        $bookId   = (int)($this->request->getGet('book_id')   ?? 0);
        return $this->response->setJSON(['status'=>true,'data'=>$this->libModel->getTransactionHistory($memberId,$bookId)]);
    }

    // ── Member Search (AJAX autocomplete) ─────────────────────────────────────

    public function SearchMember()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $type   = $this->request->getGet('type')   ?? 'student';
        $search = trim($this->request->getGet('q') ?? '');
        if (strlen($search) < 2) return $this->response->setJSON(['status'=>true,'data'=>[]]);

        $s = $this->db->escapeLikeString($search);
        if ($type === 'student') {
            $rows = \Config\Database::connect()->query(
                "SELECT student_id AS id, student_name AS name, reg_num,
                        CONCAT(class_name,' ',sec_name) AS detail
                 FROM student_data sd
                 LEFT JOIN classes_data c ON c.class_id=sd.class_id
                 LEFT JOIN section_data sec ON sec.section_id=sd.section_id
                 WHERE sd.tenant_id=? AND sd.st_status=1
                   AND (sd.student_name LIKE ? OR sd.reg_num LIKE ?)
                 LIMIT 10",
                [(int)session()->get('tenant_id'), "%{$s}%", "%{$s}%"]
            )->getResultArray();
        } else {
            $rows = \Config\Database::connect()->query(
                "SELECT staff_id AS id, full_name AS name, emp_num AS reg_num, desig_name AS detail
                 FROM hr_staff s
                 LEFT JOIN hr_designations d ON d.desig_id=s.desig_id
                 WHERE s.tenant_id=? AND s.status='Active'
                   AND (s.full_name LIKE ? OR s.emp_num LIKE ?)
                 LIMIT 10",
                [(int)session()->get('tenant_id'), "%{$s}%", "%{$s}%"]
            )->getResultArray();
        }
        return $this->response->setJSON(['status'=>true,'data'=>$rows]);
    }

    // ── Settings ──────────────────────────────────────────────────────────────

    public function ManageSettings()
    {
        return view('library/library_settings', [
            'title'    => 'Library Settings',
            'settings' => $this->libModel->getFineSettings(),
        ]);
    }

    public function SaveSettings()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $this->libModel->saveFineSettings([
            'fine_per_day'       => (float)($this->request->getPost('fine_per_day') ?? 5),
            'max_borrow_days'    => (int)($this->request->getPost('max_borrow_days') ?? 14),
            'max_books_student'  => (int)($this->request->getPost('max_books_student') ?? 3),
            'max_books_staff'    => (int)($this->request->getPost('max_books_staff') ?? 5),
        ]);
        return $this->response->setJSON(['status'=>true,'message'=>'Library settings saved.']);
    }

    public function GetStats()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON(['status'=>true,'data'=>$this->libModel->getDashboardStats()]);
    }

    private function jsonError(string $msg, int $code = 400)
    {
        return $this->response->setStatusCode($code)->setJSON(['status'=>false,'message'=>$msg]);
    }
}