<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css') ?>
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
                        <th>Subject Name</th>
                        <th>Subject Type</th>
                        <th></th>
                    </tr>
                </thead>
            </table>
        </div>

        <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser"
             data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="offcanvasAddUserLabel">
            <div class="offcanvas-header border-bottom">
                <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Subject</h5>
                <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body mx-0 flex-grow-0 p-6 h-100">
                <form id="addNewSubjectForm">
                    <?= form_hidden('hiddenDbId') ?>

                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Subject_Name">Subject Name <span class="text-danger">*</span></label>
                        <?= form_input(['name' => 'Subject_Name', 'id' => 'Subject_Name', 'placeholder' => 'e.g. Urdu, English', 'class' => 'form-control']) ?>
                    </div>

                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Subject_Type">Subject Type <span class="text-danger">*</span></label>
                        <select id="Subject_Type" name="Subject_Type" class="selectpicker w-100" data-style="btn-default" title="Select Type">
                            <option value="1">Written</option>
                            <option value="2">Oral</option>
                        </select>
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
    <?= script_tag('public/assets/libs/bootstrap-select/bootstrap-select.js') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/core/enterprise-crud.js') ?>
    <?= script_tag('public/assets/js/modules/academics/mws-add-subject.js') ?>
<?= $this->endSection() ?>