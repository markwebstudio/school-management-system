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
    <div class="card">
        <div class="card-datatable table-responsive">
            <table id="datatable" class="datatables-users table table-bordered table-sm">
                <thead class="border-top">
                    <tr>
                        <th></th>
                        <th>#</th>
                        <th>Status</th>
                        <th>Shift Name</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th></th>
                    </tr>
                </thead>
            </table>
        </div>

        <!-- ── Offcanvas Form ────────────────────────────────────────────── -->
        <div class="offcanvas offcanvas-end"
             tabindex="-1"
             id="offcanvasAddUser"
             data-bs-backdrop="static"
             data-bs-keyboard="false"
             aria-labelledby="offcanvasAddUserLabel">

            <div class="offcanvas-header border-bottom">
                <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Shift</h5>
                <button type="button" class="btn-close text-reset"
                        data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>

            <div class="offcanvas-body mx-0 flex-grow-0 p-6 h-100">
                <form id="addNewShiftForm" autocomplete="off">
                    <?= form_hidden('hiddenDbId') ?>

                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="shift_name">
                            Shift Name <span class="text-danger">*</span>
                        </label>
                        <?= form_input([
                            'name'        => 'shift_name',
                            'id'          => 'shift_name',
                            'placeholder' => 'e.g. Morning, Evening, Night',
                            'class'       => 'form-control',
                            'maxlength'   => '50',
                        ]) ?>
                    </div>

                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="start_time">
                            Start Time <span class="text-danger">*</span>
                        </label>
                        <input type="time" name="start_time" id="start_time" class="form-control" />
                    </div>

                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="end_time">
                            End Time <span class="text-danger">*</span>
                        </label>
                        <input type="time" name="end_time" id="end_time" class="form-control" />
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
    <?= script_tag('public/assets/js/modules/academics/mws-shifts.js') ?>
<?= $this->endSection() ?>