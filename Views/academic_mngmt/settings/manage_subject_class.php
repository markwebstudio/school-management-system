<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="card">
        <div class="card-header border-bottom">
            <h5 class="mb-0 fw-bold">Subject–Class Assignment</h5>
            <small class="text-muted">Select a class to view and assign subjects</small>
        </div>
        <div class="card-body">

            <!-- Class selector -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Select Class <span class="text-danger">*</span></label>
                    <select id="classSelect" class="form-select">
                        <option value="">-- Choose Class --</option>
                        <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['class_id'] ?>"><?= esc($c['class_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" id="btnLoad">
                        <i class="ti tabler-search me-1"></i>Load Subjects
                    </button>
                </div>
            </div>

            <!-- Subject assignment table -->
            <div id="assignPanel" style="display:none;">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="mb-0 fw-bold" id="panelTitle">Subjects for this Class</h6>
                    <button class="btn btn-success btn-sm" id="btnSaveAssign">
                        <i class="ti tabler-device-floppy me-1"></i>Save Assignments
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="subjectTable">
                        <thead class="table-light">
                            <tr>
                                <th style="width:50px;">
                                    <input type="checkbox" id="checkAll" title="Select All">
                                </th>
                                <th>Subject Name</th>
                                <th>Type</th>
                                <th>Compulsory / Elective</th>
                            </tr>
                        </thead>
                        <tbody id="subjectTbody"></tbody>
                    </table>
                </div>
            </div>

            <div id="emptyState" class="text-center py-5 text-muted" style="display:none;">
                <i class="ti tabler-book-off" style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>
                No subjects found. Please add subjects first.
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
window._PAGE = { BASE: '<?= base_url() ?>', CSRF: '<?= csrf_hash() ?>' };
</script>
    <?= script_tag('public/assets/js/modules/academics/subject-class.js') ?>
<?= $this->endSection() ?>