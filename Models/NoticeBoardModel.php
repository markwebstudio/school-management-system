<?php

namespace App\Models;

/**
 * NoticeBoardModel
 *
 * Owns all database access for the notice_board table.
 * Extracted from CommunicationCont as part of Phase 3 refactor.
 *
 * File: app/Models/NoticeBoardModel.php
 */
class NoticeBoardModel extends TenantModel
{
    protected $table      = 'notice_board';
    protected $primaryKey = 'notice_id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'tenant_id', 'notice_title', 'notice_body', 'notice_type',
        'target_role', 'class_ids', 'attachment', 'is_pinned', 'is_active',
        'show_from', 'show_until', 'created_by',
    ];

    // -------------------------------------------------------------------------
    //  READ
    // -------------------------------------------------------------------------

    /**
     * List notices for a tenant, optionally filtered by type and active state.
     * Joins users table to resolve created_by_name.
     *
     * Used by: CommunicationCont::GetNotices()
     */
    public function getNotices(int $tenantId, string $type = '', string $active = ''): array
    {
        $builder = $this->db->table('notice_board nb')
            ->select('nb.notice_id, nb.tenant_id, nb.notice_title, nb.notice_body,
                      nb.notice_type, nb.target_role, nb.class_ids, nb.attachment,
                      nb.is_pinned, nb.is_active, nb.show_from, nb.show_until,
                      nb.created_by, nb.created_at, nb.updated_at,
                      u.full_name AS created_by_name')
            ->join('users u', 'u.user_id = nb.created_by', 'left')
            ->where('nb.tenant_id', $tenantId)
            ->orderBy('nb.is_pinned', 'DESC')
            ->orderBy('nb.notice_id',  'DESC');

        if ($type !== '')   $builder->where('nb.notice_type', $type);
        if ($active !== '') $builder->where('nb.is_active', (int) $active);

        return $builder->get()->getResultArray();
    }

    /**
     * Fetch a single notice with author name for print view.
     *
     * Used by: CommunicationCont::PrintNotice()
     */
    public function getNoticeForPrint(int $noticeId, int $tenantId): ?array
    {
        return $this->db->query(
            "SELECT nb.notice_id, nb.notice_title, nb.notice_body, nb.notice_type,
                    nb.target_role, nb.is_pinned, nb.is_active, nb.show_from,
                    nb.show_until, nb.created_at,
                    u.full_name AS created_by_name
             FROM notice_board nb
             LEFT JOIN users u ON u.user_id = nb.created_by
             WHERE nb.notice_id = ? AND nb.tenant_id = ?",
            [$noticeId, $tenantId]
        )->getRowArray() ?: null;
    }

    // -------------------------------------------------------------------------
    //  WRITE
    // -------------------------------------------------------------------------

    /**
     * Insert a new notice and return its new ID, or update an existing one.
     *
     * Used by: CommunicationCont::SaveNotice()
     *
     * @return int  The notice_id of the saved record.
     */
    public function saveNotice(int $id, array $data): int
    {
        if ($id > 0) {
            $this->db->table('notice_board')
                ->where('notice_id', $id)
                ->where('tenant_id', $data['tenant_id'])
                ->update($data);
            return $id;
        }

        $this->db->table('notice_board')->insert($data);
        return (int) $this->db->insertID();
    }

    /**
     * Hard-delete a notice, scoped to tenant.
     *
     * Used by: CommunicationCont::DeleteNotice()
     */
    public function deleteNotice(int $id, int $tenantId): void
    {
        $this->db->table('notice_board')
            ->where('notice_id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();
    }

    /**
     * Toggle the is_pinned flag for a notice.
     * Reads current value, flips it, persists, returns new value.
     *
     * Used by: CommunicationCont::TogglePin()
     *
     * @return int  New is_pinned value (0 or 1).
     */
    public function togglePin(int $id, int $tenantId): int
    {
        $current = $this->db->query(
            "SELECT is_pinned FROM notice_board WHERE notice_id = ?",
            [$id]
        )->getRow();

        $newVal = $current ? ($current->is_pinned ? 0 : 1) : 1;

        $this->db->table('notice_board')
            ->where('notice_id', $id)
            ->where('tenant_id', $tenantId)
            ->update(['is_pinned' => $newVal]);

        return $newVal;
    }
}