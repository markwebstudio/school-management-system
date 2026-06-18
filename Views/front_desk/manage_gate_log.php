<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style <?= csp_style_nonce() ?>>
.fd-kpi{background:#fff;border:0.5px solid #e0e0f0;border-radius:10px;padding:14px 18px;display:flex;align-items:center;gap:12px}
.fd-kpi-icon{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.fd-kpi-val{font-size:1.4rem;font-weight:700;line-height:1}
.fd-kpi-lbl{font-size:.72rem;color:#8892a4;margin-top:2px}
.inside-badge{background:#e8fff3;color:#28c76f;border:1px solid #c3e6cb;font-size:.67rem}
.outside-badge{background:#f0f0ff;color:#696cff;border:1px solid #d4d4ff;font-size:.67rem}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold mb-1">Daily Gate Log</h5>
        <small class="text-muted">Track all entries and exits through school gates</small>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <input type="date" id="filterDate" class="form-control form-control-sm"
               value="<?= esc($today) ?>" onchange="loadGateLog()" style="width:150px">
        <select id="filterType" class="form-select form-select-sm" onchange="loadGateLog()" style="width:130px">
            <option value="">All Types</option>
            <option>Student</option><option>Staff</option>
            <option>Visitor</option><option>Vehicle</option>
        </select>
        <input type="text" id="searchGate" class="form-control form-control-sm"
               placeholder="Search name, ref, plate..." style="width:190px"
               oninput="debounce(loadGateLog, 400)()">
        <button class="btn btn-primary btn-sm" onclick="openModal(0)">
            <i class="ti tabler-plus me-1"></i>Log Entry
        </button>
    </div>
</div>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#f0f0ff;color:#696cff"><i class="ti tabler-arrows-exchange"></i></div><div><div class="fd-kpi-val" id="kpi_total">—</div><div class="fd-kpi-lbl">Total Entries</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#e8fff3;color:#28c76f"><i class="ti tabler-user-check"></i></div><div><div class="fd-kpi-val" id="kpi_inside">—</div><div class="fd-kpi-lbl">Still Inside</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#e8f5ff;color:#1976d2"><i class="ti tabler-school"></i></div><div><div class="fd-kpi-val" id="kpi_students">—</div><div class="fd-kpi-lbl">Students</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#f9f0ff;color:#7b1fa2"><i class="ti tabler-briefcase"></i></div><div><div class="fd-kpi-val" id="kpi_staff">—</div><div class="fd-kpi-lbl">Staff</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#fff8e1;color:#f57f17"><i class="ti tabler-users"></i></div><div><div class="fd-kpi-val" id="kpi_visitors">—</div><div class="fd-kpi-lbl">Visitors</div></div></div></div>
    <div class="col-6 col-md-2"><div class="fd-kpi"><div class="fd-kpi-icon" style="background:#fce4ec;color:#c62828"><i class="ti tabler-car"></i></div><div><div class="fd-kpi-val" id="kpi_vehicles">—</div><div class="fd-kpi-lbl">Vehicles</div></div></div></div>
</div>

<!-- Table -->
<div class="card" style="border-radius:12px;border:0.5px solid #e0e0f0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="font-size:.75rem">#</th>
                        <th style="font-size:.75rem">Type</th>
                        <th style="font-size:.75rem">Name</th>
                        <th style="font-size:.75rem">Ref / ID</th>
                        <th style="font-size:.75rem">Entry</th>
                        <th style="font-size:.75rem">Exit</th>
                        <th style="font-size:.75rem">Gate</th>
                        <th style="font-size:.75rem">Reason</th>
                        <th style="font-size:.75rem">Vehicle</th>
                        <th style="font-size:.75rem">Status</th>
                        <th style="font-size:.75rem">Actions</th>
                    </tr>
                </thead>
                <tbody id="gateTbody">
                    <tr><td colspan="11" class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>


<!-- ── MODAL ────────────────────────────────────────────────────────────────── -->
<div class="modal fade" id="gateModal" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content" style="border-radius:14px">
    <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="gModalTitle"><i class="ti tabler-door-enter me-2 text-primary"></i>Log Entry</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body px-4">
        <input type="hidden" id="log_id" value="0">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Person Type</label>
                <select id="person_type" class="form-select">
                    <option>Visitor</option><option>Student</option>
                    <option>Staff</option><option>Vehicle</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold" style="font-size:.78rem">Name <span class="text-danger">*</span></label>
                <input type="text" id="person_name" class="form-control" placeholder="Full name">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Ref / ID No.</label>
                <input type="text" id="person_ref" class="form-control" placeholder="Reg No., Emp No., etc.">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Log Date</label>
                <input type="date" id="log_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Entry Gate</label>
                <select id="entry_point" class="form-select">
                    <option>Main Gate</option><option>Side Gate</option>
                    <option>Back Gate</option><option>Other</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Entry Time</label>
                <input type="time" id="entry_time" class="form-control" value="<?= date('H:i') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Exit Time</label>
                <input type="time" id="exit_time" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" style="font-size:.78rem">Vehicle No.</label>
                <input type="text" id="g_vehicle_num" class="form-control" placeholder="ABC-123">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem">Reason / Purpose</label>
                <input type="text" id="reason" class="form-control" placeholder="e.g. School pick-up, delivery, meeting...">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem">Remarks</label>
                <textarea id="g_remarks" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
            </div>
        </div>
        <div id="gModalError" class="alert alert-danger mt-3 py-2" style="font-size:.8rem;display:none"></div>
    </div>
    <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary btn-sm px-4" onclick="saveGateEntry()">
            <i class="ti tabler-device-floppy me-1"></i>Save
        </button>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
<?= script_tag('public/assets/js/modules/front_desk/mws-gate-log.js') ?>
<?= $this->endSection() ?>