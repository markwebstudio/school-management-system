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
                        <th>Bank Name</th>
                        <th>Account Title</th>
                        <th>Account Number</th>
                        <th>Bank Contact</th>
                        <th></th>
                    </tr>
                </thead>
            </table>
        </div>

        <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser"
             data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="offcanvasAddUserLabel">
            <div class="offcanvas-header border-bottom">
                <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Bank Account</h5>
                <button type="button" class="btn-close text-reset"
                        data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body mx-0 flex-grow-0 p-6 h-100">
                <form id="addBankAccountForm">
                    <?= form_hidden('hiddenDbId') ?>

                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Bank_Name">Bank Name <span class="text-danger">*</span></label>
                        <?= form_input(['name' => 'Bank_Name', 'id' => 'Bank_Name', 'placeholder' => 'e.g. Meezan Bank', 'class' => 'form-control']) ?>
                    </div>
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Account_Title">Account Title <span class="text-danger">*</span></label>
                        <?= form_input(['name' => 'Account_Title', 'id' => 'Account_Title', 'placeholder' => 'Enter account title', 'class' => 'form-control']) ?>
                    </div>
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Account_Number">Account Number <span class="text-danger">*</span></label>
                        <?= form_input(['name' => 'Account_Number', 'id' => 'Account_Number', 'placeholder' => 'Enter account number', 'class' => 'form-control']) ?>
                    </div>
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Bank_Address">Bank Address <span class="text-danger">*</span></label>
                        <?= form_input(['name' => 'Bank_Address', 'id' => 'Bank_Address', 'placeholder' => 'Enter bank address', 'class' => 'form-control']) ?>
                    </div>
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Bank_ContactNum">Bank Contact No.</label>
                        <?= form_input(['name' => 'Bank_ContactNum', 'id' => 'Bank_ContactNum', 'placeholder' => 'Enter bank contact number', 'class' => 'form-control']) ?>
                    </div>
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Contact_Person">Contact Person</label>
                        <?= form_input(['name' => 'Contact_Person', 'id' => 'Contact_Person', 'placeholder' => 'Enter contact person name', 'class' => 'form-control']) ?>
                    </div>
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Contact_PersonNum">Contact Person Number</label>
                        <?= form_input(['name' => 'Contact_PersonNum', 'id' => 'Contact_PersonNum', 'placeholder' => 'Enter contact person number', 'class' => 'form-control']) ?>
                    </div>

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
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/core/enterprise-crud.js') ?>
    <?= script_tag('public/assets/js/mws-add-bank-account.js') ?>
<?= $this->endSection() ?>