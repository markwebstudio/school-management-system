<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
<style>
/* ── Dashboard Styles ──────────────────────────────────────────────────────── */
:root {
    --dash-primary: #696cff;
    --dash-success: #28c76f;
    --dash-warning: #ff9f43;
    --dash-danger:  #ea5455;
    --dash-info:    #00cfe8;
    --dash-purple:  #7367f0;
    --card-radius:  14px;
    --card-shadow:  0 2px 18px rgba(105,108,255,.09);
}

/* KPI Cards */
.kpi-card {
    border-radius: var(--card-radius);
    border: none;
    box-shadow: var(--card-shadow);
    transition: transform .18s, box-shadow .18s;
    overflow: hidden;
    position: relative;
}
.kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 28px rgba(105,108,255,.16);
}
.kpi-icon {
    width: 52px; height: 52px;
    border-radius: 13px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.5rem;
}
.kpi-value {
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1.1;
    color: #2e2b4a;
}
.kpi-label {
    font-size: .78rem;
    color: #8892a4;
    font-weight: 500;
    letter-spacing: .03em;
}
.kpi-change {
    font-size: .72rem;
    font-weight: 600;
    padding: 2px 7px;
    border-radius: 20px;
}
.kpi-card .kpi-bg-icon {
    position: absolute;
    right: -10px;
    bottom: -10px;
    font-size: 5rem;
    opacity: .06;
    pointer-events: none;
}

/* Chart cards */
.chart-card {
    border-radius: var(--card-radius);
    border: none;
    box-shadow: var(--card-shadow);
}
.chart-card .card-header {
    background: transparent;
    border-bottom: 1px solid #f0f0f8;
    padding: 1.1rem 1.4rem .8rem;
}
.chart-card .card-title {
    font-size: .92rem;
    font-weight: 700;
    color: #2e2b4a;
    margin: 0;
}

/* Recent activity */
.activity-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 0;
    border-bottom: 1px solid #f4f4f8;
}
.activity-item:last-child { border-bottom: none; }
.activity-avatar {
    width: 36px; height: 36px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: .7rem;
    font-weight: 700;
    flex-shrink: 0;
}

/* Quick stats row */
.quick-stat {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    border-radius: 10px;
    background: #f8f8ff;
    border: 1px solid #eeeeff;
}
.quick-stat-val {
    font-size: 1.2rem;
    font-weight: 700;
    color: #2e2b4a;
}
.quick-stat-lbl {
    font-size: .72rem;
    color: #8892a4;
}

/* Welcome banner */
.welcome-banner {
    background: linear-gradient(135deg, #696cff 0%, #8a84ff 60%, #9f9bff 100%);
    border-radius: var(--card-radius);
    color: #fff;
    padding: 1.5rem 1.75rem;
    position: relative;
    overflow: hidden;
}
.welcome-banner::after {
    content: '';
    position: absolute;
    right: -40px; top: -40px;
    width: 200px; height: 200px;
    border-radius: 50%;
    background: rgba(255,255,255,.08);
}
.welcome-banner::before {
    content: '';
    position: absolute;
    right: 60px; bottom: -60px;
    width: 160px; height: 160px;
    border-radius: 50%;
    background: rgba(255,255,255,.06);
}

/* Recent student table */
.student-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #f4f4f8;
}
.student-row:last-child { border-bottom: none; }
.student-pic {
    width: 36px; height: 36px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #eeeeff;
}
.student-pic-placeholder {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, #696cff, #8a84ff);
    display: flex; align-items: center; justify-content: center;
    font-size: .65rem;
    font-weight: 800;
    color: #fff;
    flex-shrink: 0;
}

/* Refresh button */
.btn-refresh {
    background: transparent;
    border: 1px solid #e0e0f8;
    color: #696cff;
    border-radius: 8px;
    padding: 4px 10px;
    font-size: .75rem;
    cursor: pointer;
    transition: all .15s;
}
.btn-refresh:hover { background: #696cff; color: #fff; }

@keyframes countUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
.kpi-value { animation: countUp .4s ease forwards; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- ══ Welcome Banner ═════════════════════════════════════════════════════ -->
    <div class="welcome-banner mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div style="position:relative;z-index:1;">
                <h5 class="mb-1 fw-bold text-white">
                    Welcome back, <?= esc(session()->get('full_name') ?? 'User') ?>! 👋
                </h5>
                <p class="mb-0" style="font-size:.83rem;opacity:.85;">
                    <?= esc($school['schl_name'] ?? 'School Management System') ?> &nbsp;·&nbsp;
                    <?= ucfirst(session()->get('role') ?? '') ?> Dashboard &nbsp;·&nbsp;
                    <?= date('l, d F Y') ?>
                </p>
            </div>
            <div style="position:relative;z-index:1;">
                <button class="btn btn-sm btn-refresh" onclick="refreshStats()">
                    <i class="ti tabler-refresh me-1"></i> Refresh
                </button>
            </div>
        </div>
    </div>

    <!-- ══ Quick Stats Row ════════════════════════════════════════════════════ -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="quick-stat">
                <div style="width:38px;height:38px;border-radius:10px;background:#696cff20;display:flex;align-items:center;justify-content:center;color:#696cff;font-size:1.1rem;">
                    <i class="ti tabler-users"></i>
                </div>
                <div>
                    <div class="quick-stat-val" id="qs-students"><?= number_format($quickStats['total_students']) ?></div>
                    <div class="quick-stat-lbl">Total Students</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="quick-stat">
                <div style="width:38px;height:38px;border-radius:10px;background:#28c76f20;display:flex;align-items:center;justify-content:center;color:#28c76f;font-size:1.1rem;">
                    <i class="ti tabler-user-check"></i>
                </div>
                <div>
                    <div class="quick-stat-val" id="qs-staff"><?= number_format($quickStats['total_staff']) ?></div>
                    <div class="quick-stat-lbl">Active Staff</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="quick-stat">
                <div style="width:38px;height:38px;border-radius:10px;background:#ff9f4320;display:flex;align-items:center;justify-content:center;color:#ff9f43;font-size:1.1rem;">
                    <i class="ti tabler-school"></i>
                </div>
                <div>
                    <div class="quick-stat-val" id="qs-classes"><?= number_format($quickStats['total_classes']) ?></div>
                    <div class="quick-stat-lbl">Active Classes</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="quick-stat">
                <div style="width:38px;height:38px;border-radius:10px;background:#00cfe820;display:flex;align-items:center;justify-content:center;color:#00cfe8;font-size:1.1rem;">
                    <i class="ti tabler-cash"></i>
                </div>
                <div>
                    <div class="quick-stat-val" id="qs-fee"><?= esc($currency) ?><?= format_thousands_k($quickStats['total_fee']) ?></div>
                    <div class="quick-stat-lbl">Total Fee Assigned</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ KPI Cards ══════════════════════════════════════════════════════════ -->
    <div class="row g-4 mb-4">

        <!-- Students Card -->
        <?php if (isset($kpis['total_students'])): ?>
        <div class="col-xl-3 col-sm-6">
            <div class="card kpi-card" style="background:linear-gradient(135deg,#fff 60%,#f0f0ff);">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="kpi-icon" style="background:#696cff20;">
                            <i class="ti tabler-users" style="color:#696cff;"></i>
                        </div>
                        <span class="kpi-change" style="background:#696cff18;color:#696cff;">
                            +<?= $kpis['new_this_month'] ?? 0 ?> this month
                        </span>
                    </div>
                    <div class="kpi-value"><?= number_format($kpis['total_students']) ?></div>
                    <div class="kpi-label mt-1">Total Active Students</div>
                    <div class="mt-2" style="font-size:.72rem;color:#ea5455;">
                        <i class="ti tabler-user-minus me-1"></i><?= $kpis['withdrawn'] ?? 0 ?> withdrawn
                    </div>
                    <i class="ti tabler-users kpi-bg-icon"></i>
                </div>
            </div>
        </div>
        <?php endif ?>

        <!-- Staff Card -->
        <?php if (isset($kpis['total_staff'])): ?>
        <div class="col-xl-3 col-sm-6">
            <div class="card kpi-card" style="background:linear-gradient(135deg,#fff 60%,#f0fff8);">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="kpi-icon" style="background:#28c76f20;">
                            <i class="ti tabler-user-check" style="color:#28c76f;"></i>
                        </div>
                        <span class="kpi-change" style="background:#28c76f18;color:#28c76f;">Active</span>
                    </div>
                    <div class="kpi-value"><?= number_format($kpis['total_staff']) ?></div>
                    <div class="kpi-label mt-1">Active Staff Members</div>
                    <div class="mt-2" style="font-size:.72rem;color:#8892a4;">
                        <i class="ti tabler-building me-1"></i><?= number_format($kpis['total_classes'] ?? 0) ?> active classes
                    </div>
                    <i class="ti tabler-user-check kpi-bg-icon"></i>
                </div>
            </div>
        </div>
        <?php endif ?>

        <!-- Fee Card -->
        <?php if (isset($kpis['fee_assigned'])): ?>
        <div class="col-xl-3 col-sm-6">
            <div class="card kpi-card" style="background:linear-gradient(135deg,#fff 60%,#fffdf0);">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="kpi-icon" style="background:#ff9f4320;">
                            <i class="ti tabler-cash" style="color:#ff9f43;"></i>
                        </div>
                        <span class="kpi-change" style="background:#ff9f4318;color:#ff9f43;">Fee Assigned</span>
                    </div>
                    <div class="kpi-value"><?= esc($currency) ?><?= format_thousands_k($kpis['fee_assigned']) ?></div>
                    <div class="kpi-label mt-1">Total Fee Assigned</div>
                    <div class="mt-2" style="font-size:.72rem;color:#28c76f;">
                        <i class="ti tabler-calendar me-1"></i>
                        <?= esc($currency) ?><?= format_thousands_k($kpis['fee_this_month'] ?? 0) ?> this month
                    </div>
                    <i class="ti tabler-cash kpi-bg-icon"></i>
                </div>
            </div>
        </div>
        <?php endif ?>

        <!-- Login Activity Card (developer/superadmin only) -->
        <?php if (isset($kpis['logins_today'])): ?>
        <div class="col-xl-3 col-sm-6">
            <div class="card kpi-card" style="background:linear-gradient(135deg,#fff 60%,#fff0f0);">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="kpi-icon" style="background:#00cfe820;">
                            <i class="ti tabler-shield-check" style="color:#00cfe8;"></i>
                        </div>
                        <span class="kpi-change" style="background:#ea545518;color:#ea5455;">
                            <?= $kpis['failed_today'] ?? 0 ?> failed
                        </span>
                    </div>
                    <div class="kpi-value"><?= number_format($kpis['logins_today']) ?></div>
                    <div class="kpi-label mt-1">Successful Logins Today</div>
                    <div class="mt-2" style="font-size:.72rem;color:#8892a4;">
                        <i class="ti tabler-clock me-1"></i>Security audit active
                    </div>
                    <i class="ti tabler-shield-check kpi-bg-icon"></i>
                </div>
            </div>
        </div>
        <?php elseif (isset($kpis['total_classes'])): ?>
        <!-- Classes card for non-admin roles -->
        <div class="col-xl-3 col-sm-6">
            <div class="card kpi-card" style="background:linear-gradient(135deg,#fff 60%,#f0f8ff);">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="kpi-icon" style="background:#00cfe820;">
                            <i class="ti tabler-school" style="color:#00cfe8;"></i>
                        </div>
                        <span class="kpi-change" style="background:#00cfe818;color:#00cfe8;">Active</span>
                    </div>
                    <div class="kpi-value"><?= number_format($kpis['total_classes']) ?></div>
                    <div class="kpi-label mt-1">Active Classes</div>
                    <div class="mt-2" style="font-size:.72rem;color:#8892a4;">
                        <i class="ti tabler-calendar me-1"></i><?= date('Y') ?> Academic Year
                    </div>
                    <i class="ti tabler-school kpi-bg-icon"></i>
                </div>
            </div>
        </div>
        <?php endif ?>

    </div>

    <!-- ══ Charts Row ═════════════════════════════════════════════════════════ -->
    <div class="row g-4 mb-4">

        <!-- Student Admission Trend -->
        <div class="col-xl-8">
            <div class="card chart-card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title">
                        <i class="ti tabler-chart-bar me-2 text-primary"></i>Student Admissions — Last 6 Months
                    </h5>
                </div>
                <div class="card-body">
                    <div style="position:relative;height:240px;">
                        <canvas id="admissionChart" role="img" aria-label="Monthly student admissions bar chart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Staff Breakdown -->
        <div class="col-xl-4">
            <div class="card chart-card h-100">
                <div class="card-header">
                    <h5 class="card-title">
                        <i class="ti tabler-chart-pie me-2 text-success"></i>Staff by Status
                    </h5>
                </div>
                <div class="card-body d-flex flex-column align-items-center">
                    <div style="position:relative;height:200px;width:200px;">
                        <canvas id="staffChart" role="img" aria-label="Staff breakdown donut chart"></canvas>
                    </div>
                    <!-- Legend -->
                    <div class="mt-3 w-100">
                        <?php
                        $staffColors = ['Active'=>'#28c76f','Inactive'=>'#8892a4','Terminated'=>'#ea5455','On Leave'=>'#ff9f43'];
                        foreach (($staffChart['labels'] ?? []) as $i => $lbl):
                            $color = $staffColors[$lbl] ?? '#696cff';
                        ?>
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <span style="width:10px;height:10px;border-radius:2px;background:<?= $color ?>;display:inline-block;"></span>
                                <span style="font-size:.78rem;color:#5e5873;"><?= esc($lbl) ?></span>
                            </div>
                            <span style="font-size:.78rem;font-weight:600;color:#2e2b4a;"><?= $staffChart['data'][$i] ?? 0 ?></span>
                        </div>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- ══ Recent Activity Row ════════════════════════════════════════════════ -->
    <div class="row g-4">

        <!-- Recent Students -->
        <div class="col-xl-6">
            <div class="card chart-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title">
                        <i class="ti tabler-user-plus me-2 text-primary"></i>Recent Admissions
                    </h5>
                    <a href="<?= base_url('mws-student-inquiry') ?>" class="btn btn-sm btn-label-primary" style="font-size:.75rem;">
                        View All
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentStudents)): ?>
                    <div class="text-center py-4 text-muted" style="font-size:.85rem;">
                        <i class="ti tabler-users" style="font-size:2rem;opacity:.25;display:block;margin-bottom:6px;"></i>
                        No students admitted yet
                    </div>
                    <?php else: ?>
                    <?php foreach ($recentStudents as $s): ?>
                    <div class="student-row">
                        <?php if (!empty($s['student_pic'])): ?>
                        <img src="<?= base_url('public/uploads/student/' . $s['student_pic']) ?>"
                             class="student-pic" alt="<?= esc($s['student_name']) ?>">
                        <?php else: ?>
                        <div class="student-pic-placeholder">
                            <?= strtoupper(substr($s['student_name'] ?? '?', 0, 2)) ?>
                        </div>
                        <?php endif ?>
                        <div style="flex:1;min-width:0;">
                            <div class="fw-semibold text-truncate" style="font-size:.86rem;">
                                <?= esc($s['student_name']) ?>
                            </div>
                            <div class="text-muted text-truncate" style="font-size:.72rem;">
                                <?= esc($s['reg_num']) ?> &nbsp;·&nbsp; <?= esc($s['class_name'] ?? '—') ?>
                            </div>
                        </div>
                        <div style="font-size:.72rem;color:#8892a4;white-space:nowrap;">
                            <?= date('d M', strtotime($s['admisn_date'])) ?>
                        </div>
                    </div>
                    <?php endforeach ?>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <!-- Recent Login Activity -->
        <div class="col-xl-6">
            <div class="card chart-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title">
                        <i class="ti tabler-shield me-2 text-warning"></i>Recent Login Activity
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recentLogins)): ?>
                    <div class="text-center py-4 text-muted" style="font-size:.85rem;">
                        <i class="ti tabler-lock" style="font-size:2rem;opacity:.25;display:block;margin-bottom:6px;"></i>
                        No login activity yet
                    </div>
                    <?php else: ?>
                    <?php foreach ($recentLogins as $login):
                        $name     = $login['full_name'] ?? $login['identifier'];
                        $initials = strtoupper(implode('', array_map(fn($w) => $w[0],
                                    array_slice(array_filter(explode(' ', $name)), 0, 2))));
                        $success  = (bool) $login['success'];
                        $bgColor  = $success ? '#28c76f' : '#ea5455';
                    ?>
                    <div class="activity-item">
                        <div class="activity-avatar" style="background:<?= $bgColor ?>20;color:<?= $bgColor ?>;">
                            <?= $initials ?>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div class="fw-semibold text-truncate" style="font-size:.84rem;">
                                <?= esc($name) ?>
                                <?php if (!empty($login['role'])): ?>
                                <span class="badge bg-label-secondary ms-1" style="font-size:.6rem;"><?= esc($login['role']) ?></span>
                                <?php endif ?>
                            </div>
                            <div class="text-muted" style="font-size:.72rem;">
                                <i class="ti tabler-map-pin me-1"></i><?= esc($login['ip_address']) ?>
                            </div>
                        </div>
                        <div class="text-end" style="flex-shrink:0;">
                            <div style="font-size:.72rem;color:#8892a4;">
                                <?= date('d M H:i', strtotime($login['attempted_at'])) ?>
                            </div>
                            <span style="font-size:.65rem;padding:1px 6px;border-radius:10px;
                                         background:<?= $bgColor ?>18;color:<?= $bgColor ?>;font-weight:600;">
                                <?= $success ? '✓ Success' : '✗ Failed' ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach ?>
                    <?php endif ?>
                </div>
            </div>
        </div>

    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
// ── Chart data from PHP ───────────────────────────────────────────────────────
const admissionData = <?= json_encode($admissionChart) ?>;
const staffData     = <?= json_encode($staffChart) ?>;
const BASE          = '<?= base_url() ?>';

// ── Admission Bar Chart ───────────────────────────────────────────────────────
const admCtx = document.getElementById('admissionChart');
if (admCtx && admissionData.labels.length > 0) {
    new Chart(admCtx, {
        type: 'bar',
        data: {
            labels: admissionData.labels,
            datasets: [{
                label: 'Students Admitted',
                data: admissionData.data,
                backgroundColor: 'rgba(105,108,255,.75)',
                borderColor: '#696cff',
                borderWidth: 1,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => ' ' + ctx.parsed.y + ' students'
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, precision: 0 },
                    grid: { color: 'rgba(0,0,0,.04)' }
                },
                x: { grid: { display: false } }
            }
        }
    });
} else if (admCtx) {
    admCtx.parentElement.innerHTML =
        '<div class="text-center text-muted py-5" style="font-size:.85rem;">' +
        '<i class="ti tabler-chart-bar" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:8px;"></i>' +
        'No admission data yet for the last 6 months</div>';
}

// ── Staff Donut Chart ─────────────────────────────────────────────────────────
const staffCtx = document.getElementById('staffChart');
const staffColors = { Active:'#28c76f', Inactive:'#8892a4', Terminated:'#ea5455', 'On Leave':'#ff9f43' };

if (staffCtx && staffData.labels.length > 0) {
    const colors = staffData.labels.map(l => staffColors[l] || '#696cff');
    new Chart(staffCtx, {
        type: 'doughnut',
        data: {
            labels: staffData.labels,
            datasets: [{
                data: staffData.data,
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#fff',
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => ' ' + ctx.parsed + ' ' + ctx.label
                    }
                }
            }
        }
    });
} else if (staffCtx) {
    staffCtx.parentElement.innerHTML =
        '<div class="text-center text-muted py-4" style="font-size:.82rem;">No staff data yet</div>';
}

// ── Refresh KPIs via AJAX ─────────────────────────────────────────────────────
function refreshStats() {
    const btn = document.querySelector('.btn-refresh');
    btn.innerHTML = '<i class="ti tabler-loader-2 me-1" style="animation:spin 1s linear infinite"></i> Refreshing...';

    $.ajax({
        url: BASE + 'mws-dashboard-stats',
        type: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(r) {
            if (r.status && r.quick) {
                const q = r.quick;
                const fmt = n => n >= 1000 ? (n/1000).toFixed(1) + 'k' : n.toString();
                const el = id => document.getElementById(id);
                if (el('qs-students')) el('qs-students').textContent = q.total_students.toLocaleString();
                if (el('qs-staff'))    el('qs-staff').textContent    = q.total_staff.toLocaleString();
                if (el('qs-classes'))  el('qs-classes').textContent  = q.total_classes.toLocaleString();
                if (el('qs-fee'))      el('qs-fee').textContent      = '<?= esc($currency) ?>' + fmt(q.total_fee);
            }
            btn.innerHTML = '<i class="ti tabler-check me-1"></i> Updated';
            setTimeout(() => btn.innerHTML = '<i class="ti tabler-refresh me-1"></i> Refresh', 2000);
        },
        error: function() {
            btn.innerHTML = '<i class="ti tabler-refresh me-1"></i> Refresh';
        }
    });
}

// Spin animation for refresh icon
const style = document.createElement('style');
style.textContent = '@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }';
document.head.appendChild(style);
</script>
<?= $this->endSection() ?>