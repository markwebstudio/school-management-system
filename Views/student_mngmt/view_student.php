<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/bs-stepper/bs-stepper.css') ?>
    <?= link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css') ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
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
.profile-reg   { font-size: .82rem; color: #8d8d9f; }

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

.fee-badge {
    display: inline-flex; align-items: center; gap: 4px;
    background: #f0f0ff; color: #696cff;
    font-size: .72rem; font-weight: 700;
    padding: 3px 10px; border-radius: 20px;
    border: 1px solid #dcdcff;
}
.pic-thumb {
    width: 70px; height: 70px;
    border-radius: 10px;
    object-fit: cover;
    border: 2px solid #e8e8f8;
    cursor: pointer;
    transition: transform .2s;
}
.pic-thumb:hover { transform: scale(1.05); }

/* -- Siblings cards — FIX #5 & #7 -- */
.sibling-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 1px 8px rgba(105,108,255,.08);
    transition: box-shadow .2s, transform .2s;
    cursor: pointer;
    text-decoration: none;
    color: inherit;
    display: block;
}
.sibling-card:hover {
    box-shadow: 0 4px 18px rgba(105,108,255,.18);
    transform: translateY(-2px);
    text-decoration: none;
    color: inherit;
}
.sibling-avatar {
    width: 44px; height: 44px; border-radius: 50%;
    object-fit: cover; border: 2px solid #eeeeff; flex-shrink: 0;
}
.sibling-initials {
    width: 44px; height: 44px; border-radius: 50%;
    background: linear-gradient(135deg,#696cff,#8a84ff);
    color: #fff; font-size: 1.1rem; font-weight: 700;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.sibling-fee-zero { background: #fff3e0; color: #e65c00; }

/* -- Student ID Card — banner style -- */
.id-card {
    position: relative;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(67,56,202,.22);
    min-height: 160px;
}
/* Dark gradient banner background */
.id-card-bg {
    position: absolute;
    inset: 0;
    background: linear-gradient(110deg, #0f0c29 0%, #302b63 45%, #24243e 100%);
    z-index: 0;
}
/* Decorative circles */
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
/* Thin accent bar at top */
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

/* Left section */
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
.id-card-class {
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
.id-card-status-pill.withdrawn {
    background: rgba(234,84,85,.15);
    color: #fca5a5;
    border: 1px solid rgba(234,84,85,.3);
}
.id-card-status-pill .dot {
    width: 6px; height: 6px;
    border-radius: 50%;
}
.id-card-status-pill.active .dot  { background: #4ade80; animation: pulse-dot 2s infinite; }
.id-card-status-pill.withdrawn .dot { background: #fca5a5; }

/* Right section — large ID number */
.id-card-right {
    text-align: right;
    flex-shrink: 0;
    padding-left: 1rem;
}
.id-card-num {
    font-size: 2.6rem;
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

/* Divider */
.id-card-divider {
    border: none;
    border-top: 1px solid rgba(255,255,255,.1);
    margin: .9rem 0 .8rem;
}

/* Bottom fields row */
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
/* School logo area top-right corner */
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

/* -- Modal: Image preview boxes ---------------------------------------------- */
.img-preview-box {
    height: 68px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1.5px dashed #d0d0e8;
    border-radius: 8px;
    background: #f8f8fc;
    overflow: hidden;
}
.img-preview-box img {
    max-height: 56px;
    max-width: 100%;
    object-fit: contain;
    cursor: pointer;
}

/* -- Modal: Section heading --------------------------------------------------- */
.section-heading {
    font-size: .68rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #a5a5b8;
    padding-bottom: .4rem;
    border-bottom: 1px solid #f0f0f8;
    margin: .75rem 0 .75rem;
}
.content > .section-heading:first-child,
.content > p.section-heading:first-child { margin-top: 0; }

/* -- Modal: Fee table -------------------------------------------------------- */
#feeTableWrapper table {
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid #e0e0f0;
}
#feeTableWrapper thead th {
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    padding: 12px 14px;
    border: none;
    white-space: nowrap;
}
#feeTableWrapper tbody tr.fee-row { transition: background .15s; }
#feeTableWrapper tbody tr.fee-row:hover { background: #f8f8ff; }
#feeTableWrapper tbody td {
    padding: 10px 12px;
    vertical-align: middle;
    border-color: #f0f0f8;
    font-size: .85rem;
}
.fee-display-cell {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #f8f8fc;
    border: 1px solid #e8e8f8;
    border-radius: 7px;
    padding: 6px 10px;
    min-width: 110px;
}
.fee-display-cell.actual-cell { background: #f0f0ff; border-color: #d0d0ff; }
.fee-currency { font-size: .72rem; font-weight: 700; color: #a5a5b8; flex-shrink: 0; }
.fee-amount-display { font-size: .9rem; font-weight: 600; color: #696cff; letter-spacing: .01em; }
.standard-display  { color: #2e2e3a; }
.fee-input-wrap {
    display: inline-flex;
    align-items: center;
    border: 1.5px solid #e0e0f0;
    border-radius: 7px;
    overflow: hidden;
    min-width: 110px;
    transition: border-color .15s;
}
.fee-input-wrap:focus-within {
    border-color: #696cff;
    box-shadow: 0 0 0 3px rgba(105,108,255,.1);
}
.fee-prefix, .fee-suffix {
    background: #f5f5ff;
    color: #696cff;
    font-size: .72rem;
    font-weight: 700;
    padding: 0 8px;
    height: 36px;
    display: flex;
    align-items: center;
    flex-shrink: 0;
    border-right: 1px solid #e0e0f0;
}
.fee-suffix { border-right: none; border-left: 1px solid #e0e0f0; }
.fee-input {
    border: none; outline: none;
    width: 70px; height: 36px;
    padding: 0 8px; font-size: .85rem; background: #fff;
}
.fee-input:read-only { background: #f8f8fc; color: #8d8d9f; cursor: default; }
.pct-wrap .fee-input { width: 55px; }
.fee-select {
    border: 1.5px solid #e0e0f0;
    border-radius: 7px;
    height: 36px; padding: 0 8px;
    font-size: .82rem; color: #555; background: #fff;
    min-width: 130px; transition: border-color .15s;
}
.fee-select:focus { border-color: #696cff; box-shadow: 0 0 0 3px rgba(105,108,255,.1); outline: none; }
#feeTableWrapper tfoot td { padding: 12px 14px; font-size: .85rem; border-top: 2px solid #e0e0f0; }
#feeTableWrapper tfoot .total-label { font-size: .68rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #a5a5b8; }
.fee-summary-card { border-radius: 10px; padding: 1rem 1.25rem; text-align: center; }
.fee-summary-card .fee-summary-label { font-size: .68rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: #a5a5b8; display: block; margin-bottom: 4px; }
.fee-summary-card .fee-summary-value { font-size: 1.2rem; font-weight: 800; letter-spacing: -.01em; }

/* -- Modal: Stepper override ------------------------------------------------- */
#wizard-create-app .bs-stepper-content .content { padding-top: 0 !important; }
#wizard-create-app .bs-stepper-content { padding-top: 0 !important; }
.step.step-completed .bs-stepper-circle { background: #28c76f !important; border-color: #28c76f !important; }
.step-inline-error { animation: fadeInDown .2s ease; }
@keyframes fadeInDown { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:translateY(0); } }

/* -- Modal: Student action buttons ------------------------------------------ */
.student-actions { display:flex; gap:6px; margin-top:12px; padding-top:10px; border-top:1px solid #f0f0f8; }
.btn-action { display:inline-flex; align-items:center; justify-content:center; height:32px; border-radius:8px; font-size:.78rem; font-weight:600; letter-spacing:.02em; transition:all .18s; border:1.5px solid transparent; cursor:pointer; white-space:nowrap; text-decoration:none; }
.btn-view { width:32px; flex-shrink:0; background:#f0f0ff; border-color:#dcdcff; color:#696cff; }
.btn-view:hover { background:#696cff; border-color:#696cff; color:#fff; transform:translateY(-1px); box-shadow:0 3px 8px rgba(105,108,255,.35); }
.btn-edit { flex:1; background:#696cff; border-color:#696cff; color:#fff; gap:5px; }
.btn-edit:hover { background:#575ff4; border-color:#575ff4; transform:translateY(-1px); box-shadow:0 3px 8px rgba(105,108,255,.35); }
.btn-withdraw { flex:1; background:#fff; border-color:#ea5455; color:#ea5455; gap:5px; }
.btn-withdraw:hover { background:#ea5455; border-color:#ea5455; color:#fff; transform:translateY(-1px); box-shadow:0 3px 8px rgba(234,84,85,.3); }
.btn-reactivate { flex:1; background:#fff; border-color:#28c76f; color:#28c76f; gap:5px; }
.btn-reactivate:hover { background:#28c76f; border-color:#28c76f; color:#fff; transform:translateY(-1px); box-shadow:0 3px 8px rgba(40,199,111,.3); }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Top action bar -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <a href="javascript:history.back()" class="btn btn-label-secondary btn-sm">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button"
               onclick="openWelcomeLetterPopup()"
               class="btn btn-sm"
               style="background:linear-gradient(135deg,#0f1f3d,#1a2e52);color:#c9a84c;border:1.5px solid rgba(201,168,76,.4);">
                <i class="ti tabler-mail-opened me-1"></i> Welcome Letter
            </button>
            <a href="<?= base_url('mws-student-inquiry/card/' . $student['student_id']) ?>"
               target="_blank"
               class="btn btn-warning btn-sm">
                <i class="ti tabler-id me-1"></i> ID Card
            </a>
            <a href="<?= base_url('mws-student-inquiry/print/' . $student['student_id'] . '?mode=pdf') ?>"
               target="_blank"
               class="btn btn-danger btn-sm">
                <i class="ti tabler-file-type-pdf me-1"></i> Download PDF
            </a>
            <a href="<?= base_url('mws-student-inquiry/print/' . $student['student_id'] . '?mode=bw') ?>"
               target="_blank"
               class="btn btn-secondary btn-sm">
                <i class="ti tabler-printer me-1"></i> B&amp;W Print
            </a>
            <button type="button" class="btn btn-primary btn-sm"
                    onclick="openEditModal(<?= $student['student_id'] ?>)">
                <i class="ti tabler-edit me-1"></i> Edit Student
            </button>
        </div>
    </div>

    <?php if ($student['st_status'] == 0) : ?>
    <!-- -- Withdrawn student alert ------------------------------------------- -->
    <div class="alert mb-4 p-0 border-0 overflow-hidden"
         style="border-radius:12px;box-shadow:0 4px 16px rgba(234,84,85,.2);">
        <div style="background:linear-gradient(135deg,#ea5455,#ff6b6b);padding:14px 20px;"
             class="d-flex align-items-center gap-3">
            <div style="width:48px;height:48px;border-radius:50%;background:rgba(255,255,255,.2);
                        display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="ti tabler-user-off" style="font-size:1.4rem;color:#fff;"></i>
            </div>
            <div class="flex-grow-1">
                <div class="fw-bold text-white" style="font-size:.95rem;">
                    <i class="fas fa-exclamation-triangle me-1"></i>This student has been withdrawn
                </div>
                <div style="color:rgba(255,255,255,.85);font-size:.8rem;margin-top:2px;">
                    <?php if ($student['disch_date'] && $student['disch_date'] !== '0000-00-00') : ?>
                        Withdrawn on <strong><?= esc($student['disch_date']) ?></strong>
                        <?php if ($student['disch_reason']) : ?>
                            &nbsp;·&nbsp; <?= esc($student['disch_reason']) ?>
                        <?php endif ?>
                    <?php else : ?>
                        Withdrawal date not recorded.
                    <?php endif ?>
                </div>
            </div>
            <span style="background:rgba(255,255,255,.2);color:#fff;font-size:.72rem;
                         font-weight:700;padding:5px 14px;border-radius:20px;
                         border:1px solid rgba(255,255,255,.4);white-space:nowrap;">
                WITHDRAWN
            </span>
        </div>
    </div>
    <?php endif ?>

    <div class="row g-4">

        <!-- -- Left: Profile card -- -->
        <div class="col-lg-4 col-12">
            <div class="card profile-card">
                <div class="profile-header">
                    <div class="profile-avatar-wrap">
                        <?php if (! empty($student['student_pic'])) : ?>
                            <img src="<?= esc(view_image('student', $student['student_pic'])) ?>"
                                 class="profile-avatar" alt="<?= esc($student['student_name']) ?>">
                        <?php else : ?>
                            <div class="profile-avatar-initials">
                                <?= strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', trim($student['student_name']))))) ?>
                            </div>
                        <?php endif ?>
                    </div>
                    <div class="text-end">
                        <?php if ($student['st_status'] == 1) : ?>
                            <span class="badge bg-success px-3 py-1" style="font-size:.72rem;">Active</span>
                        <?php else : ?>
                            <span class="badge bg-danger px-3 py-1" style="font-size:.72rem;">Withdrawn</span>
                        <?php endif ?>
                    </div>
                </div>
                <div class="profile-body">
                    <p class="profile-name mb-0"><?= esc($student['student_name']) ?></p>
                    <p class="profile-reg mb-3"><?= esc($student['reg_num']) ?></p>

                    <div class="detail-row">
                        <span class="detail-label">Class</span>
                        <span class="detail-value"><?= esc($className) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Gender</span>
                        <span class="detail-value"><?= $student['gender_id'] == 1 ? 'Male' : 'Female' ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Date of Birth</span>
                        <span class="detail-value"><?= esc($student['date_birth'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Admission Date</span>
                        <span class="detail-value"><?= esc($student['admisn_date'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Religion</span>
                        <span class="detail-value"><?= esc($religions[$student['religion_id']] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">B-Form</span>
                        <span class="detail-value"><?= esc($student['b_form'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">WhatsApp</span>
                        <span class="detail-value"><?= esc($student['whatsapp_num'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">City</span>
                        <span class="detail-value"><?= esc($city_name ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Address</span>
                        <span class="detail-value"><?= esc($student['st_address'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Roll No.</span>
                        <span class="detail-value"><?= esc($student['roll_num'] ?? '—') ?></span>
                    </div>
                    <?php if ($student['st_status'] == 0) : ?>
                    <div class="detail-row">
                        <span class="detail-label">Withdrawal Date</span>
                        <span class="detail-value text-danger fw-semibold"><?= esc($student['disch_date'] ?? '—') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Withdrawal Reason</span>
                        <span class="detail-value text-danger"><?= esc($student['disch_reason'] ?? '—') ?></span>
                    </div>
                    <?php elseif (! empty($student['readmission_date'])) : ?>
                    <div class="detail-row">
                        <span class="detail-label">Re-Admission Date</span>
                        <span class="detail-value text-success fw-semibold"><?= esc($student['readmission_date']) ?></span>
                    </div>
                    <?php endif ?>

                    <div class="d-flex gap-2 mt-4">
                        <button type="button" class="btn btn-primary btn-sm flex-fill"
                                onclick="openEditModal(<?= $student['student_id'] ?>)">
                            <i class="ti tabler-edit me-1"></i> Edit Student
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- -- Right: Detail sections -- -->
        <div class="col-lg-8 col-12">
            <div class="row g-3">

                <!-- -- Student ID Card — banner style -- -->
                <div class="col-12">
                    <div class="id-card">
                        <div class="id-card-bg"></div>
                        <div class="id-card-accent"></div>

                        <!-- School tag top-right -->
                        <div class="id-card-school-tag">
                            <i class="ti tabler-building-school me-1"></i>Student Identity Card
                        </div>

                        <div class="id-card-inner">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">

                                <!-- Avatar + Name + Status -->
                                <div class="id-card-left">
                                    <?php if (! empty($student['student_pic'])) : ?>
                                        <img src="<?= esc(view_image('student', $student['student_pic'])) ?>"
                                             class="id-card-avatar" alt="<?= esc($student['student_name']) ?>">
                                    <?php else : ?>
                                        <div class="id-card-avatar-initials">
                                            <?= strtoupper(implode('', array_map(fn($w) => $w[0], array_filter(explode(' ', trim($student['student_name'])))))) ?>
                                        </div>
                                    <?php endif ?>
                                    <div style="min-width:0;">
                                        <div class="id-card-name"><?= esc($student['student_name']) ?></div>
                                        <div class="id-card-class"><?= esc($className) ?></div>
                                        <span class="id-card-status-pill <?= $student['st_status'] == 1 ? 'active' : 'withdrawn' ?>">
                                            <span class="dot"></span>
                                            <?= $student['st_status'] == 1 ? 'Active' : 'Withdrawn' ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- Big ID Number -->
                                <div class="id-card-right">
                                    <div class="id-card-num">#<?= str_pad($student['student_id'], 4, '0', STR_PAD_LEFT) ?></div>
                                    <div class="id-card-num-label">Student ID</div>
                                </div>

                            </div>

                            <hr class="id-card-divider">

                            <!-- Bottom info fields -->
                            <div class="id-card-fields">
                                <div class="id-card-field">
                                    <div class="id-card-field-label">Reg. Number</div>
                                    <div class="id-card-field-value"><?= esc($student['reg_num']) ?></div>
                                </div>
                                <div class="id-card-field">
                                    <div class="id-card-field-label">Admission Date</div>
                                    <div class="id-card-field-value"><?= esc($student['admisn_date'] ?? '—') ?></div>
                                </div>
                                <div class="id-card-field">
                                    <div class="id-card-field-label">Father Name</div>
                                    <div class="id-card-field-value"><?= esc($student['father_name'] ?? '—') ?></div>
                                </div>
                                <div class="id-card-field">
                                    <div class="id-card-field-label">Contact</div>
                                    <div class="id-card-field-value"><?= esc($student['fath_num'] ?? '—') ?></div>
                                </div>
                                <div class="id-card-field">
                                    <div class="id-card-field-label">City</div>
                                    <div class="id-card-field-value"><?= esc($city_name ?? '—') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Father Info -->
                <div class="col-md-6 col-12">
                    <div class="card section-card">
                        <div class="card-header">
                            <h6><i class="ti tabler-user me-2"></i>Father Information</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <?php if (! empty($student['fath_pic'])) : ?>
                                    <img src="<?= esc(view_image('parents', $student['fath_pic'])) ?>"
                                         class="pic-thumb" data-title="Father Picture"
                                         onclick="showPicPreview(this)">
                                <?php endif ?>
                                <div>
                                    <p class="mb-0 fw-bold"><?= esc($student['father_name'] ?? '—') ?></p>
                                    <small class="text-muted"><?= esc($student['fath_cnic'] ?? '') ?></small>
                                </div>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Contact</span>
                                <span class="detail-value"><?= esc($student['fath_num'] ?? '—') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Occupation</span>
                                <span class="detail-value"><?= esc($student['fath_occup'] ?? '—') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mother Info -->
                <div class="col-md-6 col-12">
                    <div class="card section-card">
                        <div class="card-header">
                            <h6><i class="ti tabler-user me-2"></i>Mother Information</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <?php if (! empty($student['moth_pic'])) : ?>
                                    <img src="<?= esc(view_image('parents', $student['moth_pic'])) ?>"
                                         class="pic-thumb" data-title="Mother Picture"
                                         onclick="showPicPreview(this)">
                                <?php endif ?>
                                <div>
                                    <p class="mb-0 fw-bold"><?= esc($student['mother_name'] ?? '—') ?></p>
                                    <small class="text-muted"><?= esc($student['moth_cnic'] ?? '') ?></small>
                                </div>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Contact</span>
                                <span class="detail-value"><?= esc($student['moth_num'] ?? '—') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Occupation</span>
                                <span class="detail-value"><?= esc($student['moth_occup'] ?? '—') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Guardian Info -->
                <div class="col-md-6 col-12">
                    <div class="card section-card">
                        <div class="card-header">
                            <h6><i class="ti tabler-users me-2"></i>Guardian Information</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <?php if (! empty($student['guard_pic'])) : ?>
                                    <img src="<?= esc(view_image('parents', $student['guard_pic'])) ?>"
                                         class="pic-thumb" data-title="Guardian Picture"
                                         onclick="showPicPreview(this)">
                                <?php endif ?>
                                <div>
                                    <p class="mb-0 fw-bold"><?= esc($student['guardian_name'] ?? '—') ?></p>
                                    <small class="text-muted"><?= esc($student['guard_cnic'] ?? '') ?></small>
                                </div>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Contact</span>
                                <span class="detail-value"><?= esc($student['guard_num'] ?? '—') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Family Address</span>
                                <span class="detail-value"><?= esc($student['family_add'] ?? '—') ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fee Info -->
                <div class="col-md-6 col-12">
                    <div class="card section-card">
                        <div class="card-header">
                            <h6><i class="ti tabler-cash me-2"></i>Fee Structure</h6>
                        </div>
                        <div class="card-body py-2">
                            <?php if (! empty($feeRows)) : ?>
                                <?php
                                $totalStd = 0; $totalDisc = 0; $totalAct = 0;
                                foreach ($feeRows as $fee) :
                                    $totalStd  += $fee['standard_fee'];
                                    $totalDisc += $fee['discount_amt'];
                                    $totalAct  += $fee['actual_fee'];
                                ?>
                                <div class="detail-row">
                                    <span class="detail-label"><?= esc($fee['ftype_name'] ?? 'Fee') ?></span>
                                    <span class="detail-value">
                                        <?php if ($fee['discount_amt'] > 0) : ?>
                                            <span class="text-muted text-decoration-line-through me-1" style="font-size:.75rem;">
                                                Rs.<?= number_format($fee['standard_fee']) ?>
                                            </span>
                                            <span class="text-success fw-bold">Rs.<?= number_format($fee['actual_fee']) ?></span>
                                        <?php else : ?>
                                            <span class="fw-semibold">Rs.<?= number_format($fee['standard_fee']) ?></span>
                                        <?php endif ?>
                                    </span>
                                </div>
                                <?php endforeach ?>
                                <div class="detail-row" style="border-top:2px solid #eeeeff;margin-top:4px;padding-top:8px;">
                                    <span class="detail-label fw-bold text-dark">Net Payable</span>
                                    <span class="fw-bold text-success">Rs.<?= number_format($totalAct) ?></span>
                                </div>
                            <?php else : ?>
                                <p class="text-muted text-center py-2 mb-0" style="font-size:.82rem;">No fee structure assigned.</p>
                            <?php endif ?>
                        </div>
                    </div>
                </div>

                <!-- Admission Test -->
                <div class="col-12">
                    <div class="card section-card">
                        <div class="card-header">
                            <h6><i class="ti tabler-file-pen me-2"></i>Admission Test &amp; Other Info</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="detail-row">
                                        <span class="detail-label">Previous School</span>
                                        <span class="detail-value"><?= esc($student['prev_school'] ?? '—') ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Test Marks</span>
                                        <span class="detail-value"><?= esc($student['test_marks'] ?? '—') ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Reference</span>
                                        <span class="detail-value"><?= esc($student['any_reference'] ?? '—') ?></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-row">
                                        <span class="detail-label">Heard About Us</span>
                                        <span class="detail-value"><?= esc($heardAbout[$student['heard_about_us']] ?? '—') ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Disability</span>
                                        <span class="detail-value"><?= esc($student['st_disability'] ?? '—') ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Remarks</span>
                                        <span class="detail-value"><?= esc($student['st_remarks'] ?? '—') ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /row -->
        </div><!-- /col-8 -->
    </div><!-- /row -->

    <!-- ----------------------------------------------------------------------
         FIX #5 & #7 — Siblings section + Family Fee Summary
         Shows all other children of the same family with their fee breakdown
         and a combined family total. Click any sibling card to view profile.
    ------------------------------------------------------------------------ -->
    <?php if (! empty($siblings)) : ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card section-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="mb-0">
                        <i class="ti tabler-users-group me-2"></i>
                        Family Members — Family Code #<?= esc($student['family_id']) ?>
                    </h6>
                    <span class="badge bg-label-primary" style="font-size:.75rem;">
                        <?= count($siblings) ?> sibling<?= count($siblings) > 1 ? 's' : '' ?>
                    </span>
                </div>
                <div class="card-body">

                    <!-- Sibling cards grid -->
                    <div class="row g-3 mb-4">
                        <?php foreach ($siblings as $sib) :
                            $sName    = $sib['student']['student_name'];
                            $sInitials = implode('', array_map(fn($w) => strtoupper($w[0]),
                                            array_slice(explode(' ', trim($sName)), 0, 2)));
                            $sActive  = $sib['student']['st_status'] == 1;
                        ?>
                        <div class="col-lg-3 col-md-4 col-sm-6 col-12">
                            <a href="<?= base_url('mws-student-inquiry/view/' . $sib['student']['student_id']) ?>"
                               class="sibling-card card h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <?php if (! empty($sib['student']['student_pic'])) : ?>
                                            <img src="<?= esc(view_image('student', $sib['student']['student_pic'])) ?>"
                                                 class="sibling-avatar" alt="">
                                        <?php else : ?>
                                            <div class="sibling-initials"><?= $sInitials ?></div>
                                        <?php endif ?>
                                        <div style="min-width:0;">
                                            <p class="mb-0 fw-bold text-truncate" style="font-size:.85rem;"><?= esc($sName) ?></p>
                                            <small class="text-muted"><?= esc($sib['student']['reg_num']) ?></small>
                                        </div>
                                    </div>
                                    <div class="detail-row" style="padding:.3rem 0;font-size:.78rem;">
                                        <span class="detail-label" style="min-width:60px;">Class</span>
                                        <span class="detail-value"><?= esc($sib['class_name']) ?></span>
                                    </div>
                                    <div class="detail-row" style="padding:.3rem 0;font-size:.78rem;border-bottom:none;">
                                        <span class="detail-label" style="min-width:60px;">Monthly Fee</span>
                                        <span class="<?= $sib['fee_total'] == 0 ? 'text-warning fw-bold' : 'text-success fw-bold' ?>" style="font-size:.82rem;">
                                            <?= $sib['fee_total'] > 0 ? 'Rs.' . number_format($sib['fee_total']) : 'Free / Null' ?>
                                        </span>
                                    </div>
                                    <div class="mt-2">
                                        <?php if ($sActive) : ?>
                                            <span class="badge bg-label-success" style="font-size:.65rem;">Active</span>
                                        <?php else : ?>
                                            <span class="badge bg-label-danger" style="font-size:.65rem;">Withdrawn</span>
                                        <?php endif ?>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <?php endforeach ?>
                    </div>

                    <!-- FIX #7 — Family fee structure combined table -->
                    <div class="card border" style="border-color:#eeeeff !important;">
                        <div class="card-header py-2" style="background:#f0f0ff;">
                            <h6 class="mb-0 text-primary" style="font-size:.78rem;">
                                <i class="ti tabler-table me-1"></i>
                                Combined Family Fee Summary
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0" style="font-size:.82rem;">
                                    <thead class="table-primary">
                                        <tr>
                                            <th>Student</th>
                                            <th>Class</th>
                                            <th>Status</th>
                                            <?php
                                            // Collect all unique fee type names across family
                                            $allFeeTypes = [];
                                            // Current student's fee types
                                            foreach ($feeRows as $f) {
                                                $allFeeTypes[$f['fee_type_id']] = $f['ftype_name'] ?? 'Fee';
                                            }
                                            // Siblings' fee types
                                            foreach ($siblings as $sib) {
                                                foreach ($sib['fee_rows'] as $f) {
                                                    $allFeeTypes[$f['fee_type_id']] = $f['ftype_name'] ?? 'Fee';
                                                }
                                            }
                                            ?>
                                            <?php foreach ($allFeeTypes as $ftId => $ftName) : ?>
                                            <th class="text-end"><?= esc($ftName) ?></th>
                                            <?php endforeach ?>
                                            <th class="text-end text-success fw-bold">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Helper: build fee map for a student's fee rows
                                        $buildFeeMap = function(array $rows): array {
                                            $map = [];
                                            foreach ($rows as $r) {
                                                $map[$r['fee_type_id']] = $r['actual_fee'];
                                            }
                                            return $map;
                                        };

                                        $columnTotals = array_fill_keys(array_keys($allFeeTypes), 0);
                                        $grandTotal   = 0;

                                        // -- Current student row --
                                        $curFeeMap   = $buildFeeMap($feeRows);
                                        $curRowTotal = array_sum($curFeeMap);
                                        $grandTotal += $curRowTotal;
                                        ?>
                                        <tr class="table-light fw-semibold">
                                            <td>
                                                <i class="ti tabler-star text-warning me-1" style="font-size:.7rem;"></i>
                                                <?= esc($student['student_name']) ?>
                                                <span class="badge bg-label-primary ms-1" style="font-size:.6rem;">Current</span>
                                            </td>
                                            <td><?= esc($className) ?></td>
                                            <td>
                                                <?php if ($student['st_status'] == 1) : ?>
                                                    <span class="badge bg-label-success" style="font-size:.65rem;">Active</span>
                                                <?php else : ?>
                                                    <span class="badge bg-label-danger" style="font-size:.65rem;">Withdrawn</span>
                                                <?php endif ?>
                                            </td>
                                            <?php foreach ($allFeeTypes as $ftId => $ftName) :
                                                $amt = $curFeeMap[$ftId] ?? 0;
                                                $columnTotals[$ftId] += $amt;
                                            ?>
                                            <td class="text-end">
                                                <?= $amt > 0 ? 'Rs.' . number_format($amt) : '<span class="text-muted">—</span>' ?>
                                            </td>
                                            <?php endforeach ?>
                                            <td class="text-end text-success fw-bold">
                                                <?= $curRowTotal > 0 ? 'Rs.' . number_format($curRowTotal) : '<span class="text-warning">Free</span>' ?>
                                            </td>
                                        </tr>

                                        <?php foreach ($siblings as $sib) :
                                            $sibFeeMap   = $buildFeeMap($sib['fee_rows']);
                                            $sibRowTotal = array_sum($sibFeeMap);
                                            $grandTotal += $sibRowTotal;
                                            $sActive     = $sib['student']['st_status'] == 1;
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="<?= base_url('mws-student-inquiry/view/' . $sib['student']['student_id']) ?>"
                                                   class="text-primary fw-semibold text-decoration-none">
                                                    <?= esc($sib['student']['student_name']) ?>
                                                </a>
                                            </td>
                                            <td><?= esc($sib['class_name']) ?></td>
                                            <td>
                                                <?php if ($sActive) : ?>
                                                    <span class="badge bg-label-success" style="font-size:.65rem;">Active</span>
                                                <?php else : ?>
                                                    <span class="badge bg-label-danger" style="font-size:.65rem;">Withdrawn</span>
                                                <?php endif ?>
                                            </td>
                                            <?php foreach ($allFeeTypes as $ftId => $ftName) :
                                                $amt = $sibFeeMap[$ftId] ?? 0;
                                                $columnTotals[$ftId] += $amt;
                                            ?>
                                            <td class="text-end">
                                                <?= $amt > 0 ? 'Rs.' . number_format($amt) : '<span class="text-muted">—</span>' ?>
                                            </td>
                                            <?php endforeach ?>
                                            <td class="text-end text-success fw-bold">
                                                <?= $sibRowTotal > 0 ? 'Rs.' . number_format($sibRowTotal) : '<span class="text-warning fw-bold">Free</span>' ?>
                                            </td>
                                        </tr>
                                        <?php endforeach ?>

                                        <!-- Grand total row -->
                                        <tr class="table-success fw-bold">
                                            <td colspan="3">
                                                <i class="ti tabler-calculator me-1"></i>
                                                Family Total (<?= count($siblings) + 1 ?> children)
                                            </td>
                                            <?php foreach ($allFeeTypes as $ftId => $ftName) : ?>
                                            <td class="text-end">Rs.<?= number_format($columnTotals[$ftId]) ?></td>
                                            <?php endforeach ?>
                                            <td class="text-end text-success">Rs.<?= number_format($grandTotal) ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div><!-- /combined fee card -->

                </div>
            </div>
        </div>
    </div>
    <?php endif ?>

</div>

<!-- --------------------------------------------------------------------------
     FIX #4 & #6 — Student Edit Modal
     The modal is now always included and openEditModal() works from this page.
     CityNames and ActiveClasses are now passed directly from the controller
     (not re-instantiated inside the view), so the data is always available.
---------------------------------------------------------------------------- -->
<?= view('student_mngmt/student_edit_modal', [
    'CityNames'       => $CityNames,
    'ActiveClasses'   => $ActiveClasses,
    'RegistrationNum' => $student['reg_num'],
    'FamilyCode'      => $student['family_id'],
]) ?>

<!-- Image Preview Modal -->
<div class="modal fade" id="picPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="picPreviewTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-3">
                <img id="picPreviewImg" src="" class="img-fluid rounded" style="max-height:70vh;">
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script>
// Set BEFORE any other scripts load so mws-add-student-inquiry.js reads it correctly
window.ON_VIEW_PAGE = true;
</script>
    <?= script_tag('public/assets/libs/@form-validation/popular.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/bootstrap5.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/auto-focus.js') ?>
    <?= script_tag('public/assets/libs/bs-stepper/bs-stepper.js') ?>
    <?= script_tag('public/assets/libs/bootstrap-select/bootstrap-select.js') ?>
    <?= script_tag('public/assets/libs/cleave-zen/cleave-zen.js') ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
    <?= script_tag('public/assets/js/helpers/image-cropper.js') ?>
    <?= script_tag('public/assets/libs/moment/moment.js') ?>
    <?= script_tag('public/assets/js/modules/students/mws-add-student-inquiry.js') ?>
<script>
function showPicPreview(el) {
    document.getElementById('picPreviewImg').src   = el.src;
    document.getElementById('picPreviewTitle').textContent = el.dataset.title || 'Picture';
    new bootstrap.Modal(document.getElementById('picPreviewModal')).show();
}

// Signal to mws-add-student-inquiry.js that we are on the view page.
// submitStudentForm() checks this flag and reloads instead of resetting the form.
window.ON_VIEW_PAGE = true;

// -- Welcome Letter Popup ------------------------------------------------------
function openWelcomeLetterPopup() {
    const studentId = <?= (int) $student['student_id'] ?>;
    const baseUrl   = '<?= base_url() ?>';
    const letterUrl = baseUrl + 'mws-student-inquiry/welcome-letter/' + studentId;
    const waMsg     = encodeURIComponent(
        '?? Welcome to <?= addslashes(esc($school['schl_name'] ?? 'our school')) ?>!\n\n' +
        'Dear <?= addslashes(esc($student['father_name'] ?? 'Parent')) ?>,\n\n' +
        'We are delighted to welcome *<?= addslashes(esc($student['student_name'])) ?>* to our school family.\n\n' +
        '?? Reg No: <?= esc($student['reg_num'] ?? '') ?>\n' +
        '?? Class: <?= addslashes(esc($className ?? '')) ?>\n\n' +
        '— <?= addslashes(esc($school['schl_name'] ?? 'School')) ?>'
    );
    const waNum = '<?= preg_replace('/[^0-9]/', '', $school['schl_whatsapp'] ?? $school['schl_cont_primary'] ?? '') ?>';
    const waLink = 'https://wa.me/' + waNum + '?text=' + waMsg;

    Swal.fire({
        title: '',
        html: `
        <div style="text-align:left;">
            <div style="background:linear-gradient(135deg,#0f1f3d,#1a2e52);border-radius:12px;padding:20px;margin-bottom:18px;position:relative;overflow:hidden;">
                <div style="position:absolute;right:-10px;top:-10px;width:80px;height:80px;border-radius:50%;background:rgba(201,168,76,.1);"></div>
                <div style="font-size:.62rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:#c9a84c;margin-bottom:6px;">? Official Document</div>
                <div style="font-family:Georgia,serif;font-size:1.2rem;font-weight:700;color:#fff;line-height:1.2;">Student Welcome Letter</div>
                <div style="color:rgba(255,255,255,.6);font-size:.78rem;margin-top:4px;"><?= esc($student['student_name']) ?> &nbsp;·&nbsp; <?= esc($className ?? '') ?></div>
                <div style="color:rgba(255,255,255,.45);font-size:.72rem;margin-top:2px;">Reg: <?= esc($student['reg_num'] ?? '') ?> &nbsp;·&nbsp; Adm: <?= esc(!empty($student['admisn_date']) ? date('d M Y', strtotime($student['admisn_date'])) : '—') ?></div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <a href="${letterUrl}" target="_blank"
                   style="display:flex;align-items:center;justify-content:center;gap:8px;padding:12px 10px;
                          background:#ea5455;color:#fff;border-radius:10px;font-size:.8rem;font-weight:700;
                          text-decoration:none;transition:all .15s;"
                   onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                    ?? Download PDF
                </a>
                <a href="${letterUrl}" target="_blank"
                   style="display:flex;align-items:center;justify-content:center;gap:8px;padding:12px 10px;
                          background:#28c76f;color:#fff;border-radius:10px;font-size:.8rem;font-weight:700;
                          text-decoration:none;transition:all .15s;"
                   onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                    ?? Print Letter
                </a>
                <a href="${waLink}" target="_blank"
                   style="display:flex;align-items:center;justify-content:center;gap:8px;padding:12px 10px;
                          background:#25d366;color:#fff;border-radius:10px;font-size:.8rem;font-weight:700;
                          text-decoration:none;transition:all .15s;"
                   onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                    ?? WhatsApp
                </a>
                <a href="${letterUrl}" target="_blank"
                   style="display:flex;align-items:center;justify-content:center;gap:8px;padding:12px 10px;
                          background:linear-gradient(135deg,#c9a84c,#e8c86b);color:#0f1f3d;border-radius:10px;
                          font-size:.8rem;font-weight:700;text-decoration:none;transition:all .15s;"
                   onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                    <i class="fas fa-search me-1"></i>Preview Letter
                </a>
            </div>

            <div style="background:#f8f8ff;border-radius:8px;padding:12px 14px;border-left:3px solid #696cff;">
                <div style="font-size:.72rem;color:#696cff;font-weight:700;margin-bottom:4px;"><i class="fas fa-lightbulb me-1"></i>How to use</div>
                <div style="font-size:.72rem;color:#5a6478;line-height:1.6;">
                    Click <strong>Preview Letter</strong> to open it in a new tab, then use the toolbar buttons to Print, Download as PDF, share on WhatsApp, or save as image.
                </div>
            </div>
        </div>`,
        showConfirmButton: false,
        showCloseButton: true,
        width: 440,
        padding: '20px',
        customClass: { popup: 'rounded-4 shadow' },
    });
}
</script>
<?= $this->endSection() ?>