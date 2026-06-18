<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
:root { --sa-purple:#696cff; --sa-dark:#2e2b4a; }

.sa-card {
    border:none; border-radius:14px;
    box-shadow:0 2px 16px rgba(105,108,255,.07);
    margin-bottom:22px; overflow:hidden;
}
.sa-card-header {
    padding:.9rem 1.4rem;
    display:flex; align-items:center; gap:10px;
}
.sa-card-header h6 {
    color:#fff; margin:0; font-size:.82rem;
    font-weight:700; letter-spacing:.06em; text-transform:uppercase;
}
.sa-tabs {
    display:flex; gap:6px; flex-wrap:wrap;
    padding:16px 20px 0; background:#fff;
    border-bottom:2px solid #f0f0f8;
}
.sa-tab {
    padding:8px 18px; border-radius:9px 9px 0 0;
    font-size:.8rem; font-weight:700; cursor:pointer;
    border:none; background:#f4f5fb; color:#8892a4;
    border-bottom:2px solid transparent; margin-bottom:-2px;
    transition:all .18s;
}
.sa-tab.active {
    background:#fff; color:var(--sa-purple);
    border-bottom:2px solid var(--sa-purple);
}
.sa-tab-panel { display:none; padding:20px; }
.sa-tab-panel.active { display:block; }

.tog { position:relative; width:42px; height:22px; flex-shrink:0; }
.tog input { opacity:0; width:0; height:0; }
.tog-slider {
    position:absolute; cursor:pointer; inset:0;
    background:#ccc; border-radius:22px; transition:.2s;
}
.tog-slider::before {
    content:''; position:absolute;
    height:16px; width:16px; left:3px; bottom:3px;
    background:#fff; border-radius:50%; transition:.2s;
}
.tog input:checked + .tog-slider { background:var(--sa-purple); }
.tog input:checked + .tog-slider::before { transform:translateX(20px); }

.user-row {
    display:flex; align-items:center; gap:12px;
    padding:12px 16px; border-bottom:1px solid #f4f4f8;
    transition:background .15s;
}
.user-row:hover { background:#fafaff; }
.user-row:last-child { border-bottom:none; }
.user-avatar {
    width:38px; height:38px; border-radius:10px;
    display:flex; align-items:center; justify-content:center;
    font-size:.85rem; font-weight:800; color:#fff; flex-shrink:0;
}
.role-badge {
    font-size:.65rem; font-weight:800; padding:2px 8px;
    border-radius:12px; letter-spacing:.04em; text-transform:uppercase;
}
.setting-row {
    display:flex; align-items:center; justify-content:space-between;
    padding:12px 0; border-bottom:1px solid #f4f4f8;
}
.setting-row:last-child { border-bottom:none; }
.setting-label { font-size:.84rem; font-weight:600; color:var(--sa-dark); }
.setting-sub   { font-size:.72rem; color:#8892a4; margin-top:1px; }

.notif-card {
    border:1.5px solid #e8e8f8; border-radius:12px;
    overflow:hidden; margin-bottom:12px;
}
.notif-header {
    display:flex; align-items:center; justify-content:space-between;
    padding:12px 16px; background:#f8f8ff;
}
.notif-body { padding:16px; display:none; }
.notif-body.open { display:block; }

/* ── Inline alerts ── */
.sa-alert {
    padding: 10px 14px;
    border-radius: 9px;
    font-size: .82rem;
    font-weight: 600;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
    animation: fadeInDown .2s ease;
}
.sa-alert::before { font-size: 1rem; }
.sa-alert-error   { background:#fff5f5; border:1.5px solid #ffd0d0; color:#c23434; }
.sa-alert-error::before { font-family:'Font Awesome 5 Free'; font-weight:900; content:'\f057'; margin-right:6px; }
.sa-alert-success { background:#f0fff4; border:1.5px solid #c3e6cb; color:#155724; }
.sa-alert-success::before { font-family:'Font Awesome 5 Free'; font-weight:900; content:'\f058'; margin-right:6px; }
.sa-alert-warning { background:#fffbf0; border:1.5px solid #fde68a; color:#92400e; }
.sa-alert-warning::before { font-family:'Font Awesome 5 Free'; font-weight:900; content:'\f071'; margin-right:6px; }
@keyframes fadeInDown {
    from { opacity:0; transform:translateY(-8px); }
    to   { opacity:1; transform:translateY(0); }
}
@keyframes slideInRight {
    from { opacity:0; transform:translateX(60px); }
    to   { opacity:1; transform:translateX(0); }
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$roleColors = [
    'developer'    => '#696cff',
    'superadmin'   => '#ea5455',
    'principal'    => '#ff9f43',
    'accountant'   => '#00cfe8',
    'cashier'      => '#28c76f',
    'teacher'      => '#7367f0',
    'receptionist' => '#f59e0b',
    'staff'        => '#8892a4',
	'student'      => '#28c76f',   // ← ADD THIS LINE
    'parent'       => '#ff9f43',
];
?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page header -->
    <div class="d-flex align-items-center gap-3 mb-4">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#696cff,#8a84ff);
                    display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:#fff;
                    box-shadow:0 4px 14px rgba(105,108,255,.3);">
            <i class="ti tabler-shield-cog"></i>
        </div>
        <div>
            <h4 class="fw-bold mb-0" style="color:var(--sa-dark);">Super Admin Settings</h4>
            <small class="text-muted">System configuration, users, notifications &amp; backup</small>
        </div>
    </div>

    <!-- Tabs -->
    <div class="card sa-card">
        <div class="sa-tabs" id="saTabs">
            <button class="sa-tab active" onclick="switchTab('users')">
                <i class="ti tabler-users me-1"></i>Users
            </button>
            <button class="sa-tab" onclick="switchTab('system')">
                <i class="ti tabler-settings me-1"></i>System
            </button>
            <button class="sa-tab" onclick="switchTab('notif')">
                <i class="ti tabler-bell me-1"></i>Notifications
            </button>
            <button class="sa-tab" onclick="switchTab('campus')">
                <i class="ti tabler-building me-1"></i>Campuses
            </button>
            <button class="sa-tab" onclick="switchTab('backup')">
                <i class="ti tabler-database me-1"></i>Backup
            </button>

            <button class="sa-tab" onclick="switchTab('profile')">
                <i class="ti tabler-user-circle me-1"></i>My Profile
            </button>
        </div>

        <!-- ══ USERS TAB ══════════════════════════════════════════════════════ -->
        <div class="sa-tab-panel active" id="tab-users">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <div class="fw-bold" style="font-size:.9rem;">System Users</div>
                    <small class="text-muted" style="font-size:.74rem;">
                        Manage accounts and roles. Developer account cannot be modified.
                    </small>
                </div>
                <button class="btn btn-primary btn-sm" onclick="openUserModal()">
                    <i class="ti tabler-plus me-1"></i>Add User
                </button>
            </div>

            <!-- Users list -->
            <div class="card" style="border:1.5px solid #eeeeff;border-radius:12px;">
                <?php foreach ($users as $u):
                    $color = $roleColors[$u['role']] ?? '#8892a4';
                    $initials = strtoupper(implode('', array_map(fn($w)=>$w[0],
                                array_slice(array_filter(explode(' ', $u['full_name'])), 0, 2))));
                ?>
                <div class="user-row">
                    <div class="user-avatar" style="background:<?= $color ?>22;color:<?= $color ?>;">
                        <?= $initials ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div class="fw-semibold" style="font-size:.86rem;">
                            <?= esc($u['full_name']) ?>
                            <?php if ($u['is_developer']): ?>
                            <span class="badge bg-label-primary ms-1" style="font-size:.6rem;">DEV</span>
                            <?php endif ?>
                        </div>
                        <div class="text-muted text-truncate" style="font-size:.72rem;">
                            @<?= esc($u['username']) ?> · <?= esc($u['email']) ?>
                        </div>
                    </div>
                    <span class="role-badge" style="background:<?= $color ?>18;color:<?= $color ?>;">
                        <?= esc($u['role']) ?>
                    </span>
                    <span class="badge <?= $u['is_active'] ? 'bg-label-success' : 'bg-label-danger' ?>"
                          style="font-size:.62rem;">
                        <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                    <?php if (! $u['is_developer']): ?>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-icon btn-text-primary rounded-pill"
                                title="Edit" onclick="openUserModal(<?= htmlspecialchars(json_encode($u)) ?>)">
                            <i class="ti tabler-edit"></i>
                        </button>
                        <label class="tog" title="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>">
                            <input type="checkbox" <?= $u['is_active'] ? 'checked' : '' ?>
                                   onchange="toggleUser(<?= $u['user_id'] ?>, this.checked)">
                            <span class="tog-slider"></span>
                        </label>
                    </div>
                    <?php else: ?>
                    <span class="text-muted" style="font-size:.7rem;">protected</span>
                    <?php endif ?>
                </div>
                <?php endforeach ?>
            </div>
        </div>

        <!-- ══ SYSTEM TAB ═════════════════════════════════════════════════════ -->
        <div class="sa-tab-panel" id="tab-system">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="fw-bold mb-3" style="font-size:.88rem;"><i class="ti tabler-lock me-2 text-primary"></i>Security</div>
                    <?php
                    $secSettings = [
                        ['key'=>'max_login_attempts','label'=>'Max Login Attempts',       'sub'=>'Failed attempts before lockout','type'=>'number','min'=>3,'max'=>20],
                        ['key'=>'lockout_minutes',   'label'=>'Lockout Duration (minutes)','sub'=>'How long to block after failed attempts','type'=>'number','min'=>5,'max'=>60],
                        ['key'=>'session_lifetime',  'label'=>'Session Timeout (seconds)', 'sub'=>'Auto-logout after inactivity (7200 = 2hrs)','type'=>'number','min'=>1800,'max'=>86400],
                    ];
                    foreach ($secSettings as $s): ?>
                    <div class="setting-row">
                        <div>
                            <div class="setting-label"><?= $s['label'] ?></div>
                            <div class="setting-sub"><?= $s['sub'] ?></div>
                        </div>
                        <input type="number" class="form-control form-control-sm sys-setting"
                               style="width:90px;" data-key="<?= $s['key'] ?>"
                               min="<?= $s['min'] ?>" max="<?= $s['max'] ?>"
                               value="<?= esc($sys_settings[$s['key']] ?? '') ?>">
                    </div>
                    <?php endforeach ?>
                </div>
                <div class="col-lg-6">
                    <div class="fw-bold mb-3" style="font-size:.88rem;"><i class="ti tabler-toggle-right me-2 text-success"></i>Features</div>
                    <?php
                    $toggleSettings = [
                        ['key'=>'maintenance_mode',    'label'=>'Maintenance Mode',          'sub'=>'Blocks all non-admin access'],
                        ['key'=>'registration_open',   'label'=>'Allow Student Registration','sub'=>'Enable new student admissions'],
                        ['key'=>'multi_campus',        'label'=>'Multi-Campus Mode',          'sub'=>'Enable campus management'],
                    ];
                    foreach ($toggleSettings as $t): ?>
                    <div class="setting-row">
                        <div>
                            <div class="setting-label"><?= $t['label'] ?></div>
                            <div class="setting-sub"><?= $t['sub'] ?></div>
                        </div>
                        <label class="tog">
                            <input type="checkbox" class="sys-toggle" data-key="<?= $t['key'] ?>"
                                   <?= ($sys_settings[$t['key']] ?? '0') == '1' ? 'checked' : '' ?>
                                   onchange="saveSysSetting('<?= $t['key'] ?>', this.checked ? 1 : 0)">
                            <span class="tog-slider"></span>
                        </label>
                    </div>
                    <?php endforeach ?>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary btn-sm px-4" onclick="saveSystemSettings()">
                    <i class="ti tabler-device-floppy me-1"></i>Save Security Settings
                </button>
            </div>
        </div>

        <!-- ══ NOTIFICATIONS TAB ══════════════════════════════════════════════ -->
        <div class="sa-tab-panel" id="tab-notif">
            <p class="text-muted mb-3" style="font-size:.82rem;">
                Configure email, SMS and WhatsApp API settings for automated notifications.
            </p>
            <?php
            $notifIcons  = ['email'=>'tabler-mail','sms'=>'tabler-message','whatsapp'=>'tabler-brand-whatsapp'];
            $notifColors = ['email'=>'#696cff','sms'=>'#ff9f43','whatsapp'=>'#25d366'];
            $notifProviders = [
                'email'    => ['SMTP','SendGrid','Mailgun'],
                'sms'      => ['Twilio','Jazz','Telenor','Custom'],
                'whatsapp' => ['UltraMsg','Meta Cloud API','Custom'],
            ];
            $notifMap = [];
            foreach ($notif_settings as $n) $notifMap[$n['ns_type']] = $n;

            foreach (['email','sms','whatsapp'] as $type):
                $ns = $notifMap[$type] ?? [];
                $color = $notifColors[$type];
                $icon  = $notifIcons[$type];
            ?>
            <div class="notif-card">
                <div class="notif-header" style="cursor:pointer;" onclick="toggleNotif('<?= $type ?>')">
                    <div class="d-flex align-items:center gap-2">
                        <i class="ti <?= $icon ?>" style="color:<?= $color ?>;font-size:1.1rem;margin-right:8px;"></i>
                        <span class="fw-bold" style="font-size:.85rem;text-transform:capitalize;"><?= $type ?> Settings</span>
                        <?php if ($ns['ns_is_active'] ?? 0): ?>
                        <span class="badge bg-label-success ms-2" style="font-size:.62rem;">Active</span>
                        <?php else: ?>
                        <span class="badge bg-label-secondary ms-2" style="font-size:.62rem;">Inactive</span>
                        <?php endif ?>
                    </div>
                    <i class="ti tabler-chevron-down text-muted" id="notif-arrow-<?= $type ?>"></i>
                </div>
                <div class="notif-body" id="notif-body-<?= $type ?>">
                    <input type="hidden" class="notif-type" value="<?= $type ?>">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">Provider</label>
                            <select class="form-select form-select-sm notif-provider">
                                <?php foreach ($notifProviders[$type] as $p): ?>
                                <option <?= ($ns['ns_provider'] ?? '') === $p ? 'selected' : '' ?>><?= $p ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">From (Email/Phone)</label>
                            <input type="text" class="form-control form-control-sm notif-from"
                                   placeholder="sender@domain.com or +92300..."
                                   value="<?= esc($ns['ns_from'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">API Key / Token</label>
                            <input type="password" class="form-control form-control-sm notif-api-key"
                                   placeholder="Your API key"
                                   value="<?= esc($ns['ns_api_key'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">API Secret</label>
                            <input type="password" class="form-control form-control-sm notif-api-secret"
                                   placeholder="Secret (if required)"
                                   value="<?= esc($ns['ns_api_secret'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <label class="tog">
                            <input type="checkbox" class="notif-active"
                                   <?= ($ns['ns_is_active'] ?? 0) ? 'checked' : '' ?>>
                            <span class="tog-slider"></span>
                        </label>
                        <span style="font-size:.82rem;">Enable</span>
                        <label class="tog ms-3">
                            <input type="checkbox" class="notif-testmode"
                                   <?= ($ns['ns_test_mode'] ?? 1) ? 'checked' : '' ?>>
                            <span class="tog-slider"></span>
                        </label>
                        <span style="font-size:.82rem;">Test Mode</span>
                    </div>
                    <button class="btn btn-primary btn-sm" onclick="saveNotif('<?= $type ?>', this)">
                        <i class="ti tabler-device-floppy me-1"></i>Save <?= ucfirst($type) ?> Settings
                    </button>
                </div>
            </div>
            <?php endforeach ?>
        </div>

        <!-- ══ CAMPUS TAB ═════════════════════════════════════════════════════ -->
        <div class="sa-tab-panel" id="tab-campus">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <div class="fw-bold" style="font-size:.9rem;">Campus Management</div>
                    <small class="text-muted" style="font-size:.74rem;">Add and manage school campuses.</small>
                </div>
                <button class="btn btn-primary btn-sm" onclick="openCampusModal()">
                    <i class="ti tabler-plus me-1"></i>Add Campus
                </button>
            </div>
            <div class="row g-3">
                <?php foreach ($campuses as $c): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card" style="border:1.5px solid #eeeeff;border-radius:12px;">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div style="width:36px;height:36px;border-radius:9px;
                                            background:linear-gradient(135deg,#696cff,#8a84ff);
                                            display:flex;align-items:center;justify-content:center;
                                            color:#fff;font-size:.85rem;font-weight:800;">
                                    <?= strtoupper(substr($c['campus_code'] ?? 'C', 0, 2)) ?>
                                </div>
                                <div style="flex:1;">
                                    <div class="fw-bold" style="font-size:.85rem;"><?= esc($c['campus_name']) ?></div>
                                    <div class="text-muted" style="font-size:.7rem;"><?= esc($c['campus_code']) ?></div>
                                </div>
                                <?php if ($c['is_main']): ?>
                                <span class="badge bg-label-success" style="font-size:.62rem;">Main</span>
                                <?php endif ?>
                            </div>
                            <?php if ($c['campus_phone']): ?>
                            <div class="text-muted" style="font-size:.74rem;"><i class="ti tabler-phone me-1"></i><?= esc($c['campus_phone']) ?></div>
                            <?php endif ?>
                            <?php if ($c['campus_addr']): ?>
                            <div class="text-muted text-truncate mt-1" style="font-size:.72rem;"><i class="ti tabler-map-pin me-1"></i><?= esc($c['campus_addr']) ?></div>
                            <?php endif ?>
                            <button class="btn btn-sm btn-text-primary w-100 mt-2"
                                    onclick="openCampusModal(<?= htmlspecialchars(json_encode($c)) ?>)">
                                <i class="ti tabler-edit me-1"></i>Edit
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach ?>
            </div>
        </div>

        <!-- ══ BACKUP TAB ═════════════════════════════════════════════════════ -->
        <div class="sa-tab-panel" id="tab-backup">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="p-3 rounded-3 mb-3" style="background:linear-gradient(135deg,#696cff18,#8a84ff10);border:1.5px solid #dcdcff;">
                        <div class="fw-bold mb-1" style="font-size:.88rem;"><i class="ti tabler-database me-2 text-primary"></i>Manual Backup</div>
                        <p class="text-muted mb-3" style="font-size:.78rem;">Create a full database backup right now. File saved to <code>writable/backups/</code></p>
                        <button class="btn btn-primary w-100" id="backupBtn" onclick="triggerBackup()">
                            <i class="ti tabler-download me-1"></i>Create Backup Now
                        </button>
                        <div id="backupMsg" class="mt-2" style="font-size:.78rem;"></div>
                    </div>

                    <div class="fw-bold mb-2" style="font-size:.84rem;"><i class="ti tabler-clock me-2 text-warning"></i>Auto Backup</div>
                    <div class="setting-row">
                        <div><div class="setting-label">Enable Auto Backup</div></div>
                        <label class="tog">
                            <input type="checkbox" class="sys-toggle" data-key="backup_auto"
                                   <?= ($sys_settings['backup_auto'] ?? '0') == '1' ? 'checked' : '' ?>
                                   onchange="saveSysSetting('backup_auto', this.checked ? 1 : 0)">
                            <span class="tog-slider"></span>
                        </label>
                    </div>
                    <div class="setting-row">
                        <div><div class="setting-label">Notify Users</div><div class="setting-sub">Alert staff to take backup</div></div>
                        <label class="tog">
                            <input type="checkbox" class="sys-toggle" data-key="backup_notify"
                                   <?= ($sys_settings['backup_notify'] ?? '0') == '1' ? 'checked' : '' ?>
                                   onchange="saveSysSetting('backup_notify', this.checked ? 1 : 0)">
                            <span class="tog-slider"></span>
                        </label>
                    </div>
                    <div class="setting-row">
                        <div><div class="setting-label">Notify Every X Days</div></div>
                        <input type="number" class="form-control form-control-sm sys-setting"
                               style="width:70px;" data-key="backup_notify_days" min="1" max="30"
                               value="<?= esc($sys_settings['backup_notify_days'] ?? 1) ?>"
                               onchange="saveSysSetting('backup_notify_days', this.value)">
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="fw-bold mb-2" style="font-size:.84rem;"><i class="ti tabler-history me-2 text-success"></i>Backup History</div>
                    <div class="card" style="border:1.5px solid #eeeeff;border-radius:12px;max-height:340px;overflow-y:auto;">
                        <?php
                        $backups = $backup_logs ?? [];
                        if (empty($backups)):
                        ?>
                        <div class="text-center py-4 text-muted" style="font-size:.82rem;">
                            <i class="ti tabler-database-off" style="font-size:2rem;opacity:.25;display:block;margin-bottom:6px;"></i>
                            No backups yet
                        </div>
                        <?php else: foreach ($backups as $b): ?>
                        <div style="display:flex;align-items:center;gap:10px;padding:10px 14px;border-bottom:1px solid #f4f4f8;font-size:.78rem;">
                            <i class="ti tabler-file-zip text-primary"></i>
                            <div style="flex:1;min-width:0;">
                                <div class="fw-semibold text-truncate"><?= esc($b['filename']) ?></div>
                                <div class="text-muted" style="font-size:.7rem;"><?= date('d M Y H:i', strtotime($b['created_at'])) ?> · <?= number_format($b['size_kb']) ?> KB</div>
                            </div>
                            <span class="badge bg-label-<?= $b['status']==='success'?'success':'danger' ?>" style="font-size:.62rem;"><?= $b['status'] ?></span>
                        </div>
                        <?php endforeach; endif ?>
                    </div>
                </div>
            </div>
        </div>


        <div class="sa-tab-panel" id="tab-footer">
            <?php $fs = $footer ?? []; ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Developer / Company Name</label>
                    <input type="text" id="fs_company" class="form-control" value="<?= esc($fs['company_name'] ?? '') ?>" placeholder="e.g. Edugate Systems">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Tagline</label>
                    <input type="text" id="fs_tagline" class="form-control" value="<?= esc($fs['company_tagline'] ?? '') ?>" placeholder="School Management Software">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Contact Email</label>
                    <input type="email" id="fs_email" class="form-control" value="<?= esc($fs['contact_email'] ?? '') ?>" placeholder="dev@company.com">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">WhatsApp Number</label>
                    <input type="text" id="fs_whatsapp" class="form-control" value="<?= esc($fs['whatsapp_num'] ?? '') ?>" placeholder="923001234567">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Website</label>
                    <input type="url" id="fs_website" class="form-control" value="<?= esc($fs['website_url'] ?? '') ?>" placeholder="https://company.com">
                </div>
                <div class="col-md-6">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">School / Client Name</label>
                    <input type="text" id="fs_school" class="form-control" value="<?= esc($fs['school_name'] ?? '') ?>" placeholder="School Name">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Copyright Year</label>
                    <input type="number" id="fs_year" class="form-control" value="<?= esc($fs['copyright_year'] ?? date('Y')) ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Copyright Text</label>
                    <input type="text" id="fs_copy" class="form-control" value="<?= esc($fs['copyright_text'] ?? 'All rights reserved.') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Show "Powered By"</label>
                    <div class="mt-2">
                        <label class="tog">
                            <input type="checkbox" id="fs_powered" <?= ($fs['show_powered_by'] ?? 1) ? 'checked' : '' ?>>
                            <span class="tog-slider"></span>
                        </label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Footer Text / Support Message</label>
                    <textarea id="fs_text" class="form-control" rows="2" placeholder="Need support? Contact us..."><?= esc($fs['footer_text'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary px-4" onclick="saveFooter()">
                        <i class="ti tabler-device-floppy me-1"></i>Save Footer Settings
                    </button>
                </div>
            </div>
        </div>


        <!-- PROFILE TAB -->
        <!-- $me is passed from SuperAdminCont::ManageSuperAdmin() — do NOT re-instantiate here -->
        <div class="sa-tab-panel" id="tab-profile">
            <?php
            // $me comes from controller — already available
            $_ppic = $me['profile_pic'] ?? '';
            // Handle both storage formats: 'uploads/profiles/file.jpg' and 'file.jpg'
            $_picFile = ltrim(str_replace('uploads/profiles/', '', $_ppic), '/');
            $_purl = ($_picFile && file_exists(ROOTPATH.'public/uploads/profiles/'.$_picFile))
                   ? base_url('public/uploads/profiles/'.$_picFile) : '';
            $_ini  = strtoupper(implode('',array_map(fn($w)=>$w[0],
                     array_slice(array_filter(explode(' ', $me['full_name'] ?? 'U')),0,2))));
            ?>
            <div class="row g-4 justify-content-center">
              <div class="col-lg-7">
                <div class="text-center mb-4">
                  <div style="position:relative;display:inline-block;cursor:pointer;"
                       onclick="document.getElementById('picInput').click()">
                    <?php if ($_purl): ?>
                    <img id="profilePreview" src="<?= $_purl ?>" alt=""
                         style="width:100px;height:100px;border-radius:50%;object-fit:cover;
                                border:3px solid #eeeeff;box-shadow:0 4px 16px rgba(105,108,255,.2);">
                    <?php else: ?>
                    <div id="profilePreview"
                         style="width:100px;height:100px;border-radius:50%;background:#696cff;
                                color:#fff;display:flex;align-items:center;justify-content:center;
                                font-size:2rem;font-weight:800;border:3px solid #eeeeff;">
                        <?= $_ini ?>
                    </div>
                    <?php endif ?>
                    <div style="position:absolute;bottom:4px;right:4px;width:28px;height:28px;
                                background:#696cff;border-radius:50%;display:flex;border:2px solid #fff;
                                align-items:center;justify-content:center;">
                        <i class="ti tabler-camera" style="color:#fff;font-size:.75rem;"></i>
                    </div>
                  </div>
                  <input type="file" id="picInput" accept="image/*" style="display:none;"
                         onchange="previewPic(this)">
                  <p class="text-muted mt-2 mb-0" style="font-size:.74rem;">Click to change photo</p>
                </div>
                <div id="profileAlert" style="display:none;"></div>
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Full Name *</label>
                    <input type="text" id="prof_name" class="form-control" value="<?= esc($me['full_name'] ?? '') ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Email *</label>
                    <input type="email" id="prof_email" class="form-control" value="<?= esc($me['email'] ?? '') ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Phone</label>
                    <input type="text" id="prof_phone" class="form-control" value="<?= esc($me['phone'] ?? '') ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Role</label>
                    <input class="form-control" value="<?= esc($me['role'] ?? '') ?>"
                           disabled style="text-transform:capitalize;">
                  </div>
                  <div class="col-12">
                    <button class="btn btn-primary px-4" onclick="saveProfile(this)">
                        <i class="ti tabler-device-floppy me-1"></i>Save Profile
                    </button>
                  </div>
                </div>
              </div>
            </div>
        </div>

    </div><!-- /card -->
</div>

<!-- ══ USER MODAL ══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:16px 16px 0 0;padding:1.1rem 1.5rem;">
                <h6 class="text-white fw-bold mb-0" id="userModalTitle">Add User</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="um_user_id" value="">
                <!-- Inline error/success messages -->
                <div id="userModalAlert" style="display:none;"></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Full Name *</label>
                        <input type="text" id="um_full_name" class="form-control" placeholder="Full name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Username *</label>
                        <input type="text" id="um_username" class="form-control" placeholder="username">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Email *</label>
                        <input type="email" id="um_email" class="form-control" placeholder="email@school.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Role *</label>
                        <select id="um_role" class="form-select">
                            <?php foreach (array_keys($roleColors) as $r):
                                if ($r === 'developer') continue; ?>
                            <option value="<?= $r ?>"><?= ucfirst($r) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Campus</label>
                        <select id="um_campus" class="form-select">
                            <?php foreach ($campuses as $c): ?>
                            <option value="<?= $c['campus_id'] ?>"><?= esc($c['campus_name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Password <small class="text-muted" id="pwdHint">(required for new users)</small>
                        </label>
                        <div class="input-group">
                            <input type="password" id="um_password" class="form-control"
                                   placeholder="Min 8 chars, uppercase, number, special char">
                            <button type="button" class="btn btn-outline-secondary"
                                    onclick="const i=document.getElementById('um_password');i.type=i.type==='password'?'text':'password'">
                                <i class="ti tabler-eye"></i>
                            </button>
                        </div>
                        <div id="um_pwd_bars" class="d-flex gap-1 mt-1">
                            <div class="flex-1 rounded" id="upb1" style="height:3px;flex:1;background:#eee;"></div>
                            <div class="flex-1 rounded" id="upb2" style="height:3px;flex:1;background:#eee;"></div>
                            <div class="flex-1 rounded" id="upb3" style="height:3px;flex:1;background:#eee;"></div>
                            <div class="flex-1 rounded" id="upb4" style="height:3px;flex:1;background:#eee;"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Status</label>
                        <select id="um_is_active" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4" id="saveUserBtn" onclick="saveUser(this)">
                    <i class="ti tabler-device-floppy me-1"></i>Save User
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══ CAMPUS MODAL ════════════════════════════════════════════════════════ -->
<div class="modal fade" id="campusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#28c76f,#1a9e55);border-radius:16px 16px 0 0;padding:1.1rem 1.5rem;">
                <h6 class="text-white fw-bold mb-0" id="campusModalTitle">Add Campus</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="cm_campus_id" value="">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Campus Name *</label>
                        <input type="text" id="cm_name" class="form-control" placeholder="e.g. Main Campus">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Code *</label>
                        <input type="text" id="cm_code" class="form-control" placeholder="MAIN" maxlength="10">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Address</label>
                        <input type="text" id="cm_addr" class="form-control" placeholder="Campus address">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Phone</label>
                        <input type="text" id="cm_phone" class="form-control" placeholder="0300-1234567">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Email</label>
                        <input type="email" id="cm_email" class="form-control" placeholder="campus@school.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Status</label>
                        <select id="cm_active" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success btn-sm px-4" onclick="saveCampus()">
                    <i class="ti tabler-device-floppy me-1"></i>Save Campus
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
window._PAGE = { BASE: '<?= base_url() ?>' };
</script>
    <?= script_tag('public/assets/js/modules/settings/superadmin-settings.js') ?>
<?= $this->endSection() ?>