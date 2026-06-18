<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.css') ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/libs/flatpickr/flatpickr.css') ?>">
<style <?= csp_style_nonce() ?>>
.stat-card { border-radius:14px;padding:1.1rem 1.2rem;border:1px solid var(--bs-border-color);background:var(--bs-body-bg); }
.stat-val  { font-size:1.7rem;font-weight:700; }
.stat-lbl  { font-size:.74rem;color:#8892a4;margin-top:2px; }
.log-row { border:1.5px solid var(--bs-border-color);border-radius:10px;padding:10px 14px;
           display:flex;align-items:center;gap:12px;margin-bottom:8px;cursor:pointer;transition:border-color .15s; }
.log-row:hover       { border-color:#696cff80; }
.log-row.selected    { border-color:#696cff;background:#696cff08; }
.log-row input[type=checkbox] { flex-shrink:0; }
.log-icon  { width:36px;height:36px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:.95rem;flex-shrink:0; }
.log-name  { font-size:.86rem;font-weight:600; }
.log-meta  { font-size:.72rem;color:#8892a4;margin-top:1px; }
.tbl-row   { font-size:.78rem;padding:5px 0;border-bottom:1px solid var(--bs-border-color); }
.tbl-row:last-child { border-bottom:none; }
.preview-row { background:#696cff08;border:1px solid #696cff30;border-radius:8px;padding:8px 12px;margin-bottom:6px;font-size:.8rem; }
.schedule-row { display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--bs-border-color);font-size:.8rem; }
.schedule-row:last-child { border-bottom:none; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="ti tabler-database-cog me-2 text-primary"></i>Database Maintenance</h4>
            <small class="text-muted">Developer Mode → Database Maintenance — Log Cleanup &amp; Health Monitor</small>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-label-info" onclick="loadHealth()"><i class="ti tabler-heart-rate-monitor me-1"></i>Health Report</button>
            <button class="btn btn-sm btn-label-secondary" onclick="loadHistory()"><i class="ti tabler-history me-1"></i>History</button>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-val text-primary" id="kDbSize">—</div><div class="stat-lbl">Database Size (MB)</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-val text-warning" id="kTodayLogs">—</div><div class="stat-lbl">Today's Log Entries</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-val text-danger" id="kRecs">—</div><div class="stat-lbl">Cleanup Recommendations</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-val text-success" id="kTables">—</div><div class="stat-lbl">Total Tables</div></div></div>
    </div>

    <div class="row g-4">

        <!-- LEFT: Log Type Selection -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="ti tabler-list-check me-2"></i>Select Log Types</span>
                    <button class="btn btn-xs btn-label-secondary btn-sm" onclick="selectAll()">Select All</button>
                </div>
                <div class="card-body" id="logTypeList">
                    <div class="text-center py-4"><span class="spinner-border spinner-border-sm"></span></div>
                </div>
            </div>
        </div>

        <!-- RIGHT: Date Range + Actions -->
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header fw-bold"><i class="ti tabler-calendar-stats me-2"></i>Date Range Filter</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">From Date</label>
                            <input type="date" id="dateFrom" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">To Date</label>
                            <input type="date" id="dateTo" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-primary btn-sm" onclick="previewCleanup()">
                            <i class="ti tabler-eye me-1"></i>Preview Cleanup
                        </button>
                        <button class="btn btn-label-secondary btn-sm" onclick="setQuickRange('30')">Last 30 days</button>
                        <button class="btn btn-label-secondary btn-sm" onclick="setQuickRange('90')">Last 90 days</button>
                        <button class="btn btn-label-secondary btn-sm" onclick="setQuickRange('365')">Last 1 year</button>
                    </div>
                </div>
            </div>

            <!-- Preview result -->
            <div class="card mb-4" id="previewCard" style="display:none;">
                <div class="card-header fw-bold text-warning"><i class="ti tabler-eye me-2"></i>Cleanup Preview</div>
                <div class="card-body" id="previewBody"></div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-danger" id="previewTotal"></span>
                    <button class="btn btn-danger btn-sm" onclick="openConfirm()">
                        <i class="ti tabler-trash me-1"></i>Execute Cleanup
                    </button>
                </div>
            </div>

            <!-- Auto-schedule -->
            <div class="card">
                <div class="card-header fw-bold"><i class="ti tabler-clock me-2 text-warning"></i>Auto-Cleanup Schedule</div>
                <div class="card-body" id="scheduleList">
                    <div class="text-center py-3"><span class="spinner-border spinner-border-sm"></span></div>
                </div>
                <div class="card-footer text-end">
                    <button class="btn btn-sm btn-success" onclick="saveSchedule()">
                        <i class="ti tabler-device-floppy me-1"></i>Save Schedule
                    </button>
                </div>
            </div>
        </div>

    </div>

    <!-- Health Report (shown on demand) -->
    <div class="card mt-4" id="healthCard" style="display:none;">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center">
            <span><i class="ti tabler-heart-rate-monitor me-2 text-info"></i>Database Health Report</span>
            <button class="btn btn-xs btn-label-secondary btn-sm" onclick="document.getElementById('healthCard').style.display='none'"><i class="ti tabler-x"></i></button>
        </div>
        <div class="card-body" id="healthBody"></div>
    </div>

    <!-- History -->
    <div class="card mt-4" id="historyCard" style="display:none;">
        <div class="card-header fw-bold"><i class="ti tabler-history me-2"></i>Cleanup History</div>
        <div class="card-body p-0" id="historyBody"></div>
    </div>

</div>

<!-- Confirm Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="ti tabler-alert-triangle me-2"></i>Confirm Cleanup</h5>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-danger py-2" style="font-size:.82rem;">
                    A backup will be created automatically before deletion.<br>
                    <strong>This action cannot be undone.</strong>
                </div>
                <label class="form-label fw-semibold">Your Password <span class="text-danger">*</span></label>
                <input type="password" id="cleanupPassword" class="form-control" placeholder="Enter your login password">
            </div>
            <div class="modal-footer border-danger">
                <button class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm" onclick="executeCleanup()">
                    <i class="ti tabler-trash me-1"></i>Confirm Delete
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script src="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.all.min.js') ?>"></script>
    <script>
window._PAGE = { CONFIGS: <?= json_encode($configs) ?> };
</script>
    <?= script_tag('public/assets/js/modules/settings/db-maintenance.js') ?>
<?= $this->endSection() ?>