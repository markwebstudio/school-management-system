<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
    <?= link_tag('public/assets/libs/flatpickr/flatpickr.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">

        <!-- ── Stats Pills Row ───────────────────────────────────────────── -->
        <div class="card-header border-bottom d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <!-- Total -->
                <div style="padding:7px 16px;border-radius:10px;background:#696cff15;border:1.5px solid #696cff30;cursor:default;">
                    <span style="font-size:1.05rem;font-weight:800;color:#696cff;" id="countAll">0</span>
                    <span style="font-size:.78rem;color:#8892a4;margin-left:5px;">Total</span>
                </div>
                <!-- Public -->
                <div style="padding:7px 16px;border-radius:10px;background:#28c76f15;border:1.5px solid #28c76f30;cursor:default;">
                    <span style="font-size:1.05rem;font-weight:800;color:#28c76f;" id="countPublic">0</span>
                    <span style="font-size:.78rem;color:#8892a4;margin-left:5px;">Public</span>
                </div>
                <!-- School -->
                <div style="padding:7px 16px;border-radius:10px;background:#ff9f4315;border:1.5px solid #ff9f4330;cursor:default;">
                    <span style="font-size:1.05rem;font-weight:800;color:#ff9f43;" id="countSchool">0</span>
                    <span style="font-size:.78rem;color:#8892a4;margin-left:5px;">School</span>
                </div>
                <!-- Optional -->
                <div style="padding:7px 16px;border-radius:10px;background:#00cfe815;border:1.5px solid #00cfe830;cursor:default;">
                    <span style="font-size:1.05rem;font-weight:800;color:#00cfe8;" id="countOptional">0</span>
                    <span style="font-size:.78rem;color:#8892a4;margin-left:5px;">Optional</span>
                </div>
            </div>

            <!-- Filter + Add -->
            <div class="d-flex align-items-center gap-2">
                <select class="form-select form-select-sm" id="filterSession" style="min-width:150px;">
                    <option value="">All Sessions</option>
                    <?php foreach ($sessions as $s): ?>
                    <option value="<?= esc($s['academicsess_id']) ?>"><?= esc($s['acadsess_name']) ?></option>
                    <?php endforeach ?>
                </select>
                <button class="btn btn-sm btn-label-primary" id="btnFilter">
                    <i class="ti tabler-filter me-1"></i>Filter
                </button>
                <button class="btn btn-primary btn-sm add-new"
                        id="btnAddHoliday"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#offcanvasHoliday">
                    <i class="ti tabler-plus me-1"></i>Add Holiday
                </button>
            </div>
        </div>

        <!-- ── Table ─────────────────────────────────────────────────────── -->
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0" id="dtHolidays">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Holiday Name</th>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Type</th>
                        <th>Session</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="holidayTbody">
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <span class="spinner-border spinner-border-sm me-2"></span>Loading...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ── Offcanvas Form ────────────────────────────────────────────── -->
        <div class="offcanvas offcanvas-end"
             tabindex="-1"
             id="offcanvasHoliday"
             data-bs-backdrop="static"
             data-bs-keyboard="false"
             aria-labelledby="offcanvasHolidayLabel">

            <div class="offcanvas-header border-bottom">
                <h5 id="offcanvasHolidayLabel" class="offcanvas-title">Add Holiday</h5>
                <button type="button" class="btn-close text-reset"
                        data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>

            <div class="offcanvas-body mx-0 flex-grow-0 p-6 h-100">
                <form id="holidayForm" autocomplete="off">
                    <?= form_hidden('hiddenDbId') ?>

                    <!-- Holiday Name -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="holiday_name">
                            Holiday Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="holiday_name" id="holiday_name"
                               class="form-control" placeholder="e.g. Eid ul Fitr" maxlength="100">
                    </div>

                    <!-- Date -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="holidayDate">
                            Date <span class="text-danger">*</span>
                        </label>
                        <input type="date" name="holiday_date" id="holidayDate" class="form-control">
                    </div>

                    <!-- Type -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="holiday_type">
                            Holiday Type <span class="text-danger">*</span>
                        </label>
                        <select name="holiday_type" id="holiday_type" class="form-select">
                            <option value="Public">Public Holiday</option>
                            <option value="School">School Holiday</option>
                            <option value="Optional">Optional</option>
                        </select>
                    </div>

                    <!-- Academic Session -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="session_id">Academic Session</label>
                        <select name="session_id" id="session_id" class="form-select">
                            <option value="">All Sessions</option>
                            <?php foreach ($sessions as $s): ?>
                            <option value="<?= esc($s['academicsess_id']) ?>"><?= esc($s['acadsess_name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <!-- Description -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="description">Description</label>
                        <textarea name="description" id="description"
                                  class="form-control" rows="3"
                                  placeholder="Optional note..."></textarea>
                    </div>

                    <div class="d-flex gap-2 mt-2">
                        <button type="submit" class="btn btn-primary data-submit">Submit</button>
                        <button type="reset" class="btn btn-label-danger"
                                data-bs-dismiss="offcanvas">Cancel</button>
                    </div>
                </form>
            </div>
        </div>

    </div><!-- /.card -->
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/academics/mws-holidays.js') ?>
<?= $this->endSection() ?>