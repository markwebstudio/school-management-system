<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Info Banner -->
    <div class="alert alert-info d-flex gap-2 mb-4" style="border-radius:12px;border:none;background:#696cff15;border-left:4px solid #696cff;">
        <i class="ti tabler-info-circle mt-1" style="color:#696cff;font-size:1.1rem;flex-shrink:0;"></i>
        <div style="font-size:.82rem;color:#555;">
            <strong style="color:#696cff;">How Exam Types work:</strong>
            Add your school's exam terms here (e.g. <em>1st Term, 2nd Term, 3rd Term, Monthly Test</em>).
            These will appear in the <strong>Create New Exam</strong> dropdown so staff can categorize each exam correctly.
            Positions and results are calculated per exam — use <strong>3rd Term / Annual</strong> for combined final positions.
        </div>
    </div>

    <div class="card">
        <div class="card-datatable table-responsive">
            <table id="datatable" class="datatables-users table table-bordered table-sm">
                <thead class="border-top">
                    <tr>
                        <th></th>
                        <th>#</th>
                        <th>Status</th>
                        <th>Exam Type Name</th>
                        <th>Code</th>
                        <th>Description</th>
                        <th>Sort Order</th>
                        <th></th>
                    </tr>
                </thead>
            </table>
        </div>

        <!-- ── Offcanvas Form ──────────────────────────────────────────── -->
        <div class="offcanvas offcanvas-end"
             tabindex="-1"
             id="offcanvasAddUser"
             data-bs-backdrop="static"
             data-bs-keyboard="false"
             aria-labelledby="offcanvasAddUserLabel">

            <div class="offcanvas-header border-bottom">
                <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Exam Type</h5>
                <button type="button" class="btn-close text-reset"
                        data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>

            <div class="offcanvas-body mx-0 flex-grow-0 p-6 h-100">
                <form id="addExamTypeForm">
                    <?= form_hidden('hiddenDbId') ?>

                    <!-- Exam Type Name -->
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="exam_type_name">
                            Exam Type Name <span class="text-danger">*</span>
                        </label>
                        <?= form_input([
                            'name'        => 'exam_type_name',
                            'id'          => 'exam_type_name',
                            'placeholder' => 'e.g. 1st Term, 2nd Term, 3rd Term, Annual, Monthly Test',
                            'class'       => 'form-control',
                            'maxlength'   => '100',
                        ]) ?>
                        <small class="text-muted">This name will appear in the Exam Schedule dropdown.</small>
                    </div>

                    <!-- Code (optional short label) -->
                    <div class="mb-4">
                        <label class="form-label" for="exam_type_code">
                            Short Code <span class="text-muted">(Optional)</span>
                        </label>
                        <?= form_input([
                            'name'        => 'exam_type_code',
                            'id'          => 'exam_type_code',
                            'placeholder' => 'e.g. T1, T2, T3, ANN, MON',
                            'class'       => 'form-control',
                            'maxlength'   => '10',
                        ]) ?>
                        <small class="text-muted">Used on report cards and printouts.</small>
                    </div>

                    <!-- Description -->
                    <div class="mb-4">
                        <label class="form-label" for="description">Description <span class="text-muted">(Optional)</span></label>
                        <?= form_textarea([
                            'name'        => 'description',
                            'id'          => 'description',
                            'placeholder' => 'e.g. First term exams held in March. Results issued separately.',
                            'class'       => 'form-control',
                            'rows'        => 3,
                        ]) ?>
                    </div>

                    <!-- Sort Order -->
                    <div class="mb-4">
                        <label class="form-label" for="sort_order">Sort Order</label>
                        <?= form_input([
                            'name'        => 'sort_order',
                            'id'          => 'sort_order',
                            'type'        => 'number',
                            'value'       => '0',
                            'class'       => 'form-control',
                            'min'         => '0',
                            'max'         => '999',
                        ]) ?>
                        <small class="text-muted">Lower number appears first in dropdown (1st Term = 1, 2nd Term = 2, etc.).</small>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary data-submit">Submit</button>
                        <button type="reset" class="btn btn-label-danger" data-bs-dismiss="offcanvas">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/moment/moment.js') ?>
    <?= script_tag('public/assets/libs/datatables-bs5/datatables-bootstrap5.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/popular.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/bootstrap5.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/auto-focus.js') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/core/enterprise-crud.js') ?>
    <?= script_tag('public/assets/js/modules/exams/exam-type.js') ?>
<?= $this->endSection() ?>