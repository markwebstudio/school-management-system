<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
<style>
/* ── Profile Page ─────────────────────────────────────────────────────────── */
.profile-header {
    background: linear-gradient(135deg,#696cff 0%,#8a84ff 100%);
    border-radius: 16px;
    padding: 2rem;
    color: #fff;
    position: relative;
    overflow: hidden;
    margin-bottom: 1.5rem;
}
.profile-header::after {
    content:'';position:absolute;right:-40px;top:-40px;
    width:200px;height:200px;border-radius:50%;
    background:rgba(255,255,255,.07);pointer-events:none;
}
.profile-avatar-wrap {
    position: relative;
    display: inline-block;
}
.profile-avatar {
    width: 90px; height: 90px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid rgba(255,255,255,.5);
}
.profile-avatar-placeholder {
    width: 90px; height: 90px;
    border-radius: 50%;
    background: rgba(255,255,255,.25);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.8rem; font-weight: 700; color: #fff;
    border: 3px solid rgba(255,255,255,.5);
}
.avatar-upload-btn {
    position: absolute; bottom: 0; right: 0;
    width: 28px; height: 28px; border-radius: 50%;
    background: #fff; color: #696cff;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: .8rem;
    border: 2px solid #696cff;
    transition: all .2s;
}
.avatar-upload-btn:hover { background: #696cff; color: #fff; }
.profile-name   { font-size: 1.3rem; font-weight: 700; margin-bottom: 2px; }
.profile-role   { font-size: .8rem; opacity: .85; }
.profile-badge  {
    display: inline-block;
    padding: 3px 10px; border-radius: 20px;
    font-size: .72rem; font-weight: 600;
    background: rgba(255,255,255,.2); color: #fff;
    margin-top: 4px;
}

/* Tabs */
.profile-tabs { border-bottom: 2px solid #eeeeff; margin-bottom: 1.5rem; }
.profile-tab  {
    border: none; background: transparent;
    padding: 8px 18px; font-size: .84rem; color: #8892a4;
    cursor: pointer; border-bottom: 2px solid transparent;
    margin-bottom: -2px; transition: all .15s; font-weight: 500;
}
.profile-tab.active { color: #696cff; border-bottom-color: #696cff; }
.profile-tab:hover  { color: #696cff; }
.tab-pane { display: none; }
.tab-pane.active { display: block; }

/* Info rows */
.info-row {
    display: flex; align-items: flex-start;
    gap: 10px; padding: 10px 0;
    border-bottom: 1px solid #f4f4f8;
}
.info-row:last-child { border-bottom: none; }
.info-label { font-size: .75rem; color: #8892a4; min-width: 130px; padding-top: 2px; }
.info-value { font-size: .86rem; color: #2e2b4a; font-weight: 500; flex: 1; }

/* Stat pills */
.stat-pill {
    text-align: center; padding: 12px 16px;
    border-radius: 12px; background: #f8f8ff;
    border: 1px solid #eeeeff;
}
.stat-pill-val { font-size: 1.3rem; font-weight: 700; color: #696cff; }
.stat-pill-lbl { font-size: .7rem; color: #8892a4; margin-top: 2px; }

/* Login history mini */
.login-row {
    display: flex; align-items: center; gap: 10px;
    padding: 7px 0; border-bottom: 1px solid #f4f4f8;
    font-size: .8rem;
}
.login-row:last-child { border-bottom: none; }
.login-dot {
    width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0;
}

/* Child card */
.child-card {
    display: flex; align-items: center; gap: 12px;
    padding: 12px; border-radius: 12px;
    border: 1px solid #eeeeff; background: #f8f8ff;
    margin-bottom: 8px;
}
.child-pic {
    width: 44px; height: 44px; border-radius: 50%;
    object-fit: cover; border: 2px solid #eeeeff;
}
.child-pic-ph {
    width: 44px; height: 44px; border-radius: 50%;
    background: linear-gradient(135deg,#696cff,#8a84ff);
    display: flex; align-items: center; justify-content: center;
    font-size: .7rem; font-weight: 800; color: #fff; flex-shrink: 0;
}

/* Toggle switches */
.notif-row {
    display: flex; align-items: center; justify-content: space-between;
    padding: 10px 0; border-bottom: 1px solid #f4f4f8;
}
.notif-row:last-child { border-bottom: none; }
.tog-label { font-size: .84rem; color: #2e2b4a; }
.tog-sub   { font-size: .72rem; color: #8892a4; }
.tog { position: relative; display: inline-block; width: 44px; height: 24px; }
.tog input { opacity: 0; width: 0; height: 0; }
.tog-slider {
    position: absolute; cursor: pointer;
    top: 0; left: 0; right: 0; bottom: 0;
    background: #ddd; border-radius: 24px;
    transition: .3s;
}
.tog-slider::before {
    content: ''; position: absolute;
    width: 18px; height: 18px; border-radius: 50%;
    left: 3px; bottom: 3px; background: #fff;
    transition: .3s;
}
.tog input:checked + .tog-slider { background: #696cff; }
.tog input:checked + .tog-slider::before { transform: translateX(20px); }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- ══ Profile Header ════════════════════════════════════════════════════ -->
    <div class="profile-header">
        <div class="d-flex align-items-center gap-4 flex-wrap" style="position:relative;z-index:1;">

            <!-- Avatar + upload trigger -->
            <div class="profile-avatar-wrap">
                <?php
                $picPath = ROOTPATH . 'public/uploads/profiles/' . ($user['profile_pic'] ?? '');
                $hasPic  = !empty($user['profile_pic']) && file_exists($picPath);
                $initials = strtoupper(implode('', array_map(
                    fn($w) => $w[0],
                    array_slice(array_filter(explode(' ', $user['full_name'] ?? 'U')), 0, 2)
                )));
                ?>
                <?php if ($hasPic): ?>
                    <img src="<?= base_url('public/uploads/profiles/' . $user['profile_pic']) ?>"
                         class="profile-avatar" id="avatarPreview" alt="Profile">
                <?php else: ?>
                    <div class="profile-avatar-placeholder" id="avatarPreview"><?= $initials ?></div>
                <?php endif ?>
                <label class="avatar-upload-btn" title="Change picture" for="avatarInput">
                    <i class="ti tabler-camera" style="font-size:.85rem;"></i>
                </label>
                <input type="file" id="avatarInput" accept="image/jpeg,image/png,image/webp"
                       style="display:none;" onchange="uploadAvatar(this)">
            </div>

            <!-- Name + role info -->
            <div>
                <div class="profile-name"><?= esc($user['full_name']) ?></div>
                <div class="profile-role">
                    @<?= esc($user['username']) ?> &nbsp;·&nbsp; <?= esc($user['email']) ?>
                </div>
                <span class="profile-badge">
                    <i class="ti tabler-shield-check me-1" style="font-size:.75rem;"></i>
                    <?= ucfirst($user['role']) ?>
                </span>
                <?php if (!empty($user['campus_name'])): ?>
                <span class="profile-badge ms-1">
                    <i class="ti tabler-building me-1" style="font-size:.75rem;"></i>
                    <?= esc($user['campus_name']) ?>
                </span>
                <?php endif ?>
            </div>

            <!-- Stats pills -->
            <div class="ms-auto d-flex gap-2 flex-wrap" style="position:relative;z-index:1;">
                <div class="stat-pill" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.2);">
                    <div class="stat-pill-val" style="color:#fff;"><?= number_format($loginStats['total_logins'] ?? 0) ?></div>
                    <div class="stat-pill-lbl" style="color:rgba(255,255,255,.8);">Total Logins</div>
                </div>
                <div class="stat-pill" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.2);">
                    <div class="stat-pill-val" style="color:#fff;"><?= $loginStats['failed_logins'] ?? 0 ?></div>
                    <div class="stat-pill-lbl" style="color:rgba(255,255,255,.8);">Failed Attempts</div>
                </div>
                <div class="stat-pill" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.2);">
                    <div class="stat-pill-val" style="color:#fff;"><?= date('d M Y', strtotime($user['created_at'])) ?></div>
                    <div class="stat-pill-lbl" style="color:rgba(255,255,255,.8);">Member Since</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ Tabs ═══════════════════════════════════════════════════════════════ -->
    <div class="profile-tabs">
        <button class="profile-tab active" onclick="switchTab('account',this)">
            <i class="ti tabler-user me-1"></i>Account
        </button>
        <button class="profile-tab" onclick="switchTab('security',this)">
            <i class="ti tabler-shield me-1"></i>Security
        </button>
        <?php if (!empty($children)): ?>
        <button class="profile-tab" onclick="switchTab('children',this)">
            <i class="ti tabler-users me-1"></i>My Children
        </button>
        <?php endif ?>
        <?php if (!empty($staffRecord)): ?>
        <button class="profile-tab" onclick="switchTab('employment',this)">
            <i class="ti tabler-briefcase me-1"></i>Employment
        </button>
        <?php endif ?>
        <?php if (!empty($studentRecord)): ?>
        <button class="profile-tab" onclick="switchTab('academic',this)">
            <i class="ti tabler-school me-1"></i>Academic
        </button>
        <?php endif ?>
        <button class="profile-tab" onclick="switchTab('notifications',this)">
            <i class="ti tabler-bell me-1"></i>Notifications
        </button>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">

            <!-- ══ ACCOUNT TAB ═════════════════════════════════════════════ -->
            <div class="tab-pane active" id="tab-account">
                <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold" style="font-size:.9rem;">
                                <i class="ti tabler-user me-2 text-primary"></i>Personal Information
                            </h6>
                            <button class="btn btn-sm btn-label-primary" onclick="toggleEdit()" id="editBtn">
                                <i class="ti tabler-edit me-1"></i>Edit
                            </button>
                        </div>

                        <!-- View mode -->
                        <div id="viewMode">
                            <div class="info-row">
                                <span class="info-label"><i class="ti tabler-user me-2"></i>Full Name</span>
                                <span class="info-value"><?= esc($user['full_name']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="ti tabler-mail me-2"></i>Email</span>
                                <span class="info-value"><?= esc($user['email']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="ti tabler-at me-2"></i>Username</span>
                                <span class="info-value"><?= esc($user['username']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="ti tabler-phone me-2"></i>Phone</span>
                                <span class="info-value"><?= esc($user['phone'] ?? '—') ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="ti tabler-clock me-2"></i>Last Login</span>
                                <span class="info-value">
                                    <?= $user['last_login'] ? date('d M Y, H:i', strtotime($user['last_login'])) : 'Never' ?>
                                </span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="ti tabler-login me-2"></i>Login Count</span>
                                <span class="info-value"><?= number_format($user['login_count'] ?? 0) ?> times</span>
                            </div>
                        </div>

                        <!-- Edit mode (hidden by default) -->
                        <div id="editMode" style="display:none;">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" style="font-size:.78rem;">Full Name *</label>
                                    <input type="text" id="edit_full_name" class="form-control"
                                           value="<?= esc($user['full_name']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" style="font-size:.78rem;">Email *</label>
                                    <input type="email" id="edit_email" class="form-control"
                                           value="<?= esc($user['email']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" style="font-size:.78rem;">Phone</label>
                                    <input type="text" id="edit_phone" class="form-control"
                                           value="<?= esc($user['phone'] ?? '') ?>" placeholder="e.g. 0321-1234567">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" style="font-size:.78rem;">Username</label>
                                    <input type="text" class="form-control"
                                           value="<?= esc($user['username']) ?>" disabled>
                                    <small class="text-muted" style="font-size:.7rem;">Username cannot be changed</small>
                                </div>
                            </div>
                            <div class="mt-3 d-flex gap-2">
                                <button class="btn btn-primary btn-sm" onclick="saveProfile()">
                                    <i class="ti tabler-check me-1"></i>Save Changes
                                </button>
                                <button class="btn btn-label-secondary btn-sm" onclick="toggleEdit()">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Change Password Card -->
                <div class="card mt-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                    <div class="card-body p-4">
                        <h6 class="mb-3 fw-bold" style="font-size:.9rem;">
                            <i class="ti tabler-lock me-2 text-warning"></i>Change Password
                        </h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold" style="font-size:.78rem;">Current Password</label>
                                <input type="password" id="cp_current" class="form-control"
                                       placeholder="Enter current password">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" style="font-size:.78rem;">New Password</label>
                                <input type="password" id="cp_new" class="form-control"
                                       placeholder="Min 8 chars">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" style="font-size:.78rem;">Confirm Password</label>
                                <input type="password" id="cp_confirm" class="form-control"
                                       placeholder="Repeat new password">
                            </div>
                            <div class="col-12">
                                <div id="pwdRules" style="font-size:.72rem;color:#8892a4;line-height:1.8;">
                                    <span id="r_len">⬜ Min 8 characters</span> &nbsp;
                                    <span id="r_up">⬜ Uppercase letter</span> &nbsp;
                                    <span id="r_num">⬜ Number</span> &nbsp;
                                    <span id="r_sym">⬜ Special character</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <a href="<?= base_url('mws-change-password') ?>" class="btn btn-warning btn-sm">
                                <i class="ti tabler-lock me-1"></i>Go to Change Password Page
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ══ SECURITY TAB ════════════════════════════════════════════ -->
            <div class="tab-pane" id="tab-security">
                <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold" style="font-size:.9rem;">
                                <i class="ti tabler-device-desktop me-2 text-info"></i>Active Sessions
                            </h6>
                            <a href="<?= base_url('mws-my-profile/login-history') ?>" class="btn btn-sm btn-label-info">
                                Full History
                            </a>
                        </div>

                        <?php if (empty($recentLogins)): ?>
                        <div class="text-center py-3 text-muted" style="font-size:.82rem;">No login history yet.</div>
                        <?php else: ?>
                        <?php foreach ($recentLogins as $l): ?>
                        <div class="login-row">
                            <div class="login-dot" style="background:#28c76f;"></div>
                            <div style="flex:1;min-width:0;">
                                <div style="font-size:.8rem;font-weight:500;">
                                    <?= date('d M Y, H:i', strtotime($l['attempted_at'])) ?>
                                </div>
                                <div class="text-muted" style="font-size:.72rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    IP: <?= esc($l['ip_address']) ?> &nbsp;·&nbsp;
                                    <?= esc(substr(preg_replace('/Mozilla\/[\d.]+ \(([^)]+)\).*/','$1',$l['user_agent'] ?? ''), 0, 50)) ?>
                                </div>
                            </div>
                            <span class="badge bg-label-success" style="font-size:.62rem;">Success</span>
                        </div>
                        <?php endforeach ?>
                        <?php endif ?>
                    </div>
                </div>
            </div>

            <!-- ══ CHILDREN TAB (parent role) ══════════════════════════════ -->
            <?php if (!empty($children)): ?>
            <div class="tab-pane" id="tab-children">
                <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                    <div class="card-body p-4">
                        <h6 class="mb-3 fw-bold" style="font-size:.9rem;">
                            <i class="ti tabler-users me-2 text-primary"></i>My Children
                            <span class="badge bg-label-primary ms-2"><?= count($children) ?></span>
                        </h6>
                        <?php foreach ($children as $child): ?>
                        <div class="child-card">
                            <?php if (!empty($child['student_pic'])): ?>
                            <img src="<?= base_url('public/uploads/student/' . $child['student_pic']) ?>"
                                 class="child-pic" alt="<?= esc($child['student_name']) ?>">
                            <?php else: ?>
                            <div class="child-pic-ph">
                                <?= strtoupper(substr($child['student_name'] ?? '?', 0, 2)) ?>
                            </div>
                            <?php endif ?>
                            <div style="flex:1;min-width:0;">
                                <div class="fw-bold text-truncate" style="font-size:.88rem;">
                                    <?= esc($child['student_name']) ?>
                                </div>
                                <div class="text-muted" style="font-size:.74rem;">
                                    <?= esc($child['reg_num']) ?> &nbsp;·&nbsp; <?= esc($child['class_name'] ?? '—') ?>
                                </div>
                            </div>
                            <span class="badge bg-label-secondary" style="font-size:.65rem;">
                                <?= esc($child['relation']) ?>
                            </span>
                        </div>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
            <?php endif ?>

            <!-- ══ EMPLOYMENT TAB (staff roles) ════════════════════════════ -->
            <?php if (!empty($staffRecord)): ?>
            <div class="tab-pane" id="tab-employment">
                <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                    <div class="card-body p-4">
                        <h6 class="mb-3 fw-bold" style="font-size:.9rem;">
                            <i class="ti tabler-briefcase me-2 text-success"></i>Employment Details
                        </h6>
                        <div class="info-row">
                            <span class="info-label">Employee No.</span>
                            <span class="info-value fw-bold text-primary"><?= esc($staffRecord['emp_num']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Department</span>
                            <span class="info-value"><?= esc($staffRecord['dept_name'] ?? '—') ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Designation</span>
                            <span class="info-value"><?= esc($staffRecord['desig_name'] ?? '—') ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Joining Date</span>
                            <span class="info-value">
                                <?= $staffRecord['joining_date'] ? date('d M Y', strtotime($staffRecord['joining_date'])) : '—' ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Status</span>
                            <span class="info-value">
                                <span class="badge bg-label-<?= $staffRecord['status'] === 'Active' ? 'success' : 'danger' ?>">
                                    <?= esc($staffRecord['status']) ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif ?>

            <!-- ══ ACADEMIC TAB (student role) ══════════════════════════════ -->
            <?php if (!empty($studentRecord)): ?>
            <div class="tab-pane" id="tab-academic">
                <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                    <div class="card-body p-4">
                        <h6 class="mb-3 fw-bold" style="font-size:.9rem;">
                            <i class="ti tabler-school me-2 text-info"></i>Academic Information
                        </h6>
                        <div class="info-row">
                            <span class="info-label">Registration No.</span>
                            <span class="info-value fw-bold text-primary"><?= esc($studentRecord['reg_num']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Class</span>
                            <span class="info-value"><?= esc($studentRecord['class_name'] ?? '—') ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Admission Date</span>
                            <span class="info-value">
                                <?= $studentRecord['admisn_date'] ? date('d M Y', strtotime($studentRecord['admisn_date'])) : '—' ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Status</span>
                            <span class="info-value">
                                <span class="badge bg-label-<?= $studentRecord['st_status'] == 1 ? 'success' : 'danger' ?>">
                                    <?= $studentRecord['st_status'] == 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif ?>

            <!-- ══ NOTIFICATIONS TAB ════════════════════════════════════════ -->
            <div class="tab-pane" id="tab-notifications">
                <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0 fw-bold" style="font-size:.9rem;">
                                <i class="ti tabler-bell me-2 text-warning"></i>Notification Preferences
                            </h6>
                            <button class="btn btn-sm btn-primary" onclick="saveNotifPrefs()">
                                <i class="ti tabler-check me-1"></i>Save
                            </button>
                        </div>
                        <?php $np = $notifPrefs ?? []; ?>

                        <p class="text-muted mb-3" style="font-size:.78rem;">Choose how you want to receive notifications.</p>

                        <div style="font-size:.78rem;font-weight:600;color:#8892a4;text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px;">Channels</div>
                        <div class="notif-row">
                            <div><div class="tog-label">Email Notifications</div><div class="tog-sub">Receive alerts via email</div></div>
                            <label class="tog"><input type="checkbox" id="n_email" <?= ($np['email_enabled'] ?? 1) ? 'checked' : '' ?>><span class="tog-slider"></span></label>
                        </div>
                        <div class="notif-row">
                            <div><div class="tog-label">WhatsApp Notifications</div><div class="tog-sub">Receive alerts via WhatsApp</div></div>
                            <label class="tog"><input type="checkbox" id="n_whatsapp" <?= ($np['whatsapp_enabled'] ?? 1) ? 'checked' : '' ?>><span class="tog-slider"></span></label>
                        </div>
                        <div class="notif-row">
                            <div><div class="tog-label">SMS Notifications</div><div class="tog-sub">Receive alerts via SMS</div></div>
                            <label class="tog"><input type="checkbox" id="n_sms" <?= ($np['sms_enabled'] ?? 0) ? 'checked' : '' ?>><span class="tog-slider"></span></label>
                        </div>

                        <div style="font-size:.78rem;font-weight:600;color:#8892a4;text-transform:uppercase;letter-spacing:.06em;margin:14px 0 8px;">Alert Types</div>
                        <div class="notif-row">
                            <div><div class="tog-label">Fee Alerts</div><div class="tog-sub">Pending fees, due dates, receipts</div></div>
                            <label class="tog"><input type="checkbox" id="n_fee" <?= ($np['fee_alerts'] ?? 1) ? 'checked' : '' ?>><span class="tog-slider"></span></label>
                        </div>
                        <div class="notif-row">
                            <div><div class="tog-label">Attendance Alerts</div><div class="tog-sub">Absent / late notifications</div></div>
                            <label class="tog"><input type="checkbox" id="n_attendance" <?= ($np['attendance_alerts'] ?? 1) ? 'checked' : '' ?>><span class="tog-slider"></span></label>
                        </div>
                        <div class="notif-row">
                            <div><div class="tog-label">Result Alerts</div><div class="tog-sub">Exam results, report cards</div></div>
                            <label class="tog"><input type="checkbox" id="n_result" <?= ($np['result_alerts'] ?? 1) ? 'checked' : '' ?>><span class="tog-slider"></span></label>
                        </div>
                        <div class="notif-row">
                            <div><div class="tog-label">Notice Board</div><div class="tog-sub">School announcements</div></div>
                            <label class="tog"><input type="checkbox" id="n_notice" <?= ($np['notice_alerts'] ?? 1) ? 'checked' : '' ?>><span class="tog-slider"></span></label>
                        </div>
                    </div>
                </div>
            </div>

        </div><!-- /col-xl-8 -->

        <!-- ── Right sidebar ──────────────────────────────────────────────── -->
        <div class="col-xl-4">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3" style="font-size:.9rem;">
                        <i class="ti tabler-info-circle me-2 text-primary"></i>Account Summary
                    </h6>
                    <div class="info-row">
                        <span class="info-label">Role</span>
                        <span class="info-value">
                            <span class="badge bg-label-primary"><?= ucfirst($user['role']) ?></span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status</span>
                        <span class="info-value">
                            <span class="badge bg-label-<?= $user['is_active'] ? 'success' : 'danger' ?>">
                                <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Account Created</span>
                        <span class="info-value"><?= date('d M Y', strtotime($user['created_at'])) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Last Login IP</span>
                        <span class="info-value"><?= esc($user['last_login_ip'] ?? '—') ?></span>
                    </div>

                    <div class="mt-3 d-grid gap-2">
                        <a href="<?= base_url('mws-my-profile/login-history') ?>" class="btn btn-sm btn-label-primary">
                            <i class="ti tabler-history me-1"></i>Full Login History
                        </a>
                        <a href="<?= base_url('mws-change-password') ?>" class="btn btn-sm btn-label-warning">
                            <i class="ti tabler-lock me-1"></i>Change Password
                        </a>
                        <a href="<?= base_url('mws-secure-access-portal/logout') ?>" class="btn btn-sm btn-label-danger">
                            <i class="ti tabler-logout me-1"></i>Sign Out
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /row -->
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script>
const BASE = '<?= base_url() ?>';

// ── Tab switching ─────────────────────────────────────────────────────────────
function switchTab(id, btn) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.profile-tab').forEach(b => b.classList.remove('active'));
    const pane = document.getElementById('tab-' + id);
    if (pane) pane.classList.add('active');
    if (btn)  btn.classList.add('active');
}

// ── Edit profile toggle ───────────────────────────────────────────────────────
function toggleEdit() {
    const view = document.getElementById('viewMode');
    const edit = document.getElementById('editMode');
    const btn  = document.getElementById('editBtn');
    if (edit.style.display === 'none') {
        view.style.display = 'none';
        edit.style.display = 'block';
        btn.innerHTML = '<i class="ti tabler-x me-1"></i>Cancel';
    } else {
        view.style.display = 'block';
        edit.style.display = 'none';
        btn.innerHTML = '<i class="ti tabler-edit me-1"></i>Edit';
    }
}

// ── Save profile ──────────────────────────────────────────────────────────────
function saveProfile() {
    const data = {
        full_name: document.getElementById('edit_full_name').value.trim(),
        email:     document.getElementById('edit_email').value.trim(),
        phone:     document.getElementById('edit_phone').value.trim(),
    };

    if (!data.full_name) { Swal.fire('Error','Full name is required.','error'); return; }
    if (!data.email)     { Swal.fire('Error','Email is required.','error'); return; }

    $.ajax({
        url: BASE + 'mws-my-profile/update',
        type: 'POST',
        data: data,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_hash() ?>' },
        success: r => {
            if (r.status) {
                Swal.fire({ icon:'success', title:'Saved!', text: r.message, timer: 1500, showConfirmButton: false });
                setTimeout(() => location.reload(), 1600);
            } else {
                Swal.fire('Error', r.message, 'error');
            }
        }
    });
}

// ── Upload avatar ─────────────────────────────────────────────────────────────
function uploadAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    if (file.size > 2 * 1024 * 1024) {
        Swal.fire('Error', 'File must be less than 2MB.', 'error'); return;
    }

    const fd = new FormData();
    fd.append('profile_pic', file);

    Swal.fire({ title: 'Uploading...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    $.ajax({
        url: BASE + 'mws-my-profile/upload-pic',
        type: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_hash() ?>' },
        success: r => {
            Swal.close();
            if (r.status) {
                const prev = document.getElementById('avatarPreview');
                if (prev.tagName === 'IMG') {
                    prev.src = r.pic_url + '?t=' + Date.now();
                } else {
                    const img = document.createElement('img');
                    img.src = r.pic_url;
                    img.className = 'profile-avatar';
                    img.id = 'avatarPreview';
                    prev.replaceWith(img);
                }
                Swal.fire({ icon:'success', title:'Updated!', timer: 1200, showConfirmButton: false });
            } else {
                Swal.fire('Error', r.message, 'error');
            }
        }
    });
}

// ── Save notification preferences ────────────────────────────────────────────
function saveNotifPrefs() {
    const data = {
        email_enabled:     document.getElementById('n_email').checked     ? 1 : 0,
        whatsapp_enabled:  document.getElementById('n_whatsapp').checked  ? 1 : 0,
        sms_enabled:       document.getElementById('n_sms').checked       ? 1 : 0,
        fee_alerts:        document.getElementById('n_fee').checked       ? 1 : 0,
        attendance_alerts: document.getElementById('n_attendance').checked ? 1 : 0,
        result_alerts:     document.getElementById('n_result').checked    ? 1 : 0,
        notice_alerts:     document.getElementById('n_notice').checked    ? 1 : 0,
    };

    $.ajax({
        url: BASE + 'mws-my-profile/save-notif',
        type: 'POST',
        data: data,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_hash() ?>' },
        success: r => {
            if (r.status) {
                Swal.fire({ icon:'success', title:'Saved!', timer: 1200, showConfirmButton: false });
            } else {
                Swal.fire('Error', r.message, 'error');
            }
        }
    });
}
</script>
<?= $this->endSection() ?>