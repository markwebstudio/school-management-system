<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style <?= csp_style_nonce() ?>>
.fd-kpi{background:#fff;border:0.5px solid #e0e0f0;border-radius:10px;padding:14px 18px;display:flex;align-items:center;gap:12px}
.fd-kpi-icon{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.fd-kpi-val{font-size:1.4rem;font-weight:700;line-height:1}
.fd-kpi-lbl{font-size:.72rem;color:#8892a4;margin-top:2px}
.priority-critical{background:#fff0f0;color:#c82333;border:1px solid #fdd}
.priority-high{background:#fff5e0;color:#e65100;border:1px solid #ffe0b2}
.priority-medium{background:#fff8e1;color:#f57f17;border:1px solid #fff3cd}
.priority-low{background:#f0fff4;color:#155724;border:1px solid #c3e6cb}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold mb-1">Complaint Register</h5>
        <small class="text-muted">Log, track and resolve parent/student complaints</small>
    </div>
    <button class="btn btn-primary btn-sm" onclick="openModal(0)">
        <i class="ti tabler-plus me-1"></i>New Complaint
    </button>
</div>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#f0f0ff;color:#696cff"><i class="ti tabler-list"></i></div><div><div class="fd-kpi-val" id="kpi_total">—</div><div class="fd-kpi-lbl">Total</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#fff0f0;color:#ea5455"><i class="ti tabler-alert-circle"></i></div><div><div class="fd-kpi-val" id="kpi_open">—</div><div class="fd-kpi-lbl">Open</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#fff8e1;color:#ff9f43"><i class="ti tabler-loader"></i></div><div><div class="fd-kpi-val" id="kpi_inprog">—</div><div class="fd-kpi-lbl">In Progress</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#e8fff3;color:#28c76f"><i class="ti tabler-circle-check"></i></div><div><div class="fd-kpi-val" id="kpi_resolved">—</div><div class="fd-kpi-lbl">Resolved</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#f5f5f5;color:#888"><i class="ti tabler-lock"></i></div><div><div class="fd-kpi-val" id="kpi_closed">—</div><div class="fd-kpi-lbl">Closed</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#fce4ec;color:#c82333"><i class="ti tabler-alert-triangle"></i></div><div><div class="fd-kpi-val" id="kpi_critical">—</div><div class="fd-kpi-lbl">Critical</div></div></div></div>
</div>

<!-- Filters -->
<div class="d-flex gap-2 flex-wrap mb-3">
    <select id="filterStatus"   class="form-select form-select-sm" onchange="loadComplaints()" style="width:140px">
        <option value="">All Status</option>
        <option>Open</option><option>In Progress</option><option>Resolved</option>
        <option>Closed</option><option>Dismissed</option>
    </select>
    <select id="filterCategory" class="form-select form-select-sm" onchange="loadComplaints()" style="width:160px">
        <option value="">All Categories</option>
        <option>Academic</option><option>Fee</option><option>Staff Conduct</option>
        <option>Facility</option><option>Transport</option><option>Bullying</option>
        <option>Safety</option><option>Administration</option><option>Other</option>
    </select>
    <select id="filterPriority" class="form-select form-select-sm" onchange="loadComplaints()" style="width:130px">
        <option value="">All Priority</option>
        <option>Critical</option><option>High</option><option>Medium</option><option>Low</option>
    </select>
    <input type="date" id="filterFrom" class="form-control form-control-sm" onchange="loadComplaints()" style="width:140px">
    <input type="date" id="filterTo"   class="form-control form-control-sm" onchange="loadComplaints()" style="width:140px">
    <input type="text" id="searchComplaint" class="form-control form-control-sm"
           placeholder="Search name, subject..." style="width:200px"
           oninput="debounce(loadComplaints, 400)()">
</div>

<!-- Table -->
<div class="card" style="border-radius:12px;border:0.5px solid #e0e0f0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="font-size:.75rem">Ref No.</th>
                        <th style="font-size:.75rem">Date</th>
                        <th style="font-size:.75rem">Complainant</th>
                        <th style="font-size:.75rem">Category</th>
                        <th style="font-size:.75rem">Subject</th>
                        <th style="font-size:.75rem">Priority</th>
                        <th style="font-size:.75rem">Status</th>
                        <th style="font-size:.75rem">Actions</th>
                    </tr>
                </thead>
                <tbody id="complaintTbody">
                    <tr><td colspan="8" class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>


<!-- ── COMPLAINT MODAL ───────────────────────────────────────────────────────── -->
<div class="modal fade" id="complaintModal" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content" style="border-radius:14px">
    <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="cModalTitle"><i class="ti tabler-message-report me-2 text-danger"></i>New Complaint</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body px-4">
        <input type="hidden" id="complaint_id" value="0">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold" style="font-size:.78rem">Complainant Name <span class="text-danger">*</span></label>
                <input type="text" id="complainant_name" class="form-control" placeholder="Full name">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Phone</label>
                <input type="text" id="complainant_phone" class="form-control" placeholder="03001234567">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Type</label>
                <select id="complainant_type" class="form-select">
                    <option>Parent</option><option>Student</option><option>Staff</option>
                    <option>Public</option><option>Anonymous</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Category <span class="text-danger">*</span></label>
                <select id="c_category" class="form-select">
                    <option>Academic</option><option>Fee</option><option>Staff Conduct</option>
                    <option>Facility</option><option>Transport</option><option>Bullying</option>
                    <option>Safety</option><option>Administration</option><option>Other</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Priority</label>
                <select id="c_priority" class="form-select">
                    <option>Low</option><option selected>Medium</option>
                    <option>High</option><option>Critical</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Complaint Date</label>
                <input type="date" id="complaint_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold" style="font-size:.78rem">Against Whom</label>
                <input type="text" id="against_whom" class="form-control" placeholder="Staff or department name">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Follow-up Date</label>
                <input type="date" id="follow_up_date" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Status</label>
                <select id="c_status" class="form-select">
                    <option>Open</option><option>In Progress</option><option>Resolved</option>
                    <option>Closed</option><option>Dismissed</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem">Subject <span class="text-danger">*</span></label>
                <input type="text" id="c_subject" class="form-control" placeholder="Brief complaint title">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem">Description <span class="text-danger">*</span></label>
                <textarea id="c_description" class="form-control" rows="3" placeholder="Detailed description..."></textarea>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem">Remarks</label>
                <textarea id="c_remarks" class="form-control" rows="2" placeholder="Internal notes..."></textarea>
            </div>
        </div>
        <div id="cModalError" class="alert alert-danger mt-3 py-2" style="font-size:.8rem;display:none"></div>
    </div>
    <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary btn-sm px-4" onclick="saveComplaint()">
            <i class="ti tabler-device-floppy me-1"></i>Save
        </button>
    </div>
</div>
</div>
</div>

<!-- ── RESOLVE MODAL ──────────────────────────────────────────────────────────── -->
<div class="modal fade" id="resolveModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content" style="border-radius:14px">
    <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold"><i class="ti tabler-circle-check me-2 text-success"></i>Resolve Complaint</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body px-4">
        <input type="hidden" id="resolve_id" value="0">
        <label class="form-label fw-semibold" style="font-size:.78rem">Action Taken <span class="text-danger">*</span></label>
        <textarea id="action_taken" class="form-control" rows="4" placeholder="Describe the steps taken to resolve this complaint..."></textarea>
        <div id="resolveError" class="alert alert-danger mt-3 py-2" style="font-size:.8rem;display:none"></div>
    </div>
    <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success btn-sm px-4" onclick="submitResolve()">
            <i class="ti tabler-check me-1"></i>Mark Resolved
        </button>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
<?= script_tag('public/assets/js/modules/front_desk/mws-complaint-register.js') ?>
<?= $this->endSection() ?>