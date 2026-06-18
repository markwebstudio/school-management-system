<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
<style>
.profile-card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 2px 20px rgba(105,108,255,.1);
    overflow: hidden;
}
.profile-header {
    background: linear-gradient(135deg, #696cff 0%, #8a84ff 100%);
    padding: 2rem 2rem 4rem;
    position: relative;
}
.profile-avatar-wrap {
    position: absolute;
    bottom: -40px;
    left: 2rem;
}
.profile-avatar {
    width: 90px; height: 90px;
    border-radius: 50%;
    border: 4px solid #fff;
    object-fit: cover;
    box-shadow: 0 4px 12px rgba(0,0,0,.15);
}
.profile-avatar-initials {
    width: 90px; height: 90px;
    border-radius: 50%;
    border: 4px solid #fff;
    background: linear-gradient(135deg,#28c76f,#48da89);
    display: flex; align-items: center; justify-content: center;
    font-size: 2rem; font-weight: 700; color: #fff;
    box-shadow: 0 4px 12px rgba(0,0,0,.15);
}
.profile-body { padding: 3.5rem 2rem 2rem; }
.profile-name  { font-size: 1.3rem; font-weight: 800; }
.profile-emp   { font-size: .82rem; color: #8d8d9f; }

.section-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 1px 8px rgba(105,108,255,.07);
}
.section-card .card-header {
    background: #f8f8ff;
    border-bottom: 1px solid #eeeeff;
    border-radius: 12px 12px 0 0 !important;
    padding: .75rem 1.25rem;
}
.section-card .card-header h6 {
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #696cff;
    margin: 0;
}
.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: .55rem 0;
    border-bottom: 1px solid #f5f5ff;
    font-size: .85rem;
}
.detail-row:last-child { border-bottom: none; }
.detail-label {
    color: #8d8d9f;
    font-weight: 600;
    font-size: .72rem;
    text-transform: uppercase;
    letter-spacing: .04em;
    flex-shrink: 0;
    min-width: 130px;
}
.detail-value { color: #2e2e3a; font-weight: 500; text-align: right; }

.id-card {
    position: relative;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(67,56,202,.22);
    min-height: 160px;
}
.id-card-bg {
    position: absolute;
    inset: 0;
    background: linear-gradient(110deg, #0f0c29 0%, #302b63 45%, #24243e 100%);
    z-index: 0;
}
.id-card-bg::before {
    content:'';
    position:absolute;
    top:-60px; right:-60px;
    width:260px; height:260px;
    border-radius:50%;
    background: radial-gradient(circle, rgba(105,108,255,.25) 0%, transparent 70%);
}
.id-card-bg::after {
    content:'';
    position:absolute;
    bottom:-80px; left:20%;
    width:320px; height:320px;
    border-radius:50%;
    background: radial-gradient(circle, rgba(40,199,111,.12) 0%, transparent 65%);
}
.id-card-accent {
    position:absolute;
    top:0; left:0; right:0;
    height:4px;
    background: linear-gradient(90deg, #696cff, #28c76f, #ff6b35);
    z-index:1;
}
.id-card-inner {
    position: relative;
    z-index: 2;
    padding: 1.4rem 1.6rem 1.2rem;
}

.id-card-left {
    display: flex;
    align-items: center;
    gap: 1.1rem;
    flex: 1;
    min-width: 0;
}
.id-card-avatar {
    width: 72px; height: 72px;
    border-radius: 14px;
    object-fit: cover;
    border: 2.5px solid rgba(255,255,255,.25);
    box-shadow: 0 4px 16px rgba(0,0,0,.35);
    flex-shrink: 0;
}
.id-card-avatar-initials {
    width: 72px; height: 72px;
    border-radius: 14px;
    background: linear-gradient(135deg, rgba(105,108,255,.5), rgba(138,132,255,.4));
    border: 2.5px solid rgba(255,255,255,.2);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.6rem; font-weight: 900; color: #fff;
    box-shadow: 0 4px 16px rgba(0,0,0,.25);
    flex-shrink: 0;
    letter-spacing: -.03em;
}
.id-card-name {
    font-size: 1.15rem;
    font-weight: 800;
    color: #fff;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 240px;
}
.id-card-dept {
    font-size: .75rem;
    color: rgba(255,255,255,.55);
    margin-top: 3px;
    font-weight: 500;
}
.id-card-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: .68rem;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 20px;
    margin-top: 6px;
    letter-spacing: .03em;
}
.id-card-status-pill.active {
    background: rgba(40,199,111,.2);
    color: #4ade80;
    border: 1px solid rgba(40,199,111,.35);
}
.id-card-status-pill.terminated {
    background: rgba(234,84,85,.15);
    color: #fca5a5;
    border: 1px solid rgba(234,84,85,.3);
}
.id-card-status-pill .dot {
    width: 6px; height: 6px;
    border-radius: 50%;
}
.id-card-status-pill.active .dot  { background: #4ade80; }
.id-card-status-pill.terminated .dot { background: #fca5a5; }

.id-card-right {
    text-align: right;
    flex-shrink: 0;
    padding-left: 1rem;
}
.id-card-num {
    font-size: 1.8rem;
    font-weight: 900;
    color: #fff;
    line-height: 1;
    letter-spacing: -.03em;
    text-shadow: 0 2px 12px rgba(0,0,0,.4);
}
.id-card-num-label {
    font-size: .6rem;
    font-weight: 700;
    letter-spacing: .14em;
    text-transform: uppercase;
    color: rgba(255,255,255,.4);
    margin-top: 2px;
}

.id-card-divider {
    border: none;
    border-top: 1px solid rgba(255,255,255,.1);
    margin: .9rem 0 .8rem;
}

.id-card-fields {
    display: flex;
    gap: 0;
    flex-wrap: wrap;
}
.id-card-field {
    flex: 1;
    min-width: 100px;
    padding: 0 .8rem 0 0;
}
.id-card-field:last-child { padding-right: 0; }
.id-card-field-label {
    font-size: .58rem;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: rgba(255,255,255,.38);
    margin-bottom: 3px;
}
.id-card-field-value {
    font-size: .8rem;
    font-weight: 600;
    color: rgba(255,255,255,.88);
    line-height: 1.3;
}
.id-card-school-tag {
    position: absolute;
    top: 14px;
    right: 1.6rem;
    font-size: .58rem;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: rgba(255,255,255,.3);
    z-index: 3;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <a href="<?= base_url('mws-manage-staff') ?>" class="btn btn-label-secondary btn-sm">
            <i class="ti tabler-arrow-left me-1"></i> Back to List
        </a>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= base_url('mws-print-staff/' . $staff['staff_id']) ?>?print=true" target="_blank" class="btn btn-label-primary btn-sm">
                <i class="ti tabler-printer me-1"></i> Print Profile
            </a>
            <button onclick="openEditModal()" class="btn btn-primary btn-sm">
                <i class="ti tabler-edit me-1"></i> Edit Staff
            </button>
        </div>
    </div>

    <div class="row g-4">

        <!-- Left: Profile Summary -->
        <div class="col-lg-4 col-12">
            <div class="card profile-card">
                <div class="profile-header">
                    <div class="profile-avatar-wrap">
                        <?php if (! empty($staff['profile_pic'])) : ?>
                            <img src="<?= base_url('public/uploads/staff/' . $staff['profile_pic']) ?>"
                                 class="profile-avatar" alt="<?= esc($staff['full_name']) ?>">
                        <?php else : ?>
                            <div class="profile-avatar-initials">
                                <?= strtoupper(substr($staff['full_name'], 0, 2)) ?>
                            </div>
                        <?php endif ?>
                    </div>
                    <div class="text-end">
                        <?php 
                        $statusColors = ['Active' => 'success', 'Inactive' => 'secondary', 'Terminated' => 'danger', 'On Leave' => 'warning'];
                        $badgeColor = $statusColors[$staff['status']] ?? 'secondary';
                        ?>
                        <span class="badge bg-<?= $badgeColor ?> px-3 py-1" style="font-size:.72rem;"><?= esc($staff['status']) ?></span>
                    </div>
                </div>
                <div class="profile-body">
                    <p class="profile-name mb-0"><?= esc($staff['full_name']) ?></p>
                    <p class="profile-emp mb-3"><?= esc($staff['emp_num']) ?></p>

                    <div class="detail-row">
                        <span class="detail-label">Designation</span>
                        <span class="detail-value fw-bold text-primary"><?= esc($staff['desig_name'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Department</span>
                        <span class="detail-value"><?= esc($staff['dept_name'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Joining Date</span>
                        <span class="detail-value"><?= esc($staff['joining_date']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Phone</span>
                        <span class="detail-value"><?= esc($staff['phone'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">WhatsApp</span>
                        <span class="detail-value"><?= esc($staff['whatsapp_num'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Email</span>
                        <span class="detail-value" style="font-size: .75rem;"><?= esc($staff['email'] ?? '—') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Detailed Sections -->
        <div class="col-lg-8 col-12">
            <div class="row g-3">

                <!-- ID Card Banner -->
                <div class="col-12">
                    <div class="id-card">
                        <div class="id-card-bg"></div>
                        <div class="id-card-accent"></div>
                        <div class="id-card-school-tag">
                            <i class="ti tabler-building-school me-1"></i>Staff Identity Card
                        </div>
                        <div class="id-card-inner">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div class="id-card-left">
                                    <?php if (! empty($staff['profile_pic'])) : ?>
                                        <img src="<?= base_url('public/uploads/staff/' . $staff['profile_pic']) ?>"
                                             class="id-card-avatar" alt="">
                                    <?php else : ?>
                                        <div class="id-card-avatar-initials"><?= strtoupper(substr($staff['full_name'], 0, 2)) ?></div>
                                    <?php endif ?>
                                    <div style="min-width:0;">
                                        <div class="id-card-name"><?= esc($staff['full_name']) ?></div>
                                        <div class="id-card-dept"><?= esc($staff['dept_name'] ?? '—') ?></div>
                                        <span class="id-card-status-pill <?= $staff['status'] == 'Active' ? 'active' : 'terminated' ?>">
                                            <span class="dot"></span><?= esc($staff['status']) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="id-card-right">
                                    <div class="id-card-num"><?= esc($staff['emp_num']) ?></div>
                                    <div class="id-card-num-label">Employee #</div>
                                </div>
                            </div>
                            <hr class="id-card-divider">
                            <div class="id-card-fields">
                                <div class="id-card-field">
                                    <div class="id-card-field-label">CNIC</div>
                                    <div class="id-card-field-value"><?= esc($staff['cnic'] ?? '—') ?></div>
                                </div>
                                <div class="id-card-field">
                                    <div class="id-card-field-label">Gender</div>
                                    <div class="id-card-field-value"><?= esc($staff['gender']) ?></div>
                                </div>
                                <div class="id-card-field">
                                    <div class="id-card-field-label">Father Name</div>
                                    <div class="id-card-field-value"><?= esc($staff['father_name'] ?? '—') ?></div>
                                </div>
                                <div class="id-card-field">
                                    <div class="id-card-field-label">City</div>
                                    <div class="id-card-field-value"><?= esc($staff['city_name'] ?? '—') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Personal Info -->
                <div class="col-md-6 col-12">
                    <div class="card section-card h-100">
                        <div class="card-header">
                            <h6><i class="ti tabler-user me-2"></i>Personal Details</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="detail-row">
                                <span class="detail-label">Date of Birth</span>
                                <span class="detail-value"><?= esc($staff['date_birth'] ?? '—') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Religion</span>
                                <span class="detail-value"><?= esc($staff['religion']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Qualification</span>
                                <span class="detail-value"><?= esc($staff['qualification'] ?? '—') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Experience</span>
                                <span class="detail-value"><?= esc($staff['experience'] ?? '—') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Salary Info -->
                <div class="col-md-6 col-12">
                    <div class="card section-card h-100">
                        <div class="card-header">
                            <h6><i class="ti tabler-cash me-2"></i>Salary Structure</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="detail-row">
                                <span class="detail-label">Basic Salary</span>
                                <span class="detail-value fw-bold">Rs. <?= number_format($staff['basic_salary']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Allowances</span>
                                <span class="detail-value text-success">+ Rs. <?= number_format($staff['allowances']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Deductions</span>
                                <span class="detail-value text-danger">- Rs. <?= number_format($staff['deductions']) ?></span>
                            </div>
                            <div class="detail-row" style="border-top: 1px solid #ddd; margin-top: 4px; padding-top: 8px;">
                                <span class="detail-label fw-bold">Net Salary</span>
                                <span class="detail-value fw-bold text-primary" style="font-size: 1.1rem;">
                                    Rs. <?= number_format($staff['basic_salary'] + $staff['allowances'] - $staff['deductions']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bank Info -->
                <div class="col-md-6 col-12">
                    <div class="card section-card h-100">
                        <div class="card-header">
                            <h6><i class="ti tabler-building-bank me-2"></i>Bank Details</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="detail-row">
                                <span class="detail-label">Bank Name</span>
                                <span class="detail-value"><?= esc($staff['bank_name'] ?? '—') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Account #</span>
                                <span class="detail-value"><?= esc($staff['bank_account'] ?? '—') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Address & Remarks -->
                <div class="col-md-6 col-12">
                    <div class="card section-card h-100">
                        <div class="card-header">
                            <h6><i class="ti tabler-map-pin me-2"></i>Address &amp; Remarks</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="detail-row">
                                <span class="detail-label">Address</span>
                                <span class="detail-value" style="font-size: .75rem;"><?= esc($staff['address'] ?? '—') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Remarks</span>
                                <span class="detail-value"><?= esc($staff['remarks'] ?? '—') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- ══ Edit Staff Modal ══════════════════════════════════════════════════ -->
<div class="modal fade" id="staffModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:18px;border:none;">
            <div class="modal-header border-0 py-3 px-4"
                 style="background:linear-gradient(135deg,#696cff,#9b99ff);border-radius:18px 18px 0 0;">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:32px;height:32px;border-radius:10px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;">
                        <i class="ti tabler-edit text-white"></i>
                    </div>
                    <h6 class="text-white fw-bold mb-0">Edit Staff — <?= esc($staff['full_name']) ?></h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="sm_staff_id" value="<?= $staff['staff_id'] ?>">
                <div id="staffModalAlert" style="display:none;margin-bottom:12px;"></div>

                <!-- Personal Info -->
                <div class="modal-section-header"><i class="ti tabler-user"></i> Personal Information</div>
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-2 d-flex flex-column align-items-center gap-1">
                        <div id="smPicWrap" onclick="document.getElementById('sm_pic_input').click()" title="Click to upload"
                             style="width:96px;height:96px;border-radius:50%;cursor:pointer;overflow:hidden;border:3px dashed #c0c3ff;background:#f4f5ff;display:flex;align-items:center;justify-content:center;">
                            <div id="smPicPreview" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                                <?php if (!empty($staff['profile_pic'])): ?>
                                <img src="<?= base_url('public/uploads/staff/'.$staff['profile_pic']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                                <?php else: ?>
                                <i class="ti tabler-user-circle" style="font-size:2.2rem;color:#696cff;"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                        <input type="file" id="sm_pic_input" accept="image/*" style="display:none;" onchange="smPreviewPic(this)">
                        <small class="text-muted text-center" style="font-size:.68rem;">Click to upload<br>Max 2MB</small>
                    </div>
                    <div class="col-12 col-md-10">
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Employee #</label>
                                <input type="text" id="sm_emp_num" class="form-control form-control-sm"
                                       value="<?= esc($staff['emp_num']) ?>" readonly
                                       style="background:#f4f5ff;color:#696cff;font-weight:700;cursor:default;">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Full Name <span class="text-danger">*</span></label>
                                <input type="text" id="sm_full_name" class="form-control form-control-sm" value="<?= esc($staff['full_name']) ?>">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Father's Name</label>
                                <input type="text" id="sm_father_name" class="form-control form-control-sm" value="<?= esc($staff['father_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Gender</label>
                                <select id="sm_gender" class="form-select form-select-sm">
                                    <?php foreach ($genders as $g): ?>
                                    <option <?= $staff['gender']==$g?'selected':'' ?>><?= $g ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Date of Birth</label>
                                <input type="date" id="sm_date_birth" class="form-control form-control-sm" value="<?= esc($staff['date_birth'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">CNIC</label>
                                <input type="text" id="sm_cnic" class="form-control form-control-sm"
                                       value="<?= esc($staff['cnic'] ?? '') ?>" placeholder="12345-1234567-1" maxlength="15" inputmode="numeric">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Religion</label>
                                <select id="sm_religion" class="form-select form-select-sm">
                                    <?php foreach ($religions as $r): ?>
                                    <option <?= ($staff['religion']??'')==$r?'selected':'' ?>><?= $r ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold" style="font-size:.77rem;">Joining Date <span class="text-danger">*</span></label>
                                <input type="date" id="sm_joining_date" class="form-control form-control-sm" value="<?= esc($staff['joining_date'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Position & Role -->
                <div style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:9px;background:#f4f5ff;border-left:3px solid #696cff;margin-bottom:14px;font-size:.82rem;font-weight:700;color:#444;">
                    <i class="ti tabler-building" style="color:#696cff;"></i> Position & Role
                </div>
                <div class="row g-2 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Department</label>
                        <select id="sm_dept_id" class="form-select form-select-sm" onchange="loadDesignations(this.value,'')">
                            <option value="">— Select Department —</option>
                            <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['dept_id'] ?>" <?= ($staff['dept_id']??'')==$d['dept_id']?'selected':'' ?>>
                                <?= esc($d['dept_name']) ?>
                            </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Designation</label>
                        <select id="sm_desig_id" class="form-select form-select-sm">
                            <option value="">— Loading... —</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Qualification</label>
                        <input type="text" id="sm_qualification" class="form-control form-control-sm" value="<?= esc($staff['qualification'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Experience (yrs)</label>
                        <input type="number" id="sm_experience" class="form-control form-control-sm" value="<?= esc($staff['experience'] ?? 0) ?>" min="0" max="50" step="0.5">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Status</label>
                        <select id="sm_status" class="form-select form-select-sm">
                            <?php foreach ($statuses as $s): ?>
                            <option <?= ($staff['status']??'')==$s?'selected':'' ?>><?= $s ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                </div>

                <!-- Contact -->
                <div style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:9px;background:#f4f5ff;border-left:3px solid #696cff;margin-bottom:14px;font-size:.82rem;font-weight:700;color:#444;">
                    <i class="ti tabler-phone" style="color:#696cff;"></i> Contact Information
                </div>
                <div class="row g-2 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Phone</label>
                        <input type="text" id="sm_phone" class="form-control form-control-sm" value="<?= esc($staff['phone'] ?? '') ?>" placeholder="0334-7777104" inputmode="numeric">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">WhatsApp</label>
                        <input type="text" id="sm_whatsapp" class="form-control form-control-sm" value="<?= esc($staff['whatsapp_num'] ?? '') ?>" placeholder="0334-7777104" inputmode="numeric">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Email</label>
                        <input type="email" id="sm_email" class="form-control form-control-sm" value="<?= esc($staff['email'] ?? '') ?>" placeholder="staff@school.com">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">City</label>
                        <select id="sm_city_id" class="form-select form-select-sm">
                            <option value="">— Select City —</option>
                            <?php foreach ($cities as $c): ?>
                            <option value="<?= $c['city_id'] ?>" <?= ($staff['city_id']??'')==$c['city_id']?'selected':'' ?>>
                                <?= esc($c['city_name']) ?>
                            </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Address</label>
                        <input type="text" id="sm_address" class="form-control form-control-sm" value="<?= esc($staff['address'] ?? '') ?>">
                    </div>
                </div>

                <!-- Salary & Bank -->
                <div style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:9px;background:#f4f5ff;border-left:3px solid #696cff;margin-bottom:14px;font-size:.82rem;font-weight:700;color:#444;">
                    <i class="ti tabler-cash" style="color:#696cff;"></i> Salary & Bank Details
                </div>
                <div class="row g-2 mb-4">
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Basic Salary (Rs.)</label>
                        <input type="number" id="sm_basic_salary" class="form-control form-control-sm" value="<?= esc($staff['basic_salary'] ?? 0) ?>" min="0" step="100" oninput="calcNetSalary()">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Allowances (Rs.)</label>
                        <input type="number" id="sm_allowances" class="form-control form-control-sm" value="<?= esc($staff['allowances'] ?? 0) ?>" min="0" step="100" oninput="calcNetSalary()">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Deductions (Rs.)</label>
                        <input type="number" id="sm_deductions" class="form-control form-control-sm" value="<?= esc($staff['deductions'] ?? 0) ?>" min="0" step="100" oninput="calcNetSalary()">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div style="padding:8px 14px;border-radius:10px;background:#f4f5ff;border:1.5px solid #e0e0ff;width:100%;text-align:center;">
                            <div style="font-size:.68rem;color:#888;margin-bottom:2px;">Net Salary</div>
                            <div id="sm_net_salary" class="fw-bold" style="font-size:1rem;color:#28c76f;">Rs. 0</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Bank Name</label>
                        <input type="text" id="sm_bank_name" class="form-control form-control-sm" value="<?= esc($staff['bank_name'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Account #</label>
                        <input type="text" id="sm_bank_account" class="form-control form-control-sm" value="<?= esc($staff['bank_account'] ?? '') ?>">
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.77rem;">Remarks</label>
                        <textarea id="sm_remarks" class="form-control form-control-sm" rows="2"><?= esc($staff['remarks'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 gap-2">
                <button type="button" class="btn btn-light btn-sm px-4" data-bs-dismiss="modal">
                    <i class="ti tabler-x me-1"></i>Cancel
                </button>
                <button type="button" class="btn btn-primary btn-sm px-4" onclick="saveStaff(this)">
                    <i class="ti tabler-device-floppy me-1"></i>Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<style>
.field-error { border-color:#ea5455 !important;box-shadow:0 0 0 2px rgba(234,84,85,.15) !important; }
.field-error-msg { color:#ea5455;font-size:.70rem;margin-top:3px;display:flex;align-items:center;gap:3px;font-weight:600; }
.field-error-msg::before { content:"⚠"; }
</style>
<script <?= csp_script_nonce() ?>>
var CSRF_HASH    = '<?= csrf_hash() ?>';
var NEXT_EMP_NUM = '<?= esc($staff['emp_num']) ?>';

// Auto-load designations on page ready, pre-select staff's designation
document.addEventListener('DOMContentLoaded', function () {
    var deptId  = '<?= $staff['dept_id'] ?? '' ?>';
    var desigId = '<?= $staff['desig_id'] ?? '' ?>';
    if (deptId) loadDesignations(deptId, desigId);
    calcNetSalary();

    // Phone/WhatsApp masking
    function applyPhoneMask(input) {
        if (!input) return;
        input.addEventListener('input', function () {
            var digits = this.value.replace(/\D/g, '');
            if (digits.length > 11) digits = digits.slice(0, 11);
            this.value = digits.length <= 4 ? digits : digits.slice(0,4) + '-' + digits.slice(4);
        });
    }
    applyPhoneMask(document.getElementById('sm_phone'));
    applyPhoneMask(document.getElementById('sm_whatsapp'));

    // CNIC masking
    var cnicEl = document.getElementById('sm_cnic');
    if (cnicEl) {
        cnicEl.addEventListener('input', function () {
            var d = this.value.replace(/\D/g,'');
            if (d.length > 13) d = d.slice(0,13);
            if (d.length <= 5) this.value = d;
            else if (d.length <= 12) this.value = d.slice(0,5)+'-'+d.slice(5);
            else this.value = d.slice(0,5)+'-'+d.slice(5,12)+'-'+d.slice(12);
        });
    }
});

function openEditModal() {
    calcNetSalary();
    new bootstrap.Modal(document.getElementById('staffModal')).show();
}

function clearErrors() {
    document.querySelectorAll('.field-error').forEach(function(e){ e.classList.remove('field-error'); });
    document.querySelectorAll('.field-error-msg').forEach(function(e){ e.remove(); });
}

function fieldError(id, msg) {
    var el = document.getElementById(id);
    if (!el) return;
    el.classList.add('field-error');
    var old = el.parentNode.querySelector('.field-error-msg');
    if (old) old.remove();
    var div = document.createElement('div');
    div.className = 'field-error-msg';
    div.textContent = msg;
    el.parentNode.appendChild(div);
}

function loadDesignations(deptId, selectedId) {
    var sel = document.getElementById('sm_desig_id');
    if (!deptId) { if(sel) sel.innerHTML='<option value="">— Select Designation —</option>'; return; }
    if (sel) sel.innerHTML = '<option>Loading...</option>';
    fetch(BASE_URL + 'mws-hr-get-designations?dept_id=' + deptId, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r){ return r.json(); })
    .then(function(r) {
        if (!sel) return;
        sel.innerHTML = '<option value="">— Select Designation —</option>';
        if (r.status && r.data && r.data.length) {
            r.data.forEach(function(d) {
                var o = document.createElement('option');
                o.value = d.desig_id;
                o.textContent = d.desig_name;
                if (String(d.desig_id) === String(selectedId)) o.selected = true;
                sel.appendChild(o);
            });
        }
    })
    .catch(function(){ if(sel) sel.innerHTML='<option value="">Failed to load</option>'; });
}

function calcNetSalary() {
    var b = parseFloat(document.getElementById('sm_basic_salary').value)||0;
    var a = parseFloat(document.getElementById('sm_allowances').value)||0;
    var d = parseFloat(document.getElementById('sm_deductions').value)||0;
    var el = document.getElementById('sm_net_salary');
    if (el) {
        var net = b + a - d;
        el.textContent = 'Rs. ' + net.toLocaleString('en-PK');
        el.style.color = net >= 0 ? '#28c76f' : '#ea5455';
    }
}

function smPreviewPic(input) {
    if (!input.files[0]) return;
    if (input.files[0].size > 2*1024*1024) { alert('Max 2MB'); input.value=''; return; }
    var r = new FileReader();
    r.onload = function(e) {
        document.getElementById('smPicPreview').innerHTML =
            '<img src="'+e.target.result+'" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">';
    };
    r.readAsDataURL(input.files[0]);
}

function saveStaff(btn) {
    clearErrors();
    var hasError = false;

    if (!document.getElementById('sm_full_name').value.trim()) {
        fieldError('sm_full_name', 'Full name is required');
        hasError = true;
    }
    if (!document.getElementById('sm_joining_date').value) {
        fieldError('sm_joining_date', 'Joining date is required');
        hasError = true;
    }
    var email = document.getElementById('sm_email').value.trim();
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
        fieldError('sm_email', 'Please enter a valid email address');
        hasError = true;
    }
    var cnic = document.getElementById('sm_cnic').value.trim();
    if (cnic && !/^\d{5}-\d{7}-\d{1}$/.test(cnic)) {
        fieldError('sm_cnic', 'CNIC format must be: 12345-1234567-1');
        hasError = true;
    }
    if (hasError) {
        var first = document.querySelector('.field-error');
        if (first) first.scrollIntoView({ behavior:'smooth', block:'center' });
        return;
    }

    var origHTML = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

    var fd = new FormData();
    var fields = [
        ['staff_id','sm_staff_id'],['emp_num','sm_emp_num'],['full_name','sm_full_name'],
        ['father_name','sm_father_name'],['gender','sm_gender'],['date_birth','sm_date_birth'],
        ['joining_date','sm_joining_date'],['cnic','sm_cnic'],['religion','sm_religion'],
        ['dept_id','sm_dept_id'],['desig_id','sm_desig_id'],['status','sm_status'],
        ['phone','sm_phone'],['whatsapp_num','sm_whatsapp'],['email','sm_email'],
        ['address','sm_address'],['city_id','sm_city_id'],['qualification','sm_qualification'],
        ['experience','sm_experience'],['basic_salary','sm_basic_salary'],
        ['allowances','sm_allowances'],['deductions','sm_deductions'],
        ['bank_name','sm_bank_name'],['bank_account','sm_bank_account'],['remarks','sm_remarks']
    ];
    fields.forEach(function(p){ var el=document.getElementById(p[1]); fd.append(p[0], el?el.value:''); });

    var pic = document.getElementById('sm_pic_input');
    if (pic && pic.files[0]) fd.append('profile_pic', pic.files[0]);
    fd.append(CSRF_NAME, CSRF_HASH);

    fetch(BASE_URL + 'mws-hr-save-staff', {
        method:'POST', body:fd, credentials:'same-origin',
        headers:{ 'X-Requested-With':'XMLHttpRequest' }
    })
    .then(function(r){ return r.json(); })
    .then(function(r) {
        btn.disabled = false;
        btn.innerHTML = origHTML;
        if (r.csrf) CSRF_HASH = r.csrf;
        if (r.status) {
            Swal.fire({ toast:true, position:'top-end', icon:'success',
                title: r.message || 'Staff updated successfully.', timer:2000, showConfirmButton:false });
            setTimeout(function(){ location.reload(); }, 1200);
        } else {
            Swal.fire({ toast:true, position:'top-end', icon:'error',
                title: r.message || 'Could not save.', timer:3000, showConfirmButton:false });
        }
    })
    .catch(function(err) {
        btn.disabled = false;
        btn.innerHTML = origHTML;
        Swal.fire({ toast:true, position:'top-end', icon:'error', title:'Server error: '+err.message, timer:3000, showConfirmButton:false });
    });
}
</script>
<?= $this->endSection() ?>