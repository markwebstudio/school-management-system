<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
/* ── HR Staff Module Styles ──────────────────────────────────────── */
:root { --hr-primary:#696cff;--hr-radius:14px;--hr-shadow:0 2px 18px rgba(105,108,255,.10); }
.hr-stat-card { border-radius:var(--hr-radius);border:none;box-shadow:var(--hr-shadow);transition:transform .18s,box-shadow .18s; }
.hr-stat-card:hover { transform:translateY(-3px);box-shadow:0 6px 24px rgba(105,108,255,.16); }
.hr-stat-icon { width:50px;height:50px;border-radius:13px;display:flex;align-items:center;justify-content:center; }
.card-header-hr { background:linear-gradient(135deg,#696cff,#9b99ff);border-radius:var(--hr-radius) var(--hr-radius) 0 0;padding:14px 20px; }
.status-pill { display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;border:1.5px solid; }
.status-Active     { color:#28c76f;background:#f0fff4;border-color:#c3e6cb; }
.status-Inactive   { color:#8892a4;background:#f8f8f8;border-color:#e0e0e0; }
.status-Terminated { color:#ea5455;background:#fff5f5;border-color:#ffd0d0; }
.status-On-Leave   { color:#ff9f43;background:#fff8f0;border-color:#ffd9a8; }
.modal-section-header { display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:9px;background:#f4f5ff;border-left:3px solid #696cff;margin-bottom:14px;font-size:.82rem;font-weight:700;color:#444; }
.modal-section-header i { color:#696cff; }
#smPicWrap { width:96px;height:96px;border-radius:50%;cursor:pointer;overflow:hidden;border:3px dashed #c0c3ff;background:#f4f5ff;display:flex;align-items:center;justify-content:center;transition:border-color .2s; }
#smPicWrap:hover { border-color:#696cff; }
.salary-indicator { padding:8px 14px;border-radius:10px;background:#f4f5ff;border:1.5px solid #e0e0ff; }
.field-error { border-color:#ea5455 !important;box-shadow:0 0 0 2px rgba(234,84,85,.15) !important; }
.field-error-msg { color:#ea5455;font-size:.70rem;margin-top:3px;display:flex;align-items:center;gap:3px;font-weight:600; }
.field-error-msg::before { content:"⚠"; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-1" style="font-size:1.05rem;"><i class="ti tabler-users me-2 text-primary"></i>Staff Management</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0" style="font-size:.76rem;">
                    <li class="breadcrumb-item"><a href="<?= base_url('mws-dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item">HR Management</li>
                    <li class="breadcrumb-item active">Manage Staff</li>
                </ol>
            </nav>
        </div>
        <button class="btn btn-primary btn-sm px-3" onclick="openStaffModal()">
            <i class="ti tabler-user-plus me-1"></i>Add New Staff
        </button>
    </div>

    <!-- Stats Row -->
    <div class="row g-3 mb-4">
        <?php
        $statCards = [
            ['icon'=>'tabler-users',      'label'=>'Total Staff',  'id'=>'stat_total',    'bg'=>'#f0f0ff','ic'=>'#696cff'],
            ['icon'=>'tabler-user-check', 'label'=>'Active',       'id'=>'stat_active',   'bg'=>'#f0fff4','ic'=>'#28c76f'],
            ['icon'=>'tabler-user-off',   'label'=>'Inactive',     'id'=>'stat_inactive', 'bg'=>'#fff8f0','ic'=>'#ff9f43'],
            ['icon'=>'tabler-building',   'label'=>'Departments',  'id'=>'stat_depts',    'bg'=>'#f0feff','ic'=>'#00cfe8'],
        ];
        foreach ($statCards as $sc): ?>
        <div class="col-xl-3 col-sm-6 col-12">
            <div class="card hr-stat-card">
                <div class="card-body d-flex align-items-center gap-3 py-3 px-4">
                    <div class="hr-stat-icon" style="background:<?= $sc['bg'] ?>;"><i class="ti <?= $sc['icon'] ?>" style="color:<?= $sc['ic'] ?>;font-size:1.3rem;"></i></div>
                    <div><h4 class="mb-0 fw-bold" id="<?= $sc['id'] ?>">—</h4><small class="text-muted" style="font-size:.76rem;"><?= $sc['label'] ?></small></div>
                </div>
            </div>
        </div>
        <?php endforeach ?>
    </div>

    <!-- Filter Bar -->
    <div class="card mb-3" style="border-radius:var(--hr-radius);border:none;box-shadow:var(--hr-shadow);">
        <div class="card-body py-3 px-4">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div style="min-width:180px;">
                    <label class="form-label mb-1 fw-semibold" style="font-size:.76rem;">Filter by Department</label>
                    <select id="filterDept" class="form-select form-select-sm" onchange="reloadTable()">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?= $d['dept_id'] ?>"><?= esc($d['dept_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div style="min-width:160px;">
                    <label class="form-label mb-1 fw-semibold" style="font-size:.76rem;">Filter by Status</label>
                    <select id="filterStatus" class="form-select form-select-sm" onchange="reloadTable()">
                        <option value="">All Status</option>
                        <option>Active</option><option>Inactive</option><option>Terminated</option><option>On Leave</option>
                    </select>
                </div>
                <div class="ms-auto d-flex gap-2 align-items-end" style="padding-bottom:1px;">
                    <a href="<?= base_url('mws-hr-settings') ?>" class="btn btn-outline-secondary btn-sm"><i class="ti tabler-settings me-1"></i>HR Settings</a>
                    <a href="<?= base_url('mws-staff-attendance') ?>" class="btn btn-outline-primary btn-sm"><i class="ti tabler-clipboard-check me-1"></i>Attendance</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Staff Table -->
    <div class="card" style="border-radius:var(--hr-radius);border:none;box-shadow:var(--hr-shadow);">
        <div class="card-header-hr d-flex align-items-center justify-content-between">
            <h6 class="text-white fw-bold mb-0"><i class="ti tabler-users me-2"></i>Staff Directory</h6>
            <span class="badge" style="background:rgba(255,255,255,.22);color:#fff;font-size:.72rem;" id="totalBadge">Loading...</span>
        </div>
        <div class="card-datatable table-responsive p-0">
            <table id="hrStaffTable" class="datatables-users table table-bordered table-sm mb-0">
                <thead style="background:#f8f8ff;font-size:.78rem;">
                    <tr>
                        <th>Photo</th><th>Emp #</th><th>Name</th>
                        <th>Department</th><th>Designation</th>
                        <th>Phone</th><th>Status</th>
                        <th style="width:110px;">Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

</div>

<!-- ══ Staff Modal ═══════════════════════════════════════════════════════════ -->
<div class="modal fade" id="staffModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:18px;border:none;">
            <div class="modal-header border-0 py-3 px-4"
                 style="background:linear-gradient(135deg,#696cff,#9b99ff);border-radius:18px 18px 0 0;">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:32px;height:32px;border-radius:10px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;">
                        <i class="ti tabler-user-plus text-white"></i>
                    </div>
                    <h6 class="text-white fw-bold mb-0" id="staffModalTitle">Add Staff Member</h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="sm_staff_id">
                <div id="staffModalAlert" style="display:none;margin-bottom:12px;"></div>

                <!-- Personal Info -->
                <div class="modal-section-header"><i class="ti tabler-user"></i> Personal Information</div>
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-2 d-flex flex-column align-items-center gap-1">
                        <div id="smPicWrap" onclick="document.getElementById('sm_pic_input').click()" title="Click to upload">
                            <div id="smPicPreview" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:2.2rem;color:#696cff;">
                                <i class="ti tabler-user-circle"></i>
                            </div>
                        </div>
                        <input type="file" id="sm_pic_input" accept="image/*" style="display:none;" onchange="smPreviewPic(this)">
                        <small class="text-muted text-center" style="font-size:.68rem;">Click to upload<br>Max 2MB</small>
                    </div>
                    <div class="col-12 col-md-10">
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Employee # <span class="text-danger">*</span></label>
                                <input type="text" id="sm_emp_num" class="form-control form-control-sm" value="<?= esc($nextEmpNum) ?>" placeholder="EMP-0001-2026" readonly style="background:#f4f5ff;color:#696cff;font-weight:700;cursor:default;">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Full Name <span class="text-danger">*</span></label>
                                <input type="text" id="sm_full_name" class="form-control form-control-sm" placeholder="Full legal name">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Father's Name</label>
                                <input type="text" id="sm_father_name" class="form-control form-control-sm" placeholder="Father's name">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Gender</label>
                                <select id="sm_gender" class="form-select form-select-sm">
                                    <?php foreach ($genders as $g): ?><option><?= $g ?></option><?php endforeach ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Date of Birth</label>
                                <input type="date" id="sm_date_birth" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">CNIC</label>
                                <input type="text" id="sm_cnic" class="form-control form-control-sm" placeholder="12345-1234567-1" maxlength="15" inputmode="numeric" autocomplete="off">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Religion</label>
                                <select id="sm_religion" class="form-select form-select-sm">
                                    <?php foreach ($religions as $r): ?><option><?= $r ?></option><?php endforeach ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Joining Date <span class="text-danger">*</span></label>
                                <input type="date" id="sm_joining_date" class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Position & Role -->
                <div class="modal-section-header"><i class="ti tabler-building"></i> Position & Role</div>
                <div class="row g-2 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Department</label>
                        <select id="sm_dept_id" class="form-select form-select-sm" onchange="loadDesignations(this.value,'')">
                            <option value="">— Select Department —</option>
                            <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['dept_id'] ?>"><?= esc($d['dept_name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Designation</label>
                        <select id="sm_desig_id" class="form-select form-select-sm">
                            <option value="">— Select Designation —</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Qualification</label>
                        <input type="text" id="sm_qualification" class="form-control form-control-sm" placeholder="e.g. B.Ed, M.Sc">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Experience (yrs)</label>
                        <input type="number" id="sm_experience" class="form-control form-control-sm" min="0" max="50" step="0.5" placeholder="0">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Status</label>
                        <select id="sm_status" class="form-select form-select-sm">
                            <?php foreach ($statuses as $s): ?><option><?= $s ?></option><?php endforeach ?>
                        </select>
                    </div>
                </div>

                <!-- Contact Info -->
                <div class="modal-section-header"><i class="ti tabler-phone"></i> Contact Information</div>
                <div class="row g-2 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Phone</label>
                        <input type="text" id="sm_phone" class="form-control form-control-sm" placeholder="0334-7777104" inputmode="numeric">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">WhatsApp</label>
                        <input type="text" id="sm_whatsapp" class="form-control form-control-sm" placeholder="0334-7777104" inputmode="numeric">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Email</label>
                        <input type="email" id="sm_email" class="form-control form-control-sm" placeholder="staff@school.com">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">City</label>
                        <select id="sm_city_id" class="form-select form-select-sm">
                            <option value="">— Select City —</option>
                            <?php foreach ($cities as $c): ?>
                            <option value="<?= $c['city_id'] ?>"><?= esc($c['city_name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Address</label>
                        <input type="text" id="sm_address" class="form-control form-control-sm" placeholder="Full address">
                    </div>
                </div>

                <!-- Salary & Bank -->
                <div class="modal-section-header"><i class="ti tabler-cash"></i> Salary & Bank Details</div>
                <div class="row g-2 mb-4">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Basic Salary (Rs.)</label>
                        <input type="number" id="sm_basic_salary" class="form-control form-control-sm" min="0" step="100" placeholder="0" oninput="calcNetSalary()">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Allowances (Rs.)</label>
                        <input type="number" id="sm_allowances" class="form-control form-control-sm" min="0" step="100" placeholder="0" oninput="calcNetSalary()">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Deductions (Rs.)</label>
                        <input type="number" id="sm_deductions" class="form-control form-control-sm" min="0" step="100" placeholder="0" oninput="calcNetSalary()">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="salary-indicator w-100 text-center">
                            <div style="font-size:.68rem;color:#888;margin-bottom:2px;">Net Salary</div>
                            <div id="sm_net_salary" class="fw-bold" style="font-size:1rem;color:#28c76f;">Rs. 0</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Bank Name</label>
                        <input type="text" id="sm_bank_name" class="form-control form-control-sm" placeholder="e.g. HBL, MCB">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Account #</label>
                        <input type="text" id="sm_bank_account" class="form-control form-control-sm" placeholder="Bank account number">
                    </div>
                </div>

                <!-- Remarks -->
                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.77rem;"><i class="ti tabler-notes me-1 text-muted"></i>Remarks / Notes</label>
                        <textarea id="sm_remarks" class="form-control form-control-sm" rows="2" placeholder="Any additional notes about this staff member..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 gap-2">
                <button type="button" class="btn btn-light btn-sm px-4" data-bs-dismiss="modal"><i class="ti tabler-x me-1"></i>Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4" onclick="saveStaff(this)">
                    <i class="ti tabler-device-floppy me-1"></i>Save Staff
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/datatables-bs5/datatables-bootstrap5.js') ?>
    <!-- sweetalert2 loaded globally in main.php -->
<script <?= csp_script_nonce() ?>>
/* main.php already declares: const BASE_URL, const CSRF_NAME
   Only declare variables NOT already in main.php */
var CSRF_HASH    = '<?= csrf_hash() ?>';
var NEXT_EMP_NUM = '<?= esc($nextEmpNum) ?>';
</script>
    <?= script_tag('public/assets/js/modules/hr/mws-manage-staff.js?v=' . filemtime(FCPATH . 'public/assets/js/modules/hr/mws-manage-staff.js')) ?>
<script <?= csp_script_nonce() ?>>
/* ── Auto-open edit modal when arriving from View Staff page ──── */
(function () {
    const params = new URLSearchParams(window.location.search);
    const editId = parseInt(params.get('edit'));
    if (editId > 0) {
        // Wait for DataTable + modal HTML to be ready
        setTimeout(function () {
            editStaff(editId);
            // Clean URL so refresh doesn't re-open
            history.replaceState(null, '', window.location.pathname);
        }, 500);
    }
})();
</script>
<?= $this->endSection() ?>