<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Header Action -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h5 class="fw-bold mb-1">Exam Schedule</h5>
            <small class="text-muted">Create and manage exam terms (1st Term, 2nd Term, 3rd Term, Annual, etc.)</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('mws-exam-settings/exam-types') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="ti tabler-settings me-1"></i>Exam Types
            </a>
            <button class="btn btn-primary" id="btnAddExam">
                <i class="ti tabler-plus me-1"></i>Create New Exam
            </button>
        </div>
    </div>

    <!-- Summary pills -->
    <div class="row g-3 mb-4" id="examSummary"></div>

    <!-- Exam Cards -->
    <div class="row g-3" id="examCards">
        <div class="col-12 text-center py-5 text-muted">
            <span class="spinner-border spinner-border-sm me-2"></span>Loading exams...
        </div>
    </div>

</div>

<!-- Add/Edit Exam Modal -->
<div class="modal fade" id="examModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0"
                 style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="examModalTitle">Create New Exam</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="em_exam_id">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Exam Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="em_name" class="form-control"
                               placeholder="e.g. Mid Term Exam 2026, Annual Exam 2026">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Exam Type
                            <a href="<?= base_url('mws-exam-settings/exam-types') ?>" target="_blank"
                               class="ms-1 text-muted" style="font-size:.68rem;" title="Manage Exam Types">
                                <i class="ti tabler-settings"></i>
                            </a>
                        </label>
                        <select id="em_type" class="form-select">
                            <option value="">-- Loading types... --</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Status</label>
                        <select id="em_status" class="form-select">
                            <option value="Draft">Draft</option>
                            <option value="Active">Active</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Start Date <span class="text-danger">*</span></label>
                        <input type="date" id="em_start" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">End Date <span class="text-danger">*</span></label>
                        <input type="date" id="em_end" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Default Total Marks</label>
                        <input type="number" id="em_total" class="form-control" value="100" min="1">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Default Passing Marks</label>
                        <input type="number" id="em_passing" class="form-control" value="33" min="1">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Remarks</label>
                        <textarea id="em_remarks" class="form-control" rows="2"
                                  placeholder="Optional notes about this exam..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveExam">
                    <i class="ti tabler-device-floppy me-1"></i>Save Exam
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/exams/manage-exam-schedule.js') ?>
<?= $this->endSection() ?>