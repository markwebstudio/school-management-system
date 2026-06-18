<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
/**
 * AddPortalUserIdToStudentData
 * SAVE TO: app/Database/Migrations/2025-06-05-130000_AddPortalUserIdToStudentData.php
 * This column already exists in the SQL dump (portal_user_id) but this migration
 * makes it safe to run on any fresh install.
 */
class AddPortalUserIdToStudentData extends Migration
{
    public function up(): void
    {
        $fields = $this->db->getFieldNames('student_data');
        if (! in_array('portal_user_id', $fields)) {
            $this->forge->addColumn('student_data', [
                'portal_user_id' => [
                    'type'    => 'INT', 'constraint' => 10, 'unsigned' => true,
                    'null'    => true, 'default' => null, 'after' => 'user_id',
                    'comment' => 'FK → users.user_id (student portal login account)',
                ],
            ]);
            $this->db->query('ALTER TABLE `student_data` ADD INDEX `idx_std_portal_user` (`portal_user_id`)');
        }
    }
    public function down(): void
    {
        $fields = $this->db->getFieldNames('student_data');
        if (in_array('portal_user_id', $fields)) {
            $this->db->query('ALTER TABLE `student_data` DROP INDEX IF EXISTS `idx_std_portal_user`');
            $this->forge->dropColumn('student_data', 'portal_user_id');
        }
    }
}