<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style {csp-style-nonce}>
.marks-card  { border-radius:14px; border:none; box-shadow:0 2px 18px rgba(105,108,255,.08); }
.mark-input  { width:72px; text-align:center; font-size:.82rem; padding:3px 6px; border-radius:5px; border:1.5px solid #eeeeff; }
.mark-input:focus          { border-color:#696cff; outline:none; }
.mark-input.absent-row     { background:#f0f0f0 !important; pointer-events:none; opacity:.5; }
.absent-toggle             { cursor:pointer; }
.total-cell                { font-weight:700; color:#696cff; }
.grade-cell                { font-weight:700; }
.grade-A  { color:#28c76f; } .grade-B  { color:#00cfe8; }
.grade-C  { color:#ff9f43; } .grade-D  { color:#ea5455; }
.grade-F  { color:#ea5455; } .grade-ABS{ color:#888; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <?php
    /*
     * PHASE 2 CHANGE — class/section data moved from inline <script> to data attribute.
     *
     * Before (inline PHP→JS — required inline script):
     *   <script>
     *   const classSections = {};
     *   <?php foreach ($ActiveClasses as $r): ?>
     *   classSections[<?= $r['class_id'] ?>] = ...
     *   <?php endforeach ?>
     *   </script>
     *
     * After (data attribute — JS reads it, no inline script needed):
     *   <div id="classData" data-sections='{"1":[...],"2":[...]}'></div>
     *
     * The JS file reads: JSON.parse(document.getElementById('classData').dataset.sections)
     */
    $sectionsMap = [];
    foreach ($ActiveClasses as $r) {
        $sectionsMap[$r['class_id']][] = [
            'id'   => (int) $r['section_id'],
            'name' => $r['sec_name'],
        ];
    }
    ?>
    <div id="classData" data-sections='<?= json_encode($sectionsMap, JSON_HEX_APOS | JSON_HEX_QUOT) ?>'></div>

    <!-- Filter Card -->
    <div class="card marks-card mb-4">
        <div class="card-header">
            <h5 class="mb-0 fw-bold">Enter Student Marks</h5>
            <small class="text-muted">Select exam, class and subject to begin marks entry</small>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Exam <span class="text-danger">*</span></label>
                    <select id="fExam" class="form-select">
                        <option value="">-- Select Exam --</option>
                        <?php foreach ($exams as $e): ?>
                        <option value="<?= $e['exam_id'] ?>"><?= esc($e['exam_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                    <select id="fClass" class="form-select">
                        <option value="">-- Class --</option>
                        <?php
                        $grouped = [];
                        foreach ($ActiveClasses as $r) $grouped[$r['class_id']]['name'] = $r['class_name'];
                        foreach ($grouped as $cId => $c): ?>
                        <option value="<?= $cId ?>"><?= esc($c['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Section</label>
                    <select id="fSection" class="form-select" disabled>
                        <option value="">-- Section --</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Subject <span class="text-danger">*</span></label>
                    <select id="fSubject" class="form-select" disabled>
                        <option value="">-- Select Subject --</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" id="btnLoadMarks" disabled>
                        <i class="ti tabler-user-check me-1"></i>Load
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Marks Entry Grid -->
    <div id="marksPanel" style="display:none;">
        <div class="card marks-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-0 fw-bold" id="marksPanelTitle"></h6>
                    <small class="text-muted" id="marksPanelSub"></small>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-label-secondary" id="btnMarkAllAbsent">
                        Mark All Absent
                    </button>
                    <button class="btn btn-sm btn-success" id="btnSaveAllMarks">
                        <i class="ti tabler-device-floppy me-1"></i>Save All Marks
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Roll No.</th>
                                <th>Student Name</th>
                                <th>Theory <span id="thLabel" class="text-muted" style="font-size:.68rem;"></span></th>
                                <th>Practical <span id="prLabel" class="text-muted" style="font-size:.68rem;"></span></th>
                                <th>Total <span id="totLabel" class="text-muted" style="font-size:.68rem;"></span></th>
                                <th>Grade</th>
                                <th>Absent</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="marksTbody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Empty state -->
    <div id="marksEmpty" class="card marks-card">
        <div class="card-body text-center py-5 text-muted">
            <i class="ti tabler-writing" style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>
            Select exam, class and subject to enter marks.
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/exams/enter-marks.js') ?>
<?= $this->endSection() ?>