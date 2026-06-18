<?php
/**
 * Staff Portal — Shared Layout Top
 * SAVE TO: app/Views/staff_portal/_layout_top.php
 *
 * Variables expected: $staff, $school, $title, $active_page
 */
$activePage = $active_page ?? '';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
<title><?= esc($title ?? 'Staff Portal') ?> — <?= esc($school['schl_name'] ?? 'School') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/fonts/iconify-icons.css') ?>">
<style <?= csp_style_nonce() ?>>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
    --primary:#20c997;--primary-dark:#12a880;--primary-light:#e6f7f2;
    --accent:#fd7e14;--danger:#ea5455;--warning:#ff9f43;--info:#0dcaf0;
    --bg:#f0faf6;--surface:#fff;--text:#1e3a30;--muted:#6b8c7c;
    --border:#cde9df;--nav-bg:#0f2419;--nav-active:#20c997;
    --shadow:0 2px 12px rgba(32,201,151,.10);
    --sidebar-w:240px;
}
body{background:var(--bg);font-family:'Public Sans',-apple-system,sans-serif;color:var(--text);min-height:100vh}
a{text-decoration:none;color:inherit}
button{font-family:inherit}

/* ── Layout ── */
.sp-layout{display:flex;min-height:100vh}

/* ── Sidebar ── */
.sp-sidebar{
    width:var(--sidebar-w);flex-shrink:0;
    background:var(--nav-bg);
    display:flex;flex-direction:column;
    position:fixed;top:0;left:0;bottom:0;
    z-index:200;transition:transform .25s;
}
.sp-sidebar-top{
    padding:20px 18px 16px;
    background:rgba(0,0,0,.2);
    border-bottom:1px solid rgba(255,255,255,.06);
}
.sp-school-name{font-size:.73rem;font-weight:700;color:rgba(255,255,255,.45);
    text-transform:uppercase;letter-spacing:.08em;margin-bottom:2px}
.sp-staff-name{font-size:.95rem;font-weight:700;color:#fff;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sp-role-badge{display:inline-block;background:rgba(32,201,151,.22);color:#4ddbb4;
    font-size:.65rem;font-weight:700;padding:2px 9px;border-radius:20px;
    margin-top:4px;border:1px solid rgba(32,201,151,.3)}

/* ── Nav ── */
.sp-nav{flex:1;overflow-y:auto;padding:12px 10px}
.sp-nav::-webkit-scrollbar{width:3px}
.sp-nav::-webkit-scrollbar-thumb{background:rgba(255,255,255,.1);border-radius:4px}
.sp-nav-label{display:block;font-size:.63rem;font-weight:700;letter-spacing:.1em;
    text-transform:uppercase;color:rgba(255,255,255,.3);padding:8px 8px 4px}
.sp-nav a{
    display:flex;align-items:center;gap:9px;
    padding:9px 12px;border-radius:9px;margin-bottom:2px;
    font-size:.85rem;font-weight:500;color:rgba(255,255,255,.6);
    transition:background .15s,color .15s;
}
.sp-nav a:hover{background:rgba(255,255,255,.08);color:#fff}
.sp-nav a.active{background:rgba(32,201,151,.18);color:var(--nav-active);font-weight:700}
.sp-nav a .icon-base{font-size:1rem;opacity:.8}

/* ── Sidebar footer ── */
.sp-sidebar-foot{padding:12px 10px;border-top:1px solid rgba(255,255,255,.06)}
.sp-logout{width:100%;display:flex;align-items:center;gap:8px;
    background:rgba(234,84,85,.12);color:#ff7575;border:none;border-radius:9px;
    padding:9px 12px;font-size:.84rem;font-weight:600;cursor:pointer;
    transition:background .15s}
.sp-logout:hover{background:rgba(234,84,85,.22)}

/* ── Main area ── */
.sp-main{flex:1;margin-left:var(--sidebar-w);display:flex;flex-direction:column;min-width:0}

/* ── Topbar ── */
.sp-topbar{
    position:sticky;top:0;z-index:100;
    background:var(--surface);
    border-bottom:1px solid var(--border);
    padding:0 20px;height:56px;
    display:flex;align-items:center;justify-content:space-between;
    box-shadow:0 1px 8px rgba(32,201,151,.07);
}
.sp-topbar-left{display:flex;align-items:center;gap:12px}
.sp-menu-toggle{background:none;border:none;cursor:pointer;
    color:var(--muted);font-size:1.3rem;display:none;padding:4px}
.sp-page-title{font-size:.95rem;font-weight:700;color:var(--text)}
.sp-topbar-right{display:flex;align-items:center;gap:10px}
.sp-user-name{font-size:.8rem;font-weight:700;color:var(--text);text-align:right}
.sp-user-role{font-size:.68rem;color:var(--muted);text-align:right}
.sp-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-dark));
    color:#fff;font-size:.8rem;font-weight:800;display:flex;align-items:center;
    justify-content:center;overflow:hidden;flex-shrink:0}
.sp-avatar img{width:100%;height:100%;object-fit:cover}

/* ── Content ── */
.sp-content{flex:1;padding:24px 20px}

/* ── Cards ── */
.sp-card{background:var(--surface);border-radius:14px;border:1px solid var(--border);
    box-shadow:var(--shadow);margin-bottom:18px;overflow:hidden}
.sp-card-header{display:flex;align-items:center;justify-content:space-between;
    padding:14px 18px;border-bottom:1px solid var(--border)}
.sp-card-title{font-size:.88rem;font-weight:700;color:var(--text);
    display:flex;align-items:center;gap:6px}
.sp-card-body{padding:16px 18px}

/* ── Stat grid ── */
.stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:18px}
.stat-card{background:var(--surface);border-radius:13px;padding:16px 18px;
    border:1px solid var(--border);box-shadow:var(--shadow);display:flex;align-items:center;gap:13px}
.stat-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;
    justify-content:center;font-size:1.2rem;flex-shrink:0}
.stat-val{font-size:1.55rem;font-weight:800;line-height:1;color:var(--text)}
.stat-lbl{font-size:.68rem;font-weight:600;color:var(--muted);text-transform:uppercase;
    letter-spacing:.05em;margin-top:2px}

/* ── Table ── */
.sp-table{width:100%;border-collapse:collapse;font-size:.82rem}
.sp-table th{padding:10px 14px;background:#f5fbf9;font-weight:700;font-size:.72rem;
    letter-spacing:.04em;text-transform:uppercase;color:var(--muted);
    border-bottom:1px solid var(--border);text-align:left}
.sp-table td{padding:10px 14px;border-bottom:1px solid #f0f8f5;vertical-align:middle}
.sp-table tr:last-child td{border-bottom:none}
.sp-table tr:hover td{background:#f8fdfa}

/* ── Badges ── */
.badge-present{background:#e5f9ee;color:#28c76f;font-size:.7rem;font-weight:700;
    padding:3px 9px;border-radius:20px;border:1px solid rgba(40,199,111,.2)}
.badge-absent{background:#ffeae9;color:#ea5455;font-size:.7rem;font-weight:700;
    padding:3px 9px;border-radius:20px;border:1px solid rgba(234,84,85,.2)}
.badge-late{background:#fff5e0;color:#ff9f43;font-size:.7rem;font-weight:700;
    padding:3px 9px;border-radius:20px;border:1px solid rgba(255,159,67,.2)}
.badge-leave{background:#e8e8ff;color:#696cff;font-size:.7rem;font-weight:700;
    padding:3px 9px;border-radius:20px;border:1px solid rgba(105,108,255,.2)}
.badge-pending{background:#fff5e0;color:#ff9f43;font-size:.7rem;font-weight:700;
    padding:3px 9px;border-radius:20px}
.badge-approved{background:#e5f9ee;color:#28c76f;font-size:.7rem;font-weight:700;
    padding:3px 9px;border-radius:20px}
.badge-rejected{background:#ffeae9;color:#ea5455;font-size:.7rem;font-weight:700;
    padding:3px 9px;border-radius:20px}
.badge-paid{background:#e5f9ee;color:#28c76f;font-size:.7rem;font-weight:700;
    padding:3px 9px;border-radius:20px}
.badge-unpaid{background:#ffeae9;color:#ea5455;font-size:.7rem;font-weight:700;
    padding:3px 9px;border-radius:20px}

/* ── Attendance calendar ── */
.att-calendar{display:grid;grid-template-columns:repeat(7,1fr);gap:4px}
.att-cal-hdr{font-size:.6rem;font-weight:700;text-align:center;color:var(--muted);
    padding:4px;text-transform:uppercase;letter-spacing:.06em}
.att-day-cell{aspect-ratio:1;border-radius:8px;display:flex;flex-direction:column;
    align-items:center;justify-content:center;font-size:.72rem;font-weight:600;cursor:default}
.att-day-cell.aP{background:#e5f9ee;color:#28c76f}
.att-day-cell.aA{background:#ffeae9;color:#ea5455}
.att-day-cell.aL{background:#fff5e0;color:#ff9f43}
.att-day-cell.aV{background:#e8e8ff;color:#696cff}
.att-day-cell.aH{background:#f5f5f5;color:#aaa}
.att-day-cell.aE{background:#fff;color:#ddd;border:1px solid #f0f0f0}
.att-day-cell.today-cell{outline:2px solid var(--primary)}

/* ── Forms ── */
.sp-form-group{margin-bottom:16px}
.sp-form-group label{display:block;font-size:.78rem;font-weight:600;
    color:var(--text);margin-bottom:5px;letter-spacing:.01em}
.sp-form-group input,.sp-form-group select,.sp-form-group textarea{
    width:100%;padding:10px 13px;border:1.5px solid var(--border);
    border-radius:9px;background:#f8fdfb;font-size:.88rem;color:var(--text);
    outline:none;font-family:inherit;transition:border .2s,box-shadow .2s}
.sp-form-group input:focus,.sp-form-group select:focus,.sp-form-group textarea:focus{
    border-color:var(--primary);box-shadow:0 0 0 3px rgba(32,201,151,.12)}
.sp-form-group textarea{resize:vertical;min-height:80px}

/* ── Buttons ── */
.btn-primary{background:var(--primary);color:#fff;border:none;border-radius:9px;
    padding:10px 20px;font-size:.85rem;font-weight:700;cursor:pointer;
    transition:background .2s,transform .1s;display:inline-flex;align-items:center;gap:6px}
.btn-primary:hover{background:var(--primary-dark)}
.btn-primary:disabled{background:#a8d8cb;cursor:not-allowed}
.btn-secondary{background:#f0f8f5;color:var(--text);border:1.5px solid var(--border);
    border-radius:9px;padding:9px 18px;font-size:.84rem;font-weight:600;
    cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:background .15s}
.btn-secondary:hover{background:var(--primary-light)}
.btn-danger-sm{background:#ffeae9;color:#ea5455;border:none;border-radius:7px;
    padding:4px 10px;font-size:.72rem;font-weight:700;cursor:pointer;
    transition:background .15s}
.btn-danger-sm:hover{background:#ffd5d5}

/* ── Loading ── */
.sp-loading{text-align:center;padding:2.5rem;color:var(--muted)}
.sp-loading .spin{width:26px;height:26px;border:3px solid #cde9df;
    border-top-color:var(--primary);border-radius:50%;
    animation:spin .7s linear infinite;margin:0 auto 8px}
@keyframes spin{to{transform:rotate(360deg)}}

/* ── Responsive ── */
@media(max-width:768px){
    .sp-sidebar{transform:translateX(-100%)}
    .sp-sidebar.open{transform:translateX(0)}
    .sp-main{margin-left:0}
    .sp-menu-toggle{display:block}
    .sp-content{padding:14px}
    .stat-grid{grid-template-columns:1fr 1fr}
}
@media(max-width:480px){.stat-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="sp-layout">

<!-- ── Sidebar ─────────────────────────────────────────────────────────── -->
<nav class="sp-sidebar" id="sidebar">
    <div class="sp-sidebar-top">
        <div class="sp-school-name"><?= esc($school['schl_name'] ?? 'School') ?></div>
        <div class="sp-staff-name"><?= esc($staff['full_name'] ?? session()->get('full_name')) ?></div>
        <div class="sp-role-badge"><?= esc($staff['desig_name'] ?? 'Staff') ?></div>
    </div>

    <div class="sp-nav">
        <span class="sp-nav-label">Main Menu</span>
        <a href="<?= base_url('staff') ?>" class="<?= $activePage==='dashboard'?'active':'' ?>">
            <iconify-icon icon="tabler:dashboard" width="16"></iconify-icon> Dashboard
        </a>
        <a href="<?= base_url('staff/timetable') ?>" class="<?= $activePage==='timetable'?'active':'' ?>">
            <iconify-icon icon="tabler:calendar-time" width="16"></iconify-icon> My Timetable
        </a>
        <a href="<?= base_url('staff/attendance') ?>" class="<?= $activePage==='attendance'?'active':'' ?>">
            <iconify-icon icon="tabler:clipboard-check" width="16"></iconify-icon> Attendance
        </a>
        <a href="<?= base_url('staff/leave') ?>" class="<?= $activePage==='leave'?'active':'' ?>">
            <iconify-icon icon="tabler:beach" width="16"></iconify-icon> Leave
        </a>
        <a href="<?= base_url('staff/payslips') ?>" class="<?= $activePage==='payslips'?'active':'' ?>">
            <iconify-icon icon="tabler:file-invoice" width="16"></iconify-icon> Payslips
        </a>
        <span class="sp-nav-label">Account</span>
        <a href="<?= base_url('staff/profile') ?>" class="<?= $activePage==='profile'?'active':'' ?>">
            <iconify-icon icon="tabler:user-circle" width="16"></iconify-icon> My Profile
        </a>
    </div>

    <div class="sp-sidebar-foot">
        <button class="sp-logout" onclick="window.location.href='<?= base_url('staff/logout') ?>'">
            <iconify-icon icon="tabler:logout" width="15"></iconify-icon> Sign Out
        </button>
    </div>
</nav>

<!-- ── Main ─────────────────────────────────────────────────────────────── -->
<div class="sp-main">
    <!-- Topbar -->
    <div class="sp-topbar">
        <div class="sp-topbar-left">
            <button class="sp-menu-toggle" onclick="toggleSidebar()">
                <iconify-icon icon="tabler:menu-2" width="20"></iconify-icon>
            </button>
            <div class="sp-page-title"><?= esc($title ?? '') ?></div>
        </div>
        <div class="sp-topbar-right">
            <div>
                <div class="sp-user-name"><?= esc($staff['full_name'] ?? '') ?></div>
                <div class="sp-user-role">Emp# <?= esc($staff['emp_num'] ?? '') ?></div>
            </div>
            <?php
            $parts    = array_filter(explode(' ', trim($staff['full_name'] ?? '')));
            $initials = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice($parts, 0, 2))));
            ?>
            <div class="sp-avatar">
                <?php if (!empty($staff['profile_pic'])): ?>
                    <img src="<?= base_url('public/uploads/staff/' . esc($staff['profile_pic'])) ?>" alt="">
                <?php else: ?><?= $initials ?><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="sp-content">
<!-- ↑↑ PAGE CONTENT STARTS BELOW ↑↑ -->