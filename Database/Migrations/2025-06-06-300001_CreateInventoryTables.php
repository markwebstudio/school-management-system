<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * 2025-06-06-300001_CreateInventoryTables
 *
 * FIX: All createTable() calls use IF NOT EXISTS (second arg = true).
 *      Safe to re-run after a partial crash.
 *
 * Tables:
 *   inventory_categories   — e.g. Stationery, Furniture, Lab Equipment
 *   inventory_suppliers    — vendor records
 *   inventory_items        — items catalogue with current stock
 *   inventory_transactions — purchase IN / issue OUT / adjustment / return
 *
 * File: app/Database/Migrations/2025-06-06-300001_CreateInventoryTables.php
 */
class CreateInventoryTables extends Migration
{
    public function up(): void
    {
        // ── inventory_categories ──────────────────────────────────────────────
        $this->forge->addField([
            'category_id'   => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'     => ['type'=>'INT','unsigned'=>true],
            'category_name' => ['type'=>'VARCHAR','constraint'=>100],
            'description'   => ['type'=>'VARCHAR','constraint'=>300,'null'=>true],
            'is_active'     => ['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('category_id', true);
        $this->forge->addKey(['tenant_id','is_active']);
        $this->forge->createTable('inventory_categories', true);  // IF NOT EXISTS

        // ── inventory_suppliers ───────────────────────────────────────────────
        $this->forge->addField([
            'supplier_id'    => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'      => ['type'=>'INT','unsigned'=>true],
            'supplier_name'  => ['type'=>'VARCHAR','constraint'=>200],
            'contact_person' => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'phone'          => ['type'=>'VARCHAR','constraint'=>20,'null'=>true],
            'email'          => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'address'        => ['type'=>'TEXT','null'=>true],
            'is_active'      => ['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'created_at'     => ['type'=>'DATETIME','null'=>true],
            'updated_at'     => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('supplier_id', true);
        $this->forge->addKey(['tenant_id','is_active']);
        $this->forge->createTable('inventory_suppliers', true);   // IF NOT EXISTS

        // ── inventory_items ───────────────────────────────────────────────────
        $this->forge->addField([
            'item_id'       => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'     => ['type'=>'INT','unsigned'=>true],
            'category_id'   => ['type'=>'INT','unsigned'=>true,'null'=>true,'default'=>null],
            'item_code'     => ['type'=>'VARCHAR','constraint'=>50,'null'=>true],
            'item_name'     => ['type'=>'VARCHAR','constraint'=>200],
            'unit'          => ['type'=>'VARCHAR','constraint'=>30,'default'=>'Piece',
                                'comment'=>'Piece,Box,Kg,Ltr,etc.'],
            'current_stock' => ['type'=>'DECIMAL','constraint'=>'10,2','default'=>0],
            'min_stock'     => ['type'=>'DECIMAL','constraint'=>'10,2','default'=>0,
                                'comment'=>'Alert threshold'],
            'unit_cost'     => ['type'=>'DECIMAL','constraint'=>'10,2','default'=>0],
            'location'      => ['type'=>'VARCHAR','constraint'=>100,'null'=>true,
                                'comment'=>'Store room/shelf'],
            'description'   => ['type'=>'TEXT','null'=>true],
            'is_active'     => ['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'created_by'    => ['type'=>'INT','unsigned'=>true,'null'=>true],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('item_id', true);
        $this->forge->addKey(['tenant_id','category_id','is_active']);
        $this->forge->addKey(['tenant_id','current_stock']);
        $this->forge->createTable('inventory_items', true);       // IF NOT EXISTS

        // ── inventory_transactions ────────────────────────────────────────────
        $this->forge->addField([
            'txn_id'         => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'      => ['type'=>'INT','unsigned'=>true],
            'item_id'        => ['type'=>'INT','unsigned'=>true],
            'txn_type'       => ['type'=>'ENUM',
                                 'constraint'=>['purchase','issue','adjustment','return'],
                                 'default'=>'purchase'],
            'quantity'       => ['type'=>'DECIMAL','constraint'=>'10,2'],
            'unit_cost'      => ['type'=>'DECIMAL','constraint'=>'10,2','default'=>0],
            'total_cost'     => ['type'=>'DECIMAL','constraint'=>'12,2','default'=>0],
            'supplier_id'    => ['type'=>'INT','unsigned'=>true,'null'=>true,'default'=>null],
            'issued_to_type' => ['type'=>'ENUM',
                                 'constraint'=>['student','staff','department','other'],
                                 'null'=>true],
            'issued_to_id'   => ['type'=>'INT','unsigned'=>true,'null'=>true,'default'=>null],
            'issued_to_name' => ['type'=>'VARCHAR','constraint'=>200,'null'=>true],
            'reference_num'  => ['type'=>'VARCHAR','constraint'=>100,'null'=>true,
                                 'comment'=>'PO/Invoice number'],
            'txn_date'       => ['type'=>'DATE'],
            'remarks'        => ['type'=>'VARCHAR','constraint'=>300,'null'=>true],
            'created_by'     => ['type'=>'INT','unsigned'=>true,'null'=>true],
            'created_at'     => ['type'=>'DATETIME','null'=>true],
            'updated_at'     => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('txn_id', true);
        $this->forge->addKey(['tenant_id','item_id','txn_type']);
        $this->forge->addKey(['tenant_id','txn_date']);
        $this->forge->createTable('inventory_transactions', true); // IF NOT EXISTS
    }

    public function down(): void
    {
        $this->forge->dropTable('inventory_transactions', true);
        $this->forge->dropTable('inventory_items',        true);
        $this->forge->dropTable('inventory_suppliers',    true);
        $this->forge->dropTable('inventory_categories',   true);
    }
}