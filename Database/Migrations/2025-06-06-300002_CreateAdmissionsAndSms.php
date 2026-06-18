<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * 2025-06-06-300002_CreateAdmissionsAndSms
 *
 * FIXES:
 *  1. All createTable() calls use IF NOT EXISTS (second arg = true)
 *     → safe to re-run after a partial crash
 *  2. system_settings INSERT uses ss_key / ss_value / ss_group / ss_label / ss_type
 *     (original used setting_key / setting_value / setting_group / description → crash)
 *
 * Tables:
 *   admission_applications  — public online enquiry/application form
 *   admission_documents     — uploaded docs per application
 *   sms_providers           — SMS gateway config per tenant
 *   sms_templates           — reusable message templates
 *   sms_logs                — all SMS sent with status
 *
 * File: app/Database/Migrations/2025-06-06-300002_CreateAdmissionsAndSms.php
 */
class CreateAdmissionsAndSms extends Migration
{
    public function up(): void
    {
        // ── admission_applications ────────────────────────────────────────────
        $this->forge->addField([
            'application_id'       => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'            => ['type'=>'INT','unsigned'=>true],
            'app_number'           => ['type'=>'VARCHAR','constraint'=>30,
                                       'comment'=>'AUTO: ADM-YYYY-00001'],
            'academic_year'        => ['type'=>'VARCHAR','constraint'=>20,'null'=>true],
            'status'               => ['type'=>'ENUM',
                                       'constraint'=>['draft','submitted','reviewing',
                                                      'shortlisted','admitted','rejected'],
                                       'default'=>'submitted'],
            'student_name'         => ['type'=>'VARCHAR','constraint'=>150],
            'date_birth'           => ['type'=>'DATE','null'=>true],
            'gender'               => ['type'=>'ENUM','constraint'=>['Male','Female','Other'],'null'=>true],
            'applying_class'       => ['type'=>'INT','unsigned'=>true,'null'=>true,
                                       'comment'=>'class_id'],
            'father_name'          => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'father_cnic'          => ['type'=>'VARCHAR','constraint'=>20,'null'=>true],
            'father_phone'         => ['type'=>'VARCHAR','constraint'=>20,'null'=>true],
            'mother_name'          => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'whatsapp_num'         => ['type'=>'VARCHAR','constraint'=>20,'null'=>true],
            'email'                => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'address'              => ['type'=>'TEXT','null'=>true],
            'prev_school'          => ['type'=>'VARCHAR','constraint'=>200,'null'=>true],
            'prev_grade'           => ['type'=>'VARCHAR','constraint'=>50,'null'=>true],
            'prev_percentage'      => ['type'=>'DECIMAL','constraint'=>'5,2','null'=>true],
            'notes'                => ['type'=>'TEXT','null'=>true],
            'admin_remarks'        => ['type'=>'TEXT','null'=>true],
            'test_score'           => ['type'=>'DECIMAL','constraint'=>'5,2','null'=>true],
            'test_date'            => ['type'=>'DATE','null'=>true],
            'interview_date'       => ['type'=>'DATE','null'=>true],
            'converted_student_id' => ['type'=>'INT','unsigned'=>true,'null'=>true,'default'=>null],
            'converted_at'         => ['type'=>'DATETIME','null'=>true],
            'converted_by'         => ['type'=>'INT','unsigned'=>true,'null'=>true],
            'submitted_at'         => ['type'=>'DATETIME','null'=>true],
            'reviewed_by'          => ['type'=>'INT','unsigned'=>true,'null'=>true],
            'ip_address'           => ['type'=>'VARCHAR','constraint'=>45,'null'=>true],
            'created_at'           => ['type'=>'DATETIME','null'=>true],
            'updated_at'           => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('application_id', true);
        $this->forge->addUniqueKey(['tenant_id','app_number']);
        $this->forge->addKey(['tenant_id','status']);
        $this->forge->addKey(['tenant_id','applying_class']);
        $this->forge->createTable('admission_applications', true);   // IF NOT EXISTS

        // ── admission_documents ───────────────────────────────────────────────
        $this->forge->addField([
            'doc_id'         => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'application_id' => ['type'=>'INT','unsigned'=>true],
            'tenant_id'      => ['type'=>'INT','unsigned'=>true],
            'doc_type'       => ['type'=>'VARCHAR','constraint'=>100,
                                 'comment'=>'birth_cert,transcript,photo,etc.'],
            'file_path'      => ['type'=>'VARCHAR','constraint'=>300],
            'original_name'  => ['type'=>'VARCHAR','constraint'=>200,'null'=>true],
            'file_size'      => ['type'=>'INT','unsigned'=>true,'null'=>true],
            'uploaded_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('doc_id', true);
        $this->forge->addKey(['application_id','tenant_id']);
        $this->forge->createTable('admission_documents', true);       // IF NOT EXISTS

        // ── sms_providers ─────────────────────────────────────────────────────
        $this->forge->addField([
            'provider_id'   => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'     => ['type'=>'INT','unsigned'=>true],
            'provider_name' => ['type'=>'VARCHAR','constraint'=>80],
            'api_url'       => ['type'=>'VARCHAR','constraint'=>300,'null'=>true],
            'api_key'       => ['type'=>'VARCHAR','constraint'=>200,'null'=>true],
            'api_secret'    => ['type'=>'VARCHAR','constraint'=>200,'null'=>true],
            'sender_id'     => ['type'=>'VARCHAR','constraint'=>50,'null'=>true,
                                'comment'=>'Originator/SenderID'],
            'account_sid'   => ['type'=>'VARCHAR','constraint'=>100,'null'=>true,
                                'comment'=>'Twilio Account SID'],
            'is_active'     => ['type'=>'TINYINT','constraint'=>1,'default'=>0],
            'test_mode'     => ['type'=>'TINYINT','constraint'=>1,'default'=>1,
                                'comment'=>'No real SMS in test mode'],
            'balance'       => ['type'=>'DECIMAL','constraint'=>'12,2','default'=>0,'null'=>true],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('provider_id', true);
        $this->forge->addKey(['tenant_id','is_active']);
        $this->forge->createTable('sms_providers', true);             // IF NOT EXISTS

        // ── sms_templates ─────────────────────────────────────────────────────
        $this->forge->addField([
            'template_id'   => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'     => ['type'=>'INT','unsigned'=>true],
            'template_key'  => ['type'=>'VARCHAR','constraint'=>80],
            'template_name' => ['type'=>'VARCHAR','constraint'=>150],
            'message_body'  => ['type'=>'TEXT'],
            'is_active'     => ['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'created_at'    => ['type'=>'DATETIME','null'=>true],
            'updated_at'    => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('template_id', true);
        $this->forge->addKey(['tenant_id','template_key','is_active']);
        $this->forge->createTable('sms_templates', true);             // IF NOT EXISTS

        // ── sms_logs ──────────────────────────────────────────────────────────
        $this->forge->addField([
            'log_id'          => ['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'tenant_id'       => ['type'=>'INT','unsigned'=>true],
            'phone_to'        => ['type'=>'VARCHAR','constraint'=>20],
            'message_body'    => ['type'=>'TEXT'],
            'template_key'    => ['type'=>'VARCHAR','constraint'=>80,'null'=>true],
            'reference_type'  => ['type'=>'VARCHAR','constraint'=>50,'null'=>true,
                                  'comment'=>'student,staff,application'],
            'reference_id'    => ['type'=>'INT','unsigned'=>true,'null'=>true],
            'status'          => ['type'=>'ENUM',
                                  'constraint'=>['sent','failed','pending','test'],
                                  'default'=>'pending'],
            'provider'        => ['type'=>'VARCHAR','constraint'=>50,'null'=>true],
            'provider_msg_id' => ['type'=>'VARCHAR','constraint'=>150,'null'=>true,
                                  'comment'=>'Gateway message ID'],
            'error_message'   => ['type'=>'VARCHAR','constraint'=>300,'null'=>true],
            'sent_by'         => ['type'=>'INT','unsigned'=>true,'null'=>true],
            'sent_at'         => ['type'=>'DATETIME','null'=>true],
            'created_at'      => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('log_id', true);
        $this->forge->addKey(['tenant_id','status','sent_at']);
        $this->forge->addKey(['tenant_id','reference_type','reference_id']);
        $this->forge->createTable('sms_logs', true);                  // IF NOT EXISTS

        // ── system_settings seeds ─────────────────────────────────────────────
        // FIXED: ss_key / ss_value / ss_group / ss_label / ss_type
        //        (was setting_key / setting_value / setting_group / description → crash)
        $seeds = [
            ['admissions_portal_enabled', '0', 'portals',    'Enable online admissions public form',  'toggle'],
            ['admissions_auto_number',    '1', 'admissions', 'Auto-generate application numbers',      'toggle'],
            ['admissions_email_notify',   '1', 'admissions', 'Email admin on new application',         'toggle'],
            ['admissions_sms_confirm',    '0', 'admissions', 'SMS applicant on form submission',       'toggle'],
            ['sms_enabled',               '0', 'sms',        'Enable SMS Gateway',                     'toggle'],
            ['sms_daily_limit',         '500', 'sms',        'Max SMS per day per tenant',             'number'],
        ];

        foreach ($seeds as [$key, $val, $group, $label, $type]) {
            $this->db->query(
                "INSERT INTO system_settings (ss_key, ss_value, ss_group, ss_label, ss_type)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE ss_value = VALUES(ss_value)",
                [$key, $val, $group, $label, $type]
            );
        }
    }

    public function down(): void
    {
        $keys = [
            'admissions_portal_enabled','admissions_auto_number',
            'admissions_email_notify','admissions_sms_confirm',
            'sms_enabled','sms_daily_limit',
        ];
        foreach ($keys as $k) {
            $this->db->query("DELETE FROM system_settings WHERE ss_key = ?", [$k]);
        }

        $this->forge->dropTable('sms_logs',                 true);
        $this->forge->dropTable('sms_templates',            true);
        $this->forge->dropTable('sms_providers',            true);
        $this->forge->dropTable('admission_documents',      true);
        $this->forge->dropTable('admission_applications',   true);
    }
}