<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/flatpickr/flatpickr.css') ?>
    <?= link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>

<style>
/* Month selector grid */
.month-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
}

.month-chip {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 6px 4px;
    border: 1.5px solid #e0e0ef;
    border-radius: 7px;
    font-size: .78rem;
    font-weight: 500;
    color: #555566;
    cursor: pointer;
    transition: all .15s;
    user-select: none;
    background: #fafafa;
}

.month-chip input[type="checkbox"] {
    display: none;
}

.month-chip:has(input:checked),
.month-chip.selected {
    background: #696cff;
    border-color: #696cff;
    color: #fff;
}

.month-chip:hover {
    border-color: #696cff;
    color: #696cff;
}

.month-chip:has(input:checked):hover,
.month-chip.selected:hover {
    background: #5558e3;
    color: #fff;
}

/* Animate month section */
#monthSection {
    overflow: hidden;
    transition: max-height .3s ease, opacity .3s ease;
    max-height: 0;
    opacity: 0;
}

#monthSection.visible {
    max-height: 300px;
    opacity: 1;
}

/* Section divider label */
.field-section-label {
    font-size: .7rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #a5a5b8;
    margin: 1.25rem 0 .75rem;
    padding-bottom: .4rem;
    border-bottom: 1px solid #f0f0f8;
}
</style>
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
                        <th>Fee Type</th>
                        <th>Assets</th>
                        <th>Liability</th>
                        <th>Revenue</th>
                        <th>Time Period</th>
                        <th>Fee Frequency</th>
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
                <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Fee Type</h5>
                <button type="button" class="btn-close text-reset"
                        data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>

            <div class="offcanvas-body mx-0 flex-grow-0 p-6 h-100">
                <form id="addFeeTypeForm">
                    <?= form_hidden('hiddenDbId') ?>
                    <?= form_hidden('fees_freq') ?> <!-- populated by EnterpriseCRUD fillForm() on edit -->

                    <!-- ── Basic Info ──────────────────────────────────── -->
                    <p class="field-section-label">Basic Information</p>

                    <!-- Fee Type Name -->
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Fee_TypeName">
                            Fee Type Name <span class="text-danger">*</span>
                        </label>
                        <?= form_input([
                            'name'        => 'Fee_TypeName',
                            'id'          => 'Fee_TypeName',
                            'placeholder' => 'e.g. Monthly Fee',
                            'class'       => 'form-control',
                            'maxlength'   => '50',
                        ]) ?>
                    </div>

                    <!-- ── Accounting ──────────────────────────────────── -->
                    <p class="field-section-label">Chart of Accounts</p>

                    <!-- Assets -->
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="COA_Assets">
                            Assets Account <span class="text-danger">*</span>
                        </label>
                        <select id="COA_Assets" name="COA_Assets"
                                class="selectpicker w-100" data-style="btn-default"
                                data-live-search="true" title="Select Assets Account">
                            <?php foreach ($FeeTypeAssets as $row) : ?>
                                <option value="<?= esc($row['lvl4_id']) ?>">
                                    <?= esc($row['lvl4_names']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <!-- Liability -->
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="COA_Liability">
                            Liability Account <span class="text-danger">*</span>
                        </label>
                        <select id="COA_Liability" name="COA_Liability"
                                class="selectpicker w-100" data-style="btn-default"
                                data-live-search="true" title="Select Liability Account">
                            <?php foreach ($FeeTypeLiability as $row) : ?>
                                <option value="<?= esc($row['lvl4_id']) ?>">
                                    <?= esc($row['lvl4_names']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <!-- Revenue -->
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="COA_Revenue">
                            Revenue Account <span class="text-danger">*</span>
                        </label>
                        <select id="COA_Revenue" name="COA_Revenue"
                                class="selectpicker w-100" data-style="btn-default"
                                data-live-search="true" title="Select Revenue Account">
                            <?php foreach ($FeeTypeRevenue as $row) : ?>
                                <option value="<?= esc($row['lvl4_id']) ?>">
                                    <?= esc($row['lvl4_names']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <!-- ── Time Period ─────────────────────────────────── -->
                    <p class="field-section-label">Collection Settings</p>

                    <!-- Time Period -->
                    <div class="mb-4 form-control-validation">
                        <label class="form-label" for="Time_Period">
                            Time Period <span class="text-danger">*</span>
                        </label>
                        <select id="Time_Period" name="Time_Period"
                                class="selectpicker w-100" data-style="btn-default"
                                title="Select Time Period">
                            <option value="1">Periodic</option>
                            <option value="2">At Admission Time</option>
                            <option value="3">Any Time</option>
                            <option value="4">System Defined</option>
                        </select>
                    </div>

                    <!-- Month Selector — visible only when Periodic is selected -->
                    <div id="monthSection">
                        <div class="mb-4">
                            <label class="form-label d-flex align-items-center justify-content-between">
                                <span>Applicable Months <span class="text-danger">*</span></span>
                                <button type="button" id="toggleAllMonths"
                                        class="btn btn-xs btn-outline-primary py-0 px-2"
                                        style="font-size:.72rem">
                                    Select All
                                </button>
                            </label>

                            <div class="month-grid">
                                <?php
                                $months = [
                                    1  => 'Jan', 2  => 'Feb', 3  => 'Mar',
                                    4  => 'Apr', 5  => 'May', 6  => 'Jun',
                                    7  => 'Jul', 8  => 'Aug', 9  => 'Sep',
                                    10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
                                ];
                                foreach ($months as $num => $label) : ?>
                                    <label class="month-chip" data-month="<?= $num ?>">
                                        <input type="checkbox" name="fees_freq[]" value="<?= $num ?>">
                                        <?= $label ?>
                                    </label>
                                <?php endforeach ?>
                            </div>

                            <!-- Hidden field so FormValidation can validate month selection -->
                            <input type="hidden" id="fees_freq_validate" name="fees_freq_validate">
                            <div id="monthError" class="invalid-feedback d-none" style="display:block!important">
                                Please select at least one month.
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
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
    <?= script_tag('public/assets/js/mws-add-fee-type.js') ?>
<?= $this->endSection() ?>