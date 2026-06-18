<?php
/**
 * Student Portal — Shared Layout Top (topbar + sidebar)
 * SAVE TO: app/Views/student_portal/_layout_top.php
 * Include at top of every student portal view inside the content section.
 *
 * Variables expected: $student, $school, $title, $active_page
 */
$activePage = $active_page ?? '';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title><?= esc($title ?? 'Student Portal') ?> — <?= esc($school['schl_name'] ?? 'School') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('public/assets/vendor/fonts/iconify-icons.css') ?>">
<style {csp-style-nonce}>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
    --primary:#28c76f;--primary-dark:#1da55e;
    --accent:#696cff;--danger:#ea5455;--warning:#ff9f43;
    --bg:#f0faf5;--surface:#fff;--text:#2e2b4a;--muted:#8892a4;
    --border:#e0f5ea;--nav-bg:#1a2e27;--nav-active:#28c76f;
    --shadow:0 2px 12px rgba(40,199,111,.1);
    --sidebar-w:240px;
}

/* ── Reset ── */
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
    z-index:200;
    transition:transform .25s;
}
.sp-sidebar-top{
    padding:20px 18px 16px;
    background:rgba(0,0,0,.15);
    border-bottom:1px solid rgba(255,255,255,.06);
}
.sp-school-name{font-size:.78rem;font-weight:700;color:rgba(255,255,255,.5);text-transform:uppercase;letter-spacing:.08em;margin-bottom:2px}
.sp-student-name{font-size:.95rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sp-class-badge{display:inline-block;background:rgba(40,199,111,.25);color:#48da89;font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:20px;margin-top:4px;border:1px solid rgba(40,199,111,.35)}

/* ── Nav ── */
.sp-nav{flex:1;padding:12px 10px;overflow-y:auto}
.sp-nav-label{font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.28);padding:14px 8px 6px;display:block}
.sp-nav a{
    display:flex;align-items:center;gap:10px;
    padding:9px 12px;border-radius:10px;
    font-size:.82rem;font-weight:500;color:rgba(255,255,255,.65);
    margin-bottom:2px;transition:all .15s;
}
.sp-nav a:hover{background:rgba(255,255,255,.07);color:#fff}
.sp-nav a.active{background:rgba(40,199,111,.18);color:#48da89;font-weight:700;border:1px solid rgba(40,199,111,.25)}
.sp-nav a .icon-base{font-size:1.1rem;flex-shrink:0}

.sp-sidebar-foot{
    padding:12px 16px;
    border-top:1px solid rgba(255,255,255,.06);
}
.sp-logout{
    display:flex;align-items:center;gap:8px;
    color:rgba(255,255,255,.5);font-size:.8rem;
    padding:8px 12px;border-radius:8px;transition:all .15s;width:100%;background:none;border:none;cursor:pointer;font-family:inherit;
}
.sp-logout:hover{background:rgba(234,84,85,.15);color:#ea5455}

/* ── Main Content ── */
.sp-main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh}

/* ── Topbar ── */
.sp-topbar{
    background:var(--surface);
    border-bottom:1px solid var(--border);
    padding:12px 24px;
    display:flex;align-items:center;justify-content:space-between;
    position:sticky;top:0;z-index:100;
    box-shadow:0 1px 8px rgba(40,199,111,.06);
}
.sp-topbar-left{display:flex;align-items:center;gap:12px}
.sp-menu-toggle{display:none;background:none;border:none;cursor:pointer;font-size:1.2rem;color:var(--muted)}
.sp-page-title{font-size:.95rem;font-weight:700;color:var(--text)}
.sp-topbar-right{display:flex;align-items:center;gap:12px}
.sp-avatar{width:34px;height:34px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.8rem;font-weight:700;flex-shrink:0;overflow:hidden}
.sp-avatar img{width:100%;height:100%;object-fit:cover}
.sp-user-name{font-size:.82rem;font-weight:600;color:var(--text)}
.sp-user-role{font-size:.68rem;color:var(--muted)}

/* ── Content Wrapper ── */
.sp-content{flex:1;padding:24px}

/* ── Cards & Common Components ── */
.sp-card{background:var(--surface);border-radius:14px;box-shadow:var(--shadow);border:1px solid var(--border);margin-bottom:20px}
.sp-card-header{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.sp-card-title{font-size:.82rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--accent)}
.sp-card-body{padding:20px}

/* ── Stat Cards ── */
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:20px}
.stat-card{background:var(--surface);border-radius:12px;padding:16px 18px;box-shadow:var(--shadow);border:1px solid var(--border);display:flex;align-items:center;gap:14px}
.stat-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.25rem;flex-shrink:0}
.stat-val{font-size:1.4rem;font-weight:800;line-height:1}
.stat-lbl{font-size:.7rem;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-top:2px}

/* ── Status Pills ── */
.pill{display:inline-flex;align-items:center;gap:4px;padding:.25rem .65rem;border-radius:2rem;font-size:.72rem;font-weight:700}
.pill-present{background:#e5f9ee;color:#28c76f} .pill-absent{background:#ffeae9;color:#ea5455}
.pill-late{background:#fff5e0;color:#ff9f43}    .pill-leave{background:#e8e8ff;color:#696cff}
.pill-na{background:#f3f3f3;color:#aaa}          .pill-paid{background:#e5f9ee;color:#28c76f}
.pill-pending{background:#fff5e0;color:#ff9f43}  .pill-overdue{background:#ffeae9;color:#ea5455}
.pill-partial{background:#e0f0ff;color:#006fe6}  .pill-pass{background:#e5f9ee;color:#28c76f}
.pill-fail{background:#ffeae9;color:#ea5455}

/* ── Tables ── */
.sp-table{width:100%;border-collapse:collapse;font-size:.82rem}
.sp-table thead th{padding:10px 12px;font-size:.68rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);border-bottom:2px solid var(--border);background:#f8fff9;white-space:nowrap}
.sp-table tbody td{padding:10px 12px;border-bottom:1px solid var(--border);vertical-align:middle}
.sp-table tbody tr:last-child td{border-bottom:none}
.sp-table tbody tr:hover td{background:#f5fff8}

/* ── Timetable ── */
.tt-table{width:100%;border-collapse:collapse;font-size:.78rem}
.tt-table th{padding:8px 6px;background:rgba(40,199,111,.08);color:var(--primary);font-size:.65rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;border:1px solid var(--border);text-align:center}
.tt-table td{border:1px solid var(--border);padding:6px;vertical-align:top;min-width:90px;height:56px}
.tt-day{background:rgba(40,199,111,.05);font-size:.7rem;font-weight:700;color:var(--primary);min-width:72px;text-align:center;letter-spacing:.04em;text-transform:uppercase}
.tt-slot{background:#f8fff9;border-radius:6px;padding:4px 6px;height:100%;display:flex;flex-direction:column;justify-content:center}
.tt-slot-sub{font-size:.72rem;font-weight:700;color:var(--text);line-height:1.3}
.tt-slot-tch{font-size:.64rem;color:var(--muted);margin-top:1px}
.tt-today{background:rgba(40,199,111,.12)!important}
.tt-break{background:#f9fbe7;text-align:center;color:#888;font-size:.65rem;font-style:italic}

/* ── Attendance Calendar ── */
.att-calendar{display:grid;grid-template-columns:repeat(7,1fr);gap:4px}
.att-cal-hdr{font-size:.62rem;font-weight:700;text-align:center;color:var(--muted);padding:4px;text-transform:uppercase;letter-spacing:.06em}
.att-day-cell{aspect-ratio:1;border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:.72rem;font-weight:600;cursor:default;position:relative}
.att-day-cell.aP{background:#e5f9ee;color:#28c76f} .att-day-cell.aA{background:#ffeae9;color:#ea5455}
.att-day-cell.aL{background:#fff5e0;color:#ff9f43} .att-day-cell.aV{background:#e8e8ff;color:#696cff}
.att-day-cell.aH{background:#f5f5f5;color:#aaa}    .att-day-cell.aE{background:#fff;color:#ccc;border:1px solid #f0f0f0}
.att-day-cell.today-cell{ring:2px solid var(--primary);outline:2px solid var(--primary)}

/* ── Progress Bar ── */
.progress-wrap{height:8px;background:#e8f5ee;border-radius:4px;overflow:hidden}
.progress-bar{height:100%;border-radius:4px;background:linear-gradient(90deg,var(--primary),#48da89);transition:width .5s}

/* ── Responsive ── */
@media(max-width:768px){
    .sp-sidebar{transform:translateX(-100%)}
    .sp-sidebar.open{transform:translateX(0)}
    .sp-main{margin-left:0}
    .sp-menu-toggle{display:block}
    .sp-content{padding:16px}
    .stat-grid{grid-template-columns:1fr 1fr}
}
@media(max-width:480px){.stat-grid{grid-template-columns:1fr}}

/* ── Loading overlay ── */
.sp-loading{text-align:center;padding:3rem;color:var(--muted)}
.sp-loading .spin{width:28px;height:28px;border:3px solid #e0f5ea;border-top-color:var(--primary);border-radius:50%;animation:spin .7s linear infinite;margin:0 auto 8px}
@keyframes spin{to{transform:rotate(360deg)}}
</style>
</head>
<body>

<div class="sp-layout">

<!-- ── Sidebar ── -->
<nav class="sp-sidebar" id="sidebar">
    <div class="sp-sidebar-top">
        <div class="sp-school-name"><?= esc($school['schl_name'] ?? 'School') ?></div>
        <div class="sp-student-name"><?= esc($student['student_name'] ?? session()->get('full_name')) ?></div>
        <div class="sp-class-badge">
            <?= esc(($student['class_name']??'').' '.(isset($student['sec_name']) ? '('.$student['sec_name'].')' : '')) ?>
        </div>
    </div>

    <div class="sp-nav">
        <span class="sp-nav-label">Main Menu</span>
        <a href="<?= base_url('student') ?>" class="<?= $activePage==='dashboard'?'active':'' ?>">
            <i class="icon-base ti tabler-dashboard"></i> Dashboard
        </a>
        <a href="<?= base_url('student/timetable') ?>" class="<?= $activePage==='timetable'?'active':'' ?>">
            <i class="icon-base ti tabler-calendar-time"></i> Timetable
        </a>
        <a href="<?= base_url('student/attendance') ?>" class="<?= $activePage==='attendance'?'active':'' ?>">
            <i class="icon-base ti tabler-clipboard-check"></i> Attendance
        </a>
        <a href="<?= base_url('student/fees') ?>" class="<?= $activePage==='fees'?'active':'' ?>">
            <i class="icon-base ti tabler-receipt"></i> Fee History
        </a>
        <a href="<?= base_url('student/results') ?>" class="<?= $activePage==='results'?'active':'' ?>">
            <i class="icon-base ti tabler-chart-bar"></i> Results
        </a>
        <a href="<?= base_url('student/homework') ?>" class="<?= $activePage==='homework'?'active':'' ?>">
            <i class="icon-base ti tabler-books"></i> Homework
        </a>
        <span class="sp-nav-label">Account</span>
        <a href="<?= base_url('student/profile') ?>" class="<?= $activePage==='profile'?'active':'' ?>">
            <i class="icon-base ti tabler-user-circle"></i> My Profile
        </a>
    </div>

    <div class="sp-sidebar-foot">
        <button class="sp-logout" onclick="window.location.href='<?= base_url('student/logout') ?>'">
            <i class="icon-base ti tabler-logout"></i> Sign Out
        </button>
    </div>
</nav>

<!-- ── Main ── -->
<div class="sp-main">
    <!-- Topbar -->
    <div class="sp-topbar">
        <div class="sp-topbar-left">
            <button class="sp-menu-toggle" id="menuToggle" onclick="toggleSidebar()">
                <i class="icon-base ti tabler-menu-2"></i>
            </button>
            <div class="sp-page-title"><?= esc($title ?? '') ?></div>
        </div>
        <div class="sp-topbar-right">
            <div>
                <div class="sp-user-name"><?= esc($student['student_name'] ?? '') ?></div>
                <div class="sp-user-role">Reg: <?= esc($student['reg_num'] ?? '') ?></div>
            </div>
            <?php
            $initials = strtoupper(implode('', array_map(fn($w)=>$w[0], array_slice(array_filter(explode(' ', trim($student['student_name']??''))), 0, 2))));
            ?>
            <div class="sp-avatar">
                <?php if(!empty($student['student_pic'])): ?>
                    <img src="<?= base_url('public/uploads/students/'.$student['student_pic']) ?>" alt="">
                <?php else: ?><?= $initials ?><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="sp-content">
<!-- ↑↑ CONTENT STARTS BELOW ↑↑ -->