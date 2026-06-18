<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.css') ?>">
<style <?= csp_style_nonce() ?>>
:root {
    --academic:      #ff9f43; --academic-bg:      #ff9f4315;
    --financial:     #00cfe8; --financial-bg:     #00cfe815;
    --hr:            #7367f0; --hr-bg:            #7367f015;
    --communication: #28c76f; --communication-bg: #28c76f15;
    --transport:     #ea5455; --transport-bg:     #ea545515;
    --logs:          #8892a4; --logs-bg:          #8892a415;
    --protected:     #ea5455; --saas:             #696cff;
}
.kpi-card { border-radius:14px;padding:1.1rem 1.3rem;border:1px solid var(--bs-border-color); }
.kpi-val  { font-size:1.8rem;font-weight:700; }
.kpi-lbl  { font-size:.75rem;color:#8892a4;margin-top:2px; }
.cat-badge { font-size:.65rem;padding:2px 8px;border-radius:20px;font-weight:600;display:inline-block; }
.badge-Academic      { background:var(--academic-bg);     color:var(--academic); }
.badge-Financial     { background:var(--financial-bg);    color:var(--financial); }
.badge-HR            { background:var(--hr-bg);           color:var(--hr); }
.badge-Communication { background:var(--communication-bg);color:var(--communication); }
.badge-Transport     { background:var(--transport-bg);    color:var(--transport); }
.badge-Logs          { background:var(--logs-bg);         color:var(--logs); }
.badge-System        { background:#ea545515;color:#ea5455; }
.badge-SaaS          { background:#696cff15;color:#696cff; }
.badge-prot  { background:#ea545515;color:#ea5455;font-size:.62rem;padding:2px 7px;border-radius:20px;font-weight:700; }
.badge-allow { background:#28c76f15;color:#28c76f;font-size:.62rem;padding:2px 7px;border-radius:20px;font-weight:700; }
.badge-off   { background:#8892a415;color:#8892a4;font-size:.62rem;padding:2px 7px;border-radius:20px;font-weight:700; }
.table-row:hover { background:#f8f8ff; }
.preset-card { border-radius:14px;border:2px solid var(--bs-border-color);padding:1.1rem 1.2rem;cursor:pointer;transition:all .18s;text-align:center; }
.preset-card:hover { border-color:#696cff;background:#696cff08;transform:translateY(-2px); }
.preset-card .pci   { font-size:1.8rem;margin-bottom:.4rem; }
.preset-card .pcl   { font-size:.82rem;font-weight:600; }
.preset-card .pcd   { font-size:.72rem;color:#8892a4;margin-top:2px; }
.tog { position:relative;display:inline-block;width:34px;height:18px; }
.tog input { opacity:0;width:0;height:0; }
.tog-sl { position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background:#c4c9d4;border-radius:18px;transition:.2s; }
.tog-sl:before { content:'';position:absolute;width:12px;height:12px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s; }
.tog input:checked + .tog-sl { background:#28c76f; }
.tog input:checked + .tog-sl:before { transform:translateX(16px); }
.tog input:disabled + .tog-sl { opacity:.5;cursor:not-allowed; }
.section-header { font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;padding:8px 12px;border-radius:8px;margin-bottom:.5rem; }
.warn-box { background:#ea545510;border:1px solid #ea545530;border-radius:10px;padding:12px 16px;font-size:.82rem;color:#ea5455; }
.history-row { font-size:.78rem;border-bottom:1px solid var(--bs-border-color);padding:8px 0; }
.history-row:last-child { border-bottom:none; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="ti tabler-database-x me-2 text-danger"></i>Data Reset Center</h4>
            <small class="text-muted">Developer Mode ? Database Management ? Data Reset Center</small>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-label-secondary" onclick="loadHistory()">
                <i class="ti tabler-history me-1"></i>History
            </button>
            <button class="btn btn-sm btn-label-primary" onclick="loadAll()">
                <i class="ti tabler-refresh me-1"></i>Refresh
            </button>
        </div>
    </div>

    <!-- Warning banner -->
    <div class="warn-box mb-4 d-flex align-items-center gap-2">
        <i class="ti tabler-alert-triangle fs-5"></i>
        <span><strong>WARNING:</strong> This module permanently deletes operational data. All resets are logged and require password + confirmation. A database backup is created automatically before every reset. This action <strong>cannot be undone</strong>.</span>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4" id="statsCards">
        <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-val text-primary" id="kTotal">—</div><div class="kpi-lbl">Total Tables</div></div></div>
        <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-val text-success" id="kAllowed">—</div><div class="kpi-lbl">Reset Allowed</div></div></div>
        <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-val text-danger" id="kProtected">—</div><div class="kpi-lbl">Protected</div></div></div>
        <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-val text-warning" id="kRecords">—</div><div class="kpi-lbl">Total Records</div></div></div>
    </div>

    <!-- Preset Buttons -->
    <div class="card mb-4">
        <div class="card-header fw-bold"><i class="ti tabler-bolt me-2 text-warning"></i>Quick Reset Presets</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-6 col-md-2">
                    <div class="preset-card" onclick="openPreset('Academic')">
                        <div class="pci" style="color:var(--academic)">??</div>
                        <div class="pcl">Academic Reset</div>
                        <div class="pcd">Students, Marks, Attendance</div>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="preset-card" onclick="openPreset('Financial')">
                        <div class="pci" style="color:var(--financial)">??</div>
                        <div class="pcl">Financial Reset</div>
                        <div class="pcd">Challans, Payments, Vouchers</div>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="preset-card" onclick="openPreset('HR')">
                        <div class="pci" style="color:var(--hr)">??</div>
                        <div class="pcl">HR Reset</div>
                        <div class="pcd">Staff, Attendance, Payroll</div>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="preset-card" onclick="openPreset('Transport')">
                        <div class="pci" style="color:var(--transport)">??</div>
                        <div class="pcl">Transport Reset</div>
                        <div class="pcd">Vehicles, Routes, Attendance</div>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="preset-card" onclick="openPreset('Communication')">
                        <div class="pci" style="color:var(--communication)">??</div>
                        <div class="pcl">Communication Reset</div>
                        <div class="pcd">Notices, WhatsApp Logs</div>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="preset-card" onclick="openPreset('Full')" style="border-color:#ea545540;">
                        <div class="pci" style="color:#ea5455">??</div>
                        <div class="pcl">Full Operational Reset</div>
                        <div class="pcd" style="color:#ea5455;">All data except System</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Table listing with search + filter -->
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h6 class="mb-0 fw-bold"><i class="ti tabler-table me-2"></i>All Tables</h6>
            <div class="d-flex gap-2 flex-wrap">
                <input type="text" id="tableSearch" class="form-control form-control-sm" style="width:180px;"
                       placeholder="Search tables..." oninput="filterTable()">
                <select id="categoryFilter" class="form-select form-select-sm" style="width:150px;" onchange="filterTable()">
                    <option value="">All Categories</option>
                    <option value="Academic">Academic</option>
                    <option value="Financial">Financial</option>
                    <option value="HR">HR</option>
                    <option value="Communication">Communication</option>
                    <option value="Transport">Transport</option>
                    <option value="Logs">Logs</option>
                    <option value="System">System (Protected)</option>
                    <option value="SaaS">SaaS (Protected)</option>
                </select>
                <select id="statusFilter" class="form-select form-select-sm" style="width:130px;" onchange="filterTable()">
                    <option value="">All Status</option>
                    <option value="0">Reset Allowed</option>
                    <option value="1">Protected</option>
                </select>
            </div>
        </div>

        <!-- Bulk actions for non-protected tables -->
        <div class="px-3 py-2 border-bottom d-flex align-items-center gap-2" id="bulkBar" style="display:none!important;">
            <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)" class="form-check-input">
            <label class="form-check-label" style="font-size:.8rem;margin:0;" for="selectAll">Select All Visible</label>
            <span id="selectedCount" class="badge bg-label-primary ms-2" style="font-size:.72rem;">0 selected</span>
            <button class="btn btn-sm btn-danger ms-auto" onclick="openBulkReset()">
                <i class="ti tabler-trash me-1"></i>Reset Selected
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:.8rem;" id="mainTable">
                <thead class="table-light">
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="headerCheck" class="form-check-input" onchange="toggleSelectAll(this)"></th>
                        <th>Table Name</th>
                        <th>Display Name</th>
                        <th>Category</th>
                        <th>Records</th>
                        <th>Status</th>
                        <th>Reset Toggle</th>
                        <th>Last Reset</th>
                        <th style="width:80px;">Action</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <tr><td colspan="9" class="text-center py-4 text-muted">
                        <span class="spinner-border spinner-border-sm me-2"></span>Loading...
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Reset History -->
    <div class="card mt-4" id="historyCard" style="display:none;">
        <div class="card-header fw-bold"><i class="ti tabler-history me-2"></i>Reset History (Last 50)</div>
        <div class="card-body p-0" id="historyBody"></div>
    </div>

</div>

<!-- -- Confirmation Modal ----------------------------------------------------- -->
<div class="modal fade" id="confirmModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="ti tabler-alert-triangle me-2"></i>Confirm Data Reset</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="warn-box mb-3" id="confirmDesc">Loading...</div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Your Account Password <span class="text-danger">*</span></label>
                    <input type="password" id="confirmPassword" class="form-control" placeholder="Enter your login password">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Type exactly: <code>DELETE DATABASE DATA</code></label>
                    <input type="text" id="confirmText" class="form-control"
                           placeholder="DELETE DATABASE DATA" autocomplete="off">
                </div>

                <div class="form-check mb-0">
                    <input type="checkbox" id="confirmCheck" class="form-check-input">
                    <label class="form-check-label" style="font-size:.82rem;" for="confirmCheck">
                        I understand this action is <strong>permanent and irreversible</strong>. A backup will be created before deletion.
                    </label>
                </div>
            </div>
            <div class="modal-footer border-danger">
                <button class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm" id="confirmBtn" onclick="executeReset()">
                    <i class="ti tabler-trash me-1"></i>Proceed with Reset
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script src="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.all.min.js') ?>"></script>
    <?= script_tag('public/assets/js/modules/settings/data-reset.js') ?>
<?= $this->endSection() ?>