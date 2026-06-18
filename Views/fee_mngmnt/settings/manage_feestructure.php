<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/flatpickr/flatpickr.css') ?>
    <?= link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Class Selector Card -->
    <div class="card">
        <div class="card-body">
            <div class="mb-2 text-center">
                <h5 class="fw-bold mb-3">Select Class</h5>

                <select id="Class_Name"
                        class="selectpicker w-100"
                        data-style="btn-outline-secondary"
                        data-live-search="true">

                    <option value="">-- Select Class --</option>

                    <?php foreach ($ActiveClasses as $row) : ?>
                        <option value="<?= esc($row['class_id']) ?>">
                            <?= esc($row['class_name']) ?>
                        </option>
                    <?php endforeach ?>

                </select>
            </div>
        </div>
    </div>

    <!-- Fee Structure Table (injected by JS) -->
    <div id="dynamicBody"></div>

</div><!-- /container -->

<!-- Toast Notification -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100">
    <div id="liveToast" class="toast text-bg-primary" role="alert" aria-live="assertive">
        <div class="d-flex">
            <div class="toast-body" id="toastMsg"></div>
            <button type="button"
                    class="btn-close btn-close-white me-2 m-auto"
                    data-bs-dismiss="toast"
                    aria-label="Close">
            </button>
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
    <?= script_tag('public/assets/js/modules/fees/mws-fee-structure.js') ?>
<?= $this->endSection() ?>