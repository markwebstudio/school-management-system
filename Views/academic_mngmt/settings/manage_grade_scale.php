<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="card">
        <div class="card-header border-bottom d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0 fw-bold">Grade Scale Configuration</h5>
                <small class="text-muted">Define mark ranges and letter grades for exam results</small>
            </div>
        </div>
        <div class="card-body">
            <!-- Grade visual guide -->
            <div class="row g-3 mb-4" id="gradeCards"></div>

            <!-- DataTable -->
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="dtGrades">
                    <thead class="table-light">
                        <tr>
                            <th>Grade</th>
                            <th>Min %</th>
                            <th>Max %</th>
                            <th>GPA</th>
                            <th>Remarks</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="gradeTbody">
                        <tr><td colspan="7" class="text-center text-muted py-4">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Offcanvas -->
        <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasGrade" data-bs-backdrop="static">
            <div class="offcanvas-header border-bottom">
                <h5 id="offcanvasGradeLabel" class="offcanvas-title">Add Grade</h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body p-4">
                <form id="gradeForm">
                    <?= form_hidden('hiddenDbId') ?>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Grade Name <span class="text-danger">*</span></label>
                            <input type="text" name="grade_name" class="form-control" placeholder="A+, A, B..." maxlength="5">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">GPA Points</label>
                            <input type="number" name="gpa_points" class="form-control" step="0.01" min="0" max="4" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Min Marks (%) <span class="text-danger">*</span></label>
                            <input type="number" name="min_marks" class="form-control" step="0.01" min="0" max="100" placeholder="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Max Marks (%) <span class="text-danger">*</span></label>
                            <input type="number" name="max_marks" class="form-control" step="0.01" min="0" max="100" placeholder="100">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Remarks</label>
                            <input type="text" name="remarks" class="form-control" placeholder="Excellent, Good, Pass, Fail">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Passing Grade?</label>
                            <select name="is_passing" class="form-select">
                                <option value="1">Yes (Pass)</option>
                                <option value="0">No (Fail)</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="ti tabler-device-floppy me-1"></i>Save
                        </button>
                        <button type="reset" class="btn btn-label-danger" data-bs-dismiss="offcanvas">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/academics/mws-grade-scale.js') ?>
<?= $this->endSection() ?>