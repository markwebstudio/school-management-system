<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
:root {
    --att-present: #28c76f;
    --att-absent:  #ea5455;
    --att-late:    #ff9f43;
    --att-leave:   #00cfe8;
    --att-holiday: #7367f0;
    --att-half:    #f59e0b;
}
.att-btn {
    border: 2px solid #dee2e6;
    border-radius: 8px;
    padding: 4px 10px;
    font-size: .72rem;
    font-weight: 700;
    cursor: pointer;
    transition: all .15s;
    background: #fff;
    letter-spacing: .03em;
}
.att-btn.selected-Present  { background: var(--att-present); border-color: var(--att-present); color: #fff; }
.att-btn.selected-Absent   { background: var(--att-absent);  border-color: var(--att-absent);  color: #fff; }
.att-btn.selected-Late     { background: var(--att-late);    border-color: var(--att-late);    color: #fff; }
.att-btn.selected-Leave    { background: var(--att-leave);   border-color: var(--att-leave);   color: #fff; }
.att-btn.selected-Holiday  { background: var(--att-holiday); border-color: var(--att-holiday); color: #fff; }
.att-btn.selected-Half\ Day{ background: var(--att-half);   border-color: var(--att-half);    color: #fff; }
.att-btn:hover { opacity: .85; }

.att-row { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-bottom: 1px solid #f4f4f8; }
.att-row:last-child { border-bottom: none; }
.att-row:hover { background: #fafaff; }
.att-num { width: 28px; text-align: center; font-size: .74rem; color: #8892a4; font-weight: 600; flex-shrink: 0; }
.att-pic { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; flex-shrink: 0; }
.att-pic-ph {
    width: 34px; height: 34px; border-radius: 50%;
    background: linear-gradient(135deg,#696cff,#8a84ff);
    display: flex; align-items: center; justify-content: center;
    font-size: .6rem; font-weight: 800; color: #fff; flex-shrink: 0;
}
.att-info { flex: 1; min-width: 0; }
.att-name { font-size: .84rem; font-weight: 600; }
.att-sub  { font-size: .7rem; color: #8892a4; }
.att-btns { display: flex; gap: 4px; flex-wrap: wrap; }

.att-extra { display: flex; gap: 10px; align-items: center; flex-shrink: 0; }
.att-check-input {
    width: 88px; font-size: .74rem;
    padding: 4px 6px; border-radius: 7px;
    border: 1.5px solid #e0e0ee;
}
.att-check-input:focus {
    border-color: #696cff;
    box-shadow: 0 0 0 3px rgba(105,108,255,.12);
}
.att-remark-input {
    font-size: .74rem; padding: 4px 8px;
    border-radius: 7px; border: 1.5px solid #e0e0ee; width: 130px;
}

.summary-pill {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 10px; border-radius: 20px;
    font-size: .72rem; font-weight: 700;
}

#historyPanel table thead th { font-size: .72rem; font-weight: 700; padding: 6px 10px; }
#historyPanel table tbody td { font-size: .78rem; padding: 6px 10px; vertical-align: middle; }
#historyPanel table tbody tr:hover { background: #fafaff; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-1" style="font-size:1.05rem;">
                <i class="ti tabler-clipboard-check me-2 text-primary"></i>Staff Attendance
            </h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0" style="font-size:.76rem;">
                    <li class="breadcrumb-item"><a href="<?= base_url('mws-dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item">HR Management</li>
                    <li class="breadcrumb-item active">Staff Attendance</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm" id="btnMonthlyReport">
                <i class="ti tabler-chart-bar me-1"></i>Monthly Report
            </button>
            <a href="<?= base_url('mws-manage-staff') ?>" class="btn btn-outline-primary btn-sm">
                <i class="ti tabler-users me-1"></i>Manage Staff
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" id="attDate" class="form-control"
                           value="<?= esc($date) ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Department</label>
                    <select id="attDept" class="form-select">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?= esc($d['dept_name']) ?>"><?= esc($d['dept_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary" id="btnLoad">
                        <i class="ti tabler-search me-1"></i>Load
                    </button>
                    <button class="btn btn-label-info" id="btnMonthly" title="Monthly Summary">
                        <i class="ti tabler-chart-bar"></i>
                    </button>
                </div>
                <div class="col-md-4">
                    <div id="summaryPills" class="d-flex gap-1 flex-wrap"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Attendance History Widget — shown on page load, hidden after Load ── -->
    <div id="historyPanel" class="card mb-3">
        <div class="card-body pb-2">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="mb-0 fw-bold" style="font-size:.82rem;">
                    <i class="ti tabler-history me-1 text-primary"></i>Recent Attendance History
                </h6>
                <span id="historyMeta" class="text-muted" style="font-size:.72rem;"></span>
            </div>
            <div id="historyStats" class="d-flex gap-2 flex-wrap mb-2"></div>
            <div class="table-responsive">
                <table class="table table-sm table-borderless mb-0">
                    <thead style="background:#f5f5f9;">
                        <tr>
                            <th>Date</th>
                            <th style="color:#28c76f;">Present</th>
                            <th style="color:#ea5455;">Absent</th>
                            <th style="color:#ff9f43;">Late</th>
                            <th style="color:#00cfe8;">Leave</th>
                            <th>Total</th>
                            <th>% Att.</th>
                            <th>Marked By</th>
                        </tr>
                    </thead>
                    <tbody id="historyTbody">
                        <tr><td colspan="8" class="text-center text-muted py-2">Loading…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Mark All + Save bar -->
    <div id="attActionBar" style="display:none;" class="card mb-3">
        <div class="card-body py-2 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span style="font-size:.78rem;font-weight:600;color:#8892a4;">Mark All:</span>
                <button class="btn btn-sm" style="background:#28c76f18;color:#28c76f;border:1.5px solid #28c76f;" onclick="markAll('Present')"><i class="fas fa-check me-1"></i>Present</button>
                <button class="btn btn-sm" style="background:#ea545518;color:#ea5455;border:1.5px solid #ea5455;" onclick="markAll('Absent')"><i class="fas fa-times me-1"></i>Absent</button>
                <button class="btn btn-sm" style="background:#7367f018;color:#7367f0;border:1.5px solid #7367f0;" onclick="markAll('Holiday')"><i class="fas fa-umbrella-beach me-1"></i>Holiday</button>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span id="attDateLabel" class="badge bg-label-primary" style="font-size:.78rem;"></span>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveAtt" onclick="saveAttendance()">
                    <i class="ti tabler-device-floppy me-1"></i>Save Attendance
                </button>
            </div>
        </div>
    </div>

    <!-- Attendance Sheet -->
    <div id="attSheet" style="display:none;" class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold" id="sheetTitle">Attendance Sheet</h6>
            <small class="text-muted" id="sheetSubtitle"></small>
        </div>
        <div class="card-body p-0" id="attList"></div>
    </div>

    <!-- Monthly Summary Modal -->
    <div class="modal fade" id="monthlyModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="border-radius:16px;border:none;">
                <div class="modal-header border-0 py-3 px-4"
                     style="background:linear-gradient(135deg,#696cff,#9b99ff);border-radius:16px 16px 0 0;">
                    <h6 class="text-white fw-bold mb-0">
                        <i class="ti tabler-chart-bar me-2"></i>Monthly Attendance Summary
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div>
                            <label class="form-label mb-1 fw-semibold" style="font-size:.76rem;">Select Month</label>
                            <input type="month" id="monthSelect" class="form-control form-control-sm"
                                   value="<?= date('Y-m') ?>" style="width:180px;">
                        </div>
                        <div class="d-flex align-items-end">
                            <button class="btn btn-primary btn-sm px-4 mt-3" id="btnLoadMonthly">
                                <i class="ti tabler-search me-1"></i>Load Report
                            </button>
                        </div>
                    </div>
                    <div id="monthlyBody">
                        <div class="text-muted text-center py-4">
                            <i class="ti tabler-chart-bar" style="font-size:2rem;opacity:.3;"></i>
                            <div class="mt-2">Select a month and click "Load Report"</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
window._PAGE = { BASE: '<?= base_url() ?>', CSRF: '<?= csrf_hash() ?>' };
</script>
    <?= script_tag('public/assets/js/modules/hr/manage-attendance.js') ?>
<?= $this->endSection() ?>