<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<style>
:root { --hs-radius:14px; --hs-shadow:0 2px 18px rgba(105,108,255,.09); }

.hs-panel { border-radius:var(--hs-radius);border:none;box-shadow:var(--hs-shadow);height:100%; }

.hs-col-header {
    padding:13px 18px;
    border-radius:var(--hs-radius) var(--hs-radius) 0 0;
    display:flex;align-items:center;justify-content:space-between;
}

.hs-item {
    display:flex;align-items:center;justify-content:space-between;
    padding:9px 12px;border-radius:10px;border:1.5px solid;
    margin-bottom:8px;transition:transform .12s;
}
.hs-item:hover { transform:translateX(3px); }
.hs-item-dept  { background:#f8f8ff;border-color:#e0e0ff; }
.hs-item-desig { background:#f0fff4;border-color:#c3e6cb; }
.hs-item-leave { background:#fff8f0;border-color:#ffd9a8; }

.tog { position:relative;width:36px;height:20px;cursor:pointer;display:inline-block; }
.tog input { opacity:0;width:0;height:0; }
.tog-slider { position:absolute;inset:0;border-radius:20px;background:#d0d0e0;transition:.25s; }
.tog-slider::before {
    content:'';position:absolute;width:14px;height:14px;
    left:3px;bottom:3px;border-radius:50%;background:#fff;transition:.25s;
}
.tog input:checked + .tog-slider { background:#696cff; }
.tog input:checked + .tog-slider::before { transform:translateX(16px); }
.tog.green  input:checked + .tog-slider { background:#28c76f; }
.tog.orange input:checked + .tog-slider { background:#ff9f43; }

.hs-count { font-size:.68rem;padding:2px 9px;border-radius:12px;background:rgba(255,255,255,.25);color:#fff;font-weight:700; }
.hs-add-btn {
    background:rgba(255,255,255,.22);border:1.5px solid rgba(255,255,255,.4);
    color:#fff;font-size:.72rem;width:28px;height:28px;padding:0;
    border-radius:8px;cursor:pointer;transition:background .15s;
}
.hs-add-btn:hover { background:rgba(255,255,255,.35); }
.hs-empty { text-align:center;padding:28px 12px;color:#aaa;font-size:.82rem; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-1" style="font-size:1.05rem;">
                <i class="ti tabler-settings me-2 text-primary"></i>HR Settings
            </h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0" style="font-size:.76rem;">
                    <li class="breadcrumb-item"><a href="<?= base_url('mws-dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item">HR Management</li>
                    <li class="breadcrumb-item active">HR Settings</li>
                </ol>
            </nav>
        </div>
        <a href="<?= base_url('mws-manage-staff') ?>" class="btn btn-outline-primary btn-sm">
            <i class="ti tabler-users me-1"></i>Back to Staff
        </a>
    </div>

    <!-- 3-Column Settings Layout -->
    <div class="row g-4">

        <!-- ╔══ Departments ══════════════════════════════════════════╗ -->
        <div class="col-lg-4">
            <div class="card hs-panel">
                <div class="hs-col-header" style="background:linear-gradient(135deg,#696cff,#9b99ff);">
                    <h6 class="text-white fw-bold mb-0">
                        <i class="ti tabler-building me-2"></i>Departments
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <span class="hs-count" id="deptCount"><?= count($departments) ?></span>
                        <button class="btn hs-add-btn" onclick="openDeptModal()" title="Add Department">
                            <i class="ti tabler-plus"></i>
                        </button>
                    </div>
                </div>
                <div id="deptList" class="card-body p-3" style="max-height:480px;overflow-y:auto;">
                    <?php if (empty($departments)): ?>
                    <div class="hs-empty"><i class="ti tabler-building-off" style="font-size:1.8rem;"></i><div class="mt-1">No departments added yet</div></div>
                    <?php else: ?>
                    <?php foreach ($departments as $d): ?>
                    <div class="hs-item hs-item-dept">
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:28px;height:28px;border-radius:8px;background:#696cff18;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="ti tabler-building text-primary" style="font-size:.82rem;"></i>
                            </div>
                            <div>
                                <div class="fw-semibold" style="font-size:.84rem;"><?= esc($d['dept_name']) ?></div>
                                <span class="badge bg-label-<?= $d['dept_status'] ? 'success' : 'secondary' ?>" style="font-size:.6rem;">
                                    <?= $d['dept_status'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </div>
                        </div>
                        <button class="btn btn-sm btn-icon btn-text-primary rounded-pill"
                                data-dept-id="<?= $d['dept_id'] ?>"
                                onclick="openDeptModal(this.dataset.deptId)"
                                title="Edit">
                            <i class="ti tabler-edit"></i>
                        </button>
                    </div>
                    <?php endforeach ?>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <!-- ╔══ Designations ════════════════════════════════════════╗ -->
        <div class="col-lg-4">
            <div class="card hs-panel">
                <div class="hs-col-header" style="background:linear-gradient(135deg,#28c76f,#1a9e55);">
                    <h6 class="text-white fw-bold mb-0">
                        <i class="ti tabler-id-badge me-2"></i>Designations
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <span class="hs-count" id="desigCount"><?= count($designations) ?></span>
                        <button class="btn hs-add-btn" onclick="openDesigModal()" title="Add Designation">
                            <i class="ti tabler-plus"></i>
                        </button>
                    </div>
                </div>
                <div id="desigList" class="card-body p-3" style="max-height:480px;overflow-y:auto;">
                    <?php if (empty($designations)): ?>
                    <div class="hs-empty"><i class="ti tabler-id-badge-off" style="font-size:1.8rem;"></i><div class="mt-1">No designations added yet</div></div>
                    <?php else: ?>
                    <?php foreach ($designations as $d): ?>
                    <div class="hs-item hs-item-desig">
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:28px;height:28px;border-radius:8px;background:#28c76f18;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="ti tabler-id-badge text-success" style="font-size:.82rem;"></i>
                            </div>
                            <div>
                                <div class="fw-semibold" style="font-size:.84rem;"><?= esc($d['desig_name']) ?></div>
                                <small class="text-muted" style="font-size:.7rem;"><?= esc($d['dept_name']) ?></small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="badge bg-label-<?= ($d['desig_status'] ?? 1) ? 'success' : 'secondary' ?>" style="font-size:.6rem;">
                                <?= ($d['desig_status'] ?? 1) ? 'Active' : 'Off' ?>
                            </span>
                            <button class="btn btn-sm btn-icon btn-text-success rounded-pill"
                                    data-desig-id="<?= $d['desig_id'] ?>"
                                    onclick="openDesigModal(this.dataset.desigId)"
                                    title="Edit">
                                <i class="ti tabler-edit"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach ?>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <!-- ╔══ Leave Types ════════════════════════════════════════╗ -->
        <div class="col-lg-4">
            <div class="card hs-panel">
                <div class="hs-col-header" style="background:linear-gradient(135deg,#ff9f43,#e17b0a);">
                    <h6 class="text-white fw-bold mb-0">
                        <i class="ti tabler-calendar-off me-2"></i>Leave Types
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <span class="hs-count" id="ltCount"><?= count($leaveTypes) ?></span>
                        <button class="btn hs-add-btn" onclick="openLeaveTypeModal()" title="Add Leave Type">
                            <i class="ti tabler-plus"></i>
                        </button>
                    </div>
                </div>
                <div id="ltList" class="card-body p-3" style="max-height:480px;overflow-y:auto;">
                    <?php if (empty($leaveTypes)): ?>
                    <div class="hs-empty"><i class="ti tabler-calendar-x" style="font-size:1.8rem;"></i><div class="mt-1">No leave types configured</div></div>
                    <?php else: ?>
                    <?php foreach ($leaveTypes as $lt): ?>
                    <div class="hs-item hs-item-leave">
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:28px;height:28px;border-radius:8px;background:#ff9f4318;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="ti tabler-calendar-off" style="color:#ff9f43;font-size:.82rem;"></i>
                            </div>
                            <div>
                                <div class="fw-semibold" style="font-size:.84rem;"><?= esc($lt['leave_name']) ?></div>
                                <div style="font-size:.7rem;color:#888;">
                                    Max: <strong><?= $lt['max_days'] ?: '∞' ?></strong> days &middot;
                                    <span class="badge bg-label-<?= $lt['is_paid'] ? 'success' : 'warning' ?>" style="font-size:.58rem;">
                                        <?= $lt['is_paid'] ? 'Paid' : 'Unpaid' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="badge bg-label-<?= $lt['leave_status'] ? 'success' : 'secondary' ?>" style="font-size:.6rem;">
                                <?= $lt['leave_status'] ? 'Active' : 'Off' ?>
                            </span>
                            <button class="btn btn-sm btn-icon btn-text-warning rounded-pill"
                                    data-lt-id="<?= $lt['leave_type_id'] ?>"
                                    onclick="openLeaveTypeModal(this.dataset.ltId)"
                                    title="Edit">
                                <i class="ti tabler-edit"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach ?>
                    <?php endif ?>
                </div>
            </div>
        </div>

    </div><!-- /row -->
</div>

<!-- ══ Department Modal ═══════════════════════════════════════════════════ -->
<div class="modal fade" id="deptModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 py-3 px-4"
                 style="background:linear-gradient(135deg,#696cff,#9b99ff);border-radius:16px 16px 0 0;">
                <h6 class="text-white fw-bold mb-0" id="deptModalTitle">Add Department</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="dm_dept_id">
                <div id="deptAlert" style="display:none;margin-bottom:10px;"></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Department Name <span class="text-danger">*</span></label>
                    <input type="text" id="dm_dept_name" class="form-control form-control-sm"
                           placeholder="e.g. Administration, Teaching, Finance">
                </div>
                <div class="d-flex align-items-center justify-content-between p-3 rounded-3"
                     style="background:#f4f5ff;border:1.5px solid #e0e0ff;">
                    <div>
                        <div class="fw-semibold" style="font-size:.82rem;">Active Status</div>
                        <small class="text-muted" style="font-size:.72rem;">Active departments show in all forms</small>
                    </div>
                    <label class="tog"><input type="checkbox" id="dm_status" checked><span class="tog-slider"></span></label>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 gap-2">
                <button type="button" class="btn btn-light btn-sm px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4" onclick="saveDept(this)">
                    <i class="ti tabler-device-floppy me-1"></i>Save Department
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══ Designation Modal ══════════════════════════════════════════════════ -->
<div class="modal fade" id="desigModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 py-3 px-4"
                 style="background:linear-gradient(135deg,#28c76f,#1a9e55);border-radius:16px 16px 0 0;">
                <h6 class="text-white fw-bold mb-0" id="desigModalTitle">Add Designation</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="dsm_desig_id">
                <div id="desigAlert" style="display:none;margin-bottom:10px;"></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Department <span class="text-danger">*</span></label>
                    <select id="dsm_dept_id" class="form-select form-select-sm">
                        <option value="">— Select Department —</option>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?= $d['dept_id'] ?>"><?= esc($d['dept_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Designation Name <span class="text-danger">*</span></label>
                    <input type="text" id="dsm_desig_name" class="form-control form-control-sm"
                           placeholder="e.g. Head Teacher, Accountant, Librarian">
                </div>
                <div class="d-flex align-items-center justify-content-between p-3 rounded-3"
                     style="background:#f0fff4;border:1.5px solid #c3e6cb;">
                    <div>
                        <div class="fw-semibold" style="font-size:.82rem;">Active Status</div>
                        <small class="text-muted" style="font-size:.72rem;">Active designations show in staff forms</small>
                    </div>
                    <label class="tog green"><input type="checkbox" id="dsm_status" checked><span class="tog-slider"></span></label>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 gap-2">
                <button type="button" class="btn btn-light btn-sm px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success btn-sm px-4" onclick="saveDesig(this)">
                    <i class="ti tabler-device-floppy me-1"></i>Save Designation
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══ Leave Type Modal ═══════════════════════════════════════════════════ -->
<div class="modal fade" id="leaveTypeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 py-3 px-4"
                 style="background:linear-gradient(135deg,#ff9f43,#e17b0a);border-radius:16px 16px 0 0;">
                <h6 class="text-white fw-bold mb-0" id="ltModalTitle">Add Leave Type</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="ltm_leave_type_id">
                <div id="ltAlert" style="display:none;margin-bottom:10px;"></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Leave Type Name <span class="text-danger">*</span></label>
                    <input type="text" id="ltm_leave_name" class="form-control form-control-sm"
                           placeholder="e.g. Sick Leave, Casual Leave, Annual Leave">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Max Days Allowed <small class="text-muted">(0 = unlimited)</small></label>
                    <input type="number" id="ltm_max_days" class="form-control form-control-sm"
                           min="0" max="365" placeholder="0">
                </div>
                <div class="d-flex align-items-center justify-content-between p-2 rounded-3 mb-2"
                     style="background:#fff8f0;border:1.5px solid #ffd9a8;">
                    <div>
                        <div class="fw-semibold" style="font-size:.82rem;">Paid Leave</div>
                        <small class="text-muted" style="font-size:.72rem;">Staff gets salary during this leave</small>
                    </div>
                    <label class="tog orange"><input type="checkbox" id="ltm_is_paid" checked><span class="tog-slider"></span></label>
                </div>
                <div class="d-flex align-items-center justify-content-between p-2 rounded-3"
                     style="background:#f0fff4;border:1.5px solid #c3e6cb;">
                    <div>
                        <div class="fw-semibold" style="font-size:.82rem;">Active Status</div>
                        <small class="text-muted" style="font-size:.72rem;">Active types appear in leave applications</small>
                    </div>
                    <label class="tog green"><input type="checkbox" id="ltm_status" checked><span class="tog-slider"></span></label>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 gap-2">
                <button type="button" class="btn btn-light btn-sm px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning btn-sm px-4 text-white" onclick="saveLeaveType(this)">
                    <i class="ti tabler-device-floppy me-1"></i>Save Leave Type
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/js/modules/hr/mws-hr-settings.js?v=' . filemtime(FCPATH . 'public/assets/js/modules/hr/mws-hr-settings.js')) ?>
<?= $this->endSection() ?>