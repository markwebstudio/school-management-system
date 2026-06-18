<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/flatpickr/flatpickr.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
        <div class="card-datatable table-responsive">
            <table id="datatable" class="datatables-users table table-bordered table-sm">
                <thead class="border-top">
                    <tr>
                        <th></th>
                        <th>#</th>
                        <th>Status</th>
                        <th>Session Name</th>
                        <th>From Date</th>
                        <th>To Date</th>
                        <th></th>
                    </tr>
                </thead>
            </table>
        </div>

        <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser"
             data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="offcanvasAddUserLabel">
            <div class="offcanvas-header border-bottom">
                <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Academic Session</h5>
                <button type="button" class="btn-close text-reset"
                        data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body mx-0 flex-grow-0 p-6 h-100">
                <form id="addNewFYForm">
                    <?= form_hidden('hiddenDbId') ?>

                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Year_Name">
                            Session Name <span class="text-danger">*</span>
                        </label>
                        <?= form_input([
                            'name'        => 'Year_Name',
                            'id'          => 'Year_Name',
                            'placeholder' => 'e.g. 2025-2026',
                            'class'       => 'form-control',
                        ]) ?>
                    </div>

                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="flatpickr-range">
                            Date Range <span class="text-danger">*</span>
                        </label>
                        <?= form_input([
                            'name'        => 'Date_Range',
                            'id'          => 'flatpickr-range',
                            'class'       => 'form-control',
                            'placeholder' => 'YYYY-MM-DD to YYYY-MM-DD',
                        ]) ?>
                    </div>

                    <?php /* Hidden date fields — set by flatpickr, read by controller */ ?>
                    <input type="hidden" name="start_date" id="start_date">
                    <input type="hidden" name="end_date"   id="end_date">

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary data-submit">Submit</button>
                        <button type="reset" class="btn btn-label-danger"
                                data-bs-dismiss="offcanvas">Cancel</button>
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
    <?= script_tag('public/assets/libs/cleave-zen/cleave-zen.js') ?>
    <?= script_tag('public/assets/libs/flatpickr/flatpickr.js') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/core/enterprise-crud.js') ?>
    <?= script_tag('public/assets/js/mws-academic-session.js') ?>
<?= $this->endSection() ?>