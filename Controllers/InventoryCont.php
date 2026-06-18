<?php

namespace App\Controllers;

use App\Models\InventoryModel;
use App\Models\schoolRegModel;
use App\Services\AuditLogger;

/**
 * InventoryCont — Inventory (Stock) Management
 *
 * Routes (add to Routes.php):
 *   $routes->group('mws-inventory', function ($routes) {
 *       $routes->get('/',                       'InventoryCont::Manage');
 *       $routes->get('items',                   'InventoryCont::GetItems');
 *       $routes->post('save-item',              'InventoryCont::SaveItem');
 *       $routes->post('delete-item',            'InventoryCont::DeleteItem');
 *       $routes->get('categories',              'InventoryCont::GetCategories');
 *       $routes->post('save-category',          'InventoryCont::SaveCategory');
 *       $routes->get('suppliers',               'InventoryCont::GetSuppliers');
 *       $routes->post('save-supplier',          'InventoryCont::SaveSupplier');
 *       $routes->post('stock-in',               'InventoryCont::StockIn');
 *       $routes->post('stock-out',              'InventoryCont::StockOut');
 *       $routes->post('adjust-stock',           'InventoryCont::AdjustStock');
 *       $routes->get('transactions',            'InventoryCont::GetTransactions');
 *       $routes->get('low-stock',               'InventoryCont::GetLowStock');
 *       $routes->get('stats',                   'InventoryCont::GetStats');
 *   });
 *
 * File: app/Controllers/InventoryCont.php
 */
class InventoryCont extends BaseController
{
    protected InventoryModel $invModel;
    protected schoolRegModel $schoolModel;

    public function __construct()
    {
        if (!\App\Services\FeatureFlagService::isEnabled('inventory')) {
            redirect()->to(base_url('mws-dashboard'))->with('error','Inventory module is not enabled.')->send();
            exit;
        }
        $this->invModel    = new InventoryModel();
        $this->schoolModel = new schoolRegModel();
        helper(['url','general']);
    }

    public function Manage()
    {
        return view('inventory/manage_inventory', [
            'title'      => 'Inventory Management',
            'stats'      => $this->invModel->getDashboardStats(),
            'categories' => $this->invModel->getCategories(),
            'suppliers'  => $this->invModel->getSuppliers(),
        ]);
    }

    // ── Items ─────────────────────────────────────────────────────────────────

    public function GetItems()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $catId   = (int)($this->request->getGet('category_id') ?? 0);
        $lowOnly = (bool)($this->request->getGet('low_stock') ?? false);
        return $this->response->setJSON(['status'=>true,'data'=>$this->invModel->getAllItems($catId,$lowOnly)]);
    }

    public function SaveItem()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $itemId   = (int)($this->request->getPost('item_id') ?? 0);
        $itemName = trim($this->request->getPost('item_name') ?? '');
        if (!$itemName) return $this->jsonError('Item name is required.');

        $data = [
            'category_id' => (int)($this->request->getPost('category_id') ?? 0) ?: null,
            'item_code'   => trim($this->request->getPost('item_code')    ?? ''),
            'item_name'   => $itemName,
            'unit'        => $this->request->getPost('unit')              ?? 'Piece',
            'min_stock'   => (float)($this->request->getPost('min_stock') ?? 0),
            'unit_cost'   => (float)($this->request->getPost('unit_cost') ?? 0),
            'location'    => trim($this->request->getPost('location')     ?? ''),
            'description' => trim($this->request->getPost('description')  ?? ''),
            'created_by'  => (int)session()->get('user_id'),
        ];

        $newId = $this->invModel->saveItem($data, $itemId);
        AuditLogger::log('Inventory', $itemId?'item_updated':'item_added', $newId, $itemName);
        return $this->response->setJSON(['status'=>true,'message'=>$itemId?'Item updated.':'Item added.','id'=>$newId]);
    }

    public function DeleteItem()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id = (int)($this->request->getPost('item_id') ?? 0);
        if (!$id) return $this->jsonError('Item ID required.');
        $this->invModel->update($id, ['is_active'=>0]);
        AuditLogger::log('Inventory','item_deleted',$id);
        return $this->response->setJSON(['status'=>true,'message'=>'Item deleted.']);
    }

    // ── Categories & Suppliers ────────────────────────────────────────────────

    public function GetCategories()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON(['status'=>true,'data'=>$this->invModel->getCategories()]);
    }

    public function SaveCategory()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $name  = trim($this->request->getPost('category_name') ?? '');
        $desc  = trim($this->request->getPost('description')   ?? '');
        $catId = (int)($this->request->getPost('category_id')  ?? 0);
        if (!$name) return $this->jsonError('Category name required.');
        $this->invModel->saveCategory($name, $desc, $catId);
        return $this->response->setJSON(['status'=>true,'message'=>$catId?'Category updated.':'Category added.']);
    }

    public function GetSuppliers()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON(['status'=>true,'data'=>$this->invModel->getSuppliers()]);
    }

    public function SaveSupplier()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $name   = trim($this->request->getPost('supplier_name') ?? '');
        $suppId = (int)($this->request->getPost('supplier_id')  ?? 0);
        if (!$name) return $this->jsonError('Supplier name required.');
        $this->invModel->saveSupplier([
            'supplier_name'  => $name,
            'contact_person' => trim($this->request->getPost('contact_person') ?? ''),
            'phone'          => trim($this->request->getPost('phone')          ?? ''),
            'email'          => trim($this->request->getPost('email')          ?? ''),
            'address'        => trim($this->request->getPost('address')        ?? ''),
            'is_active'      => 1,
        ], $suppId);
        return $this->response->setJSON(['status'=>true,'message'=>$suppId?'Supplier updated.':'Supplier added.']);
    }

    // ── Stock Transactions ────────────────────────────────────────────────────

    public function StockIn()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->doTransaction('purchase');
    }

    public function StockOut()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->doTransaction('issue');
    }

    public function AdjustStock()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->doTransaction('adjustment');
    }

    private function doTransaction(string $type)
    {
        $itemId  = (int)($this->request->getPost('item_id')   ?? 0);
        $qty     = (float)($this->request->getPost('quantity') ?? 0);
        if (!$itemId)   return $this->jsonError('Item is required.');
        if ($qty == 0)  return $this->jsonError('Quantity cannot be zero.');

        try {
            $txnId = $this->invModel->recordTransaction([
                'item_id'         => $itemId,
                'txn_type'        => $type,
                'quantity'        => $qty,
                'unit_cost'       => (float)($this->request->getPost('unit_cost')  ?? 0),
                'supplier_id'     => (int)($this->request->getPost('supplier_id')  ?? 0) ?: null,
                'issued_to_type'  => $this->request->getPost('issued_to_type')      ?: null,
                'issued_to_id'    => (int)($this->request->getPost('issued_to_id')  ?? 0) ?: null,
                'issued_to_name'  => trim($this->request->getPost('issued_to_name') ?? ''),
                'reference_num'   => trim($this->request->getPost('reference_num')  ?? ''),
                'txn_date'        => $this->request->getPost('txn_date') ?? date('Y-m-d'),
                'remarks'         => trim($this->request->getPost('remarks') ?? ''),
                'created_by'      => (int)session()->get('user_id'),
            ]);
            AuditLogger::log('Inventory',"stock_{$type}",$txnId,"Item#{$itemId} qty={$qty}");
            return $this->response->setJSON(['status'=>true,'message'=>ucfirst($type).' recorded successfully.','txn_id'=>$txnId]);
        } catch (\RuntimeException $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    public function GetTransactions()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $itemId = (int)($this->request->getGet('item_id') ?? 0);
        $from   = $this->request->getGet('from') ?? date('Y-m-01');
        $to     = $this->request->getGet('to')   ?? date('Y-m-d');
        return $this->response->setJSON(['status'=>true,'data'=>$this->invModel->getTransactions($itemId,$from,$to)]);
    }

    public function GetLowStock()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON(['status'=>true,'data'=>$this->invModel->getLowStockItems()]);
    }

    public function GetStats()
    {
        if (!$this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON(['status'=>true,'data'=>$this->invModel->getDashboardStats()]);
    }

    private function jsonError(string $msg, int $code = 400)
    {
        return $this->response->setStatusCode($code)->setJSON(['status'=>false,'message'=>$msg]);
    }
}