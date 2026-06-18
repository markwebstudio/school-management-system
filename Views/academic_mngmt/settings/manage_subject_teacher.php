<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="card">
        <div class="card-header border-bottom">
            <h5 class="mb-0 fw-bold">Subject–Teacher Assignment</h5>
            <small class="text-muted">Assign a teacher to each subject per class-section</small>
        </div>
        <div class="card-body">

            <!-- Filters -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                    <select id="classSelect" class="form-select">
                        <option value="">-- Select Class --</option>
                        <?php
                        $grouped = [];
                        foreach ($ActiveClasses as $row) {
                            $grouped[$row['class_id']]['name']     = $row['class_name'];
                            $grouped[$row['class_id']]['sections'][] = $row;
                        }
                        foreach ($grouped as $classId => $cls):
                        ?>
                        <option value="<?= $classId ?>"><?= esc($cls['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Section <span class="text-danger">*</span></label>
                    <select id="sectionSelect" class="form-select" disabled>
                        <option value="">-- Select Section --</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" id="btnLoad" disabled>
                        <i class="ti tabler-search me-1"></i>Load
                    </button>
                </div>
            </div>

            <!-- Assignment panel -->
            <div id="assignPanel" style="display:none;">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="mb-0 fw-bold" id="panelTitle">Subject Teachers</h6>
                    <button class="btn btn-success btn-sm" id="btnSave">
                        <i class="ti tabler-device-floppy me-1"></i>Save All Assignments
                    </button>
                </div>

                <div class="alert alert-info" style="font-size:.82rem;">
                    <i class="ti tabler-info-circle me-2"></i>
                    Select a teacher for each subject. Leave blank to remove the assignment.
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Subject</th>
                                <th>Type</th>
                                <th>Assigned Teacher</th>
                            </tr>
                        </thead>
                        <tbody id="subjectTbody">
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="emptyState" class="text-center py-5 text-muted">
                <i class="ti tabler-users" style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>
                Select a class and section to view subject assignments.
            </div>

        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
window._PAGE = { BASE: '<?= base_url() ?>', CSRF: '<?= csrf_hash() ?>' };
window._PAGE.CLASS_SECTIONS = {};
<?php foreach ($ActiveClasses as $row): ?>
if (!window._PAGE.CLASS_SECTIONS[<?= $row['class_id'] ?>]) window._PAGE.CLASS_SECTIONS[<?= $row['class_id'] ?>] = [];
window._PAGE.CLASS_SECTIONS[<?= $row['class_id'] ?>].push({id:<?= $row['section_id'] ?>,name:'<?= esc($row['sec_name']) ?>'});
<?php endforeach ?>
</script>
    <?= script_tag('public/assets/js/modules/academics/subject-teacher.js') ?>
<?= $this->endSection() ?>