<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style <?= csp_style_nonce() ?>>
.fd-kpi{background:#fff;border:0.5px solid #e0e0f0;border-radius:10px;padding:14px 18px;display:flex;align-items:center;gap:12px}
.fd-kpi-icon{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.fd-kpi-val{font-size:1.4rem;font-weight:700;line-height:1}
.fd-kpi-lbl{font-size:.72rem;color:#8892a4;margin-top:2px}
.badge-checked-in{background:#e8fff3;color:#28c76f;border:1px solid #c3e6cb}
.badge-checked-out{background:#f0f0ff;color:#696cff;border:1px solid #d4d4ff}
.badge-cancelled{background:#fff5f5;color:#ea5455;border:1px solid #fdd}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold mb-1">Visitor Register</h5>
        <small class="text-muted">Daily visitor check-in/check-out log</small>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <input type="date" id="filterDate" class="form-control form-control-sm"
               value="<?= esc($today) ?>" onchange="loadVisitors()" style="width:150px">
        <select id="filterStatus" class="form-select form-select-sm" onchange="loadVisitors()" style="width:140px">
            <option value="">All Status</option>
            <option value="Checked In">Checked In</option>
            <option value="Checked Out">Checked Out</option>
            <option value="Cancelled">Cancelled</option>
        </select>
        <input type="text" id="searchVisitor" class="form-control form-control-sm"
               placeholder="Search name, phone..." style="width:180px"
               oninput="debounce(loadVisitors, 400)()">
        <button class="btn btn-primary btn-sm" onclick="openModal(0)">
            <i class="ti tabler-plus me-1"></i>New Visitor
        </button>
    </div>
</div>

<!-- KPI Row -->
<div class="row g-3 mb-4" id="kpiRow">
    <div class="col-6 col-md-3"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#f0f0ff;color:#696cff"><i class="ti tabler-users"></i></div><div><div class="fd-kpi-val" id="kpi_total">—</div><div class="fd-kpi-lbl">Total Today</div></div></div></div>
    <div class="col-6 col-md-3"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#e8fff3;color:#28c76f"><i class="ti tabler-login"></i></div><div><div class="fd-kpi-val" id="kpi_in">—</div><div class="fd-kpi-lbl">Checked In</div></div></div></div>
    <div class="col-6 col-md-3"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#fff0f0;color:#ea5455"><i class="ti tabler-logout"></i></div><div><div class="fd-kpi-val" id="kpi_out">—</div><div class="fd-kpi-lbl">Checked Out</div></div></div></div>
    <div class="col-6 col-md-3"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#fff8e1;color:#ff9f43"><i class="ti tabler-clock"></i></div><div><div class="fd-kpi-val" id="kpi_still">—</div><div class="fd-kpi-lbl">Still Inside</div></div></div></div>
</div>

<!-- Table -->
<div class="card" style="border-radius:12px;border:0.5px solid #e0e0f0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="visitorTable">
                <thead class="table-light">
                    <tr>
                        <th style="font-size:.75rem">#</th>
                        <th style="font-size:.75rem">Visitor</th>
                        <th style="font-size:.75rem">Type</th>
                        <th style="font-size:.75rem">Purpose</th>
                        <th style="font-size:.75rem">Whom to Meet</th>
                        <th style="font-size:.75rem">Check In</th>
                        <th style="font-size:.75rem">Check Out</th>
                        <th style="font-size:.75rem">Status</th>
                        <th style="font-size:.75rem">Actions</th>
                    </tr>
                </thead>
                <tbody id="visitorTbody">
                    <tr><td colspan="9" class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div><!-- /container -->


<!-- ── MODAL ────────────────────────────────────────────────────────────────── -->
<div class="modal fade" id="visitorModal" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content" style="border-radius:14px">
    <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="modalTitle"><i class="ti tabler-user-plus me-2 text-primary"></i>New Visitor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body px-4">
        <input type="hidden" id="visitor_id" value="0">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold" style="font-size:.78rem">Visitor Name <span class="text-danger">*</span></label>
                <input type="text" id="visitor_name" class="form-control" placeholder="Full name">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold" style="font-size:.78rem">Phone</label>
                <input type="text" id="visitor_phone" class="form-control" placeholder="03001234567">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Visitor Type</label>
                <select id="visitor_type" class="form-select">
                    <option>Parent</option><option>Guardian</option><option>Official</option>
                    <option>Supplier</option><option>Contractor</option><option selected>Other</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">ID Card Type</label>
                <select id="id_card_type" class="form-select">
                    <option selected>CNIC</option><option>Passport</option>
                    <option>Driving License</option><option>Other</option><option>None</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">CNIC / ID No.</label>
                <input type="text" id="visitor_cnic" class="form-control" placeholder="3520112345679">
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold" style="font-size:.78rem">Purpose of Visit <span class="text-danger">*</span></label>
                <input type="text" id="purpose" class="form-control" placeholder="e.g. Meet class teacher, collect TC...">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Whom to Meet</label>
                <input type="text" id="whom_to_meet" class="form-control" placeholder="Staff/student name">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Visit Date</label>
                <input type="date" id="visit_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Check In Time</label>
                <input type="time" id="check_in" class="form-control" value="<?= date('H:i') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Check Out Time</label>
                <input type="time" id="check_out" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Vehicle No.</label>
                <input type="text" id="vehicle_num" class="form-control" placeholder="ABC-123">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Badge No.</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <input class="form-check-input mt-0" type="checkbox" id="badge_issued">
                    </div>
                    <input type="text" id="badge_num" class="form-control" placeholder="B-001">
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Status</label>
                <select id="visitor_status" class="form-select">
                    <option>Checked In</option><option>Checked Out</option><option>Cancelled</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold" style="font-size:.78rem">Items Brought</label>
                <input type="text" id="items_brought" class="form-control" placeholder="e.g. Documents, gift">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold" style="font-size:.78rem">Items Taken Out</label>
                <input type="text" id="items_taken" class="form-control" placeholder="e.g. Report card">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem">Remarks</label>
                <textarea id="remarks" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
            </div>
        </div>
        <div id="modalError" class="alert alert-danger mt-3 py-2" style="font-size:.8rem;display:none"></div>
    </div>
    <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary btn-sm px-4" onclick="saveVisitor()">
            <i class="ti tabler-device-floppy me-1"></i>Save
        </button>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
<?= script_tag('public/assets/js/modules/front_desk/mws-visitor-register.js') ?>
<?= $this->endSection() ?>