<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/*
 * Class/section map stored in a data attribute — JS reads it with JSON.parse().
 * No inline PHP in the JS file.
 */
$sectionsMap = [];
foreach ($ActiveClasses as $row) {
    $sectionsMap[$row['class_id']][] = [
        'id'   => (int) $row['section_id'],
        'name' => $row['sec_name'],
    ];
}
?>
<div id="classInchargeData"
     data-sections='<?= json_encode($sectionsMap, JSON_HEX_APOS | JSON_HEX_QUOT) ?>'></div>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- ── Two-column layout ─────────────────────────────────────────────── -->
    <div class="row g-4">

        <!-- ── LEFT: Assignment Form ─────────────────────────────────────── -->
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header border-bottom">
                    <h5 class="mb-0 fw-bold">
                        <i class="ti tabler-plus-circle me-1 text-primary"></i>Assign Class Incharge
                    </h5>
                    <small class="text-muted">One class teacher per class-section</small>
                </div>
                <div class="card-body">
                    <form id="inchargeForm" autocomplete="off">

                        <!-- Class -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Class <span class="text-danger">*</span>
                            </label>
                            <select name="class_id" id="ciClassSel" class="form-select">
                                <option value="">-- Select Class --</option>
                                <?php
                                $grouped = [];
                                foreach ($ActiveClasses as $row) {
                                    $grouped[$row['class_id']]['name']       = $row['class_name'];
                                    $grouped[$row['class_id']]['sections'][] = $row;
                                }
                                foreach ($grouped as $classId => $cls): ?>
                                <option value="<?= esc($classId) ?>"><?= esc($cls['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>

                        <!-- Section (populated by JS) -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Section <span class="text-danger">*</span>
                            </label>
                            <select name="section_id" id="ciSecSel" class="form-select" disabled>
                                <option value="">-- Select Section --</option>
                            </select>
                        </div>

                        <!-- Teacher / Incharge -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Class Teacher / Incharge <span class="text-danger">*</span>
                            </label>
                            <select name="staff_id" class="form-select">
                                <option value="">-- Select Teacher --</option>
                                <?php foreach ($ActiveStaff as $s): ?>
                                <option value="<?= esc($s['staff_id']) ?>">
                                    <?= esc($s['full_name']) ?> (<?= esc($s['emp_num']) ?>)
                                </option>
                                <?php endforeach ?>
                            </select>
                        </div>

                        <!-- Academic Session -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Academic Session</label>
                            <select name="session_id" class="form-select">
                                <option value="">-- Current Session --</option>
                                <?php if ($activeSession): ?>
                                <option value="<?= esc($activeSession['academicsess_id']) ?>" selected>
                                    <?= esc($activeSession['acadsess_name']) ?>
                                </option>
                                <?php endif ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="ti tabler-device-floppy me-1"></i>Save Assignment
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ── RIGHT: Current Assignments Table ──────────────────────────── -->
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header border-bottom d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-0 fw-bold">
                            <i class="ti tabler-list-check me-1 text-primary"></i>Current Assignments
                        </h5>
                        <small class="text-muted">All class incharge assignments</small>
                    </div>
                    <button class="btn btn-sm btn-label-primary" id="btnRefreshIncharge">
                        <i class="ti tabler-refresh me-1"></i>Refresh
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Class</th>
                                    <th>Section</th>
                                    <th>Class Teacher</th>
                                    <th>Emp No.</th>
                                    <th>Session</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="inchargeTbody">
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <span class="spinner-border spinner-border-sm me-2"></span>
                                        Loading...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/core/mws-ajax.js') ?>
    <?= script_tag('public/assets/js/modules/academics/class-incharge.js') ?>
<?= $this->endSection() ?>