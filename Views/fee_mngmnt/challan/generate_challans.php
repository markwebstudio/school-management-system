<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
    <?= link_tag('public/assets/libs/flatpickr/flatpickr.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

<?php
$sectionsMap = [];
foreach ($ActiveClasses as $row) {
    $sectionsMap[$row['class_id']][] = [
        'id'   => (int) $row['section_id'],
        'name' => $row['sec_name'],
    ];
}
?>
<div id="challanPageData"
     data-session-id="<?= $activeSession ? (int)$activeSession['academicsess_id'] : '' ?>"
     data-fy-id="<?= $activeFy ? (int)$activeFy['financialyear_id'] : '' ?>"
     data-sections="<?= htmlspecialchars(json_encode($sectionsMap), ENT_QUOTES, 'UTF-8') ?>"></div>

    <!-- Filter Card -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0 fw-bold">Generate Fee Challans</h5>
            <small class="text-muted">Generate monthly challans for a class-section</small>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                    <select id="classSelect" class="form-select">
                        <option value="">-- Select Class --</option>
                        <?php
                        $grouped = [];
                        foreach ($ActiveClasses as $row) {
                            $grouped[$row['class_id']]['name']       = $row['class_name'];
                            $grouped[$row['class_id']]['sections'][] = $row;
                        }
                        foreach ($grouped as $classId => $cls): ?>
                        <option value="<?= $classId ?>"><?= esc($cls['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Section <span class="text-danger">*</span></label>
                    <select id="sectionSelect" class="form-select" disabled>
                        <option value="">-- Section --</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Month <span class="text-danger">*</span></label>
                    <input type="month" id="challanMonth" class="form-control"
                           value="<?= $currentMonth ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Due Date</label>
                    <input type="date" id="dueDate" class="form-control"
                           value="<?= date('Y-m-10') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Bank</label>
                    <select id="bankSelect" class="form-select">
                        <option value="">-- Default --</option>
                        <?php foreach ($banks as $b): ?>
                        <option value="<?= $b['bank_dbid'] ?>"><?= esc($b['bank_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button class="btn btn-primary w-100" id="btnPreview" disabled title="Preview">
                        <i class="ti tabler-eye"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Preview / Generate Panel -->
    <div id="previewPanel" style="display:none;">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="mb-0 fw-bold" id="previewTitle">Preview</h5>
                    <small class="text-muted" id="previewSubtitle"></small>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <span id="existingBadge" class="badge bg-label-warning"
                          style="display:none;font-size:.78rem;"></span>
                    <button class="btn btn-success btn-sm" id="btnGenerate" disabled>
                        <i class="ti tabler-plus me-1"></i>Generate Challans
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Reg No.</th>
                                <th>Monthly Fee</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="previewTbody"></tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3" class="text-end">Total</td>
                                <td id="totalFeeCell" class="text-primary fw-bold"></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/fees/generate_challans.js') ?>
<?= $this->endSection() ?>