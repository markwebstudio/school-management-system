<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style <?= csp_style_nonce() ?>>
.fd-kpi{background:#fff;border:0.5px solid #e0e0f0;border-radius:10px;padding:14px 18px;display:flex;align-items:center;gap:12px}
.fd-kpi-icon{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.fd-kpi-val{font-size:1.4rem;font-weight:700;line-height:1}
.fd-kpi-lbl{font-size:.72rem;color:#8892a4;margin-top:2px}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold mb-1">Applications &amp; Forms</h5>
        <small class="text-muted">Receive and track certificates, forms, and document requests</small>
    </div>
    <button class="btn btn-primary btn-sm" onclick="openModal(0)">
        <i class="ti tabler-plus me-1"></i>New Application
    </button>
</div>

<!-- Filters -->
<div class="d-flex gap-2 flex-wrap mb-3">
    <select id="filterStatus" class="form-select form-select-sm" onchange="loadApps()" style="width:150px">
        <option value="">All Status</option>
        <option>Received</option><option>Under Review</option><option>Approved</option>
        <option>Ready</option><option>Collected</option><option>Rejected</option><option>Cancelled</option>
    </select>
    <select id="filterType" class="form-select form-select-sm" onchange="loadApps()" style="width:200px">
        <option value="">All Form Types</option>
        <option>Admission Form</option><option>Transfer Certificate</option>
        <option>Character Certificate</option><option>Bonafide Certificate</option>
        <option>Fee Concession Request</option><option>Leave Application</option>
        <option>Scholarship Form</option><option>Transport Request</option>
        <option>Library Card</option><option>ID Card Duplicate</option><option>Custom</option>
    </select>
    <input type="date" id="filterFrom" class="form-control form-control-sm" onchange="loadApps()" style="width:140px">
    <input type="date" id="filterTo"   class="form-control form-control-sm" onchange="loadApps()" style="width:140px">
    <input type="text" id="searchApp"  class="form-control form-control-sm"
           placeholder="Search name, ref no..." style="width:190px"
           oninput="debounce(loadApps, 400)()">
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
                        <th style="font-size:.75rem">Applicant</th>
                        <th style="font-size:.75rem">Form Type</th>
                        <th style="font-size:.75rem">Fee</th>
                        <th style="font-size:.75rem">Delivery</th>
                        <th style="font-size:.75rem">Status</th>
                        <th style="font-size:.75rem">Actions</th>
                    </tr>
                </thead>
                <tbody id="appTbody">
                    <tr><td colspan="8" class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>


<!-- ── MODAL ────────────────────────────────────────────────────────────────── -->
<div class="modal fade" id="appModal" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content" style="border-radius:14px">
    <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="appModalTitle"><i class="ti tabler-file-plus me-2 text-primary"></i>New Application</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body px-4">
        <input type="hidden" id="application_id" value="0">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold" style="font-size:.78rem">Applicant Name <span class="text-danger">*</span></label>
                <input type="text" id="applicant_name" class="form-control" placeholder="Full name">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Phone</label>
                <input type="text" id="applicant_phone" class="form-control" placeholder="03001234567">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Applicant Type</label>
                <select id="applicant_type" class="form-select">
                    <option>New Student</option><option>Existing Student</option>
                    <option>Parent</option><option>Staff</option><option>Public</option><option>Other</option>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold" style="font-size:.78rem">Form Type <span class="text-danger">*</span></label>
                <select id="form_type" class="form-select" onchange="toggleCustom()">
                    <option>Admission Form</option><option>Transfer Certificate</option>
                    <option>Character Certificate</option><option>Bonafide Certificate</option>
                    <option>Fee Concession Request</option><option>Leave Application</option>
                    <option>Scholarship Form</option><option>Transport Request</option>
                    <option>Library Card</option><option>ID Card Duplicate</option><option>Custom</option>
                </select>
            </div>
            <div class="col-md-4" id="customNameRow" style="display:none">
                <label class="form-label fw-semibold" style="font-size:.78rem">Custom Form Name</label>
                <input type="text" id="custom_form_name" class="form-control" placeholder="Enter form name">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Application Date</label>
                <input type="date" id="app_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Fee (Rs.)</label>
                <input type="number" id="fee_charged" class="form-control" value="0" min="0">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Fee Paid?</label>
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" id="fee_paid">
                    <label class="form-check-label" style="font-size:.78rem" for="fee_paid">Yes</label>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Delivery Date</label>
                <input type="date" id="delivery_date" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold" style="font-size:.78rem">Status</label>
                <select id="app_status" class="form-select">
                    <option>Received</option><option>Under Review</option><option>Approved</option>
                    <option>Ready</option><option>Collected</option>
                    <option>Rejected</option><option>Cancelled</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem">Documents Submitted</label>
                <input type="text" id="documents_submitted" class="form-control" placeholder="e.g. CNIC copy, previous result, photos">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem">Description / Notes</label>
                <textarea id="app_description" class="form-control" rows="2" placeholder="Any additional details..."></textarea>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem">Remarks</label>
                <textarea id="app_remarks" class="form-control" rows="2" placeholder="Internal remarks..."></textarea>
            </div>
        </div>
        <div id="appModalError" class="alert alert-danger mt-3 py-2" style="font-size:.8rem;display:none"></div>
    </div>
    <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary btn-sm px-4" onclick="saveApp()">
            <i class="ti tabler-device-floppy me-1"></i>Save
        </button>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
<?= script_tag('public/assets/js/modules/front_desk/mws-applications-forms.js') ?>
<?= $this->endSection() ?>