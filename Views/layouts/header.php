<?php
// -- Session user -----------------------------------------------------------
$_authUser    = session()->get('full_name')   ?? 'User';
$_authRole    = session()->get('role')        ?? '';
$_authEmail   = session()->get('email')       ?? '';
$_authUserId  = (int) session()->get('user_id');
$_isDeveloper = (bool) session()->get('is_developer');
$_profilePic  = session()->get('profile_pic') ?? '';
$_initials    = strtoupper(implode('', array_map(
    fn($w) => $w[0],
    array_slice(array_filter(explode(' ', $_authUser)), 0, 2)
)));

// -- WA global toggle -------------------------------------------------------
$_waSettings = layout_get_whatsapp_settings();
$_waShow     = (bool)($_waSettings['wa_show_buttons'] ?? true);

// -- Page bar color ---------------------------------------------------------
$_pagebarBg = layout_get_developer_setting('pagebar_bg', '#696cff');

// -- School info (header branding) ------------------------------------------
use App\Models\DashboardModel;
$_dashModel   = new DashboardModel();
$_hdrSchool   = $_dashModel->getSchoolInfo();
$_hdrSchName  = $_hdrSchool['schl_name'] ?? 'School Management System';
$_hdrSchLogo  = $_hdrSchool['schl_logo'] ?? '';

// -- Notifications ----------------------------------------------------------
$_sysMsgs = layout_get_system_notifications();
$_birthdays = layout_get_upcoming_birthdays();
$_waNotif = ($_waSettings['wa_mode'] ?? 'manual') === 'manual';
$_totalNotifs = count($_sysMsgs) + count($_birthdays);
$_hasUrgent   = ! empty(array_filter($_sysMsgs, fn($m) => $m['type'] === 'urgent'));
?>
<script>
window.WA_BUTTONS_ENABLED = <?= $_waShow ? 'true' : 'false' ?>;
window.PAGEBAR_COLOR = '<?= $_pagebarBg ?>';
</script>

<!-- --------------------------------------------------------------------------- -->
<!-- TOP NAVBAR                                                                  -->
<!-- --------------------------------------------------------------------------- -->
<nav class="layout-navbar container-xxl navbar-detached navbar navbar-expand-xl align-items-center bg-navbar-theme"
     id="layout-navbar"
     style="display:flex!important;flex-wrap:nowrap!important;gap:0;overflow:visible;">

    <!-- Mobile menu toggle -->
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-2 me-xl-0 d-xl-none flex-shrink-0">
        <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
            <i class="icon-base ti tabler-menu-2 icon-md"></i>
        </a>
    </div>

    <!-- -- LEFT: School Branding ------------------------------------------- -->
    <div class="navbar-brand-wrapper d-none d-xl-flex align-items-center flex-shrink-0"
         style="min-width:0;max-width:210px;margin-right:12px;">
        <a href="<?= base_url('mws-dashboard') ?>"
           style="display:flex;align-items:center;gap:9px;text-decoration:none;min-width:0;">
            <?php if ($_hdrSchLogo && file_exists(ROOTPATH . 'public/uploads/school/' . $_hdrSchLogo)): ?>
            <img src="<?= base_url('public/uploads/school/' . $_hdrSchLogo) ?>"
                 alt="<?= esc($_hdrSchName) ?>"
                 style="width:32px;height:32px;object-fit:contain;border-radius:7px;border:2px solid <?= $_pagebarBg ?>20;flex-shrink:0;" />
            <?php else: ?>
            <span style="width:32px;height:32px;border-radius:7px;background:linear-gradient(135deg,<?= $_pagebarBg ?>,<?= $_pagebarBg ?>dd);
                         display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 3px 10px <?= $_pagebarBg ?>33;">
                <i class="ti tabler-school" style="color:#fff;font-size:.95rem;"></i>
            </span>
            <?php endif ?>
            <span style="font-weight:800;font-size:.88rem;color:#2e2b4a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:145px;">
                <?= esc($_hdrSchName) ?>
            </span>
        </a>
    </div>

    <!-- -- CENTER: Student Search Bar (trigger) ---------------------------- -->
    <div class="mws-search-center-wrap">
        <div class="mws-search-group" id="mwsSearchTrigger" tabindex="0" role="button" aria-label="Search students (Ctrl+K)">
            <span class="mws-search-icon">
                <i class="ti tabler-search"></i>
            </span>
            <span class="mws-search-placeholder">Search students by name, ID, contact, class...</span>
            <span class="mws-search-kbd d-none d-sm-inline-flex">
                <kbd>Ctrl</kbd><span>+</span><kbd>K</kbd>
            </span>
        </div>
    </div>

    <!-- -- RIGHT: Actions Menu --------------------------------------------- -->
    <div class="mws-navbar-right-wrap" id="navbar-collapse">
        <ul class="navbar-nav flex-row align-items-center gap-1 gap-xl-1 flex-nowrap">

            <!-- Theme Switcher -->
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill mws-header-icon"
                   href="javascript:void(0);" data-bs-toggle="dropdown" title="Switch theme">
                    <i class="icon-base ti tabler-sun icon-22px theme-icon-active text-heading"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button type="button" class="dropdown-item align-items-center active" data-bs-theme-value="light">
                        <i class="icon-base ti tabler-sun icon-22px me-3"></i>Light</button></li>
                    <li><button type="button" class="dropdown-item align-items-center" data-bs-theme-value="dark">
                        <i class="icon-base ti tabler-moon-stars icon-22px me-3"></i>Dark</button></li>
                    <li><button type="button" class="dropdown-item align-items-center" data-bs-theme-value="system">
                        <i class="icon-base ti tabler-device-desktop-analytics icon-22px me-3"></i>System</button></li>
                </ul>
            </li>

            <!-- Notifications -->
            <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-1 me-xl-2">
                <a class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill mws-header-icon"
                   href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                   title="Notifications">
                    <span class="position-relative">
                        <i class="icon-base ti tabler-bell icon-22px text-heading"></i>
                        <?php if ($_totalNotifs > 0): ?>
                        <span class="badge rounded-pill bg-<?= $_hasUrgent ? 'danger' : 'warning' ?> badge-dot badge-notifications border mws-notif-dot"
                              style="<?= $_hasUrgent ? 'animation:urgentPulse 1s infinite;' : '' ?>"></span>
                        <?php endif ?>
                    </span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end p-0" style="min-width:340px;max-width:360px;">
                    <li class="dropdown-menu-header border-bottom">
                        <div class="dropdown-header d-flex align-items-center py-3 px-3">
                            <h6 class="mb-0 me-auto fw-bold">Notifications</h6>
                            <?php if ($_totalNotifs > 0): ?>
                            <span class="badge bg-label-<?= $_hasUrgent ? 'danger' : 'primary' ?>">
                                <?= $_totalNotifs ?> New
                            </span>
                            <?php endif ?>
                        </div>
                    </li>

                    <?php foreach ($_sysMsgs as $_msg):
                        $_msgIcons = ['urgent'=>'??','warning'=>'??','maintenance'=>'??','info'=>'??'];
                        $_msgColors = ['urgent'=>'danger','warning'=>'warning','maintenance'=>'primary','info'=>'info'];
                        $_ic = $_msgIcons[$_msg['type']] ?? '??';
                        $_mc = $_msgColors[$_msg['type']] ?? 'info';
                    ?>
                    <li class="border-bottom">
                        <div class="d-flex align-items-start gap-2 px-3 py-2">
                            <span class="badge bg-label-<?= $_mc ?> rounded-pill mt-1 flex-shrink-0" style="font-size:.85rem;padding:4px 6px;">
                                <?= $_ic ?>
                            </span>
                            <div style="min-width:0;">
                                <div class="fw-bold text-truncate" style="font-size:.8rem;"><?= esc($_msg['title']) ?></div>
                                <div class="text-muted text-truncate" style="font-size:.74rem;"><?= esc($_msg['body']) ?></div>
                                <div style="font-size:.68rem;color:#aaa;margin-top:2px;">
                                    <?= date('d M H:i', strtotime($_msg['created_at'])) ?>
                                </div>
                            </div>
                        </div>
                    </li>
                    <?php endforeach ?>

                    <?php foreach ($_birthdays as $_bd): ?>
                    <li class="border-bottom">
                        <div class="d-flex align-items-center gap-2 px-3 py-2">
                            <span class="badge bg-label-danger rounded-pill flex-shrink-0" style="font-size:.85rem;padding:4px 6px;">
                                ??
                            </span>
                            <div style="min-width:0;flex:1;">
                                <div class="fw-bold text-truncate" style="font-size:.8rem;">
                                    <?= esc($_bd['student_name']) ?>
                                </div>
                                <div class="text-muted" style="font-size:.74rem;">
                                    Birthday <?= $_bd['bday_when'] ?> ? <?= $_bd['bday_fmt'] ?>
                                </div>
                            </div>
                            <span class="badge bg-label-<?= $_bd['bday_when']==='Today'?'danger':'success' ?> flex-shrink-0" style="font-size:.62rem;">
                                <?= $_bd['bday_when'] ?>
                            </span>
                        </div>
                    </li>
                    <?php endforeach ?>

                    <?php if ($_totalNotifs === 0): ?>
                    <li>
                        <div class="text-center py-4 text-muted" style="font-size:.82rem;">
                            <i class="ti tabler-bell-off" style="font-size:1.5rem;display:block;margin-bottom:4px;opacity:.3;"></i>
                            No new notifications
                        </div>
                    </li>
                    <?php endif ?>

                    <li class="border-top">
                        <div style="padding:10px 14px;background:linear-gradient(135deg,<?= $_pagebarBg ?>0d,<?= $_pagebarBg ?>18);
                                    display:flex;align-items:center;justify-content:space-between;gap:8px;">
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span style="width:20px;height:20px;border-radius:50%;
                                             background:<?= $_pagebarBg ?>;
                                             display:inline-flex;align-items:center;justify-content:center;
                                             font-size:.6rem;flex-shrink:0;">
                                    ??
                                </span>
                                <span style="font-size:.7rem;font-weight:700;color:<?= $_pagebarBg ?>;">
                                    <?= esc(layout_get_footer_settings()['school_name'] ?? 'School Management System') ?>
                                </span>
                            </div>
                            <span style="font-size:.65rem;color:#999;">
                                &copy; <?php echo date('Y'); ?> All rights reserved
                            </span>
                        </div>
                    </li>
                </ul>
            </li>

            <!-- User Dropdown -->
            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a class="nav-link dropdown-toggle hide-arrow p-0 mws-user-trigger"
                   href="javascript:void(0);" data-bs-toggle="dropdown" title="<?= esc($_authUser) ?>">
                    <div class="avatar avatar-online mws-avatar">
                        <?php $_picPath = ROOTPATH . 'public/uploads/profiles/' . $_profilePic;
                        if ($_profilePic && file_exists($_picPath)): ?>
                            <img src="<?= base_url('public/uploads/profiles/' . $_profilePic) ?>"
                                 alt="<?= esc($_authUser) ?>" class="rounded-circle" />
                        <?php else: ?>
                            <span class="avatar-initial rounded-circle fw-bold mws-avatar-initial">
                                <?= $_initials ?>
                            </span>
                        <?php endif ?>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" style="min-width:220px;">
                    <li>
                        <a class="dropdown-item mt-0 py-2" href="javascript:void(0)">
                            <div class="d-flex align-items-center gap-2">
                                <div class="flex-shrink-0">
                                    <div class="avatar avatar-online mws-avatar">
                                        <?php if ($_profilePic && file_exists($_picPath)): ?>
                                            <img src="<?= base_url('public/uploads/profiles/' . $_profilePic) ?>" alt class="rounded-circle" />
                                        <?php else: ?>
                                            <span class="avatar-initial rounded-circle fw-bold mws-avatar-initial">
                                                <?= $_initials ?>
                                            </span>
                                        <?php endif ?>
                                    </div>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <h6 class="mb-0 text-truncate"><?= esc($_authUser) ?></h6>
                                    <small class="text-body-secondary text-truncate d-block" style="text-transform:capitalize;">
                                        <?= esc($_authRole) ?>
                                        <?php if ($_isDeveloper): ?>
                                        <span class="badge ms-1 mws-dev-badge">DEV</span>
                                        <?php endif ?>
                                    </small>
                                </div>
                            </div>
                        </a>
                    </li>
                    <li><div class="dropdown-divider my-1 mx-n2"></div></li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="openProfilePopup()">
                            <i class="icon-base ti tabler-user me-3 icon-md"></i>
                            <span class="align-middle">Quick Edit Profile</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url('mws-my-profile') ?>">
                            <i class="icon-base ti tabler-user-circle me-3 icon-md"></i>
                            <span class="align-middle">Full Profile & Portal</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url('mws-my-profile/login-history') ?>">
                            <i class="icon-base ti tabler-history me-3 icon-md"></i>
                            <span class="align-middle">Login History</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url('mws-change-password') ?>">
                            <i class="icon-base ti tabler-lock me-3 icon-md"></i>
                            <span class="align-middle">Change Password</span>
                        </a>
                    </li>
                    <?php if ($_isDeveloper || session()->get('role') === 'superadmin'): ?>
                    <li><div class="dropdown-divider my-1 mx-n2"></div></li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url('mws-super-admin-settings') ?>">
                            <i class="icon-base ti tabler-shield-cog me-3 icon-md"></i>
                            <span class="align-middle">Super Admin Settings</span>
                        </a>
                    </li>
                    <?php endif ?>
                    <li><div class="dropdown-divider my-1 mx-n2"></div></li>
                    <li>
                        <div class="d-grid px-2 pt-2 pb-1">
                            <a class="btn btn-sm btn-danger d-flex align-items-center justify-content-center gap-1"
                               href="<?= base_url('mws-secure-access-portal/logout') ?>"
                               onclick="return confirm('Sign out?')">
                                <i class="icon-base ti tabler-logout icon-14px"></i>
                                <small class="align-middle">Logout</small>
                            </a>
                        </div>
                    </li>
                </ul>
            </li>

        </ul>
    </div><!-- /.mws-navbar-right-wrap -->
</nav>

<!-- --------------------------------------------------------------------------- -->
<!-- FULL-SCREEN SEARCH OVERLAY                                                 -->
<!-- --------------------------------------------------------------------------- -->
<div id="mwsSearchFullOverlay" class="mws-search-full-overlay">
    <div class="mws-search-overlay-backdrop" onclick="closeSearchOverlay()"></div>
    <div class="mws-search-overlay-card">
        <div class="mws-search-overlay-header">
            <i class="ti tabler-search mws-search-overlay-search-icon"></i>
            <input type="text" id="mwsSearchOverlayInput" class="mws-search-overlay-input"
                   placeholder="Search students by name, ID, CNIC, contact, class..."
                   autocomplete="off" />
            <button class="mws-search-overlay-close-btn" onclick="closeSearchOverlay()" title="Close (Esc)">
                <i class="ti tabler-x"></i>
            </button>
        </div>
        <div class="mws-search-overlay-body" id="mwsSearchOverlayBody">
            <div class="mws-search-overlay-default">
                <div class="mws-search-overlay-section">
                    <h6 class="mws-search-section-title">
                        <i class="ti tabler-search"></i> Search Students
                    </h6>
                    <p class="mws-search-section-desc">
                        Search across all enrolled students. Start typing a name, ID, CNIC, contact number, or class.
                    </p>
                </div>
                <div class="mws-search-overlay-divider"></div>
                <div class="mws-search-overlay-section">
                    <h6 class="mws-search-section-title">
                        <i class="ti tabler-bolt"></i> Quick Filters
                    </h6>
                    <div class="mws-search-quick-filters">
                        <button class="mws-search-filter-btn" onclick="quickSearchFilter('recent')">
                            <i class="ti tabler-clock"></i> Recently Viewed
                        </button>
                        <button class="mws-search-filter-btn" onclick="quickSearchFilter('class')">
                            <i class="ti tabler-school"></i> By Class
                        </button>
                        <button class="mws-search-filter-btn" onclick="quickSearchFilter('defaulter')">
                            <i class="ti tabler-alert-triangle"></i> Fee Defaulters
                        </button>
                        <button class="mws-search-filter-btn" onclick="quickSearchFilter('new')">
                            <i class="ti tabler-user-plus"></i> New Admissions
                        </button>
                    </div>
                </div>
            </div>
            <div class="mws-search-overlay-results" id="mwsSearchOverlayResults" style="display:none;">
                <div class="mws-search-results-header" id="mwsSearchResultsHeader"></div>
                <div class="mws-search-results-grid" id="mwsSearchResultsGrid"></div>
            </div>
            <div class="mws-search-overlay-loading" id="mwsSearchOverlayLoading" style="display:none;">
                <div class="spinner-border" style="width:32px;height:32px;color:<?= $_pagebarBg ?>;"></div>
                <span>Searching...</span>
            </div>
            <div class="mws-search-overlay-empty" id="mwsSearchOverlayEmpty" style="display:none;">
                <i class="ti tabler-search-off"></i>
                <span id="mwsSearchOverlayEmptyMsg">No students found</span>
            </div>
        </div>
    </div>
</div>

<?php
// -- Breadcrumb / page bar --------------------------------------------------
helper('breadcrumb');
$breadcrumbs = get_breadcrumb_trail();
$lastCrumb   = end($breadcrumbs);
$pageTitle   = $title ?? $lastCrumb['label'] ?? 'Page';
$badgeIcon   = $lastCrumb['icon'] ?? 'icon-base ti tabler-layout-grid';

$_r  = hexdec(substr(ltrim($_pagebarBg,'#'), 0, 2));
$_g  = hexdec(substr(ltrim($_pagebarBg,'#'), 2, 2));
$_b  = hexdec(substr(ltrim($_pagebarBg,'#'), 4, 2));
$_barEnd = sprintf('#%02x%02x%02x', min(255,(int)($_r*1.3)), min(255,(int)($_g*1.3)), min(255,(int)($_b*1.3)));
?>

<style>
/* --------------------------------------------------------------------------- */
/* NAVBAR LAYOUT ? prevents right-side controls from being cut off           */
/* --------------------------------------------------------------------------- */
#layout-navbar {
    display:flex !important;
    flex-wrap:nowrap !important;
    align-items:center !important;
    overflow:visible !important;
    gap:0 !important;
}

/* Center search grows to fill available space */
.mws-search-center-wrap {
    flex:1 1 auto;
    min-width:0;
    display:flex;
    align-items:center;
    padding:0 10px;
}

/* Right controls: never shrink, never wrap, always visible */
.mws-navbar-right-wrap {
    flex:0 0 auto;
    display:flex !important;
    align-items:center;
    margin-left:8px;
}

/* --------------------------------------------------------------------------- */
/* HEADER SEARCH BAR (click-to-open trigger)                                 */
/* --------------------------------------------------------------------------- */
.mws-search-group {
    display:flex; align-items:center; gap:8px;
    background:#fff; border:1.5px solid #e5e7eb; border-radius:11px;
    padding:7px 10px 7px 14px; cursor:pointer; outline:none;
    transition:all .22s cubic-bezier(.4,0,.2,1);
    box-shadow:0 1px 2px rgba(0,0,0,.04);
    width:100%;
}
.mws-search-group:hover { border-color:#d1d5db; box-shadow:0 2px 8px rgba(0,0,0,.06); }
.mws-search-group:focus { border-color:<?= $_pagebarBg ?>; box-shadow:0 0 0 3px <?= $_pagebarBg ?>18; }
.mws-search-icon { color:#9ca3af; font-size:1.05rem; flex-shrink:0; display:flex; }
.mws-search-placeholder {
    flex:1; color:#9ca3af; font-size:.84rem; font-weight:400;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis; min-width:0;
}
.mws-search-kbd { align-items:center; gap:3px; flex-shrink:0; display:inline-flex; }
.mws-search-kbd kbd {
    display:inline-flex; align-items:center; justify-content:center;
    background:#f3f4f6; border:1px solid #e5e7eb; border-radius:5px;
    padding:2px 6px; font-size:.62rem; font-weight:700;
    font-family:inherit; color:#6b7280; box-shadow:0 1px 0 rgba(0,0,0,.06);
}
.mws-search-kbd span { font-size:.6rem; color:#9ca3af; }

/* --------------------------------------------------------------------------- */
/* FULL-SCREEN SEARCH OVERLAY                                                 */
/* --------------------------------------------------------------------------- */
.mws-search-full-overlay {
    display:none; position:fixed; inset:0; z-index:99999;
    align-items:flex-start; justify-content:center; padding-top:8vh;
}
.mws-search-full-overlay.active { display:flex; }
.mws-search-overlay-backdrop {
    position:absolute; inset:0; background:rgba(10,10,30,.55);
    backdrop-filter:blur(6px); animation:mwsFadeIn .2s ease;
}
@keyframes mwsFadeIn { from{opacity:0} to{opacity:1} }
.mws-search-overlay-card {
    position:relative; z-index:1; width:92%; max-width:680px;
    max-height:78vh; background:#fff; border-radius:20px; overflow:hidden;
    display:flex; flex-direction:column;
    box-shadow:0 32px 80px rgba(0,0,0,.25);
    animation:mwsOverlayIn .25s cubic-bezier(.34,1.56,.64,1);
}
@keyframes mwsOverlayIn {
    from{opacity:0;transform:scale(.92) translateY(16px)}
    to{opacity:1;transform:scale(1) translateY(0)}
}
.mws-search-overlay-header {
    display:flex; align-items:center; gap:12px; padding:15px 18px;
    border-bottom:1.5px solid #f0f0f8; flex-shrink:0;
    background:linear-gradient(135deg,<?= $_pagebarBg ?>06,transparent 60%);
}
.mws-search-overlay-search-icon { color:<?= $_pagebarBg ?>; font-size:1.25rem; flex-shrink:0; }
.mws-search-overlay-input {
    flex:1; border:none; outline:none; font-size:1rem; font-weight:500;
    color:#1f2937; background:transparent; min-width:0; line-height:1.5;
}
.mws-search-overlay-input::placeholder { color:#9ca3af; font-weight:400; }
.mws-search-overlay-close-btn {
    width:34px; height:34px; border-radius:9px; border:none;
    background:#f3f4f6; color:#6b7280; cursor:pointer;
    display:flex; align-items:center; justify-content:center;
    flex-shrink:0; transition:all .15s; font-size:1.05rem;
}
.mws-search-overlay-close-btn:hover { background:#e5e7eb; color:#374151; }

.mws-search-overlay-body { overflow-y:auto; flex:1; padding:18px 20px; min-height:200px; }
.mws-search-overlay-section { margin-bottom:18px; }
.mws-search-section-title {
    font-size:.8rem; font-weight:700; color:#374151;
    display:flex; align-items:center; gap:7px; margin-bottom:6px;
}
.mws-search-section-title i { color:<?= $_pagebarBg ?>; font-size:.88rem; }
.mws-search-section-desc { font-size:.76rem; color:#8892a4; margin-bottom:0; line-height:1.5; }
.mws-search-overlay-divider { height:1px; background:#f0f0f8; margin:0 0 16px; }

.mws-search-quick-filters { display:flex; gap:8px; flex-wrap:wrap; }
.mws-search-filter-btn {
    display:inline-flex; align-items:center; gap:6px; padding:7px 14px;
    border:1.5px solid #e5e7eb; border-radius:10px; background:#fff;
    cursor:pointer; font-size:.78rem; font-weight:600; color:#4b5563;
    transition:all .18s ease;
}
.mws-search-filter-btn:hover {
    border-color:<?= $_pagebarBg ?>; color:<?= $_pagebarBg ?>;
    background:<?= $_pagebarBg ?>08; transform:translateY(-1px);
    box-shadow:0 2px 8px rgba(0,0,0,.05);
}
.mws-search-filter-btn i { font-size:.88rem; }

.mws-search-results-header {
    font-size:.7rem; font-weight:700; color:#8892a4;
    padding:0 0 10px; text-transform:uppercase; letter-spacing:.5px;
}
.mws-search-results-grid { display:flex; flex-direction:column; gap:5px; }

.mws-search-student-card {
    display:flex; align-items:center; gap:12px; padding:11px 13px;
    border:1.5px solid #f0f0f8; border-radius:11px; cursor:pointer;
    transition:all .16s ease; background:#fff; text-decoration:none;
}
.mws-search-student-card:hover {
    border-color:<?= $_pagebarBg ?>44; background:<?= $_pagebarBg ?>05;
    box-shadow:0 3px 12px rgba(0,0,0,.04); transform:translateX(3px);
}
.mws-search-student-card .stu-avatar {
    width:42px; height:42px; border-radius:50%; flex-shrink:0; overflow:hidden;
    display:flex; align-items:center; justify-content:center;
    font-weight:800; font-size:.75rem;
}
.mws-search-student-card .stu-avatar img { width:42px; height:42px; object-fit:cover; border-radius:50%; }
.mws-search-student-card .stu-info { flex:1; min-width:0; }
.mws-search-student-card .stu-name {
    font-weight:700; font-size:.86rem; color:#1f2937;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.mws-search-student-card .stu-detail {
    font-size:.73rem; color:#8892a4; margin-top:1px;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.mws-search-student-card .stu-badge {
    font-size:.66rem; font-weight:700; padding:3px 9px; border-radius:18px;
    background:<?= $_pagebarBg ?>12; color:<?= $_pagebarBg ?>; flex-shrink:0;
}

.mws-search-overlay-loading { display:flex; flex-direction:column; align-items:center; justify-content:center; padding:50px 20px; gap:10px; color:#8892a4; font-size:.82rem; }
.mws-search-overlay-empty { display:flex; flex-direction:column; align-items:center; justify-content:center; padding:50px 20px; gap:8px; color:#9ca3af; }
.mws-search-overlay-empty i { font-size:2rem; opacity:.3; }
.mws-search-overlay-empty span { font-size:.84rem; font-weight:500; }

/* --------------------------------------------------------------------------- */
/* HEADER ICONS (theme, notifications, user)                                 */
/* --------------------------------------------------------------------------- */
.mws-header-icon { border-radius:10px!important; transition:background .18s,box-shadow .18s; }
.mws-header-icon:hover { background:#f5f3ff; box-shadow:0 0 0 3px rgba(115,103,240,.08); }
.mws-notif-dot { position:absolute; top:1px; right:1px; }

.mws-user-trigger { transition:transform .18s; }
.mws-user-trigger:hover { transform:scale(1.06); }
.mws-user-trigger:hover .mws-avatar { box-shadow:0 0 0 3px rgba(115,103,240,.18); }
.mws-avatar { width:36px!important; height:36px!important; transition:box-shadow .18s; }
.mws-avatar img { width:36px; height:36px; object-fit:cover; border-radius:50%; }
.mws-avatar-initial {
    width:36px; height:36px; display:inline-flex; align-items:center; justify-content:center;
    background:linear-gradient(135deg,<?= $_pagebarBg ?>,<?= $_barEnd ?? $_pagebarBg ?>);
    color:#fff; font-size:.72rem; letter-spacing:.3px;
}
.mws-dev-badge { background:<?= $_pagebarBg ?>1a; color:<?= $_pagebarBg ?>; font-size:.55rem; font-weight:700; border-radius:4px; }

/* --------------------------------------------------------------------------- */
/* RESPONSIVE ADJUSTMENTS ? all zoom levels & screen sizes                  */
/* --------------------------------------------------------------------------- */
/* 1200px and below (tablets, small laptops, 125%/150% zoom on desktop) */
@media (max-width:1199.98px) {
    .mws-search-center-wrap { padding:0 6px; }
    .mws-search-group { border-radius:9px; padding:6px 8px 6px 10px; }
    .mws-search-placeholder { font-size:.78rem; }
    .mws-search-full-overlay { padding-top:4vh; }
    .mws-search-overlay-card { max-width:100%; border-radius:16px; max-height:88vh; }
    .mws-search-overlay-input { font-size:.9rem; }
    .mws-avatar { width:34px!important; height:34px!important; }
    .mws-avatar img,.mws-avatar-initial { width:34px; height:34px; }
    .mws-avatar-initial { font-size:.66rem; }
    .mws-navbar-right-wrap .navbar-nav { gap:2px !important; }
}
/* 768px and below (mobile, 150%+ zoom on tablet) */
@media (max-width:767.98px) {
    .mws-search-center-wrap { padding:0 4px; }
    .mws-search-group { border-radius:8px; padding:5px 6px 5px 8px; gap:5px; }
    .mws-search-placeholder { font-size:.72rem; }
    .mws-navbar-right-wrap .navbar-nav { gap:1px !important; }
    /* Collapse notification text on small screens */
    .mws-navbar-right-wrap .nav-link { padding:4px 6px !important; }
}
/* 575px and below (small mobile) */
@media (max-width:575.98px) {
    .mws-search-placeholder { display:none; } /* icon only on tiny screens */
    .mws-search-group { padding:7px 8px; justify-content:center; min-width:36px; }
    .mws-search-full-overlay { padding-top:0; }
    .mws-search-overlay-card { border-radius:0; max-height:100vh; width:100%; }
    .mws-search-overlay-header { padding:12px 14px; gap:8px; }
    .mws-search-overlay-input { font-size:.84rem; }
    .mws-search-overlay-body { padding:12px 14px; }
    .mws-search-student-card { padding:10px 11px; gap:10px; }
    .mws-search-student-card .stu-avatar { width:36px; height:36px; }
    .mws-search-student-card .stu-avatar img { width:36px; height:36px; }
    .mws-search-student-card .stu-name { font-size:.8rem; }
    .mws-search-student-card .stu-detail { font-size:.7rem; }
    .mws-search-filter-btn { padding:6px 11px; font-size:.72rem; }
    .mws-avatar { width:30px!important; height:30px!important; }
    .mws-avatar img,.mws-avatar-initial { width:30px; height:30px; }
    .mws-avatar-initial { font-size:.6rem; }
}

.mws-page-bar {
    position:relative; display:flex; align-items:center;
    justify-content:space-between; padding:.8rem 1.5rem;
    margin:1.25rem 1.5rem 0; border-radius:14px; overflow:hidden;
    background:linear-gradient(135deg, <?= $_pagebarBg ?> 0%, <?= $_barEnd ?> 100%);
    box-shadow:0 8px 28px <?= $_pagebarBg ?>44, 0 2px 8px rgba(0,0,0,.06);
    isolation:isolate;
}
.mws-page-bar::before {
    content:''; position:absolute; top:-40px; right:-40px;
    width:180px; height:180px; border-radius:50%;
    background:radial-gradient(circle,rgba(255,255,255,.14) 0%,transparent 70%);
    pointer-events:none; z-index:0;
}
.mws-bar-texture {
    position:absolute; inset:0;
    background:repeating-linear-gradient(45deg,
        rgba(255,255,255,.03) 0px,rgba(255,255,255,.03) 1px,
        transparent 1px,transparent 14px);
    pointer-events:none; z-index:0;
}
.mws-bar-left { position:relative; z-index:1; }
.mws-page-bar .breadcrumb {
    margin:0; padding:0; font-size:.73rem;
    display:flex; flex-wrap:nowrap; align-items:center; line-height:1;
}
.mws-page-bar .breadcrumb-item {
    display:inline-flex; align-items:center; gap:3px; white-space:nowrap;
}
.mws-page-bar .breadcrumb-item+.breadcrumb-item::before {
    content:"?"; color:rgba(255,255,255,.45); font-size:.9rem; padding:0 3px;
}
.mws-page-bar .breadcrumb-item a {
    color:rgba(255,255,255,.75); text-decoration:none;
    font-weight:500; display:inline-flex; align-items:center; gap:3px;
    transition:color .15s;
}
.mws-page-bar .breadcrumb-item a:hover { color:#fff; }
.mws-page-bar .breadcrumb-item.active {
    color:rgba(255,255,255,.55); font-weight:500;
    display:inline-flex; align-items:center; gap:3px;
}
.mws-bar-badge {
    position:relative; z-index:1;
    display:inline-flex; align-items:center; gap:7px;
    background:rgba(255,255,255,.18); backdrop-filter:blur(6px);
    border:1.5px solid rgba(255,255,255,.35); color:#fff;
    font-size:.75rem; font-weight:700; padding:7px 16px;
    border-radius:24px; white-space:nowrap; flex-shrink:0;
    transition:background .18s,transform .18s; cursor:default;
}
.mws-bar-badge:hover { background:rgba(255,255,255,.28); transform:translateY(-1px); }
@keyframes urgentPulse { 0%,100%{opacity:1;transform:scale(1);} 50%{opacity:.6;transform:scale(1.3);} }

.mws-search-item {
    display:flex;align-items:center;gap:12px;padding:10px 14px;
    cursor:pointer;transition:background .15s;border-bottom:1px solid #f4f4f8;
}
.mws-search-item:hover { background:<?= $_pagebarBg ?>08; }
.mws-search-item:last-child { border-bottom:none; }
.mws-search-item .s-avatar {
    width:38px;height:38px;border-radius:50%;flex-shrink:0;
    display:flex;align-items:center;justify-content:center;
    font-weight:700;font-size:.7rem;
}
.mws-search-no-results { padding:20px;text-align:center;color:#999;font-size:.82rem; }
</style>

<!-- System message banners -->
<?php foreach ($_sysMsgs as $_msg):
    $mc=['urgent'=>['#ea5455','??'],'warning'=>['#ff9f43','??'],'maintenance'=>['#696cff','??'],'info'=>['#00cfe8','??']];
    [$clr,$ico] = $mc[$_msg['type']] ?? ['#00cfe8','??'];
?>
<div style="background:<?= $clr ?>;color:#fff;padding:7px 1.5rem;
            display:flex;align-items:center;gap:8px;font-size:.8rem;
            margin:0 1.5rem;border-radius:0 0 10px 10px;">
    <span><?= $ico ?></span>
    <strong><?= esc($_msg['title']) ?></strong> ? <?= esc($_msg['body']) ?>
    <button onclick="this.parentElement.remove()"
            style="margin-left:auto;background:rgba(255,255,255,.2);border:none;
                   color:#fff;border-radius:5px;padding:2px 8px;cursor:pointer;">?</button>
</div>
<?php endforeach ?>

<!-- Page bar -->
<div class="mws-page-bar">
    <div class="mws-bar-texture"></div>
    <div class="mws-bar-left">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <?php foreach ($breadcrumbs as $crumb): ?>
                    <?php if ($crumb['active']): ?>
                        <li class="breadcrumb-item active">
                            <i class="icon-base <?= $crumb['icon'] ?>"></i>
                            <span><?= esc($crumb['label']) ?></span>
                        </li>
                    <?php else: ?>
                        <li class="breadcrumb-item">
                            <a href="<?= base_url($crumb['url']) ?>">
                                <i class="icon-base <?= $crumb['icon'] ?>"></i>
                                <span><?= esc($crumb['label']) ?></span>
                            </a>
                        </li>
                    <?php endif ?>
                <?php endforeach ?>
            </ol>
        </nav>
    </div>
    <span class="mws-bar-badge">
        <i class="icon-base <?= $badgeIcon ?>"></i>
        <?= esc($pageTitle) ?>
    </span>
</div>

<!-- --------------------------------------------------------------------------- -->
<!-- MY PROFILE POPUP                                                           -->
<!-- --------------------------------------------------------------------------- -->
<div id="profilePopup" onclick="if(event.target===this)closeProfilePopup()"
     style="display:none;position:fixed;inset:0;z-index:99999;
            background:rgba(10,10,25,.55);backdrop-filter:blur(8px);
            align-items:center;justify-content:center;">
  <div style="background:#fff;border-radius:22px;max-width:460px;width:92%;
              overflow:hidden;box-shadow:0 32px 80px rgba(0,0,0,.25);
              animation:ppPop .3s cubic-bezier(.34,1.56,.64,1);">

    <div style="background:linear-gradient(135deg,<?= $_pagebarBg ?>,<?= $_barEnd ?>);
                padding:24px 26px 20px;position:relative;overflow:hidden;">
      <div style="position:absolute;top:-35px;right:-35px;width:120px;height:120px;
                  border-radius:50%;background:rgba(255,255,255,.1);pointer-events:none;"></div>
      <div style="position:relative;display:flex;align-items:center;gap:14px;">
        <div id="ppAvatarWrap" style="position:relative;cursor:pointer;" onclick="document.getElementById('ppPicInput').click()">
          <?php if ($_profilePic && file_exists(ROOTPATH.'public/uploads/profiles/'.$_profilePic)): ?>
          <img id="ppPreview" src="<?= base_url('public/uploads/profiles/'.$_profilePic) ?>"
               style="width:70px;height:70px;border-radius:50%;object-fit:cover;
                      border:3px solid rgba(255,255,255,.4);">
          <?php else: ?>
          <div id="ppPreview" style="width:70px;height:70px;border-radius:50%;
               background:rgba(255,255,255,.25);border:3px solid rgba(255,255,255,.4);
               display:flex;align-items:center;justify-content:center;
               font-size:1.6rem;font-weight:800;color:#fff;flex-shrink:0;">
              <?= $_initials ?>
          </div>
          <?php endif ?>
          <div style="position:absolute;bottom:2px;right:2px;width:22px;height:22px;
                      background:#fff;border-radius:50%;display:flex;align-items:center;


                      justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,.2);">
              <i class="ti tabler-camera" style="font-size:.65rem;color:<?= $_pagebarBg ?>;"></i>
          </div>
        </div>
        <input type="file" id="ppPicInput" accept="image/*" style="display:none;" onchange="ppPreviewPic(this)">
        <div>
          <h5 id="ppNameDisplay" style="color:#fff;font-weight:800;margin:0 0 3px;font-size:1rem;">
              <?= esc($_authUser) ?>
          </h5>
          <span style="background:rgba(255,255,255,.22);border-radius:20px;padding:2px 10px;
                       color:#fff;font-size:.72rem;font-weight:700;text-transform:capitalize;">
              <?= esc($_authRole) ?>
          </span>
        </div>
      </div>
    </div>

    <div style="padding:20px 26px;">
      <div id="ppAlert" style="display:none;margin-bottom:12px;"></div>
      <div class="row g-3">
        <div class="col-6">
          <label style="font-size:.76rem;font-weight:700;display:block;margin-bottom:4px;">Full Name *</label>
          <input type="text" id="pp_name" class="form-control form-control-sm" value="<?= esc($_authUser) ?>">
        </div>
        <div class="col-6">
          <label style="font-size:.76rem;font-weight:700;display:block;margin-bottom:4px;">Username</label>
          <input type="text" class="form-control form-control-sm" value="<?= esc(session()->get('username') ?? '') ?>" disabled style="background:#f8f8ff;">
        </div>
        <div class="col-12">
          <label style="font-size:.76rem;font-weight:700;display:block;margin-bottom:4px;">Email *</label>
          <input type="email" id="pp_email" class="form-control form-control-sm" value="<?= esc($_authEmail) ?>">
        </div>
        <div class="col-6">
          <label style="font-size:.76rem;font-weight:700;display:block;margin-bottom:4px;">Phone</label>
          <input type="text" id="pp_phone" class="form-control form-control-sm" value="<?= esc(session()->get('phone') ?? '') ?>">
        </div>
        <div class="col-6">
          <label style="font-size:.76rem;font-weight:700;display:block;margin-bottom:4px;">Role</label>
          <input type="text" class="form-control form-control-sm" value="<?= esc($_authRole) ?>" disabled style="background:#f8f8ff;text-transform:capitalize;">
        </div>
      </div>
    </div>

    <div style="padding:0 26px 20px;display:flex;gap:8px;justify-content:flex-end;">
      <button onclick="closeProfilePopup()"
              style="background:#f4f5fb;border:none;padding:8px 20px;border-radius:10px;
                     cursor:pointer;font-size:.82rem;font-weight:600;color:#6b7280;">Cancel</button>
      <button onclick="ppSaveProfile(this)"
              style="background:<?= $_pagebarBg ?>;border:none;padding:8px 22px;border-radius:10px;
                     cursor:pointer;font-size:.82rem;font-weight:700;color:#fff;">
          <i class="ti tabler-device-floppy me-1"></i>Save Profile
      </button>
    </div>

  </div>
</div>
<style>
@keyframes ppPop {
  from { transform:scale(.88) translateY(10px); opacity:0; }
  to   { transform:scale(1)   translateY(0);    opacity:1; }
}
.pp-alert-error   { background:#fff5f5;border:1.5px solid #ffd0d0;color:#c23434;padding:9px 13px;border-radius:9px;font-size:.8rem; }
.pp-alert-success { background:#f0fff4;border:1.5px solid #c3e6cb;color:#155724;padding:9px 13px;border-radius:9px;font-size:.8rem; }
</style>

<!-- --------------------------------------------------------------------------- -->
<!-- --------------------------------------------------------------------------- -->
<!-- STUDENT INFO POPUP ? Professional Full-Screen Modal                        -->
<!-- --------------------------------------------------------------------------- -->
<div id="studentPopup" class="sp-overlay">
  <div class="sp-backdrop" onclick="closeStudentPopup()"></div>
  <div class="sp-container">
    <div class="sp-header">
      <div class="sp-header-bg"></div>
      <div class="sp-header-content">
        <div class="sp-avatar-wrap">
          <div id="spAvatar" class="sp-avatar"></div>
          <span id="spStatusBadge" class="sp-status-badge"></span>
        </div>
        <div class="sp-header-info">
          <h3 id="spName" class="sp-header-name"></h3>
          <div class="sp-header-meta" id="spMeta"></div>
        </div>
        <div class="sp-header-actions">
          <button class="sp-btn sp-btn-sm sp-btn-outline" onclick="window.open(BASE_URL + 'mws-student-inquiry/view/' + currentStudentId, '_blank')">
            <i class="ti tabler-external-link"></i> Full Profile
          </button>
          <button class="sp-btn sp-btn-sm sp-btn-close" onclick="closeStudentPopup()" title="Close (Esc)">
            <i class="ti tabler-x"></i>
          </button>
        </div>
      </div>
    </div>

    <div class="sp-tabs-bar">
      <div class="sp-tabs-scroll">
        <button class="sp-tab active" data-tab="overview" onclick="switchStudentTab(this,'overview')"><i class="ti tabler-layout-grid"></i> Overview</button>
        <button class="sp-tab" data-tab="profile" onclick="switchStudentTab(this,'profile')"><i class="ti tabler-user"></i> Profile</button>
        <button class="sp-tab" data-tab="attendance" onclick="switchStudentTab(this,'attendance')"><i class="ti tabler-calendar-check"></i> Attendance</button>
        <button class="sp-tab" data-tab="fee" onclick="switchStudentTab(this,'fee')"><i class="ti tabler-cash"></i> Fee History</button>
        <button class="sp-tab" data-tab="exams" onclick="switchStudentTab(this,'exams')"><i class="ti tabler-clipboard-text"></i> Exams</button>
        <button class="sp-tab" data-tab="homework" onclick="switchStudentTab(this,'homework')"><i class="ti tabler-book"></i> Homework</button>
        <button class="sp-tab" data-tab="siblings" onclick="switchStudentTab(this,'siblings')"><i class="ti tabler-users-group"></i> Siblings</button>
        <button class="sp-tab" data-tab="transport" onclick="switchStudentTab(this,'transport')"><i class="ti tabler-bus"></i> Transport</button>
        <button class="sp-tab" data-tab="documents" onclick="switchStudentTab(this,'documents')"><i class="ti tabler-file"></i> Documents</button>
        <button class="sp-tab" data-tab="login" onclick="switchStudentTab(this,'login')"><i class="ti tabler-history"></i> Login</button>
      </div>
    </div>

    <div class="sp-body">
      <div id="spLoading" class="sp-loading">
        <div class="sp-skeleton-header"></div>
        <div class="sp-skeleton-row"></div>
        <div class="sp-skeleton-row w-75"></div>
        <div class="sp-skeleton-row w-50"></div>
      </div>

      <div id="spTab-overview" class="sp-pane" style="display:none;"></div>
      <div id="spTab-profile" class="sp-pane" style="display:none;"></div>
      <div id="spTab-attendance" class="sp-pane" style="display:none;"></div>
      <div id="spTab-fee" class="sp-pane" style="display:none;"></div>
      <div id="spTab-exams" class="sp-pane" style="display:none;"></div>
      <div id="spTab-homework" class="sp-pane" style="display:none;"></div>
      <div id="spTab-siblings" class="sp-pane" style="display:none;"></div>
      <div id="spTab-transport" class="sp-pane" style="display:none;"></div>
      <div id="spTab-documents" class="sp-pane" style="display:none;"></div>
      <div id="spTab-login" class="sp-pane" style="display:none;"></div>
    </div>
  </div>
</div>

<style>
.sp-overlay { display:none; position:fixed; inset:0; z-index:100000; align-items:center; justify-content:center; }
.sp-overlay.active { display:flex; }
.sp-backdrop { position:absolute; inset:0; background:rgba(10,10,30,.6); backdrop-filter:blur(8px); animation:spFadeIn .25s ease; }
.sp-container { position:relative; z-index:1; background:#fff; border-radius:18px; width:92%; max-width:1100px; max-height:88vh; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 32px 80px rgba(0,0,0,.28); animation:spSlideIn .3s cubic-bezier(.34,1.56,.64,1); }
@keyframes spFadeIn { from{opacity:0} to{opacity:1} }
@keyframes spSlideIn { from{opacity:0;transform:scale(.92) translateY(16px)} to{opacity:1;transform:scale(1) translateY(0)} }
@keyframes spin { from{transform:rotate(0deg)} to{transform:rotate(360deg)} }

.sp-header { position:relative; flex-shrink:0; overflow:hidden; }
.sp-header-bg { position:absolute; inset:0; background:linear-gradient(135deg,<?= $_pagebarBg ?>,<?= $_barEnd ?>); }
.sp-header-bg::after { content:''; position:absolute; top:-60px; right:-60px; width:200px; height:200px; border-radius:50%; background:rgba(255,255,255,.1); }
.sp-header-content { position:relative; z-index:1; display:flex; align-items:center; gap:16px; padding:20px 24px; }
.sp-avatar-wrap { position:relative; flex-shrink:0; }
.sp-avatar { width:64px; height:64px; border-radius:50%; border:3px solid rgba(255,255,255,.4); display:flex; align-items:center; justify-content:center; font-weight:800; font-size:1.3rem; color:#fff; background:rgba(255,255,255,.18); overflow:hidden; }
.sp-avatar img { width:64px; height:64px; object-fit:cover; border-radius:50%; }
.sp-status-badge { position:absolute; bottom:-2px; right:-2px; width:14px; height:14px; border-radius:50%; border:2px solid #fff; background:#28c76f; }
.sp-header-info { flex:1; min-width:0; }
.sp-header-name { color:#fff; font-weight:800; margin:0 0 4px; font-size:1.15rem; }
.sp-header-meta { color:rgba(255,255,255,.85); font-size:.76rem; display:flex; gap:12px; flex-wrap:wrap; }
.sp-header-meta span { display:inline-flex; align-items:center; gap:4px; }
.sp-header-actions { display:flex; gap:8px; flex-shrink:0; }
.sp-btn { display:inline-flex; align-items:center; gap:6px; border:none; cursor:pointer; font-weight:600; border-radius:8px; transition:all .15s; white-space:nowrap; }
.sp-btn-sm { padding:6px 14px; font-size:.75rem; }
.sp-btn-outline { background:rgba(255,255,255,.18); border:1.5px solid rgba(255,255,255,.35); color:#fff; }
.sp-btn-outline:hover { background:rgba(255,255,255,.28); }
.sp-btn-close { background:rgba(255,255,255,.18); border:1.5px solid rgba(255,255,255,.35); color:#fff; width:34px; height:34px; border-radius:50%; padding:0; justify-content:center; font-size:1rem; }
.sp-btn-close:hover { background:rgba(255,255,255,.32); }

.sp-tabs-bar { border-bottom:2px solid #f0f0f8; flex-shrink:0; overflow:hidden; }
.sp-tabs-scroll { display:flex; overflow-x:auto; padding:0 18px; gap:2px; scrollbar-width:none; }
.sp-tabs-scroll::-webkit-scrollbar { display:none; }
.sp-tab { border:none; background:none; padding:11px 16px; font-size:.78rem; font-weight:600; cursor:pointer; white-space:nowrap; color:#8892a4; border-bottom:2.5px solid transparent; margin-bottom:-2px; transition:all .15s; display:inline-flex; align-items:center; gap:6px; }
.sp-tab:hover { color:#4b5563; }
.sp-tab.active { color:<?= $_pagebarBg ?>; border-bottom-color:<?= $_pagebarBg ?>; }
.sp-tab i { font-size:.85rem; }

.sp-body { overflow-y:auto; flex:1; padding:20px 24px; min-height:300px; }
.sp-loading { padding:30px; }
.sp-skeleton-header { height:20px; background:#f0f0f8; border-radius:6px; margin-bottom:14px; width:40%; animation:spPulse 1.5s infinite; }
.sp-skeleton-row { height:14px; background:#f0f0f8; border-radius:6px; margin-bottom:10px; width:100%; animation:spPulse 1.5s infinite; }
.sp-skeleton-row.w-75 { width:75%; }
.sp-skeleton-row.w-50 { width:50%; }
@keyframes spPulse { 0%,100%{opacity:1} 50%{opacity:.5} }

.sp-info-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:10px; }
.sp-info-item { display:flex; padding:8px 0; border-bottom:1px solid #f6f6fb; }
.sp-info-label { width:130px; font-size:.74rem; color:#8892a4; font-weight:600; flex-shrink:0; }
.sp-info-value { font-size:.78rem; color:#2e2b4a; font-weight:500; word-break:break-word; }

.sp-kpi-row { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:16px; }
.sp-kpi { background:#f8f8ff; border-radius:10px; padding:12px 16px; flex:1; min-width:100px; text-align:center; }
.sp-kpi-val { font-size:1.2rem; font-weight:700; color:#1f2937; }
.sp-kpi-lbl { font-size:.7rem; color:#8892a4; margin-top:2px; }

.sp-badge { display:inline-block; padding:3px 10px; border-radius:12px; font-size:.7rem; font-weight:600; }
.sp-badge-success { background:#28c76f18; color:#28c76f; }
.sp-badge-danger  { background:#ea545518; color:#ea5455; }
.sp-badge-warning { background:#ff9f4318; color:#ff9f43; }
.sp-badge-info    { background:#00cfe818; color:#00cfe8; }
.sp-badge-primary { background:<?= $_pagebarBg ?>18; color:<?= $_pagebarBg ?>; }

.sp-table { width:100%; font-size:.76rem; border-collapse:collapse; }
.sp-table th { background:#fafafe; padding:8px 10px; text-align:left; font-weight:700; color:#5e5873; font-size:.72rem; border-bottom:2px solid #eee; }
.sp-table td { padding:8px 10px; border-bottom:1px solid #f4f4f8; }
.sp-table tr:hover td { background:#fafafe; }

.sp-card { border:1.5px solid #f0f0f8; border-radius:12px; padding:14px; margin-bottom:10px; transition:all .15s; }
.sp-card:hover { box-shadow:0 3px 12px rgba(0,0,0,.05); border-color:#e0e0f0; }

.sibling-card { border:1.5px solid #f0f0f8; border-radius:12px; padding:12px 14px; margin-bottom:8px; transition:all .15s; }
.sibling-card:hover { border-color:<?= $_pagebarBg ?>44; background:<?= $_pagebarBg ?>05; box-shadow:0 3px 10px rgba(0,0,0,.05); transform:translateX(2px); }

@media (max-width:767px) {
  .sp-container { width:100%; border-radius:0; max-height:100vh; }
  .sp-header-content { padding:14px 16px; gap:10px; flex-wrap:wrap; }
  .sp-avatar { width:48px; height:48px; font-size:1rem; }
  .sp-avatar img { width:48px; height:48px; }
  .sp-header-name { font-size:1rem; }
  .sp-header-meta { font-size:.7rem; }
  .sp-tab { padding:9px 12px; font-size:.72rem; }
  .sp-body { padding:14px 16px; }
  .sp-header-actions { width:100%; justify-content:flex-end; }
  .sp-info-label { width:100px; }
}
</style>

<script>
// -- Profile Popup Functions ----------------------------------------------------
function openProfilePopup() {
    document.getElementById('profilePopup').style.display = 'flex';
}
function closeProfilePopup() {
    document.getElementById('profilePopup').style.display = 'none';
}
function ppPreviewPic(input) {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        const prev = document.getElementById('ppPreview');
        if (prev.tagName === 'IMG') { prev.src = e.target.result; }
        else {
            const img = document.createElement('img');
            img.id = 'ppPreview';
            img.style.cssText = 'width:70px;height:70px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,.4);';
            img.src = e.target.result;
            prev.replaceWith(img);
        }
    };
    reader.readAsDataURL(file);
}
function ppSaveProfile(btn) {
    const alertEl = document.getElementById('ppAlert');
    alertEl.style.display = 'none';
    const name  = document.getElementById('pp_name').value.trim();
    const email = document.getElementById('pp_email').value.trim();
    if (!name)  { alertEl.innerHTML='<div class="pp-alert-error">Full name is required.</div>'; alertEl.style.display=''; return; }
    if (!email) { alertEl.innerHTML='<div class="pp-alert-error">Email is required.</div>';     alertEl.style.display=''; return; }

    btn.disabled = true;
    btn.textContent = 'Saving...';
    const fd = new FormData();
    fd.append('full_name', name);
    fd.append('email', email);
    fd.append('phone', document.getElementById('pp_phone').value);
    const pic = document.getElementById('ppPicInput').files[0];
    if (pic) fd.append('profile_pic', pic);
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (csrfMeta) fd.append(csrfMeta.getAttribute('data-name'), csrfMeta.content);
    else {
        const m = document.cookie.split(';').map(c=>c.trim()).find(c=>c.startsWith('csrf_cookie_name='));
        if (m) fd.append('csrf_test_name', decodeURIComponent(m.split('=')[1]));
    }

    fetch('<?= base_url('mws-super-admin-settings/update-profile') ?>', {
        method: 'POST', body: fd, credentials: 'same-origin',
        headers: {'X-Requested-With': 'XMLHttpRequest'},
    })
    .then(r => r.json())
    .then(r => {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti tabler-device-floppy me-1"></i>Save Profile';
        if (r.status) {
            alertEl.innerHTML = '<div class="pp-alert-success">? ' + r.message + '</div>';
            alertEl.style.display = '';
            if (document.getElementById('ppNameDisplay'))
                document.getElementById('ppNameDisplay').textContent = name;
        } else {
            alertEl.innerHTML = '<div class="pp-alert-error">? ' + r.message + '</div>';
            alertEl.style.display = '';
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti tabler-device-floppy me-1"></i>Save Profile';
        alertEl.innerHTML = '<div class="pp-alert-error">? Server error. Try again.</div>';
        alertEl.style.display = '';
    });
}

// -- STUDENT SEARCH (FULL OVERLAY) ----------------------------------------------
let searchTimeout;
let currentStudentId = 0;

function openSearchOverlay() {
    const overlay = document.getElementById('mwsSearchFullOverlay');
    const input   = document.getElementById('mwsSearchOverlayInput');
    if (!overlay || !input) return;
    overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
    setTimeout(function() { input.focus(); }, 150);
    resetSearchOverlay();
}

function closeSearchOverlay() {
    const overlay = document.getElementById('mwsSearchFullOverlay');
    if (!overlay) return;
    overlay.classList.remove('active');
    document.body.style.overflow = '';
}

function resetSearchOverlay() {
    const input    = document.getElementById('mwsSearchOverlayInput');
    const results  = document.getElementById('mwsSearchOverlayResults');
    const deflt    = document.querySelector('.mws-search-overlay-default');
    const loading  = document.getElementById('mwsSearchOverlayLoading');
    const empty    = document.getElementById('mwsSearchOverlayEmpty');
    if (input) input.value = '';
    if (results) results.style.display = 'none';
    if (deflt)  deflt.style.display = '';
    if (loading) loading.style.display = 'none';
    if (empty)  empty.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
    const trigger = document.getElementById('mwsSearchTrigger');
    const overlayInput = document.getElementById('mwsSearchOverlayInput');

    if (trigger) {
        trigger.addEventListener('click', function() {
            openSearchOverlay();
        });
    }

    if (overlayInput) {
        overlayInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const q = this.value.trim();

            const deflt   = document.querySelector('.mws-search-overlay-default');
            const results = document.getElementById('mwsSearchOverlayResults');
            const loading = document.getElementById('mwsSearchOverlayLoading');
            const empty   = document.getElementById('mwsSearchOverlayEmpty');

            if (q.length < 2) {
                if (deflt)  deflt.style.display = '';
                if (results) results.style.display = 'none';
                if (loading) loading.style.display = 'none';
                if (empty)  empty.style.display = 'none';
                return;
            }

            if (deflt)  deflt.style.display = 'none';
            if (empty)  empty.style.display = 'none';
            if (loading) loading.style.display = 'flex';
            if (results) results.style.display = 'none';

            searchTimeout = setTimeout(function() {
                performOverlaySearch(q);
            }, 300);
        });
    }

    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            openSearchOverlay();
        }
        if (e.key === 'Escape') {
            const overlay = document.getElementById('mwsSearchFullOverlay');
            if (overlay && overlay.classList.contains('active')) {
                closeSearchOverlay();
                return;
            }
            const sp = document.getElementById('studentPopup');
            if (sp && sp.classList.contains('active')) {
                closeStudentPopup();
            }
        }
    });
});

function performOverlaySearch(query) {
    if (typeof $ === 'undefined') return;

    const loading = document.getElementById('mwsSearchOverlayLoading');
    const empty   = document.getElementById('mwsSearchOverlayEmpty');
    const results = document.getElementById('mwsSearchOverlayResults');
    const header  = document.getElementById('mwsSearchResultsHeader');
    const grid    = document.getElementById('mwsSearchResultsGrid');

    $.ajax({
        url: BASE_URL + 'mws-student-search',
        type: 'GET',
        data: { q: query },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(res) {
            if (loading) loading.style.display = 'none';

            if (!res.status || !res.data || res.data.length === 0) {
                if (results) results.style.display = 'none';
                if (empty) {
                    empty.style.display = 'flex';
                    document.getElementById('mwsSearchOverlayEmptyMsg').textContent =
                        'No students found for "' + escapeHtml(query) + '"';
                }
                return;
            }

            if (empty) empty.style.display = 'none';
            if (results) results.style.display = 'block';
            if (header) header.textContent = 'Found ' + res.data.length + ' student' + (res.data.length !== 1 ? 's' : '');

            if (grid) {
                let html = '';
                const colors = ['#696cff','#28c76f','#ff9f43','#00cfe8','#ea5455','#7367f0'];

                res.data.forEach(function(s) {
                    const initials = (s.student_name || '?').split(' ').map(function(w){return w[0];}).join('').toUpperCase().substring(0,2);
                    const picUrl = s.student_pic ? (BASE_URL + 'public/uploads/student/' + s.student_pic) : null;
                    const color  = colors[s.student_id % colors.length];

                    html += '<div class="mws-search-student-card" onclick="closeSearchOverlay();openStudentPopup(' + s.student_id + ')">' +
                        '<div class="stu-avatar" style="background:' + color + '18;color:' + color + ';">' +
                            (picUrl ? '<img src="' + picUrl + '" alt="" loading="lazy" />' : initials) +
                        '</div>' +
                        '<div class="stu-info">' +
                            '<div class="stu-name">' + escapeHtml(s.student_name) + '</div>' +
                            '<div class="stu-detail">' + escapeHtml(s.reg_num || '?') + ' &middot; ' + escapeHtml(s.father_name || '?') + '</div>' +
                        '</div>' +
                        '<span class="stu-badge">' + escapeHtml(s.class_name || '?') + '</span>' +
                        '</div>';
                });

                grid.innerHTML = html;
            }
        },
        error: function() {
            if (loading) loading.style.display = 'none';
            if (results) results.style.display = 'none';
            if (empty) {
                empty.style.display = 'flex';
                document.getElementById('mwsSearchOverlayEmptyMsg').textContent = 'Search error. Please try again.';
            }
        }
    });
}

function quickSearchFilter(type) {
    // Quick filters use a dedicated ?filter= param, NOT text search
    const labels = {
        'recent':    'Recently Admitted (last 30 days)',
        'defaulter': 'Fee Defaulters',
        'new':       'New Admissions (last 7 days)',
        'class':     'Browse by Class',
    };

    const loading = document.getElementById('mwsSearchOverlayLoading');
    const empty   = document.getElementById('mwsSearchOverlayEmpty');
    const results = document.getElementById('mwsSearchOverlayResults');
    const header  = document.getElementById('mwsSearchResultsHeader');
    const grid    = document.getElementById('mwsSearchResultsGrid');
    const deflt   = document.querySelector('.mws-search-overlay-default');
    const input   = document.getElementById('mwsSearchOverlayInput');

    if (input) input.value = '';
    if (deflt)   deflt.style.display   = 'none';
    if (results) results.style.display = 'none';
    if (empty)   empty.style.display   = 'none';
    if (loading) loading.style.display = 'flex';

    if (typeof $ === 'undefined') return;

    $.ajax({
        url: BASE_URL + 'mws-student-search',
        type: 'GET',
        data: { filter: type },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(res) {
            if (loading) loading.style.display = 'none';

            if (!res.status || !res.data || res.data.length === 0) {
                if (empty) {
                    empty.style.display = 'flex';
                    document.getElementById('mwsSearchOverlayEmptyMsg').textContent =
                        'No students found for "' + (labels[type] || type) + '"';
                }
                return;
            }

            if (empty) empty.style.display = 'none';
            if (results) results.style.display = 'block';
            if (header) header.textContent = (labels[type] || type) + ' ? ' + res.data.length + ' student' + (res.data.length !== 1 ? 's' : '');

            if (grid) {
                const colors = ['#696cff','#28c76f','#ff9f43','#00cfe8','#ea5455','#7367f0'];
                let html = '';
                res.data.forEach(function(s) {
                    const initials = (s.student_name || '?').split(' ').map(function(w){return w[0];}).join('').toUpperCase().substring(0,2);
                    const picUrl   = s.student_pic ? (BASE_URL + 'public/uploads/student/' + s.student_pic) : null;
                    const color    = colors[s.student_id % colors.length];
                    html += '<div class="mws-search-student-card" onclick="closeSearchOverlay();openStudentPopup(' + s.student_id + ')">' +
                        '<div class="stu-avatar" style="background:' + color + '18;color:' + color + ';">' +
                            (picUrl ? '<img src="' + picUrl + '" alt="" loading="lazy" />' : initials) +
                        '</div>' +
                        '<div class="stu-info">' +
                            '<div class="stu-name">' + escapeHtml(s.student_name) + '</div>' +
                            '<div class="stu-detail">' + escapeHtml(s.reg_num || '?') + ' &middot; ' + escapeHtml(s.father_name || '?') + '</div>' +
                        '</div>' +
                        '<span class="stu-badge">' + escapeHtml(s.class_name || '?') + '</span>' +
                        '</div>';
                });
                grid.innerHTML = html;
            }
        },
        error: function(xhr) {
            if (loading) loading.style.display = 'none';
            if (empty) {
                empty.style.display = 'flex';
                document.getElementById('mwsSearchOverlayEmptyMsg').textContent = 'Error loading results. Please try again.';
            }
        }
    });
}

// -- STUDENT POPUP --------------------------------------------------------------
function openStudentPopup(studentId) {
    currentStudentId = studentId;
    const popup = document.getElementById('studentPopup');
    popup.classList.add('active');
    document.body.style.overflow = 'hidden';
    closeSearchOverlay();

    document.querySelectorAll('.sp-tab').forEach(function(t) { t.classList.remove('active'); });
    const tab = document.querySelector('.sp-tab[data-tab="overview"]');
    if (tab) tab.classList.add('active');

    document.querySelectorAll('.sp-pane').forEach(function(p) { p.style.display = 'none'; });
    document.getElementById('spLoading').style.display = 'block';
    document.getElementById('spAvatar').innerHTML = '...';
    document.getElementById('spName').textContent = 'Loading...';
    document.getElementById('spMeta').innerHTML = '';

    if (typeof $ === 'undefined') return;

    $.ajax({
        url: BASE_URL + 'mws-student-popup/' + studentId,
        type: 'GET',
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(res) {
            if (!res || !res.status) {
                // Show a friendly inline error inside the popup instead of a harsh alert
                document.getElementById('spLoading').innerHTML =
                    '<div style="text-align:center;padding:40px;color:#ea5455;">' +
                    '<i class="ti tabler-alert-circle" style="font-size:2.5rem;display:block;margin-bottom:10px;opacity:.6;"></i>' +
                    '<div style="font-weight:700;font-size:.9rem;">Could not load student data</div>' +
                    '<div style="font-size:.78rem;color:#8892a4;margin-top:6px;">' + (res && res.message ? res.message : 'Student not found or access denied.') + '</div>' +
                    '<button onclick="closeStudentPopup()" style="margin-top:16px;background:#ea5455;border:none;color:#fff;padding:7px 20px;border-radius:9px;cursor:pointer;font-size:.8rem;">Close</button>' +
                    '</div>';
                return;
            }
            renderStudentPopup(res);
        },
        error: function(xhr, status, err) {
            // Show inline error ? never close the popup on error so user can retry
            const msg = xhr.status === 401 ? 'Session expired. Please refresh the page.' :
                        xhr.status === 403 ? 'Access denied.' :
                        xhr.status === 404 ? 'Student record not found (ID: ' + studentId + ').' :
                        'Server error (' + xhr.status + '). Please try again.';
            document.getElementById('spLoading').innerHTML =
                '<div style="text-align:center;padding:40px;color:#ea5455;">' +
                '<i class="ti tabler-server-off" style="font-size:2.5rem;display:block;margin-bottom:10px;opacity:.6;"></i>' +
                '<div style="font-weight:700;font-size:.9rem;">Failed to load student data</div>' +
                '<div style="font-size:.78rem;color:#8892a4;margin-top:6px;">' + msg + '</div>' +
                '<button onclick="closeStudentPopup()" style="margin-top:16px;background:#ea5455;border:none;color:#fff;padding:7px 20px;border-radius:9px;cursor:pointer;font-size:.8rem;">Close</button>' +
                '</div>';
        }
    });
}

function closeStudentPopup() {
    document.getElementById('studentPopup').classList.remove('active');
    document.body.style.overflow = '';
    currentStudentId = 0;
}

function switchStudentTab(btn, tabName) {
    document.querySelectorAll('.sp-tab').forEach(function(t) { t.classList.remove('active'); });
    btn.classList.add('active');
    document.querySelectorAll('.sp-pane').forEach(function(p) { p.style.display = 'none'; });
    const pane = document.getElementById('spTab-' + tabName);
    if (pane) pane.style.display = 'block';
}

function renderStudentPopup(data) {
    const s = data.student;
    if (!s) return;
    const pc = window.PAGEBAR_COLOR || '#696cff';
    const initials = (s.student_name || '?').split(' ').map(function(w){return w[0];}).join('').toUpperCase().substring(0,2);

    document.getElementById('spLoading').style.display = 'none';
    document.getElementById('spAvatar').innerHTML = s.student_pic
        ? '<img src="' + BASE_URL + 'public/uploads/student/' + s.student_pic + '" alt="" />'
        : initials;
    document.getElementById('spName').textContent = s.student_name;
    document.getElementById('spMeta').innerHTML =
        '<span><i class="ti tabler-id"></i> ' + (s.reg_num || '?') + '</span>' +
        '<span><i class="ti tabler-school"></i> ' + (s.class_name || '?') + (s.sec_name ? ' ('+s.sec_name+')' : '') + '</span>' +
        '<span><i class="ti tabler-hash"></i> Roll: ' + (s.roll_num || '?') + '</span>';

    renderOverview(data);
    renderProfile(data);
    renderAttendance(data);
    renderFeeHistory(data);
    renderExams(data);
    renderHomework(data);
    renderSiblings(data);
    renderTransport(data);
    renderDocuments(data);
    renderLogin(data);

    document.getElementById('spTab-overview').style.display = 'block';
}

function renderOverview(data) {
    var pc = window.PAGEBAR_COLOR || '#696cff';
    var s  = data.student;
    var sm = data.attendance_summary || {};
    var h  = '';

    // Top KPI strip
    h += '<div class="sp-kpi-row">';
    h += '<div class="sp-kpi"><div class="sp-kpi-val">'+escapeHtml(s.reg_num||'—')+'</div><div class="sp-kpi-lbl">Admission No.</div></div>';
    h += '<div class="sp-kpi"><div class="sp-kpi-val">'+escapeHtml((s.class_name||'—')+(s.sec_name?' '+s.sec_name:''))+'</div><div class="sp-kpi-lbl">Class & Section</div></div>';
    h += '<div class="sp-kpi"><div class="sp-kpi-val">'+escapeHtml(s.admisn_date||'—')+'</div><div class="sp-kpi-lbl">Admission Date</div></div>';
    h += '<div class="sp-kpi"><div class="sp-kpi-val">'+(s.st_status==1?'<span class="sp-badge sp-badge-success">Active</span>':'<span class="sp-badge sp-badge-danger">Withdrawn</span>')+'</div><div class="sp-kpi-lbl">Status</div></div>';
    h += '</div>';

    // Core info grid
    h += '<div class="sp-info-grid">';
    h += infoRow('Student Name', s.student_name);
    h += infoRow('Father Name',  s.father_name);
    h += infoRow('Date of Birth',s.date_birth);
    h += infoRow('Gender',       s.gender_name);
    h += infoRow('Religion',     s.religion_name);
    h += infoRow('City',         s.city_name);
    h += infoRow('Phone',        s.fath_num||s.whatsapp_num);
    h += infoRow('Session',      s.session_name);
    h += infoRow('B-Form',       s.b_form);
    h += infoRow('Address',      s.st_address);
    h += '</div>';

    // Activity summary row
    var attPct   = sm.percentage || 0;
    var attColor = attPct >= 75 ? '#28c76f' : attPct >= 50 ? '#ff9f43' : '#ea5455';
    var feeCount = data.fee_history ? data.fee_history.length : 0;
    var examCount= data.exams      ? data.exams.length       : 0;
    var hwCount  = data.homework   ? data.homework.length    : 0;
    var sibCount = data.siblings   ? data.siblings.length    : 0;

    h += '<div class="sp-kpi-row" style="margin-top:14px;">';
    h += '<div class="sp-kpi"><div class="sp-kpi-val" style="color:'+attColor+';">'+attPct+'%</div><div class="sp-kpi-lbl">Attendance</div></div>';
    h += '<div class="sp-kpi"><div class="sp-kpi-val" style="color:#28c76f;">'+(sm.present||0)+'</div><div class="sp-kpi-lbl">Present Days</div></div>';
    h += '<div class="sp-kpi"><div class="sp-kpi-val" style="color:#ea5455;">'+(sm.absent||0)+'</div><div class="sp-kpi-lbl">Absent Days</div></div>';
    h += '<div class="sp-kpi"><div class="sp-kpi-val">'+feeCount+'</div><div class="sp-kpi-lbl">Fee Records</div></div>';
    h += '<div class="sp-kpi"><div class="sp-kpi-val">'+examCount+'</div><div class="sp-kpi-lbl">Exam Results</div></div>';
    h += '<div class="sp-kpi"><div class="sp-kpi-val">'+hwCount+'</div><div class="sp-kpi-lbl">Homework</div></div>';
    h += '<div class="sp-kpi"><div class="sp-kpi-val">'+sibCount+'</div><div class="sp-kpi-lbl">Siblings</div></div>';
    h += '</div>';

    document.getElementById('spTab-overview').innerHTML = h;
}

function infoRow(label, value) {
    return '<div class="sp-info-item"><span class="sp-info-label">' + label + '</span><span class="sp-info-value">' + (value || '?') + '</span></div>';
}

function renderProfile(data) {
    const s = data.student;
    let h = '<div class="sp-info-grid">';
    h += infoRow('Registration #', s.reg_num);
    h += infoRow('Roll Number', s.roll_num);
    h += infoRow('Class', s.class_name);
    h += infoRow('Section', s.sec_name);
    h += infoRow('Gender', s.gender_name);
    h += infoRow('Date of Birth', s.date_birth);
    h += infoRow('Admission Date', s.admisn_date);
    h += infoRow('Religion', s.religion_name);
    h += infoRow('Session', s.session_name);
    h += infoRow('B-Form', s.b_form);
    h += infoRow('WhatsApp', s.whatsapp_num);
    h += infoRow('City', s.city_name);
    h += infoRow('Status', s.st_status == 1 ? '<span class="sp-badge sp-badge-success">Active</span>' : '<span class="sp-badge sp-badge-danger">Withdrawn</span>');
    h += infoRow('Address', s.st_address);
    h += '</div>';

    h += '<div style="margin-top:20px;"><strong style="font-size:.82rem;color:#374151;">Parent / Guardian</strong></div>';
    h += '<div class="row g-3 mt-1">';
    if (s.father_name) {
        h += '<div class="col-md-4"><div class="sp-card"><div style="font-size:.72rem;font-weight:700;color:' + (window.PAGEBAR_COLOR || '#696cff') + ';">Father</div><div style="font-size:.8rem;font-weight:600;">' + escapeHtml(s.father_name) + '</div><div style="font-size:.7rem;color:#8892a4;">CNIC: ' + (s.fath_cnic || '?') + '</div><div style="font-size:.7rem;color:#8892a4;">Phone: ' + (s.fath_num || '?') + '</div></div></div>';
    }
    if (s.mother_name) {
        h += '<div class="col-md-4"><div class="sp-card"><div style="font-size:.72rem;font-weight:700;color:' + (window.PAGEBAR_COLOR || '#696cff') + ';">Mother</div><div style="font-size:.8rem;font-weight:600;">' + escapeHtml(s.mother_name) + '</div><div style="font-size:.7rem;color:#8892a4;">CNIC: ' + (s.moth_cnic || '?') + '</div><div style="font-size:.7rem;color:#8892a4;">Phone: ' + (s.moth_num || '?') + '</div></div></div>';
    }
    if (s.guardian_name) {
        h += '<div class="col-md-4"><div class="sp-card"><div style="font-size:.72rem;font-weight:700;color:' + (window.PAGEBAR_COLOR || '#696cff') + ';">Guardian</div><div style="font-size:.8rem;font-weight:600;">' + escapeHtml(s.guardian_name) + '</div><div style="font-size:.7rem;color:#8892a4;">CNIC: ' + (s.guard_cnic || '?') + '</div><div style="font-size:.7rem;color:#8892a4;">Phone: ' + (s.guard_num || '?') + '</div></div></div>';
    }
    h += '</div>';
    document.getElementById('spTab-profile').innerHTML = h;
}

function renderAttendance(data) {
    var pc  = window.PAGEBAR_COLOR || '#696cff';
    var att = data.attendance       || [];
    var sm  = data.attendance_summary || {};
    var h   = '';

    // -- Summary cards ----------------------------------------------------------
    var pct  = sm.percentage       || 0;
    var mpct = sm.month_percentage || 0;
    var pctColor = pct >= 75 ? '#28c76f' : pct >= 50 ? '#ff9f43' : '#ea5455';
    var mpctColor = mpct >= 75 ? '#28c76f' : mpct >= 50 ? '#ff9f43' : '#ea5455';

    h += '<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:14px;">';
    var cards = [
        { label:'Working Days',  val: sm.working_days  || 0, color:'#696cff',  bg:'#696cff12', bd:'#696cff25' },
        { label:'Present',       val: sm.present        || 0, color:'#28c76f',  bg:'#28c76f12', bd:'#28c76f25' },
        { label:'Absent',        val: sm.absent         || 0, color:'#ea5455',  bg:'#ea545512', bd:'#ea545525' },
        { label:'Late',          val: sm.late           || 0, color:'#ff9f43',  bg:'#ff9f4312', bd:'#ff9f4325' },
        { label:'Leave',         val: sm.leave          || 0, color:'#00cfe8',  bg:'#00cfe812', bd:'#00cfe825' },
        { label:'Holidays',      val: sm.holiday        || 0, color:'#6e7891',  bg:'#6e789112', bd:'#6e789125' },
        { label:'Attendance %',  val: pct+'%',               color:pctColor,   bg:pctColor+'12', bd:pctColor+'25' },
        { label:'This Month %',  val: mpct+'%',              color:mpctColor,  bg:mpctColor+'12', bd:mpctColor+'25' },
    ];
    cards.forEach(function(c) {
        h += '<div style="background:'+c.bg+';border:1.5px solid '+c.bd+';border-radius:10px;padding:10px 8px;text-align:center;">';
        h += '<div style="font-size:.9rem;font-weight:900;color:'+c.color+';">'+c.val+'</div>';
        h += '<div style="font-size:.62rem;font-weight:700;color:#8892a4;text-transform:uppercase;letter-spacing:.03em;margin-top:2px;">'+c.label+'</div>';
        h += '</div>';
    });
    h += '</div>';

    if (att.length === 0) {
        h += '<div style="text-align:center;padding:32px;background:#fafafe;border-radius:12px;border:1.5px dashed #e5e7eb;">';
        h += '<i class="ti tabler-calendar-check" style="font-size:2rem;display:block;margin-bottom:8px;opacity:.2;color:'+pc+';"></i>';
        h += '<div style="font-size:.8rem;font-weight:700;color:#8892a4;">No attendance records found</div></div>';
        document.getElementById('spTab-attendance').innerHTML = h;
        return;
    }

    // -- Search + per-page controls ----------------------------------------------
    var attPageSize = 10, attPage = 1, attFiltered = att.slice();

    h += '<div id="attWrap">';
    h += '<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap;">';
    h += '<div style="display:flex;align-items:center;gap:4px;background:#f8f8ff;border:1.5px solid #e8e8f8;border-radius:8px;padding:4px 10px;flex:1;min-width:160px;">';
    h += '<i class="ti tabler-search" style="color:#aab;font-size:.82rem;"></i>';
    h += '<input id="attSearch" type="text" placeholder="Search date, status, remarks..." '
       + 'style="border:none;background:transparent;outline:none;font-size:.77rem;width:100%;" '
       + 'oninput="attDoSearch()" /></div>';
    h += '<select id="attPageSize" onchange="attChangePageSize()" style="padding:5px 8px;border:1.5px solid #e8e8f8;border-radius:8px;font-size:.76rem;background:#f8f8ff;cursor:pointer;">';
    h += '<option value="10">10 / page</option><option value="25">25 / page</option><option value="50">50 / page</option><option value="100">All</option>';
    h += '</select>';
    h += '<span id="attInfo" style="font-size:.72rem;color:#8892a4;white-space:nowrap;"></span>';
    h += '</div>';

    // Table
    h += '<div style="border:1.5px solid #f0f0f8;border-radius:12px;overflow:hidden;">';
    h += '<table style="width:100%;border-collapse:collapse;font-size:.74rem;" id="attTable">';
    h += '<thead><tr style="background:'+pc+';color:#fff;">';
    ['#','Date','Day','Status','Remarks','Marked By'].forEach(function(col, ci) {
        var align = ci === 0 ? 'text-align:left;width:36px;' : 'text-align:left;';
        h += '<th style="padding:8px 10px;font-size:.67rem;font-weight:700;cursor:pointer;'+align+'" onclick="attSort('+ci+')">'+col+'</th>';
    });
    h += '</tr></thead>';
    h += '<tbody id="attBody"></tbody></table></div>';

    // Pagination
    h += '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;flex-wrap:wrap;gap:6px;">';
    h += '<div id="attPagInfo" style="font-size:.72rem;color:#8892a4;"></div>';
    h += '<div id="attPagBtns" style="display:flex;gap:4px;flex-wrap:wrap;"></div>';
    h += '</div>';
    h += '</div>';

    document.getElementById('spTab-attendance').innerHTML = h;

    // -- State & render engine --------------------------------------------------
    var _attData   = att.slice();
    var _attFilt   = att.slice();
    var _attPage   = 1;
    var _attSize   = 10;
    var _attSortCol= -1;
    var _attSortDir= 1;

    var STATUS_CFG = {
        'Present':  { color:'#28c76f', bg:'#28c76f18' },
        'Absent':   { color:'#ea5455', bg:'#ea545518' },
        'Late':     { color:'#ff9f43', bg:'#ff9f4318' },
        'Leave':    { color:'#00cfe8', bg:'#00cfe818' },
        'Half Day': { color:'#7367f0', bg:'#7367f018' },
        'Holiday':  { color:'#6e7891', bg:'#6e789118' },
    };

    function _attRender() {
        var start  = (_attPage - 1) * _attSize;
        var rows   = _attSize >= 9999 ? _attFilt : _attFilt.slice(start, start + _attSize);
        var tbody  = document.getElementById('attBody');
        var info   = document.getElementById('attInfo');
        var pagInf = document.getElementById('attPagInfo');
        var pagBtn = document.getElementById('attPagBtns');
        if (!tbody) return;

        if (info) info.textContent = _attFilt.length + ' record' + (_attFilt.length !== 1 ? 's' : '');

        var html = '';
        rows.forEach(function(a, i) {
            var cfg = STATUS_CFG[a.status] || { color:'#8892a4', bg:'#88888818' };
            var badge = '<span style="background:'+cfg.bg+';color:'+cfg.color+';font-size:.64rem;font-weight:800;padding:2px 8px;border-radius:8px;white-space:nowrap;">'+escapeHtml(a.status)+'</span>';
            var rowBg = (start+i) % 2 === 0 ? '#fff' : '#fafafe';
            html += '<tr style="background:'+rowBg+';border-bottom:1px solid #f0f0f8;">';
            html += '<td style="padding:6px 10px;color:#aaa;font-size:.68rem;">'+(start+i+1)+'</td>';
            html += '<td style="padding:6px 10px;font-weight:700;white-space:nowrap;">'+escapeHtml(a.att_date||a.date||'—')+'</td>';
            html += '<td style="padding:6px 10px;color:#6b7280;font-size:.72rem;">'+escapeHtml(a.day_name||'—')+'</td>';
            html += '<td style="padding:6px 10px;">'+badge+'</td>';
            html += '<td style="padding:6px 10px;color:#6b7280;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">'+escapeHtml(a.remarks||'—')+'</td>';
            html += '<td style="padding:6px 10px;color:#374151;font-size:.72rem;">'+escapeHtml(a.marked_by||'—')+'</td>';
            html += '</tr>';
        });
        if (rows.length === 0) {
            html = '<tr><td colspan="6" style="padding:24px;text-align:center;color:#bbb;">No records match your search</td></tr>';
        }
        tbody.innerHTML = html;

        // Pagination buttons
        var totalPages = _attSize >= 9999 ? 1 : Math.ceil(_attFilt.length / _attSize);
        if (pagInf) pagInf.textContent = 'Page ' + _attPage + ' of ' + totalPages + ' (' + _attFilt.length + ' records)';
        if (pagBtn) {
            var btns = '';
            var maxBtns = 7;
            var pStart = Math.max(1, _attPage - 3);
            var pEnd   = Math.min(totalPages, pStart + maxBtns - 1);
            var btnStyle = function(active) {
                return 'style="padding:4px 9px;border-radius:6px;font-size:.72rem;font-weight:700;cursor:pointer;border:1.5px solid '
                    + (active ? pc+';background:'+pc+';color:#fff;' : '#e8e8f0;background:#fff;color:#374151;') + '"';
            };
            if (_attPage > 1) btns += '<button '+btnStyle(false)+' onclick="attGoPage('+(_attPage-1)+')">&#8249;</button>';
            for (var p = pStart; p <= pEnd; p++) {
                btns += '<button '+btnStyle(p===_attPage)+' onclick="attGoPage('+p+')">'+p+'</button>';
            }
            if (_attPage < totalPages) btns += '<button '+btnStyle(false)+' onclick="attGoPage('+(_attPage+1)+')">&#8250;</button>';
            pagBtn.innerHTML = btns;
        }
    }

    window.attGoPage = function(p) { _attPage = p; _attRender(); };
    window.attDoSearch = function() {
        var q = (document.getElementById('attSearch') || {value:''}).value.toLowerCase();
        _attFilt = q ? _attData.filter(function(a) {
            return (a.att_date||'').toLowerCase().includes(q)
                || (a.status||'').toLowerCase().includes(q)
                || (a.remarks||'').toLowerCase().includes(q)
                || (a.marked_by||'').toLowerCase().includes(q)
                || (a.day_name||'').toLowerCase().includes(q);
        }) : _attData.slice();
        _attPage = 1;
        _attRender();
    };
    window.attChangePageSize = function() {
        var sel = document.getElementById('attPageSize');
        _attSize = sel ? parseInt(sel.value) : 10;
        _attPage = 1;
        _attRender();
    };
    window.attSort = function(col) {
        var keys = ['', 'att_date', 'day_name', 'status', 'remarks', 'marked_by'];
        var key = keys[col];
        if (!key) return;
        if (_attSortCol === col) _attSortDir *= -1;
        else { _attSortCol = col; _attSortDir = 1; }
        _attFilt.sort(function(a, b) {
            return _attSortDir * ((a[key]||'').localeCompare(b[key]||''));
        });
        _attPage = 1;
        _attRender();
    };

    _attRender();
}

function renderFeeHistory(data) {
    var pc = window.PAGEBAR_COLOR || '#696cff';
    var challans     = data.fee_history   || [];
    var feeStructure = data.fee_structure || [];

    var totalBilled = 0, totalReceived = 0, totalBalance = 0;
    var unpaidCount = 0, paidCount = 0, partialCount = 0;
    challans.forEach(function(c) {
        totalBilled   += parseFloat(c.net_payable || 0);
        totalReceived += parseFloat(c.received    || 0);
        totalBalance  += Math.max(0, parseFloat(c.balance  || 0));
        if (c.status === 'Paid') paidCount++;
        else if (c.status === 'Partial') partialCount++;
        else if (c.status === 'Pending' || c.status === 'Overdue') unpaidCount++;
    });

    var fsStd = 0, fsDisc = 0, fsActual = 0;
    feeStructure.forEach(function(f) {
        fsStd    += parseFloat(f.standard_fee || 0);
        fsDisc   += parseFloat(f.discount_amt || 0);
        fsActual += parseFloat(f.actual_fee   || 0);
    });

    var h = '';

    // Top summary strip
    h += '<div style="display:flex;gap:0;flex-wrap:wrap;margin-bottom:14px;background:' + pc + '08;border-radius:12px;border:1.5px solid ' + pc + '18;overflow:hidden;">';
    h += _fhKpi('Total Invoiced', 'Rs. ' + Math.round(totalBilled).toLocaleString(),   pc);
    h += '<div style="width:1px;background:' + pc + '18;"></div>';
    h += _fhKpi('Received', 'Rs. ' + Math.round(totalReceived).toLocaleString(), '#28c76f');
    h += '<div style="width:1px;background:' + pc + '18;"></div>';
    h += _fhKpi('Balance Due', 'Rs. ' + Math.round(totalBalance).toLocaleString(), totalBalance > 0 ? '#ea5455' : '#28c76f');
    h += '<div style="width:1px;background:' + pc + '18;"></div>';
    h += _fhKpi('Unpaid', unpaidCount, '#ea5455');
    h += '<div style="width:1px;background:' + pc + '18;"></div>';
    h += _fhKpi('Partial', partialCount, '#ff9f43');
    h += '<div style="width:1px;background:' + pc + '18;"></div>';
    h += _fhKpi('Paid', paidCount, '#28c76f');
    h += '</div>';

    // Two-column grid
    h += '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start;">';

    // -- COLUMN 1: Challan History -----------------------------------------
    h += '<div>';
    h += '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">';
    h += '<div style="font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:' + pc + ';">';
    h += '<i class="ti tabler-file-invoice" style="margin-right:4px;font-size:.85rem;"></i>Challan History</div>';
    if (challans.length) {
        h += '<a href="' + BASE_URL + 'mws-student-fee-history/print/' + currentStudentId + '" target="_blank"'
           + ' style="font-size:.68rem;background:' + pc + '12;color:' + pc + ';padding:3px 9px;border-radius:8px;text-decoration:none;font-weight:700;">'
           + '<i class="ti tabler-printer" style="font-size:.75rem;"></i> Print</a>';
    }
    h += '</div>';

    if (challans.length === 0) {
        h += '<div style="text-align:center;padding:28px 12px;color:#bbb;background:#fafafe;border-radius:12px;border:1.5px dashed #e5e7eb;">'
           + '<i class="ti tabler-receipt-off" style="font-size:1.8rem;display:block;margin-bottom:5px;opacity:.2;"></i>'
           + '<div style="font-size:.78rem;font-weight:600;color:#8892a4;">No challans yet</div></div>';
    } else {
        h += '<div style="border:1.5px solid #f0f0f8;border-radius:12px;overflow:hidden;">';
        h += '<table style="width:100%;border-collapse:collapse;font-size:.74rem;">';
        h += '<thead><tr style="background:' + pc + ';color:#fff;">';
        ['#','Month','Invoice','Amount','Received','Balance','Status',''].forEach(function(col, ci) {
            var align = ci >= 3 && ci <= 5 ? 'text-align:right;' : '';
            h += '<th style="padding:7px 8px;font-weight:700;font-size:.67rem;' + align + '">' + col + '</th>';
        });
        h += '</tr></thead><tbody>';

        challans.forEach(function(c, i) {
            var bal      = parseFloat(c.balance  || 0);
            var received = parseFloat(c.received || 0);
            var netPay   = parseFloat(c.net_payable || 0);
            var isUnpaid = c.status === 'Pending' || c.status === 'Overdue';
            var rowBg    = i % 2 === 0 ? '#fff' : '#fafafe';
            if (isUnpaid && bal > 0) rowBg = '#fff8f8';
            var stCfg    = _fhStatusConfig(c.status);

            h += '<tr style="background:' + rowBg + ';border-bottom:1px solid #f0f0f8;">';
            h += '<td style="padding:6px 8px;color:#aaa;font-size:.68rem;">' + (i+1) + '</td>';
            h += '<td style="padding:6px 8px;font-weight:700;">' + escapeHtml(_fhFmtMonth(c.month)) + '</td>';
            h += '<td style="padding:6px 8px;font-family:monospace;font-size:.7rem;color:' + pc + ';font-weight:700;">' + escapeHtml(c.challan_number || '?') + '</td>';
            h += '<td style="padding:6px 8px;text-align:right;font-weight:600;">Rs. ' + Math.round(netPay).toLocaleString() + '</td>';
            h += '<td style="padding:6px 8px;text-align:right;color:#28c76f;font-weight:700;">Rs. ' + Math.round(received).toLocaleString() + '</td>';
            h += '<td style="padding:6px 8px;text-align:right;font-weight:800;color:' + (bal > 0 ? '#ea5455' : '#28c76f') + ';">'
               + (bal > 0 ? 'Rs. ' + Math.round(bal).toLocaleString() : '?') + '</td>';
            h += '<td style="padding:6px 8px;"><span style="display:inline-flex;align-items:center;gap:2px;padding:2px 7px;border-radius:10px;font-size:.64rem;font-weight:800;background:' + stCfg.bg + ';color:' + stCfg.color + ';">' + stCfg.icon + ' ' + stCfg.label + '</span></td>';
            h += '<td style="padding:6px 8px;"><div style="display:flex;gap:2px;">';
            h += '<button onclick="viewChallanPopupDetail(' + c.challan_id + ')" title="Detail" style="background:' + pc + '14;color:' + pc + ';border:none;border-radius:5px;padding:2px 6px;cursor:pointer;font-size:.66rem;font-weight:700;"><i class="ti tabler-eye" style="font-size:.74rem;"></i></button>';
            h += '<a href="' + BASE_URL + 'mws-manage-fee-challans/print/' + c.challan_id + '" target="_blank" title="Print" style="background:#28c76f14;color:#28c76f;border:none;border-radius:5px;padding:2px 6px;text-decoration:none;display:inline-flex;align-items:center;font-size:.66rem;font-weight:700;"><i class="ti tabler-printer" style="font-size:.74rem;"></i></a>';
            h += '</div></td>';
            h += '</tr>';
        });

        // Totals footer
        h += '<tr style="background:' + pc + '0c;border-top:2px solid ' + pc + '22;font-weight:800;">';
        h += '<td colspan="3" style="padding:7px 8px;font-size:.7rem;color:' + pc + ';">TOTALS</td>';
        h += '<td style="padding:7px 8px;text-align:right;font-size:.74rem;">Rs. ' + Math.round(totalBilled).toLocaleString() + '</td>';
        h += '<td style="padding:7px 8px;text-align:right;color:#28c76f;font-size:.74rem;">Rs. ' + Math.round(totalReceived).toLocaleString() + '</td>';
        h += '<td style="padding:7px 8px;text-align:right;color:' + (totalBalance > 0 ? '#ea5455' : '#28c76f') + ';font-size:.74rem;">'
           + (totalBalance > 0 ? 'Rs. ' + Math.round(totalBalance).toLocaleString() : '?') + '</td>';
        h += '<td colspan="2"></td></tr>';
        h += '</tbody></table></div>';
    }
    h += '</div>';

    // -- COLUMN 2: Monthly Fee Structure ----------------------------------
    h += '<div>';
    h += '<div style="font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:#374151;margin-bottom:8px;">';
    h += '<i class="ti tabler-cash" style="margin-right:4px;font-size:.85rem;color:' + pc + ';"></i>Monthly Fee Structure</div>';

    if (feeStructure.length === 0) {
        h += '<div style="text-align:center;padding:28px 12px;color:#bbb;background:#fafafe;border-radius:12px;border:1.5px dashed #e5e7eb;">'
           + '<i class="ti tabler-cash-off" style="font-size:1.8rem;display:block;margin-bottom:5px;opacity:.2;"></i>'
           + '<div style="font-size:.78rem;font-weight:600;color:#8892a4;">No fee structure assigned</div></div>';
    } else {
        h += '<div style="border:1.5px solid #f0f0f8;border-radius:12px;overflow:hidden;">';

        // Dark gradient header (matches Add Student design)
        h += '<div style="background:linear-gradient(135deg,#2e2b4a,#3d3a5e);padding:8px 12px;display:grid;grid-template-columns:1fr 64px 64px 64px;">';
        h += '<span style="color:rgba(255,255,255,.85);font-size:.67rem;font-weight:800;text-transform:uppercase;letter-spacing:.4px;">Fee Type</span>';
        h += '<span style="color:rgba(255,255,255,.65);font-size:.67rem;font-weight:700;text-align:right;">Std.</span>';
        h += '<span style="color:rgba(255,255,255,.65);font-size:.67rem;font-weight:700;text-align:right;">Disc.</span>';
        h += '<span style="color:rgba(255,255,255,.9);font-size:.67rem;font-weight:800;text-align:right;">Payable</span>';
        h += '</div>';

        feeStructure.forEach(function(f, i) {
            var std    = parseFloat(f.standard_fee || 0);
            var disc   = parseFloat(f.discount_amt || 0);
            var actual = parseFloat(f.actual_fee   || 0);
            var discPct = std > 0 && disc > 0 ? Math.round(disc / std * 100) : 0;
            var rowBg  = i % 2 === 0 ? '#fff' : '#fafafe';

            h += '<div style="display:grid;grid-template-columns:1fr 64px 64px 64px;align-items:center;padding:9px 12px;background:' + rowBg + ';border-bottom:1px solid #f0f0f8;">';
            h += '<div><div style="font-weight:700;font-size:.78rem;color:#1e1b4b;">' + escapeHtml(f.ftype_name || '?') + '</div>';
            if (f.disc_type_name) {
                h += '<div style="font-size:.64rem;color:#ff9f43;">' + escapeHtml(f.disc_type_name) + '</div>';
            }
            h += '</div>';
            // Standard (strikethrough if discounted)
            h += '<div style="text-align:right;font-size:.74rem;">';
            if (disc > 0) {
                h += '<span style="text-decoration:line-through;color:#bbb;font-size:.68rem;">Rs.' + Math.round(std).toLocaleString() + '</span>';
            } else {
                h += '<span style="color:#374151;font-weight:600;">Rs.' + Math.round(std).toLocaleString() + '</span>';
            }
            h += '</div>';
            // Discount
            h += '<div style="text-align:right;font-size:.72rem;color:#ea5455;font-weight:700;">';
            if (disc > 0) {
                h += '?Rs.' + Math.round(disc).toLocaleString();
                if (discPct) h += '<div style="font-size:.6rem;opacity:.7;">(' + discPct + '%)</div>';
            } else {
                h += '<span style="color:#d1d5db;">?</span>';
            }
            h += '</div>';
            // Payable
            h += '<div style="text-align:right;font-weight:900;font-size:.82rem;color:' + pc + ';">Rs.' + Math.round(actual).toLocaleString() + '</div>';
            h += '</div>';
        });

        // Totals section (matching Add Student tfoot design)
        h += '<div style="background:' + pc + '0a;border-top:2px solid ' + pc + '22;">';
        if (fsDisc > 0) {
            h += '<div style="display:grid;grid-template-columns:1fr auto;padding:5px 12px 3px;border-bottom:1px solid ' + pc + '12;">';
            h += '<span style="font-size:.7rem;color:#8892a4;">Standard Total</span>';
            h += '<span style="font-size:.74rem;font-weight:700;color:#374151;">Rs.' + Math.round(fsStd).toLocaleString() + '</span>';
            h += '</div>';
            h += '<div style="display:grid;grid-template-columns:1fr auto;padding:5px 12px 3px;border-bottom:1px solid ' + pc + '12;">';
            h += '<span style="font-size:.7rem;color:#ea5455;">Total Discount</span>';
            h += '<span style="font-size:.74rem;font-weight:700;color:#ea5455;">? Rs.' + Math.round(fsDisc).toLocaleString() + '</span>';
            h += '</div>';
        }
        h += '<div style="display:grid;grid-template-columns:1fr auto;align-items:center;padding:10px 12px;">';
        h += '<span style="font-size:.76rem;font-weight:800;color:' + pc + ';">Net Monthly Fee</span>';
        h += '<span style="font-size:1rem;font-weight:900;color:' + pc + ';">Rs.' + Math.round(fsActual).toLocaleString() + '</span>';
        h += '</div></div>';

        // Three summary cards (exact match to Add Student page)
        h += '<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;padding:10px 12px;background:#fff;">';
        h += _fhSumCard('Standard',  'Rs.' + Math.round(fsStd).toLocaleString(),    '#696cff', '#f0f0ff', '#dcdcff');
        h += _fhSumCard('Discount',  '?Rs.' + Math.round(fsDisc).toLocaleString(),  '#ea5455', '#fff5f5', '#ffd0d0');
        h += _fhSumCard('Monthly',   'Rs.' + Math.round(fsActual).toLocaleString(), '#28c76f', '#f0fff5', '#b0f0cc');
        h += '</div>';

        h += '</div>';
    }
    h += '</div>';

    h += '</div>'; // end grid
    document.getElementById('spTab-fee').innerHTML = h;
}

// -- Fee tab helpers -----------------------------------------------------------
function _fhKpi(label, value, color) {
    return '<div style="flex:1;min-width:0;text-align:center;padding:10px 8px;">'
         + '<div style="font-size:.88rem;font-weight:800;color:' + color + ';">' + value + '</div>'
         + '<div style="font-size:.62rem;color:#8892a4;margin-top:1px;font-weight:600;text-transform:uppercase;letter-spacing:.3px;">' + label + '</div>'
         + '</div>';
}
function _fhSumCard(label, value, color, bg, border) {
    return '<div style="background:' + bg + ';border:1.5px solid ' + border + ';border-radius:8px;padding:9px 6px;text-align:center;">'
         + '<div style="font-size:.6rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#a5a5b8;margin-bottom:3px;">' + label + '</div>'
         + '<div style="font-size:.84rem;font-weight:800;color:' + color + ';">' + value + '</div>'
         + '</div>';
}
function _fhStatusConfig(status) {
    var map = {
        'Paid':      { color:'#28c76f', bg:'#28c76f18', icon:'?', label:'Paid'      },
        'Partial':   { color:'#00b0cc', bg:'#00cfe818', icon:'?', label:'Partial'   },
        'Pending':   { color:'#e08800', bg:'#ff9f4318', icon:'?', label:'Pending'   },
        'Overdue':   { color:'#d63939', bg:'#ea545518', icon:'?', label:'Overdue'   },
        'Cancelled': { color:'#666',    bg:'#88888818', icon:'?', label:'Cancelled' },
    };
    return map[status] || map['Pending'];
}
function _fhFmtMonth(ym) {
    if (!ym || ym.length < 7) return ym || '?';
    var months = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    var p = ym.split('-');
    return (months[parseInt(p[1])] || p[1]) + ' ' + p[0];
}

// -- Challan detail popup (from fee tab action button) -------------------------
function viewChallanPopupDetail(challanId) {
    var pc = window.PAGEBAR_COLOR || '#696cff';
    var existing = document.getElementById('challanDetailModal');
    if (existing) existing.remove();
    var modal = document.createElement('div');
    modal.id = 'challanDetailModal';
    modal.style.cssText = 'position:fixed;inset:0;z-index:200000;display:flex;align-items:center;justify-content:center;';
    modal.innerHTML =
        '<div style="position:absolute;inset:0;background:rgba(10,10,30,.72);backdrop-filter:blur(6px);"'
      + ' onclick="document.getElementById(\'challanDetailModal\').remove();document.body.style.overflow=\'\'"></div>'
      + '<div style="position:relative;z-index:1;background:#fff;border-radius:18px;width:92%;max-width:660px;'
      + 'max-height:88vh;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 32px 80px rgba(0,0,0,.3);">'
      + '<div id="cdpContent" style="overflow-y:auto;flex:1;">'
      + '<div style="padding:50px;text-align:center;color:#8892a4;">'
      + '<div class="spinner-border spinner-border-sm me-2" style="color:' + pc + ';"></div> Loading...</div>'
      + '</div></div>';
    document.body.appendChild(modal);
    document.body.style.overflow = 'hidden';
    if (typeof $ === 'undefined') return;
    $.ajax({
        url: BASE_URL + 'mws-student-fee-history/challan/' + challanId,
        type:'GET', dataType:'json',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        success: function(res) {
            if (!res || !res.status) {
                document.getElementById('cdpContent').innerHTML =
                    '<div style="padding:36px;text-align:center;color:#ea5455;">' + escapeHtml(res.message || 'Error loading challan.') + '</div>';
                return;
            }
            _renderChallanDetailContent(res.challan, document.getElementById('cdpContent'));
        },
        error: function(xhr) {
            document.getElementById('cdpContent').innerHTML =
                '<div style="padding:36px;text-align:center;color:#ea5455;">Server error (' + xhr.status + '). Please try again.</div>';
        }
    });
}

function _renderChallanDetailContent(c, container) {
    var pc       = window.PAGEBAR_COLOR || '#696cff';
    var details  = c.details  || [];
    var payments = c.payments || [];
    var totalRec = parseFloat(c.total_received || 0);
    var balance  = parseFloat(c.remaining_balance || 0);
    var stCfg    = _fhStatusConfig(c.status);
    var currency = c.currency_symbol || 'Rs.';
    var h = '';

    // Header gradient
    h += '<div style="background:linear-gradient(135deg,' + pc + ',' + pc + 'cc);padding:18px 22px;position:relative;overflow:hidden;">';
    h += '<div style="position:absolute;top:-35px;right:-35px;width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.1);pointer-events:none;"></div>';
    h += '<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;position:relative;">';
    h += '<div>';
    h += '<div style="color:rgba(255,255,255,.72);font-size:.66rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px;">Fee Challan</div>';
    h += '<div style="color:#fff;font-size:1.1rem;font-weight:800;font-family:monospace;">' + escapeHtml(c.challan_number || '?') + '</div>';
    h += '<div style="color:rgba(255,255,255,.85);font-size:.76rem;margin-top:4px;">' + escapeHtml(c.student_name || '?') + ' ? ' + escapeHtml((c.class_name||'') + (c.sec_name?' ('+c.sec_name+')':'')) + '</div>';
    h += '<div style="color:rgba(255,255,255,.68);font-size:.7rem;margin-top:2px;">Father: ' + escapeHtml(c.father_name||'?') + (c.fath_num ? ' ? ' + escapeHtml(c.fath_num) : '') + '</div>';
    h += '</div>';
    h += '<div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px;">';
    h += '<span style="background:' + stCfg.bg + ';color:' + stCfg.color + ';font-size:.68rem;font-weight:800;padding:3px 10px;border-radius:12px;">' + stCfg.icon + ' ' + stCfg.label + '</span>';
    h += '<button onclick="document.getElementById(\'challanDetailModal\').remove();document.body.style.overflow=\'\'" '
       + 'style="background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.3);color:#fff;border-radius:50%;width:28px;height:28px;cursor:pointer;font-size:.82rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;">?</button>';
    h += '</div></div></div>';

    // Meta strip
    h += '<div style="background:#fafafe;border-bottom:1.5px solid #f0f0f8;padding:9px 22px;display:flex;gap:16px;flex-wrap:wrap;font-size:.72rem;">';
    h += '<span><strong>Month:</strong> ' + _fhFmtMonth(c.month||'') + '</span>';
    h += '<span><strong>Due:</strong> ' + (c.due_date||'?') + '</span>';
    h += '<span><strong>Reg:</strong> ' + escapeHtml(c.reg_num||'?') + '</span>';
    if (c.schl_name) h += '<span style="margin-left:auto;font-weight:700;color:' + pc + ';">' + escapeHtml(c.schl_name) + '</span>';
    h += '</div>';

    h += '<div style="padding:18px 22px;">';

    // Fee breakdown section title
    h += '<div style="font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:' + pc + ';margin-bottom:8px;padding-left:8px;border-left:3px solid ' + pc + ';">Fee Breakdown</div>';
    h += '<table style="width:100%;border-collapse:collapse;font-size:.76rem;margin-bottom:14px;">';
    h += '<thead><tr style="background:#f8f8ff;">';
    h += '<th style="padding:7px 10px;font-weight:700;font-size:.68rem;">#</th>';
    h += '<th style="padding:7px 10px;font-weight:700;font-size:.68rem;">Fee Type</th>';
    h += '<th style="padding:7px 10px;font-weight:700;font-size:.68rem;text-align:right;">Standard</th>';
    h += '<th style="padding:7px 10px;font-weight:700;font-size:.68rem;text-align:right;">Discount</th>';
    h += '<th style="padding:7px 10px;font-weight:700;font-size:.68rem;text-align:right;">Net</th>';
    h += '</tr></thead><tbody>';
    details.forEach(function(d, i) {
        var disc = parseFloat(d.discount_amount || 0);
        h += '<tr style="border-bottom:1px solid #f0f0f8;">';
        h += '<td style="padding:7px 10px;color:#aaa;">' + (i+1) + '</td>';
        h += '<td style="padding:7px 10px;font-weight:600;">' + escapeHtml(d.ftype_name||'?') + '</td>';
        h += '<td style="padding:7px 10px;text-align:right;">' + currency + ' ' + Math.round(parseFloat(d.standard_amount||0)).toLocaleString() + '</td>';
        h += '<td style="padding:7px 10px;text-align:right;color:#ea5455;">' + (disc>0 ? '? '+currency+' '+Math.round(disc).toLocaleString() : '?') + '</td>';
        h += '<td style="padding:7px 10px;text-align:right;font-weight:800;color:' + pc + ';">' + currency + ' ' + Math.round(parseFloat(d.net_amount||0)).toLocaleString() + '</td>';
        h += '</tr>';
    });
    // Sub-total
    h += '<tr style="background:#f8f8ff;border-top:2px solid ' + pc + '22;">';
    h += '<td colspan="2" style="padding:7px 10px;font-weight:800;font-size:.74rem;">Net Payable</td>';
    h += '<td style="padding:7px 10px;text-align:right;font-weight:700;">' + currency + ' ' + Math.round(parseFloat(c.total_amount||0)).toLocaleString() + '</td>';
    h += '<td style="padding:7px 10px;text-align:right;color:#ea5455;font-weight:700;">? '+currency+' '+Math.round(parseFloat(c.discount_amount||0)).toLocaleString()+'</td>';
    h += '<td style="padding:7px 10px;text-align:right;font-weight:900;font-size:.86rem;color:' + pc + ';">' + currency + ' ' + Math.round(parseFloat(c.net_payable||0)).toLocaleString() + '</td>';
    h += '</tr>';
    if (parseFloat(c.fine_amount||0) > 0) {
        h += '<tr style="background:#fff8f8;"><td colspan="4" style="padding:5px 10px;color:#ea5455;font-size:.72rem;">? Fine applied</td>';
        h += '<td style="padding:5px 10px;text-align:right;color:#ea5455;font-weight:700;">+'+currency+' '+Math.round(parseFloat(c.fine_amount)).toLocaleString()+'</td></tr>';
    }
    h += '</tbody></table>';

    // Payment receipts
    h += '<div style="font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:#28c76f;margin-bottom:8px;padding-left:8px;border-left:3px solid #28c76f;">Payment Receipts</div>';
    if (payments.length) {
        h += '<table style="width:100%;border-collapse:collapse;font-size:.76rem;margin-bottom:12px;">';
        h += '<thead><tr style="background:#f0fff5;">';
        ['#','Receipt No.','Date','Amount','Mode','By'].forEach(function(col){
            h += '<th style="padding:6px 10px;font-weight:700;font-size:.68rem;">' + col + '</th>';
        });
        h += '</tr></thead><tbody>';
        payments.forEach(function(p, i) {
            h += '<tr style="border-bottom:1px solid #f0f0f8;">';
            h += '<td style="padding:6px 10px;color:#aaa;">' + (i+1) + '</td>';
            h += '<td style="padding:6px 10px;font-family:monospace;font-weight:700;color:#28c76f;font-size:.72rem;">' + escapeHtml(p.receipt_number||'?') + '</td>';
            h += '<td style="padding:6px 10px;">' + (p.payment_date||'?') + '</td>';
            h += '<td style="padding:6px 10px;font-weight:800;color:#28c76f;">' + currency + ' ' + Math.round(parseFloat(p.amount_paid||0)).toLocaleString() + '</td>';
            h += '<td style="padding:6px 10px;font-size:.72rem;">' + escapeHtml(p.payment_method||'?') + '</td>';
            h += '<td style="padding:6px 10px;font-size:.7rem;">' + escapeHtml(p.collected_by_name||'?') + '</td>';
            h += '</tr>';
        });
        h += '</tbody></table>';
    } else {
        h += '<div style="background:#fff8f0;border:1.5px solid #ffe5b0;border-radius:8px;padding:9px 14px;font-size:.76rem;color:#c27800;margin-bottom:10px;">No payments recorded yet for this challan.</div>';
    }

    // Financial summary strip
    h += '<div style="display:flex;background:#f8f8ff;border-radius:10px;overflow:hidden;margin-bottom:12px;">';
    h += '<div style="flex:1;text-align:center;padding:10px 8px;"><div style="font-size:.62rem;color:#8892a4;font-weight:600;text-transform:uppercase;">Payable</div><div style="font-weight:800;color:' + pc + ';font-size:.88rem;">' + currency + ' ' + Math.round(parseFloat(c.net_payable||0)).toLocaleString() + '</div></div>';
    h += '<div style="width:1px;background:#e5e7eb;"></div>';
    h += '<div style="flex:1;text-align:center;padding:10px 8px;"><div style="font-size:.62rem;color:#8892a4;font-weight:600;text-transform:uppercase;">Received</div><div style="font-weight:800;color:#28c76f;font-size:.88rem;">' + currency + ' ' + Math.round(totalRec).toLocaleString() + '</div></div>';
    h += '<div style="width:1px;background:#e5e7eb;"></div>';
    h += '<div style="flex:1;text-align:center;padding:10px 8px;"><div style="font-size:.62rem;color:#8892a4;font-weight:600;text-transform:uppercase;">Balance</div><div style="font-weight:800;color:' + (balance>0?'#ea5455':'#28c76f') + ';font-size:.88rem;">' + (balance>0?currency+' '+Math.round(balance).toLocaleString():'? Cleared') + '</div></div>';
    h += '</div>';

    // Action buttons
    h += '<div style="display:flex;gap:8px;justify-content:flex-end;">';
    h += '<a href="' + BASE_URL + 'mws-manage-fee-challans/print/' + c.challan_id + '" target="_blank" '
       + 'style="background:' + pc + ';color:#fff;border-radius:10px;padding:8px 16px;font-size:.76rem;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:5px;">'
       + '<i class="ti tabler-printer"></i> Print Challan</a>';
    h += '<a href="' + BASE_URL + 'mws-student-fee-history/print/' + (c.student_id||currentStudentId) + '" target="_blank" '
       + 'style="background:#28c76f;color:#fff;border-radius:10px;padding:8px 16px;font-size:.76rem;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:5px;">'
       + '<i class="ti tabler-file-invoice"></i> Full Ledger</a>';
    h += '</div>';

    h += '</div>';
    container.innerHTML = h;
}
function renderExams(data) {
    var pc   = window.PAGEBAR_COLOR || '#696cff';
    var exms = data.exams || [];
    var h    = '';

    if (exms.length > 0) {
        // Summary
        var passed = exms.filter(function(e){ return parseFloat(e.obtained_marks||0) >= (parseFloat(e.total_marks||100)*0.5); }).length;
        var absent = exms.filter(function(e){ return e.is_absent == 1; }).length;
        h += '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:12px;">';
        h += '<div style="background:#696cff12;border:1.5px solid #696cff25;border-radius:10px;padding:9px;text-align:center;"><div style="font-size:.9rem;font-weight:900;color:#696cff;">'+exms.length+'</div><div style="font-size:.62rem;font-weight:700;color:#8892a4;text-transform:uppercase;">Total Records</div></div>';
        h += '<div style="background:#28c76f12;border:1.5px solid #28c76f25;border-radius:10px;padding:9px;text-align:center;"><div style="font-size:.9rem;font-weight:900;color:#28c76f;">'+passed+'</div><div style="font-size:.62rem;font-weight:700;color:#8892a4;text-transform:uppercase;">Passed</div></div>';
        h += '<div style="background:#ea545512;border:1.5px solid #ea545525;border-radius:10px;padding:9px;text-align:center;"><div style="font-size:.9rem;font-weight:900;color:#ea5455;">'+absent+'</div><div style="font-size:.62rem;font-weight:700;color:#8892a4;text-transform:uppercase;">Absent</div></div>';
        h += '</div>';
    }

    if (exms.length === 0) {
        h += '<div style="text-align:center;padding:32px;background:#fafafe;border-radius:12px;border:1.5px dashed #e5e7eb;"><i class="ti tabler-clipboard-text" style="font-size:2rem;display:block;margin-bottom:8px;opacity:.2;color:'+pc+';"></i><div style="font-size:.8rem;font-weight:700;color:#8892a4;">No exam results found</div></div>';
        document.getElementById('spTab-exams').innerHTML = h;
        return;
    }

    h += '<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap;">';
    h += '<div style="display:flex;align-items:center;gap:4px;background:#f8f8ff;border:1.5px solid #e8e8f8;border-radius:8px;padding:4px 10px;flex:1;"><i class="ti tabler-search" style="color:#aab;font-size:.82rem;"></i><input id="examSearch" type="text" placeholder="Search exam, subject..." style="border:none;background:transparent;outline:none;font-size:.77rem;width:100%;" oninput="examDoSearch()" /></div>';
    h += '<select id="examPageSize" onchange="examChangePageSize()" style="padding:5px 8px;border:1.5px solid #e8e8f8;border-radius:8px;font-size:.76rem;background:#f8f8ff;cursor:pointer;"><option value="10">10 / page</option><option value="25">25 / page</option><option value="9999">All</option></select>';
    h += '<span id="examInfo" style="font-size:.72rem;color:#8892a4;white-space:nowrap;"></span></div>';
    h += '<div style="border:1.5px solid #f0f0f8;border-radius:12px;overflow:hidden;">';
    h += '<table style="width:100%;border-collapse:collapse;font-size:.74rem;"><thead><tr style="background:'+pc+';color:#fff;">';
    ['#','Exam','Subject','Total','Obtained','%','Grade','Date'].forEach(function(col,ci){
        h += '<th style="padding:8px 10px;font-size:.67rem;font-weight:700;text-align:left;cursor:pointer;" onclick="examSort('+ci+')">'+col+'</th>';
    });
    h += '</tr></thead><tbody id="examBody"></tbody></table></div>';
    h += '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;flex-wrap:wrap;gap:6px;"><div id="examPagInfo" style="font-size:.72rem;color:#8892a4;"></div><div id="examPagBtns" style="display:flex;gap:4px;flex-wrap:wrap;"></div></div>';

    document.getElementById('spTab-exams').innerHTML = h;

    var _eData=exms.slice(), _eFilt=exms.slice(), _ePage=1, _eSize=10, _eSortCol=-1, _eSortDir=1;
    function _eRender(){
        var start=(_ePage-1)*_eSize;
        var rows=_eSize>=9999?_eFilt:_eFilt.slice(start,start+_eSize);
        var tbody=document.getElementById('examBody');
        if(!tbody)return;
        var html='';
        rows.forEach(function(e,i){
            var pct=e.percentage?parseFloat(e.percentage).toFixed(1)+'%':(e.total_marks&&e.obtained_marks?(parseFloat(e.obtained_marks)/parseFloat(e.total_marks)*100).toFixed(1)+'%':'—');
            var pctVal=parseFloat(pct)||0;
            var pctColor=pctVal>=75?'#28c76f':pctVal>=50?'#ff9f43':'#ea5455';
            var rowBg=(start+i)%2===0?'#fff':'#fafafe';
            html+='<tr style="background:'+rowBg+';border-bottom:1px solid #f0f0f8;">';
            html+='<td style="padding:6px 10px;color:#aaa;font-size:.68rem;">'+(start+i+1)+'</td>';
            html+='<td style="padding:6px 10px;font-weight:700;">'+escapeHtml(e.exam_name||'—')+'</td>';
            html+='<td style="padding:6px 10px;color:#6b7280;">'+escapeHtml(e.subject_name||'—')+'</td>';
            html+='<td style="padding:6px 10px;text-align:right;">'+escapeHtml(String(e.total_marks||'—'))+'</td>';
            html+='<td style="padding:6px 10px;text-align:right;font-weight:700;">'+escapeHtml(String(e.obtained_marks||'—'))+'</td>';
            html+='<td style="padding:6px 10px;text-align:right;font-weight:800;color:'+pctColor+';">'+pct+'</td>';
            html+='<td style="padding:6px 10px;font-weight:700;color:'+pc+';">'+escapeHtml(e.grade||'—')+'</td>';
            html+='<td style="padding:6px 10px;color:#6b7280;font-size:.72rem;white-space:nowrap;">'+escapeHtml(e.exam_date||'—')+'</td>';
            html+='</tr>';
        });
        if(!rows.length) html='<tr><td colspan="8" style="padding:24px;text-align:center;color:#bbb;">No records match</td></tr>';
        tbody.innerHTML=html;
        var info=document.getElementById('examInfo');
        if(info) info.textContent=_eFilt.length+' records';
        var totalPages=_eSize>=9999?1:Math.ceil(_eFilt.length/_eSize);
        var pagInf=document.getElementById('examPagInfo');
        var pagBtn=document.getElementById('examPagBtns');
        if(pagInf) pagInf.textContent='Page '+_ePage+' of '+totalPages;
        if(pagBtn){
            var btns='',pS=Math.max(1,_ePage-3),pE=Math.min(totalPages,pS+6);
            var bs=function(a){return 'style="padding:4px 9px;border-radius:6px;font-size:.72rem;font-weight:700;cursor:pointer;border:1.5px solid '+(a?pc+';background:'+pc+';color:#fff;':'#e8e8f0;background:#fff;color:#374151;')+'"';};
            if(_ePage>1)btns+='<button '+bs(false)+' onclick="examGoPage('+(_ePage-1)+')">&#8249;</button>';
            for(var p=pS;p<=pE;p++)btns+='<button '+bs(p===_ePage)+' onclick="examGoPage('+p+')">'+p+'</button>';
            if(_ePage<totalPages)btns+='<button '+bs(false)+' onclick="examGoPage('+(_ePage+1)+')">&#8250;</button>';
            pagBtn.innerHTML=btns;
        }
    }
    window.examGoPage=function(p){_ePage=p;_eRender();};
    window.examDoSearch=function(){
        var q=(document.getElementById('examSearch')||{value:''}).value.toLowerCase();
        _eFilt=q?_eData.filter(function(e){return (e.exam_name||'').toLowerCase().includes(q)||(e.subject_name||'').toLowerCase().includes(q)||(e.grade||'').toLowerCase().includes(q);}):_eData.slice();
        _ePage=1;_eRender();
    };
    window.examChangePageSize=function(){var s=document.getElementById('examPageSize');_eSize=s?parseInt(s.value):10;_ePage=1;_eRender();};
    window.examSort=function(col){
        var keys=['','exam_name','subject_name','total_marks','obtained_marks','percentage','grade','exam_date'];
        var key=keys[col];if(!key)return;
        if(_eSortCol===col)_eSortDir*=-1;else{_eSortCol=col;_eSortDir=1;}
        _eFilt.sort(function(a,b){return _eSortDir*((a[key]||'').toString().localeCompare((b[key]||'').toString()));});
        _ePage=1;_eRender();
    };
    _eRender();
}

function renderHomework(data) {
    var h = '';
    if (data.homework && data.homework.length) {
        h += '<div class="sp-kpi-row">';
        var pending = data.homework.filter(function(hw) { return !hw.submitted_at && !hw.completed_at; }).length;
        var submitted = data.homework.length - pending;
        h += '<div class="sp-kpi"><div class="sp-kpi-val" style="color:#28c76f;">' + submitted + '</div><div class="sp-kpi-lbl">Submitted</div></div>';
        h += '<div class="sp-kpi"><div class="sp-kpi-val" style="color:#ea5455;">' + pending + '</div><div class="sp-kpi-lbl">Pending</div></div>';
        h += '<div class="sp-kpi"><div class="sp-kpi-val">' + data.homework.length + '</div><div class="sp-kpi-lbl">Total</div></div>';
        h += '</div>';
        h += '<table class="sp-table"><thead><tr><th>#</th><th>Title</th><th>Subject</th><th>Due Date</th><th>Status</th></tr></thead><tbody>';
        data.homework.forEach(function(hw, i) {
            var submitted = hw.submitted_at || hw.completed_at;
            var st = submitted ? '<span class="sp-badge sp-badge-success">Submitted</span>' : '<span class="sp-badge sp-badge-warning">Pending</span>';
            h += '<tr><td>' + (i+1) + '</td><td>' + escapeHtml(hw.title || hw.homework_title || '?') + '</td><td>' + escapeHtml(hw.subject_name || '?') + '</td><td>' + (hw.due_date || '?') + '</td><td>' + st + '</td></tr>';
        });
        h += '</tbody></table>';
    } else {
        h = '<div class="mws-search-overlay-empty"><i class="ti tabler-book"></i><span>No homework records found</span></div>';
    }
    document.getElementById('spTab-homework').innerHTML = h;
}

function renderSiblings(data) {
    var pc = window.PAGEBAR_COLOR || '#696cff';
    var h = '';
    if (data.siblings && data.siblings.length) {
        data.siblings.forEach(function(sib) {
            var initials = (sib.student_name || '?').split(' ').map(function(w){return w[0];}).join('').toUpperCase().substring(0,2);
            var picHtml = sib.student_pic
                ? '<img src="' + BASE_URL + 'public/uploads/student/' + escapeHtml(sib.student_pic) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" />'
                : initials;
            h += '<div class="sibling-card" style="display:flex;align-items:center;gap:14px;cursor:pointer;" '
               + 'onclick="openStudentPopup(' + parseInt(sib.student_id) + ')" '
               + 'title="Open profile">';
            h += '<div style="width:44px;height:44px;min-width:44px;border-radius:50%;background:' + pc + '18;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.72rem;color:' + pc + ';overflow:hidden;">' + picHtml + '</div>';
            h += '<div style="flex:1;min-width:0;">';
            h += '<div style="font-weight:700;font-size:.86rem;color:#1e1b4b;">' + escapeHtml(sib.student_name) + '</div>';
            h += '<div style="font-size:.73rem;color:#8892a4;margin-top:2px;">' + escapeHtml(sib.reg_num || '\u2014') + ' \u25C6 ' + escapeHtml(sib.class_name || '\u2014') + (sib.sec_name ? ' ' + escapeHtml(sib.sec_name) : '') + '</div>';
            h += '</div>';
            h += '<div style="display:flex;align-items:center;gap:8px;">';
            h += '<span style="background:' + pc + '14;color:' + pc + ';font-size:.7rem;font-weight:800;padding:3px 10px;border-radius:20px;">' + escapeHtml(sib.class_name || '\u2014') + '</span>';
            h += '<i class="ti tabler-chevron-right" style="color:' + pc + '88;font-size:.85rem;"></i>';
            h += '</div>';
            h += '</div>';
        });
        h += '<div style="text-align:center;padding:6px 0 2px;font-size:.68rem;color:#b0b8c8;"><i class="ti tabler-hand-click" style="margin-right:3px;"></i>Click a sibling to open their profile</div>';
    } else {
        h = '<div class="mws-search-overlay-empty"><i class="ti tabler-users-group"></i><span>No siblings found</span></div>';
    }
    document.getElementById('spTab-siblings').innerHTML = h;
}

function renderTransport(data) {
    var h = '';
    if (data.transport && data.transport.length) {
        data.transport.forEach(function(t) {
            h += '<div class="sp-card">';
            h += '<div class="sp-info-grid">';
            h += infoRow('Route', t.route_name);
            h += infoRow('Vehicle', t.vehicle_name || t.vehicle_num);
            h += infoRow('Stop', t.stop_name);
            h += infoRow('Transport Type', t.transport_type);
            h += infoRow('Fee', t.transport_fee);
            h += infoRow('Status', t.status || 'Active');
            h += '</div></div>';
        });
    } else {
        h = '<div class="mws-search-overlay-empty"><i class="ti tabler-bus"></i><span>No transport assigned</span></div>';
    }
    document.getElementById('spTab-transport').innerHTML = h;
}

function renderDocuments(data) {
    var h = '';
    if (data.documents && data.documents.length) {
        h += '<table class="sp-table"><thead><tr><th>#</th><th>Document</th><th>Type</th><th>Status</th><th>Uploaded</th></tr></thead><tbody>';
        data.documents.forEach(function(d, i) {
            var status = d.verified_at ? '<span class="sp-badge sp-badge-success">Verified</span>' : '<span class="sp-badge sp-badge-warning">Pending</span>';
            h += '<tr><td>' + (i+1) + '</td><td>' + escapeHtml(d.doc_name || d.document_name || d.title || '?') + '</td><td>' + escapeHtml(d.doc_type || d.type || '?') + '</td><td>' + status + '</td><td>' + (d.created_at || d.uploaded_at || '?') + '</td></tr>';
        });
        h += '</tbody></table>';
    } else {
        h = '<div class="mws-search-overlay-empty"><i class="ti tabler-file"></i><span>No documents uploaded</span></div>';
    }
    document.getElementById('spTab-documents').innerHTML = h;
}

function renderLogin(data) {
    var pc = window.PAGEBAR_COLOR || '#696cff';
    var hist = data.login_history || [];
    var s    = data.student || {};
    var hasAccount = !!s.portal_user_id;
    var h = '';

    // -- Summary strip ----------------------------------------------------------
    var successCount = hist.filter(function(l){ return l.success == 1; }).length;
    var lastLogin = hist.length ? (hist[0].attempted_at || hist[0].created_at || '—') : '—';
    h += '<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:14px;">';
    var scards = [
        { label:'Portal Account', val: hasAccount ? '? Active' : '? None',    color: hasAccount ? '#28c76f' : '#ea5455', bg: hasAccount ? '#28c76f12' : '#ea545512', bd: hasAccount ? '#28c76f30' : '#ea545530' },
        { label:'Portal Username', val: s.reg_num || '—',                        color: pc,           bg: pc+'0a',  bd: pc+'25' },
        { label:'Total Logins',    val: successCount,                             color:'#28c76f',     bg:'#28c76f12', bd:'#28c76f30' },
        { label:'Last Login',      val: lastLogin.replace('T',' ').substring(0,16), color:'#ff9f43', bg:'#ff9f4312', bd:'#ff9f4330' },
    ];
    scards.forEach(function(c) {
        h += '<div style="background:'+c.bg+';border:1.5px solid '+c.bd+';border-radius:10px;padding:10px 8px;text-align:center;overflow:hidden;">';
        h += '<div style="font-size:.82rem;font-weight:900;color:'+c.color+';white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'+escapeHtml(String(c.val))+'</div>';
        h += '<div style="font-size:.62rem;font-weight:700;color:#8892a4;text-transform:uppercase;letter-spacing:.03em;margin-top:2px;">'+c.label+'</div>';
        h += '</div>';
    });
    h += '</div>';

    if (hist.length === 0) {
        h += '<div style="text-align:center;padding:32px;background:#fafafe;border-radius:12px;border:1.5px dashed #e5e7eb;">';
        h += '<i class="ti tabler-history" style="font-size:2rem;display:block;margin-bottom:8px;opacity:.2;color:'+pc+';"></i>';
        h += '<div style="font-size:.8rem;font-weight:700;color:#8892a4;">No login history yet</div>';
        if (!hasAccount) { h += '<div style="font-size:.72rem;color:#bbb;margin-top:5px;">Create a student portal account to enable login tracking.</div>'; }
        h += '</div>';
        document.getElementById('spTab-login').innerHTML = h;
        return;
    }

    // -- Search + per-page ------------------------------------------------------
    h += '<div id="loginWrap">';
    h += '<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap;">';
    h += '<div style="display:flex;align-items:center;gap:4px;background:#f8f8ff;border:1.5px solid #e8e8f8;border-radius:8px;padding:4px 10px;flex:1;min-width:160px;">';
    h += '<i class="ti tabler-search" style="color:#aab;font-size:.82rem;"></i>';
    h += '<input id="loginSearch" type="text" placeholder="Search date, IP, browser..." '
       + 'style="border:none;background:transparent;outline:none;font-size:.77rem;width:100%;" '
       + 'oninput="loginDoSearch()" /></div>';
    h += '<select id="loginPageSize" onchange="loginChangePageSize()" style="padding:5px 8px;border:1.5px solid #e8e8f8;border-radius:8px;font-size:.76rem;background:#f8f8ff;cursor:pointer;">';
    h += '<option value="10">10 / page</option><option value="25">25 / page</option><option value="50">50 / page</option><option value="100">All</option>';
    h += '</select>';
    h += '<span id="loginInfo" style="font-size:.72rem;color:#8892a4;white-space:nowrap;"></span>';
    h += '</div>';

    h += '<div style="border:1.5px solid #f0f0f8;border-radius:12px;overflow:hidden;">';
    h += '<table style="width:100%;border-collapse:collapse;font-size:.74rem;" id="loginTable">';
    h += '<thead><tr style="background:'+pc+';color:#fff;">';
    ['#','Date & Time','IP Address','Browser / Device','Status'].forEach(function(col, ci) {
        h += '<th style="padding:8px 10px;font-size:.67rem;font-weight:700;text-align:left;cursor:pointer;" onclick="loginSort('+ci+')">'+col+'</th>';
    });
    h += '</tr></thead><tbody id="loginBody"></tbody></table></div>';

    h += '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;flex-wrap:wrap;gap:6px;">';
    h += '<div id="loginPagInfo" style="font-size:.72rem;color:#8892a4;"></div>';
    h += '<div id="loginPagBtns" style="display:flex;gap:4px;flex-wrap:wrap;"></div></div>';
    h += '</div>';

    document.getElementById('spTab-login').innerHTML = h;

    // -- State & render ---------------------------------------------------------
    var _lData = hist.slice();
    var _lFilt = hist.slice();
    var _lPage = 1, _lSize = 10, _lSortCol = -1, _lSortDir = 1;

    function _parseBrowser(ua) {
        ua = ua || '';
        var b = 'Unknown';
        if      (ua.indexOf('Edg')     > -1) b = 'Edge';
        else if (ua.indexOf('Chrome')  > -1) b = 'Chrome';
        else if (ua.indexOf('Firefox') > -1) b = 'Firefox';
        else if (ua.indexOf('Safari')  > -1) b = 'Safari';
        else if (ua.indexOf('MSIE')>-1||ua.indexOf('Trident')>-1) b = 'IE';
        var m = /Mobi|Android|iPhone|iPad/i.test(ua) ? ' (Mobile)' : '';
        return b + m;
    }

    function _lRender() {
        var start = (_lPage - 1) * _lSize;
        var rows  = _lSize >= 9999 ? _lFilt : _lFilt.slice(start, start + _lSize);
        var tbody = document.getElementById('loginBody');
        var info  = document.getElementById('loginInfo');
        var pagInf= document.getElementById('loginPagInfo');
        var pagBtn= document.getElementById('loginPagBtns');
        if (!tbody) return;
        if (info) info.textContent = _lFilt.length + ' record' + (_lFilt.length !== 1 ? 's' : '');
        var html = '';
        rows.forEach(function(l, i) {
            var isOk   = l.success == 1;
            var badge  = isOk
                ? '<span style="background:#28c76f18;color:#28c76f;font-size:.64rem;font-weight:800;padding:2px 8px;border-radius:8px;">&#10003; Success</span>'
                : '<span style="background:#ea545518;color:#ea5455;font-size:.64rem;font-weight:800;padding:2px 8px;border-radius:8px;">&#10007; Failed</span>';
            var dt     = (l.attempted_at || l.created_at || l.login_time || '—').replace('T',' ');
            var rowBg  = (start+i) % 2 === 0 ? '#fff' : '#fafafe';
            html += '<tr style="background:'+rowBg+';border-bottom:1px solid #f0f0f8;">';
            html += '<td style="padding:6px 10px;color:#aaa;font-size:.68rem;">'+(start+i+1)+'</td>';
            html += '<td style="padding:6px 10px;font-weight:600;white-space:nowrap;font-family:monospace;font-size:.72rem;">'+escapeHtml(dt)+'</td>';
            html += '<td style="padding:6px 10px;font-family:monospace;font-size:.72rem;color:#374151;">'+escapeHtml(l.ip_address||'—')+'</td>';
            html += '<td style="padding:6px 10px;font-size:.72rem;color:#6b7280;">'+escapeHtml(_parseBrowser(l.user_agent))+'</td>';
            html += '<td style="padding:6px 10px;">'+badge+'</td>';
            html += '</tr>';
        });
        if (rows.length === 0) html = '<tr><td colspan="5" style="padding:24px;text-align:center;color:#bbb;">No records match</td></tr>';
        tbody.innerHTML = html;
        var totalPages = _lSize >= 9999 ? 1 : Math.ceil(_lFilt.length / _lSize);
        if (pagInf) pagInf.textContent = 'Page '+_lPage+' of '+totalPages+' ('+_lFilt.length+' records)';
        if (pagBtn) {
            var btns = '';
            var pStart = Math.max(1, _lPage-3), pEnd = Math.min(totalPages, pStart+6);
            var bs = function(a) { return 'style="padding:4px 9px;border-radius:6px;font-size:.72rem;font-weight:700;cursor:pointer;border:1.5px solid '+(a?pc+';background:'+pc+';color:#fff;':'#e8e8f0;background:#fff;color:#374151;')+'"'; };
            if (_lPage>1) btns += '<button '+bs(false)+' onclick="loginGoPage('+(_lPage-1)+')">&#8249;</button>';
            for (var p=pStart;p<=pEnd;p++) btns += '<button '+bs(p===_lPage)+' onclick="loginGoPage('+p+')">'+p+'</button>';
            if (_lPage<totalPages) btns += '<button '+bs(false)+' onclick="loginGoPage('+(_lPage+1)+')">&#8250;</button>';
            pagBtn.innerHTML = btns;
        }
    }
    window.loginGoPage   = function(p){ _lPage=p; _lRender(); };
    window.loginDoSearch = function(){
        var q = (document.getElementById('loginSearch')||{value:''}).value.toLowerCase();
        _lFilt = q ? _lData.filter(function(l){
            return (l.attempted_at||l.created_at||'').toLowerCase().includes(q)
                || (l.ip_address||'').toLowerCase().includes(q)
                || _parseBrowser(l.user_agent).toLowerCase().includes(q)
                || (l.success==1?'success':'failed').includes(q);
        }) : _lData.slice();
        _lPage=1; _lRender();
    };
    window.loginChangePageSize = function(){
        var sel = document.getElementById('loginPageSize');
        _lSize = sel ? parseInt(sel.value) : 10;
        _lPage = 1; _lRender();
    };
    window.loginSort = function(col){
        var keys=['','attempted_at','ip_address','user_agent','success'];
        var key=keys[col]; if(!key) return;
        if(_lSortCol===col) _lSortDir*=-1; else{_lSortCol=col;_lSortDir=1;}
        _lFilt.sort(function(a,b){ return _lSortDir*((a[key]||'').toString().localeCompare((b[key]||'').toString())); });
        _lPage=1; _lRender();
    };
    _lRender();
}

function escapeHtml(str) {
    if (!str) return '';
    var div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
</script>