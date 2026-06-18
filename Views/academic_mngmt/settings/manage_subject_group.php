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
                        <th>Group Name</th>
                        <th>Code</th>
                        <th>Description</th>
                        <th></th>
                    </tr>
                </thead>
            </table>
        </div>

        <!-- ── Offcanvas Form ─────────────────────────────────────────────── -->
        <div class="offcanvas offcanvas-end"
             tabindex="-1"
             id="offcanvasAddUser"
             data-bs-backdrop="static"
             data-bs-keyboard="false"
             aria-labelledby="offcanvasAddUserLabel">

            <div class="offcanvas-header border-bottom">
                <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Subject Group</h5>
                <button type="button" class="btn-close text-reset"
                        data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>

            <div class="offcanvas-body mx-0 flex-grow-0 p-6 h-100">
                <form id="addSubjectGroupForm">
                    <?= form_hidden('hiddenDbId') ?>

                    <!-- Group Name -->
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="group_name">
                            Group Name <span class="text-danger">*</span>
                        </label>
                        <?= form_input([
                            'name'        => 'group_name',
                            'id'          => 'group_name',
                            'placeholder' => 'e.g. Science Group, Arts Group',
                            'class'       => 'form-control',
                            'maxlength'   => '100',
                        ]) ?>
                    </div>

                    <!-- Group Code -->
                    <div class="mb-4">
                        <label class="form-label" for="group_code">
                            Group Code <span class="text-muted" style="font-size:.8rem;">(optional)</span>
                        </label>
                        <?= form_input([
                            'name'        => 'group_code',
                            'id'          => 'group_code',
                            'placeholder' => 'e.g. SCI, ART, COM',
                            'class'       => 'form-control text-uppercase',
                            'maxlength'   => '20',
                        ]) ?>
                        <small class="text-muted">Short code used in reports and result cards.</small>
                    </div>

                    <!-- Description -->
                    <div class="mb-4">
                        <label class="form-label" for="description">
                            Description <span class="text-muted" style="font-size:.8rem;">(optional)</span>
                        </label>
                        <textarea name="description" id="description"
                                  class="form-control" rows="3"
                                  placeholder="Brief description of this subject group..."></textarea>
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
    <?= script_tag('public/assets/js/modules/academics/subject-group.js') ?>
<?= $this->endSection() ?>