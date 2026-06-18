<?php
// ── Student Registration Number ───────────────────────────────────────────────
function generateStudentRegNo($PreFix, int $id, $PostFix): string
{
    $length = max(4, strlen((string)$id));
    return $PreFix . '-' . str_pad($id, $length, '0', STR_PAD_LEFT) . ' - ' . $PostFix;
}

// ── Family Code ───────────────────────────────────────────────────────────────
function generateFamilyCode($PreFix, int $id, $PostFix): string
{
    $length = max(4, strlen((string)$id));
    return $PreFix . '-' . str_pad($id, $length, '0', STR_PAD_LEFT) . ' - ' . $PostFix;
}

// ── Staff Employee Number ─────────────────────────────────────────────────────
function generateEmpNum($PreFix, int $id, $PostFix): string
{
    $length = max(4, strlen((string)$id));
    return $PreFix . '-' . str_pad($id, $length, '0', STR_PAD_LEFT) . '-' . $PostFix;
}

// ── Secure URL ────────────────────────────────────────────────────────────────
function is_secure($url): string
{
    $proto = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
              || ($_SERVER['SERVER_PORT'] ?? 80) == 443)
           ? 'https://' : 'http://';
    return $proto . $url;
}

// ── Role Helpers ──────────────────────────────────────────────────────────────

function is_developer(): bool
{
    $val = session()->get('is_developer');
    if ($val !== null) return (bool) $val;
    return (bool) session()->get('developer'); // legacy fallback
}

function is_superadmin(): bool
{
    // New auth system
    if (session()->get('is_developer'))                     return true;
    if (session()->get('role') === 'superadmin')            return true;
    // Legacy check
    $type = session()->get('user_status_type');
    return !empty($type) && $type == 1;
}

function is_principal(): bool
{
    return session()->get('role') === 'principal';
}

function is_accountant(): bool
{
    return in_array(session()->get('role'), ['accountant', 'cashier']);
}

/**
 * Returns TRUE if the user is a regular staff (not dev/superadmin/principal).
 * Used to gate role-based page access.
 */
function UserAuthentication(): bool
{
    if (is_developer())  return false;
    if (is_superadmin()) return false;
    return true;
}

// ── Date Helpers ──────────────────────────────────────────────────────────────

function GetDayName(string $specificDate): string|false
{
    $ts = strtotime($specificDate);
    return $ts ? date('l', $ts) : false;
}

function GetDateWithDayName(string $specificDate): string|false
{
    $ts = strtotime($specificDate);
    if (!$ts) return false;
    return date('d/m/Y', $ts) . '<br>' . date('l', $ts);
}

// ── Number Formatting ─────────────────────────────────────────────────────────

function format_thousands_k($num): string
{
    if ($num >= 1000 && $num < 1_000_000) {
        $formatted = number_format($num / 1000, 1, '.', '') . 'k';
        return str_replace('.0k', 'k', $formatted);
    }
    return number_format($num);
}

// ── DB Helpers ────────────────────────────────────────────────────────────────

function add_db_record(string $table, array $data): int|false
{
    $db  = db_connect();
    $tbl = $db->table($table);
    $tbl->insert($data);
    $id = $db->insertID();
    return $id ?: false;
}

function update_db_record(string $table, array $data, string $dbCol, $updateId): bool
{
    $db  = db_connect();
    $tbl = $db->table($table);
    $tbl->where($dbCol, $updateId);
    return (bool) $tbl->update($data);
}

function delete_db_record(string $table, string $dbCol, $updateId): bool
{
    $db  = db_connect();
    $tbl = $db->table($table);
    $tbl->where($dbCol, $updateId);
    return (bool) $tbl->delete();
}

function empty_db_table_record(string $table): bool
{
    $db  = db_connect();
    $tbl = $db->table($table);
    return (bool) $tbl->truncate($table);
}

function layout_get_footer_settings(): array
{
    return (new \App\Models\FooterSettingModel())->getFooter();
}

function layout_get_whatsapp_settings(): ?array
{
    return (new \App\Models\WhatsAppModel())->getSettings();
}

function layout_get_developer_setting(string $key, $default = null): string
{
    $db = db_connect();
    $row = $db->table('developer_settings')
              ->select('ds_value')
              ->where('ds_key', $key)
              ->limit(1)
              ->get()
              ->getRow();

    return $row?->ds_value ?? $default;
}

function layout_get_system_notifications(): array
{
    return db_connect()->query(
        "SELECT * FROM system_messages
            WHERE is_active=1 AND show_from <= NOW()
              AND (show_until IS NULL OR show_until >= NOW())
            ORDER BY FIELD(type,'urgent','warning','maintenance','info'), created_at DESC
            LIMIT 5"
    )->getResultArray();
}

function layout_get_upcoming_birthdays(): array
{
    return db_connect()->query(
        "SELECT student_name, date_birth,
               DATE_FORMAT(date_birth,'%d %b') as bday_fmt,
               CASE WHEN DATE_FORMAT(date_birth,'%m-%d') = DATE_FORMAT(NOW(),'%m-%d')
                    THEN 'Today' ELSE 'Tomorrow' END as bday_when
        FROM student_data
        WHERE st_status = 1
          AND (
            DATE_FORMAT(date_birth,'%m-%d') = DATE_FORMAT(NOW(),'%m-%d')
            OR DATE_FORMAT(date_birth,'%m-%d') = DATE_FORMAT(DATE_ADD(NOW(),INTERVAL 1 DAY),'%m-%d')
          )
        ORDER BY DATE_FORMAT(date_birth,'%m-%d')
        LIMIT 10"
    )->getResultArray();
}

// ── Role/Page Access ──────────────────────────────────────────────────────────

function ActiveSubPageRoles(int $SubPageId): mixed
{
    if (!empty(UserAuthentication())) {
        $UserPanelId = session()->get('panel_type');
        $db = db_connect();
        $table = $db->table('users_roles');
        $table->like('subpage_id', $SubPageId);
        $query   = $table->getWhere(['panel_id' => $UserPanelId]);
        $Results = $query->getRow();
        if (!empty($Results->roles_sub_page_id)) {
            $ExplodeSubPage = explode(',', $Results->roles_sub_page_id);
            $table2 = $db->table('role_sub_page');
            $table2->whereIn('role_sub_id', $ExplodeSubPage);
            $query2 = $table2->getWhere(['subpage_id' => $SubPageId, 'sb_status' => 1]);
            $Rslts  = $query2->getRow();
            return ($query2->connID->affected_rows >= 1) ? $Rslts : false;
        }
        return false;
    }
    // Developer / superadmin
    $db    = db_connect();
    $table = $db->table('role_sub_page');
    $query = $table->getWhere(['subpage_id' => $SubPageId, 'sb_status' => 1]);
    $Rslts = $query->getRow();
    return ($query->connID->affected_rows >= 1) ? $Rslts : false;
}

function ActiveSubPageRolesInside(int $RoleSubPageId): mixed
{
    if (!empty(UserAuthentication())) {
        $UserPanelId = session()->get('panel_type');
        $db = db_connect();
        $table = $db->table('users_roles');
        $table->like('roles_sub_page_id', $RoleSubPageId);
        $query   = $table->getWhere(['panel_id' => $UserPanelId]);
        $Results = $query->getRow();
        if (!empty($Results->roles_sub_page_id_inside)) {
            $ExplodeSubPage = explode(',', $Results->roles_sub_page_id_inside);
            $table2 = $db->table('role_sub_page_inside');
            $table2->whereIn('role_sub_inside_id', $ExplodeSubPage);
            $query2 = $table2->getWhere(['role_sub_id' => $RoleSubPageId, 'sub_inside_status' => 1]);
            $Rslts  = $query2->getResult();
            return ($query2->connID->affected_rows >= 1) ? $Rslts : false;
        }
        return false;
    }
    $db    = db_connect();
    $table = $db->table('role_sub_page_inside');
    $query = $table->getWhere(['role_sub_id' => $RoleSubPageId, 'sub_inside_status' => 1]);
    $Rslts = $query->getResult();
    return ($query->connID->affected_rows >= 1) ? $Rslts : false;
}

// ── UI Helpers (kept for backward compatibility) ──────────────────────────────

function OfficialHeaderForReports(): void
{
    $db    = db_connect();
    $table = $db->table('school_regist sr');
    $table->join('city_namedata c', 'c.city_id = sr.city_id', 'left');
    $query = $table->get();
    $R     = $query->getRow();
    if (!$R) return;
    $email  = !empty($R->schl_email)         ? '<i class="fa-solid fa-envelope-circle-check"></i> ' . $R->schl_email   : '';
    $web    = !empty($R->schl_other_social)   ? ' <i class="fa-solid fa-globe"></i> ' . $R->schl_other_social : '';
    $sec    = !empty($R->schl_cont_secondary) ? '<br><i class="fa-solid fa-square-phone"></i> ' . $R->schl_cont_secondary : '';
    $wa     = !empty($R->schl_whatsapp)       ? '<br><i class="fa-brands fa-square-whatsapp"></i> ' . $R->schl_whatsapp : '';
    echo '<div class="row border-bottom border-dark">'
       . '<div class="col-lg-2 col-md-2 col-sm-12">' . ($R->schl_logo ?? '') . '</div>'
       . '<div class="col-lg-8 col-md-8 col-sm-12 text-center">'
       . '<h4><strong>' . esc($R->schl_name ?? '') . '</strong></h4>'
       . '<p class="m-0"><i class="fa-solid fa-location-dot"></i> ' . esc(($R->schl_address ?? '') . ', ' . ($R->city_name ?? '')) . '</p>'
       . '<p>' . $email . $web . '</p></div>'
       . '<div class="col-lg-2 col-md-2 col-sm-12 text-center">'
       . '<p><i class="fa-solid fa-mobile-screen"></i> ' . esc($R->schl_cont_primary ?? '') . $sec . $wa . '</p>'
       . '</div></div>';
}

function ActiveButton(): void
{
    echo '<div class="bg-success text-center p-1 rounded text-white">Active</div>';
}

function InActiveButton(): void
{
    echo '<div class="bg-danger text-center p-1 rounded text-white">InActive</div>';
}

function NotFound_ErrorMsg(): void
{
    echo '<div class="card border-primary rounded mt-1 shadow-sm">
            <div class="card-body text-center p-4">
                <h6 class="fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation"></i> Setup Incomplete / Data Missing</h6>
                <p class="text-muted mb-0">Some required information is missing. Please complete the setup to proceed.</p>
            </div>
          </div>';
}

function AlreadyHaveData_FailMsg(): never
{
    echo '<div class="alert alert-danger">Record already exists. Please update or delete first.</div>';
    exit;
}

function NotFound_FailMsg(): void
{
    echo '<div class="alert alert-warning">No records found for your selection.</div>';
}

function FormElseCond_FailMsg(int $ColSpanVal): void
{
    echo "<tr><td colspan=\"{$ColSpanVal}\" class=\"text-center\">"
       . '<div class="alert alert-warning mb-0">No records were found.</div>'
       . "</td></tr>";
}

function AlreadyHaveUserName_FailMsg(): never
{
    echo '<div class="alert alert-danger">Username already exists. Please choose another.</div>';
    exit;
}

function SubmitFormButton($DBId): void
{
    $attrs = ['name' => 'frm_submit', 'id' => 'frm_submit', 'value' => $DBId,
              'class' => 'btn btn-outline-success shadow btn-sm', 'title' => 'Save'];
    echo form_submit($attrs);
}

function SearchFormButton_Small(): void
{
    echo form_button(['name' => 'search_btn', 'id' => 'search_btn',
        'content' => '<i class="fa fa-search"></i> Search',
        'class'   => 'btn btn-outline-dark btn-sm search_btn shadow']);
}

function SearchFormButton_Large(): void
{
    echo form_button(['name' => 'search_btn', 'id' => 'search_btn',
        'content' => '<i class="fa fa-search"></i> Search',
        'class'   => 'btn btn-outline-dark btn-lg search_btn shadow']);
}

function EditFormButton_Small($DBId): void
{
    echo form_button(['name' => 'edit_btn', 'id' => 'edit_btn', 'value' => $DBId,
        'content' => '<i class="fas fa-pencil-alt"></i>', 'class' => 'btn btn-outline-dark btn-sm edit_btn']);
}

function DeleteFormButton_Small($DBId): void
{
    echo form_button(['name' => 'del_btn', 'id' => 'del_btn', 'value' => $DBId,
        'content' => '<i class="fas fa-times"></i>', 'class' => 'btn btn-outline-danger btn-sm confirm_del_btn']);
}

function ViewFormButton_Small($DBId): void
{
    echo form_button(['name' => 'view_btn', 'id' => 'view_btn', 'value' => $DBId,
        'content' => '<i class="fa fa-eye"></i>', 'class' => 'btn btn-outline-dark btn-sm view_btn shadow']);
}

function RefreshFormButton(): void
{
    echo '<button type="button" class="btn btn-outline-danger shadow" onclick="location.reload()">
            <i class="fa-solid fa-arrows-rotate"></i> Refresh
          </button>';
}

function FeeSystemModuleTitle(int $FeeSystemID): string
{
    return match ($FeeSystemID) {
        1 => 'Data Based On Father CNIC',
        2 => 'Data Based On Father Cell',
        3 => 'Data Based On Family Code',
        default => 'Unknown Module'
    };
}

function CheckUserRightsTable($PageId): mixed
{
    $db = db_connect();
    $q  = $db->table('pages_subpage')->getWhere(['subpage_id' => $PageId, 'sp_status' => '1']);
    return $q->getRow();
}


// ── Feature Flag Helper ───────────────────────────────────────────────────────

if (! function_exists('feature')) {
    /**
     * Check if a module is enabled for the current tenant.
     * Uses FeatureFlagService with 5-minute cache — safe to call in views.
     *
     * Usage in any view or controller:
     *   if (feature('transport')) { ... }
     *   <?php if (feature('exams')): ?>
     */
    function feature(string $moduleKey): bool {
        return \App\Services\FeatureFlagService::isEnabled($moduleKey);
    }
}