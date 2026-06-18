<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/select2/select2.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/bs-stepper/bs-stepper.css') ?>
    <?= link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">

<style>
/* â”€â”€ CNIC Lookup Card â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
.cnic-lookup-card {
    border: 1.5px solid #e8e8f8;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 2px 20px rgba(105,108,255,.08), 0 1px 4px rgba(0,0,0,.03);
}

.cnic-lookup-card .card-header {
    position: relative;
    background: #fff;
    padding: 1.25rem 1.5rem;
    border-bottom: 1.5px solid #eeeeff;
    overflow: hidden;
}

/* Left accent bar */
.cnic-lookup-card .card-header::before {
    content: '';
    position: absolute; left: 0; top: 0; bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #696cff, #a78bfa);
    border-radius: 0 2px 2px 0;
}

/* Subtle dot pattern */
.cnic-header-texture {
    position: absolute; inset: 0; pointer-events: none;
    background-image: radial-gradient(rgba(105,108,255,.06) 1px, transparent 1px);
    background-size: 20px 20px;
    background-position: 10px 10px;
}

.cnic-header-inner {
    position: relative; z-index: 1;
    display: flex; align-items: center; gap: 14px;
}

/* Icon box */
.cnic-header-icon {
    width: 48px; height: 48px; border-radius: 12px;
    background: linear-gradient(135deg, #696cff, #8a84ff);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(105,108,255,.3);
}
.cnic-header-icon i { font-size: 1.35rem; color: #fff; }

.cnic-header-text h5 {
    color: #2e2e3a;
    margin: 0 0 3px;
    font-weight: 800;
    font-size: .98rem;
    letter-spacing: .01em;
}
.cnic-header-text p {
    color: #8d8d9f;
    margin: 0;
    font-size: .76rem;
    line-height: 1.4;
}

/* Right badge */
.cnic-header-badge {
    margin-left: auto; flex-shrink: 0;
    display: inline-flex; align-items: center; gap: 6px;
    background: #f0f0ff;
    border: 1.5px solid #dcdcff;
    color: #696cff;
    padding: 6px 14px; border-radius: 20px;
    font-size: .72rem; font-weight: 700;
    letter-spacing: .05em; text-transform: uppercase;
}
.cnic-header-badge i { font-size: .88rem; }

/* Step dots */
.cnic-steps {
    position: absolute; bottom: 10px; right: 16px;
    display: flex; align-items: center; gap: 4px; z-index: 1;
}
.cnic-step-dot {
    width: 5px; height: 5px; border-radius: 50%;
    background: #dcdcff; transition: all .2s;
}
.cnic-step-dot.active {
    width: 16px; border-radius: 3px;
    background: #696cff;
}

/* â”€â”€ CNIC input group â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
.cnic-input-group .input-group-text {
    background: #f0f0ff;
    border-color: #d4d4ff;
    color: #696cff;
    font-size: .9rem;
    padding: 0 12px;
}
.cnic-input-group input {
    font-size: .9rem;
    letter-spacing: .06em;
    border-left: none;
}
.cnic-input-group input:focus {
    border-color: #696cff;
    box-shadow: 0 0 0 .2rem rgba(105,108,255,.15);
}
.cnic-input-group input:focus ~ .input-group-text,
.cnic-input-group .input-group-text:has(~ input:focus) {
    border-color: #696cff;
}

/* â”€â”€ Family code badge â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
.family-code-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: linear-gradient(135deg, #28c76f, #48da89);
    color: #fff;
    font-size: .78rem;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 20px;
    box-shadow: 0 3px 8px rgba(40,199,111,.3);
    letter-spacing: .02em;
}

/* â”€â”€ Student card â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
.student-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,.06);
    transition: transform .2s, box-shadow .2s;
    overflow: hidden;
}
.student-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(105,108,255,.15);
}
.student-card .card-header-strip {
    height: 5px;
    background: linear-gradient(90deg, #696cff, #8a84ff);
}
.student-card .student-avatar {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: linear-gradient(135deg, #696cff, #8a84ff);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 1.3rem;
    font-weight: 700;
    flex-shrink: 0;
}
.student-card .info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 5px 0;
    border-bottom: 1px solid #f5f5ff;
    font-size: .8rem;
}
.student-card .info-row:last-child { border-bottom: none; }
.student-card .info-label {
    color: #8d8d9f;
    font-weight: 600;
    font-size: .72rem;
    text-transform: uppercase;
    letter-spacing: .04em;
}
.student-card .info-value {
    color: #2e2e3a;
    font-weight: 500;
    text-align: right;
}

/* â”€â”€ Img preview box â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
.img-preview-box {
    height: 68px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1.5px dashed #d0d0e8;
    border-radius: 8px;
    background: #f8f8fc;
}
.img-preview-box img {
    max-height: 56px;
    max-width: 100%;
    object-fit: contain;
    cursor: pointer;
}

/* â”€â”€ Section label â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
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
/* First section heading inside a step â€” no top gap */
.content > .section-heading:first-child,
.content > p.section-heading:first-child {
    margin-top: 0;
}

/* â”€â”€ Student card action buttons â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
.student-actions {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #f0f0f8;
}
/* â”€â”€ Top row: View + Edit + Withdraw (3 equal cols) â”€â”€ */
.student-actions .btn-row {
    display: flex;
    gap: 5px;
    width: 100%;
}
.student-actions .btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 33px;
    border-radius: 8px;
    font-size: .75rem;
    font-weight: 600;
    letter-spacing: .02em;
    transition: all .18s;
    border: 1.5px solid transparent;
    cursor: pointer;
    white-space: nowrap;
    text-decoration: none;
    gap: 4px;
    padding: 0 8px;
}
.student-actions .btn-view {
    width: 33px;
    flex-shrink: 0;
    padding: 0;
    background: #f0f0ff;
    border-color: #dcdcff;
    color: #696cff;
}
.student-actions .btn-view:hover {
    background: #696cff; border-color: #696cff; color: #fff;
    transform: translateY(-1px); box-shadow: 0 3px 8px rgba(105,108,255,.3);
}
.student-actions .btn-edit {
    flex: 1;
    background: #696cff; border-color: #696cff; color: #fff;
}
.student-actions .btn-edit:hover {
    background: #575ff4; border-color: #575ff4;
    transform: translateY(-1px); box-shadow: 0 3px 8px rgba(105,108,255,.3);
}
.student-actions .btn-withdraw {
    flex: 1;
    background: #fff5f5; border-color: #ea5455; color: #ea5455;
}
.student-actions .btn-withdraw:hover {
    background: #ea5455; border-color: #ea5455; color: #fff;
    transform: translateY(-1px); box-shadow: 0 3px 8px rgba(234,84,85,.25);
}
.student-actions .btn-reactivate {
    flex: 1;
    background: #f0fff4; border-color: #28c76f; color: #28c76f;
}
.student-actions .btn-reactivate:hover {
    background: #28c76f; border-color: #28c76f; color: #fff;
    transform: translateY(-1px); box-shadow: 0 3px 8px rgba(40,199,111,.25);
}
/* â”€â”€ WhatsApp full-width button row â”€â”€ */
.student-actions .btn-whatsapp {
    width: 100%;
    height: 34px;
    border-radius: 8px;
    border: 1.5px solid #c3e6cb;
    background: #f0fff4;
    color: #128c7e;
    font-size: .78rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: all .18s;
    text-decoration: none;
    letter-spacing: .01em;
}
.student-actions .btn-whatsapp:hover {
    background: linear-gradient(135deg, #25d366, #128c7e);
    border-color: #25d366;
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(37,211,102,.3);
}
.student-actions .btn-whatsapp .wa-dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: #25d366;
    flex-shrink: 0;
    transition: background .18s;
}
.student-actions .btn-whatsapp:hover .wa-dot { background: #fff; }

/* â”€â”€ Section separator â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
.students-section-label {
    font-size: .7rem;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
    padding: 6px 12px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 12px;
}
.students-section-label.active {
    background: #f0fff4;
    color: #28c76f;
    border: 1px solid #c3e6cb;
}
.students-section-label.withdrawn {
    background: #fff5f5;
    color: #ea5455;
    border: 1px solid #ffd0d0;
}

/* â”€â”€ Stepper built-in padding override â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
/* bs-stepper adds padding-top on .content â€” override to remove extra gap */
#wizard-create-app .bs-stepper-content .content {
    padding-top: 0 !important;
}
#wizard-create-app .bs-stepper-content {
    padding-top: 0 !important;
}

/* â”€â”€ Stepper linear lock styles â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */

/* Completed step â€” circle turns green */
.step.step-completed .bs-stepper-circle {
    background: #28c76f !important;
    border-color: #28c76f !important;
}
.step.step-completed .bs-stepper-circle::after {
    content: 'âœ“';
    font-size: .9rem;
}

/* Locked step (not yet reachable) â€” muted style */
.step-trigger[style*="not-allowed"] .bs-stepper-circle {
    background: #d0d0e8 !important;
    border-color: #d0d0e8 !important;
    color: #a5a5b8 !important;
}
.step-trigger[style*="not-allowed"] .bs-stepper-title,
.step-trigger[style*="not-allowed"] .bs-stepper-subtitle {
    color: #c0c0d8 !important;
}

/* Inline step error alert */
.step-inline-error {
    animation: fadeInDown .2s ease;
}
@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* â”€â”€ Fee table â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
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

#feeTableWrapper tbody tr.fee-row {
    transition: background .15s;
}
#feeTableWrapper tbody tr.fee-row:hover {
    background: #f8f8ff;
}
#feeTableWrapper tbody td {
    padding: 10px 12px;
    vertical-align: middle;
    border-color: #f0f0f8;
    font-size: .85rem;
}

/* Standard fee & actual fee display */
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
.fee-display-cell.actual-cell {
    background: #f0f0ff;
    border-color: #d0d0ff;
}
.fee-currency {
    font-size: .72rem;
    font-weight: 700;
    color: #a5a5b8;
    flex-shrink: 0;
}
.fee-amount-display {
    font-size: .9rem;
    font-weight: 600;
    color: #696cff;
    letter-spacing: .01em;
}
.standard-display {
    color: #2e2e3a;
}

/* Discount input */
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
.fee-suffix {
    border-right: none;
    border-left: 1px solid #e0e0f0;
}
.fee-input {
    border: none;
    outline: none;
    width: 70px;
    height: 36px;
    padding: 0 8px;
    font-size: .85rem;
    background: #fff;
}
.fee-input:read-only {
    background: #f8f8fc;
    color: #8d8d9f;
    cursor: default;
}
.pct-wrap .fee-input { width: 55px; }

/* Discount type select */
.fee-select {
    border: 1.5px solid #e0e0f0;
    border-radius: 7px;
    height: 36px;
    padding: 0 8px;
    font-size: .82rem;
    color: #555;
    background: #fff;
    min-width: 130px;
    transition: border-color .15s;
}
.fee-select:focus {
    border-color: #696cff;
    box-shadow: 0 0 0 3px rgba(105,108,255,.1);
    outline: none;
}

/* Totals row */
#feeTableWrapper tfoot td {
    padding: 12px 14px;
    font-size: .85rem;
    border-top: 2px solid #e0e0f0;
}
#feeTableWrapper tfoot .total-label {
    font-size: .68rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #a5a5b8;
}

/* Summary cards */
.fee-summary-card {
    border-radius: 10px;
    padding: 1rem 1.25rem;
    text-align: center;
}
.fee-summary-card .fee-summary-label {
    font-size: .68rem;
    font-weight: 700;
    letter-spacing: .07em;
    text-transform: uppercase;
    color: #a5a5b8;
    display: block;
    margin-bottom: 4px;
}
.fee-summary-card .fee-summary-value {
    font-size: 1.2rem;
    font-weight: 800;
    letter-spacing: -.01em;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- â”€â”€ CNIC Lookup Card â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
    <div class="card cnic-lookup-card mb-4">
        <div class="card-header">
            <div class="cnic-header-texture"></div>

            <div class="cnic-header-inner">
                <!-- Icon box -->
                <div class="cnic-header-icon">
                    <i class="icon-base ti tabler-id-badge-2"></i>
                </div>

                <!-- Title + subtitle -->
                <div class="cnic-header-text">
                    <h5>Father / Guardian CNIC Lookup</h5>
                    <p>Enter CNIC to search existing family records or register a new student.</p>
                </div>

                <!-- Right pill -->
                <div class="cnic-header-badge d-none d-md-inline-flex">
                    <i class="icon-base ti tabler-search"></i>
                    Family Search
                </div>
            </div>

            <!-- Step dots (decorative) -->
            <div class="cnic-steps">
                <div class="cnic-step-dot active"></div>
                <div class="cnic-step-dot"></div>
                <div class="cnic-step-dot"></div>
                <div class="cnic-step-dot"></div>
                <div class="cnic-step-dot"></div>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-3 align-items-end">

                <!-- CNIC input -->
                <div class="col-lg-5 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Guardian_Cnic">
                        CNIC Number <span class="text-danger">*</span>
                    </label>
                    <div class="input-group cnic-input-group">
                        <span class="input-group-text">
                            <i class="icon-base ti tabler-credit-card"></i>
                        </span>
                        <input type="text" id="Guardian_Cnic" name="Guardian_Cnic"
                               class="form-control cnic-mask"
                               placeholder="12345-1234567-1"
                               autocomplete="off">
                    </div>
                    <div id="cnicValidationMsg" class="form-text text-danger d-none">
                        Please enter a complete 13-digit CNIC.
                    </div>
                </div>

                <!-- Fetch button -->
                <div class="col-auto">
                    <button id="cnicNextBtn" class="btn btn-primary d-none" style="height:44px;padding:0 20px;">
                        <i class="ti tabler-search me-1"></i> Search Family
                    </button>
                </div>

                <!-- Add new student button -->
                <div class="col-auto">
                    <button id="Add_NewStudent" class="btn btn-success d-none"
                            style="height:44px;padding:0 20px;"
                            data-bs-toggle="modal" data-bs-target="#createApp">
                        <i class="ti tabler-user-plus me-1"></i> Add New Student
                    </button>
                </div>

                <!-- Family code badge -->
                <div class="col-auto" id="familyCodeWrapper" style="display:none!important">
                    <label class="form-label fw-semibold d-block">&nbsp;</label>
                    <span class="family-code-badge">
                        <i class="ti tabler-users"></i>
                        Family: <span id="familyCodeDisplay">â€”</span>
                    </span>
                </div>

            </div>
        </div>
    </div>

    <!-- -- Existing student cards ---------------------------------------------------------- -->
    <div class="row g-3 mb-4" id="studentsContainer"></div>

    <?= view('student_mngmt/student_edit_modal', [
    'CityNames'       => $CityNames,
    'ActiveClasses'   => $ActiveClasses,
    'RegistrationNum' => $RegistrationNum,
    'FamilyCode'      => $FamilyCode,
]) ?>



<!-- ── WhatsApp Message Modal ─────────────────────────────────────────────── -->
<div class="modal fade" id="waMessageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <div class="modal-content" style="border-radius:18px;overflow:hidden;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">

            <!-- Header (gradient changes per type) -->
            <div id="waModalHeader" style="background:linear-gradient(135deg,#25d366,#128c7e);padding:1.2rem 1.5rem;position:relative;overflow:hidden;">
                <div style="position:absolute;top:-40px;right:-40px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.08);pointer-events:none;"></div>
                <div class="d-flex align-items-center gap-3">
                    <div style="width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.3);display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:#fff;flex-shrink:0;">
                        <i class="ti tabler-brand-whatsapp"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h6 class="text-white fw-bold mb-0" style="font-size:.95rem;">WhatsApp Message</h6>
                            <span class="badge" id="waModeChip" style="background:rgba(255,255,255,.2);color:#fff;font-size:.65rem;padding:3px 8px;border-radius:20px;">
                                <i class="ti tabler-hand-click" style="font-size:.7rem;"></i>
                                <span id="waModeChipText">Welcome</span>
                            </span>
                        </div>
                        <small style="color:rgba(255,255,255,.75);font-size:.72rem;">To: <strong id="waModalStudentName" class="text-white"></strong></small>
                    </div>
                    <button type="button" class="btn-close btn-close-white flex-shrink-0" data-bs-dismiss="modal"></button>
                </div>
            </div>

            <div class="modal-body p-0">
                <input type="hidden" id="waStudentId">
                <input type="hidden" id="waCurrentLink">
                <input type="hidden" id="waCurrentMode" value="manual">

                <!-- Loading -->
                <div id="waLoadingState" class="text-center py-4">
                    <div class="spinner-border text-success spinner-border-sm mb-2"></div>
                    <div class="text-muted" style="font-size:.78rem;">Loading student data...</div>
                </div>

                <!-- Main content -->
                <div id="waMainContent" class="d-none p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            <i class="ti tabler-device-mobile me-1 text-success"></i>WhatsApp Number
                        </label>
                        <div class="input-group">
                            <span class="input-group-text" style="background:#f0fff4;border-color:#c3e6cb;color:#25d366;font-size:.85rem;">
                                <i class="ti tabler-brand-whatsapp"></i>
                            </span>
                            <input type="text" id="waModalPhone" class="form-control"
                                   placeholder="03001234567"
                                   style="border-color:#c3e6cb;font-size:.88rem;"
                                   oninput="rebuildWaLink()">
                        </div>
                        <small class="text-muted" style="font-size:.7rem;">Auto-filled from student's WhatsApp No. or Father's Contact. You can edit it.</small>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label fw-semibold mb-0" style="font-size:.78rem;">
                                <i class="ti tabler-message-2 me-1 text-success"></i>Message
                            </label>
                            <small class="text-muted" style="font-size:.7rem;" id="waCharCount">0 / 4096</small>
                        </div>
                        <textarea id="waModalMessage" class="form-control" rows="5"
                                  placeholder="Type your message..."
                                  style="border-color:#c3e6cb;resize:vertical;font-size:.85rem;line-height:1.5;"
                                  oninput="onWaMsgInput()"></textarea>
                        <small class="text-muted" style="font-size:.7rem;">Placeholders like {student_name} are already replaced with real data.</small>
                    </div>

                    <!-- Manual mode panel -->
                    <div id="waPanelManual" class="p-3 rounded-3" style="background:#f0fff4;border:1.5px solid #c3e6cb;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="ti tabler-hand-click text-success" style="font-size:1rem;"></i>
                            <span class="fw-bold" style="font-size:.82rem;color:#155724;">Open in WhatsApp â€” No API needed</span>
                        </div>
                        <p class="text-muted mb-3" style="font-size:.74rem;line-height:1.5;">
                            Click the button below. WhatsApp opens on your device with the number and message already filled in. Just press <strong>Send</strong> in WhatsApp.
                        </p>
                        <a id="waOpenLink" href="#" target="_blank"
                           class="d-flex align-items-center justify-content-center gap-2"
                           onclick="onManualLinkClick(event)"
                           style="padding:10px 20px;border-radius:10px;background:linear-gradient(135deg,#25d366,#128c7e);color:#fff;text-decoration:none;font-weight:700;font-size:.88rem;margin-bottom:8px;">
                            <i class="ti tabler-brand-whatsapp" style="font-size:1.1rem;"></i>
                            Open in WhatsApp
                        </a>
                        <div class="text-center">
                            <small class="text-muted" style="font-size:.7rem;">
                                <i class="ti tabler-lock me-1"></i>Your number is never shared with this system.
                            </small>
                        </div>
                    </div>

                    <!-- API mode panel -->
                    <div id="waPanelApi" class="p-3 rounded-3 d-none" style="background:#f0f0ff;border:1.5px solid #dcdcff;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="ti tabler-plug-connected text-primary" style="font-size:1rem;"></i>
                            <span class="fw-bold" style="font-size:.82rem;color:#4338ca;">Send via API â€” automatic delivery</span>
                        </div>
                        <button type="button" id="waSendApiBtn" class="w-100"
                                onclick="sendWhatsAppViaApi()"
                                style="padding:10px 20px;border-radius:10px;background:linear-gradient(135deg,#696cff,#8a84ff);color:#fff;border:none;font-weight:700;font-size:.88rem;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;">
                            <i class="ti tabler-send" style="font-size:1.1rem;"></i>
                            Send via API
                        </button>
                    </div>


                    <!-- Image Mode Panel (shown when wa_image_enabled = true) -->
                    <div id="waPanelImage" class="d-none mt-3 p-3 rounded-3" style="background:#f5f0ff;border:1.5px solid #dcdcff;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="ti tabler-photo text-primary" style="font-size:1rem;"></i>
                            <span class="fw-bold" style="font-size:.82rem;color:#4338ca;">Send as Image</span>
                            <span class="badge bg-label-primary ms-auto" style="font-size:.62rem;">Professional Card</span>
                        </div>
                        <p class="text-muted mb-2" style="font-size:.74rem;">Generate a beautiful branded image card with your school logo. Download and share via WhatsApp.</p>
                        <div id="waImgPreview" style="display:none;margin-bottom:8px;">
                            <img id="waImgPreviewEl" src="" alt="" style="width:100%;border-radius:8px;border:1px solid #dcdcff;">
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="button" id="waImgGenBtn" class="btn btn-sm btn-primary flex-1" onclick="generateWaImage(this)" style="flex:1;">
                                <i class="ti tabler-photo me-1"></i>Generate Image
                            </button>
                            <a id="waImgDownload" href="#" download="wa-message.png"
                               class="btn btn-sm btn-outline-primary" style="display:none;">
                                <i class="ti tabler-download"></i>
                            </a>
                            <button type="button" id="waImgSend" class="btn btn-sm btn-success" style="display:none;" onclick="void(0)">
                                <i class="ti tabler-brand-whatsapp"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Not configured notice -->
                    <div id="waNotConfigured" class="d-none mt-3 p-3 rounded-3" style="background:#fff8f0;border:1.5px solid #ffd0a0;">
                        <div class="d-flex align-items-start gap-2">
                            <i class="ti tabler-settings text-warning" style="font-size:1rem;margin-top:1px;flex-shrink:0;"></i>
                            <div>
                                <div class="fw-semibold" style="font-size:.82rem;color:#92400e;">WhatsApp not configured</div>
                                <div class="text-muted" style="font-size:.74rem;">You can still use Manual mode to send messages for free.</div>
                                <a href="<?= base_url('mws-whatsapp-integration') ?>" class="fw-bold" style="font-size:.74rem;color:#d97706;">Configure â†’</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top py-2 px-4 gap-2" style="background:#f8f8ff;">
                <small class="text-muted me-auto" style="font-size:.7rem;">
                    <i class="ti tabler-shield-check me-1 text-success"></i>Messages are logged for school records
                </small>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Close</button>
            </div>

        </div>
    </div>
</div>




</div><!-- /container -->
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <script>
        window.SCHOOL_CITY_ID = <?= $SchoolCityId ?? 0 ?>;
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
    <?= script_tag('public/assets/js/helpers/image-cropper.js') ?>
    <?= script_tag('public/assets/libs/moment/moment.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/popular.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/bootstrap5.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/auto-focus.js') ?>
    <?= script_tag('public/assets/libs/cleave-zen/cleave-zen.js') ?>
    <?= script_tag('public/assets/libs/bs-stepper/bs-stepper.js') ?>
    <?= script_tag('public/assets/libs/bootstrap-select/bootstrap-select.js') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/students/mws-add-student-inquiry.js') ?>
<?= $this->endSection() ?>
