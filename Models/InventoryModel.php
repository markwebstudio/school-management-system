<?php

namespace App\Models;

/**
 * InventoryModel — Items, stock-in/out, suppliers, low-stock alerts.
 * File: app/Models/InventoryModel.php
 */
class InventoryModel extends TenantModel
{
    protected $table      = 'inventory_items';
    protected $primaryKey = 'item_id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id','category_id','item_code','item_name','unit',
        'current_stock','min_stock','unit_cost','location',
        'description','is_active','created_by',
    ];

    // ── Items ─────────────────────────────────────────────────────────────────

    public function getAllItems(int $categoryId = 0, bool $lowStockOnly = false): array
    {
        $q = $this->db->table('inventory_items i')
            ->select('i.*, ic.category_name')
            ->join('inventory_categories ic','ic.category_id=i.category_id','left')
            ->where('i.tenant_id', $this->getTenantId())
            ->where('i.is_active', 1)
            ->orderBy('ic.category_name')->orderBy('i.item_name');

        if ($categoryId)  $q->where('i.category_id', $categoryId);
        if ($lowStockOnly) $q->where('i.current_stock <=', $this->db->raw('i.min_stock'));
        return $q->get()->getResultArray();
    }

    public function getLowStockItems(): array
    {
        return $this->db->query("
            SELECT i.*, ic.category_name
            FROM inventory_items i
            LEFT JOIN inventory_categories ic ON ic.category_id=i.category_id
            WHERE i.tenant_id=? AND i.is_active=1
              AND i.current_stock <= i.min_stock AND i.min_stock > 0
            ORDER BY (i.current_stock / GREATEST(i.min_stock,1)) ASC
        ", [$this->getTenantId()])->getResultArray();
    }

    public function saveItem(array $data, int $itemId = 0): int
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($itemId) { $this->update($itemId, $data); return $itemId; }
        return (int) $this->insert($data);
    }

    // ── Categories & Suppliers ────────────────────────────────────────────────

    public function getCategories(): array
    {
        return $this->db->table('inventory_categories')
            ->where('tenant_id',$this->getTenantId())
            ->where('is_active',1)->orderBy('category_name')
            ->get()->getResultArray();
    }

    public function saveCategory(string $name, string $desc = '', int $catId = 0): void
    {
        $d = ['tenant_id'=>$this->getTenantId(),'category_name'=>$name,'description'=>$desc,'is_active'=>1];
        $catId ? $this->db->table('inventory_categories')->where('category_id',$catId)->update($d)
               : $this->db->table('inventory_categories')->insert($d);
    }

    public function getSuppliers(): array
    {
        return $this->db->table('inventory_suppliers')
            ->where('tenant_id',$this->getTenantId())
            ->where('is_active',1)->orderBy('supplier_name')
            ->get()->getResultArray();
    }

    public function saveSupplier(array $data, int $suppId = 0): void
    {
        $data['tenant_id'] = $this->getTenantId();
        $suppId ? $this->db->table('inventory_suppliers')->where('supplier_id',$suppId)->update($data)
                : $this->db->table('inventory_suppliers')->insert($data);
    }

    // ── Stock Transactions ────────────────────────────────────────────────────

    /**
     * recordTransaction() — purchase (in) / issue (out) / adjustment / return
     * Atomically updates current_stock and inserts a transaction row.
     */
    public function recordTransaction(array $data): int
    {
        $itemId   = (int) $data['item_id'];
        $qty      = (float) $data['quantity'];
        $txnType  = $data['txn_type'];
        $tenantId = $this->getTenantId();

        // Determine stock direction
        $positive = in_array($txnType, ['purchase', 'return', 'adjustment'], true);

        // For adjustment, qty can be negative (correction downward) — use as-is
        $stockChange = ($txnType === 'adjustment')
            ? $qty
            : ($positive ? $qty : -$qty);

        // Guard: cannot issue more than available
        if (!$positive && $txnType !== 'adjustment') {
            $item = $this->db->table('inventory_items')
                ->where('item_id',$itemId)->where('tenant_id',$tenantId)
                ->get()->getRowArray();
            if (!$item || $item['current_stock'] < $qty) {
                throw new \RuntimeException("Insufficient stock. Available: " . ($item['current_stock'] ?? 0));
            }
        }

        $this->db->transStart();

        $data['tenant_id']  = $tenantId;
        $data['total_cost'] = round($qty * (float)($data['unit_cost'] ?? 0), 2);
        $data['txn_date']   = $data['txn_date'] ?? date('Y-m-d');
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('inventory_transactions')->insert($data);
        $txnId = (int) $this->db->insertID();

        $this->db->table('inventory_items')
            ->where('item_id',$itemId)->where('tenant_id',$tenantId)
            ->set('current_stock', "current_stock + ({$stockChange})", false)
            ->update();

        // Also update unit_cost for purchases (moving average would be more complex — use last purchase price)
        if ($txnType === 'purchase' && isset($data['unit_cost']) && $data['unit_cost'] > 0) {
            $this->db->table('inventory_items')
                ->where('item_id',$itemId)->where('tenant_id',$tenantId)
                ->update(['unit_cost' => $data['unit_cost']]);
        }

        $this->db->transComplete();
        if (!$this->db->transStatus()) throw new \RuntimeException('Failed to record transaction.');
        return $txnId;
    }

    public function getTransactions(int $itemId = 0, string $from = '', string $to = '', int $limit = 100): array
    {
        $q = $this->db->table('inventory_transactions t')
            ->select('t.*, i.item_name, i.unit, ic.category_name, s.supplier_name')
            ->join('inventory_items i','i.item_id=t.item_id','left')
            ->join('inventory_categories ic','ic.category_id=i.category_id','left')
            ->join('inventory_suppliers s','s.supplier_id=t.supplier_id','left')
            ->where('t.tenant_id', $this->getTenantId())
            ->orderBy('t.txn_date','DESC')->orderBy('t.created_at','DESC')
            ->limit($limit);
        if ($itemId) $q->where('t.item_id', $itemId);
        if ($from)   $q->where('t.txn_date >=', $from);
        if ($to)     $q->where('t.txn_date <=', $to);
        return $q->get()->getResultArray();
    }

    // ── Dashboard Stats ───────────────────────────────────────────────────────

    public function getDashboardStats(): array
    {
        $tid = $this->getTenantId();
        return [
            'total_items'       => (int)$this->db->query("SELECT COUNT(*) c FROM inventory_items WHERE tenant_id=? AND is_active=1",[$tid])->getRowArray()['c'],
            'low_stock_items'   => (int)$this->db->query("SELECT COUNT(*) c FROM inventory_items WHERE tenant_id=? AND is_active=1 AND current_stock<=min_stock AND min_stock>0",[$tid])->getRowArray()['c'],
            'out_of_stock'      => (int)$this->db->query("SELECT COUNT(*) c FROM inventory_items WHERE tenant_id=? AND is_active=1 AND current_stock=0",[$tid])->getRowArray()['c'],
            'total_value'       => (float)$this->db->query("SELECT COALESCE(SUM(current_stock*unit_cost),0) c FROM inventory_items WHERE tenant_id=? AND is_active=1",[$tid])->getRowArray()['c'],
            'total_categories'  => (int)$this->db->query("SELECT COUNT(*) c FROM inventory_categories WHERE tenant_id=? AND is_active=1",[$tid])->getRowArray()['c'],
            'today_issues'      => (int)$this->db->query("SELECT COUNT(*) c FROM inventory_transactions WHERE tenant_id=? AND txn_type='issue' AND txn_date=CURDATE()",[$tid])->getRowArray()['c'],
        ];
    }
}