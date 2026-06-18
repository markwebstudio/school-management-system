<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * CreateExamTypes — adds exam_types table + seeds menu in pages_subpage / pages_innersubpage
 *
 * Run: php spark migrate
 * File: app/Database/Migrations/2026-06-14-100000_CreateExamTypes.php
 */
class CreateExamTypes extends Migration
{
    public function up(): void
    {
        // ── 1. Create exam_types table ────────────────────────────────────────
        $this->forge->addField([
            'exam_type_id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tenant_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 1,
            ],
            'exam_type_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'comment'    => 'e.g. 1st Term, 2nd Term, 3rd Term, Annual, Monthly Test',
            ],
            'exam_type_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
                'default'    => null,
                'comment'    => 'Short code e.g. T1, T2, T3, ANN',
            ],
            'description' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
            ],
            'sort_order' => [
                'type'       => 'INT',
                'constraint' => 5,
                'default'    => 0,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('exam_type_id', true);
        $this->forge->addKey(['tenant_id', 'is_active']);
        $this->forge->createTable('exam_types');

        $db = \Config\Database::connect();

        // ── 2. Seed default exam types for every existing tenant ──────────────
        $tenants  = $db->table('school_regist')->select('tenant_id')->get()->getResultArray();
        $defaults = [
            ['name' => '1st Term',     'code' => 'T1',  'desc' => 'First term examination. Results issued separately.',               'sort' => 1],
            ['name' => '2nd Term',     'code' => 'T2',  'desc' => 'Second term examination. Results issued separately.',              'sort' => 2],
            ['name' => '3rd Term',     'code' => 'T3',  'desc' => 'Third/final term. Combined positions issued after this term.',     'sort' => 3],
            ['name' => 'Annual',       'code' => 'ANN', 'desc' => 'Annual/year-end examination with final combined positions.',       'sort' => 4],
            ['name' => 'Monthly Test', 'code' => 'MON', 'desc' => 'Monthly class test. No formal positions issued.',                  'sort' => 5],
            ['name' => 'Class Test',   'code' => 'CT',  'desc' => 'Short in-class test or quiz.',                                     'sort' => 6],
            ['name' => 'Mock Exam',    'code' => 'MCK', 'desc' => 'Practice exam before the main board examination.',                 'sort' => 7],
            ['name' => 'Pre-Board',    'code' => 'PRB', 'desc' => 'Pre-board examination for board exam preparation.',                'sort' => 8],
        ];

        $rows = [];
        $now  = date('Y-m-d H:i:s');
        foreach ($tenants as $t) {
            foreach ($defaults as $d) {
                $rows[] = [
                    'tenant_id'      => $t['tenant_id'],
                    'exam_type_name' => $d['name'],
                    'exam_type_code' => $d['code'],
                    'description'    => $d['desc'],
                    'sort_order'     => $d['sort'],
                    'is_active'      => 1,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];
            }
        }
        if ($rows) {
            $db->table('exam_types')->insertBatch($rows);
        }

        // ── 3. Seed menu: pages_subpage (Exam Settings under Exams Management) ─
        //    page_id = 7  →  Exams Management
        //    sp_filterid = 5  →  5th item (after Schedule, Enter Marks, View Results, Report Cards)
        //
        // Only insert if not already present (safe to re-run)
        $existingSub = $db->table('pages_subpage')
            ->where('sp_url', '')
            ->where('page_id', 7)
            ->where('sp_name', 'Exam Settings')
            ->get()->getRowArray();

        if (!$existingSub) {
            $db->table('pages_subpage')->insert([
                'sp_name'          => 'Exam Settings',
                'sp_url'           => '',
                'sp_title'         => 'Exam Settings',
                'sp_imgpath'       => '<i class="fa-solid fa-angle-right"></i>',
                'page_id'          => 7,
                'sp_filterid'      => 5,
                'sp_status'        => '1',
                'sp_developermode' => '0',
                'module_price'     => 0,
                'is_core'          => 0,
            ]);
        }

        // Get the subpage_id of "Exam Settings" (just inserted or already existed)
        $subpage = $db->table('pages_subpage')
            ->where('sp_name', 'Exam Settings')
            ->where('page_id', 7)
            ->get()->getRowArray();

        $subpageId = $subpage['subpage_id'] ?? null;

        // ── 4. Seed inner sub-page: Exam Types under Exam Settings ────────────
        if ($subpageId) {
            $existingInner = $db->table('pages_innersubpage')
                ->where('spi_url', 'mws-exam-settings/exam-types')
                ->where('subpage_id', $subpageId)
                ->get()->getRowArray();

            if (!$existingInner) {
                $db->table('pages_innersubpage')->insert([
                    'spi_name'          => 'Exam Types',
                    'spi_url'           => 'mws-exam-settings/exam-types',
                    'spi_title'         => 'Exam Types',
                    'spi_image'         => '<i class="fa-solid fa-angle-right"></i>',
                    'subpage_id'        => $subpageId,
                    'spi_filterid'      => 1,
                    'spi_status'        => '1',
                    'spi_developermode' => '0',
                    'module_price'      => 0,
                    'is_core'           => 0,
                ]);
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('exam_types', true);

        // Remove menu entries
        $db = \Config\Database::connect();
        $db->table('pages_innersubpage')
            ->where('spi_url', 'mws-exam-settings/exam-types')
            ->delete();
        $db->table('pages_subpage')
            ->where('sp_name', 'Exam Settings')
            ->where('page_id', 7)
            ->delete();
    }
}