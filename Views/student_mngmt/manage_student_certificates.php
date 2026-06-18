<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="row g-4">

        <!-- ── Issue Certificate Form ─────────────────────────────────────── -->
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold">Issue Certificate</h5>
                    <small class="text-muted">Issue a new certificate for any student</small>
                </div>
                <div class="card-body">
                    <!-- Student Search -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Search Student</label>
                        <input type="text" id="studentSearch" class="form-control"
                               placeholder="Type name or registration number...">
                        <div id="studentSuggestions" style="position:relative;"></div>
                    </div>

                    <!-- Selected student display -->
                    <div id="selectedStudent" style="display:none;"
                         class="p-2 mb-3 rounded" style="background:#f8f8ff;border:1px solid #eeeeff;">
                        <div class="fw-semibold" id="selName" style="font-size:.86rem;"></div>
                        <div class="text-muted" id="selInfo" style="font-size:.74rem;"></div>
                        <input type="hidden" id="selectedStudentId">
                    </div>

                    <form id="certForm">
                        <input type="hidden" name="student_id" id="certStudentId">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Certificate Type <span class="text-danger">*</span></label>
                            <select name="cert_type" class="form-select" id="certType">
                                <?php foreach ($certTypes as $t): ?>
                                <option value="<?= $t ?>"><?= $t ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Issue Date <span class="text-danger">*</span></label>
                            <input type="date" name="issue_date" class="form-control"
                                   value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Reason</label>
                            <input type="text" name="reason" class="form-control"
                                   placeholder="e.g. Leaving school, moving city...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Remarks</label>
                            <textarea name="remarks" class="form-control" rows="2"
                                      placeholder="Additional remarks..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" id="issueCertBtn">
                            <i class="ti tabler-certificate me-1"></i>Issue Certificate
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ── Issued Certificates List ──────────────────────────────────── -->
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-0 fw-bold">Issued Certificates</h5>
                        <small class="text-muted">All certificates issued to students</small>
                    </div>
                </div>
                <div class="card-datatable table-responsive">
                    <table id="dtCerts" class="datatables-users table table-bordered table-sm">
                        <thead class="border-top">
                            <tr>
                                <th>#</th>
                                <th>Cert No.</th>
                                <th>Type</th>
                                <th>Student</th>
                                <th>Class</th>
                                <th>Issue Date</th>
                                <th>Printed</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/datatables-bs5/datatables-bootstrap5.js') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
window._PAGE = { BASE: '<?= base_url() ?>', CSRF: '<?= csrf_hash() ?>' };
</script>
    <?= script_tag('public/assets/js/modules/students/student-certificates.js') ?>
<?= $this->endSection() ?>