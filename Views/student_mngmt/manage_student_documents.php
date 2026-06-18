<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
.doc-card {
    border-radius: 12px;
    border: 1.5px solid #eeeeff;
    padding: 12px;
    background: #fff;
    transition: border-color .15s, box-shadow .15s;
    margin-bottom: 10px;
}
.doc-card:hover { border-color: #696cff50; box-shadow: 0 2px 12px rgba(105,108,255,.1); }
.doc-icon {
    width: 40px; height: 40px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; flex-shrink: 0;
}
.doc-verified   { background: #28c76f18; color: #28c76f; }
.doc-unverified { background: #ff9f4318; color: #ff9f43; }
.doc-pdf  { background: #ea545518; color: #ea5455; }
.doc-img  { background: #696cff18; color: #696cff; }
.doc-file { background: #00cfe818; color: #00cfe8; }

.student-search-box {
    position: relative;
}
.search-dropdown {
    position: absolute; z-index: 999;
    background: #fff; border: 1px solid #eeeeff;
    border-radius: 10px; width: 100%;
    max-height: 220px; overflow-y: auto;
    box-shadow: 0 4px 16px rgba(0,0,0,.1);
    top: 100%;
}
.search-item {
    padding: 8px 14px; font-size: .82rem;
    cursor: pointer; border-bottom: 1px solid #f4f4f8;
}
.search-item:hover { background: #f8f8ff; }
.search-item:last-child { border-bottom: none; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="row g-4">

        <!-- ── Left: Search & Upload ──────────────────────────────────────── -->
        <div class="col-xl-4">

            <!-- Student Search -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold">Find Student</h5>
                    <small class="text-muted">Search by name or registration number</small>
                </div>
                <div class="card-body">
                    <div class="student-search-box">
                        <input type="text" id="studentSearch" class="form-control"
                               placeholder="Type name or reg number...">
                        <div id="searchDropdown" class="search-dropdown" style="display:none;"></div>
                    </div>

                    <!-- Selected student card -->
                    <div id="selectedStudentCard" style="display:none;" class="mt-3 p-3 rounded"
                         style="background:#f8f8ff;border:1px solid #eeeeff;">
                        <div class="d-flex align-items-center gap-2">
                            <div id="selAvatar"
                                 style="width:38px;height:38px;border-radius:50%;
                                        background:linear-gradient(135deg,#696cff,#8a84ff);
                                        display:flex;align-items:center;justify-content:center;
                                        font-size:.65rem;font-weight:800;color:#fff;flex-shrink:0;">
                            </div>
                            <div>
                                <div id="selName" class="fw-semibold" style="font-size:.86rem;"></div>
                                <div id="selInfo" class="text-muted" style="font-size:.74rem;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Upload Form -->
            <div class="card" id="uploadCard" style="display:none;">
                <div class="card-header">
                    <h5 class="mb-0 fw-bold">Upload Document</h5>
                </div>
                <div class="card-body">
                    <form id="uploadForm" enctype="multipart/form-data">
                        <input type="hidden" name="student_id" id="uploadStudentId">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Document Type</label>
                            <select name="doc_type" class="form-select">
                                <?php foreach ($docTypes as $t): ?>
                                <option value="<?= $t ?>"><?= $t ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Document Title <span class="text-danger">*</span></label>
                            <input type="text" name="doc_title" class="form-control"
                                   placeholder="e.g. Father CNIC Copy, Grade 5 Result">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">File <span class="text-danger">*</span></label>
                            <input type="file" name="doc_file" id="docFile" class="form-control"
                                   accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx">
                            <small class="text-muted" style="font-size:.72rem;">
                                Allowed: JPG, PNG, PDF, DOC · Max 5MB
                            </small>
                            <!-- File preview -->
                            <div id="filePreview" style="display:none;margin-top:8px;">
                                <img id="imgPreview" src="" alt="" style="max-width:100%;max-height:120px;border-radius:8px;border:1px solid #eeeeff;">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea name="doc_notes" class="form-control" rows="2"
                                      placeholder="Optional notes..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100" id="uploadBtn">
                            <i class="ti tabler-upload me-1"></i>Upload Document
                        </button>
                    </form>
                </div>
            </div>

        </div>

        <!-- ── Right: Documents List ─────────────────────────────────────── -->
        <div class="col-xl-8">

            <!-- Empty state -->
            <div id="docsEmptyState" class="card">
                <div class="card-body text-center py-5 text-muted">
                    <i class="ti tabler-file-search"
                       style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>
                    Search and select a student to view their documents.
                </div>
            </div>

            <!-- Documents panel (shown after student selected) -->
            <div id="docsPanel" style="display:none;">

                <!-- Stats bar -->
                <div class="row g-3 mb-3" id="docStats"></div>

                <!-- Documents list -->
                <div id="docsList"></div>

            </div>

        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
window._PAGE = { BASE: '<?= base_url() ?>', CSRF: '<?= csrf_hash() ?>', CSRF_NAME: '<?= csrf_token() ?>' };
</script>
    <?= script_tag('public/assets/js/modules/students/student-documents.js') ?>
<?= $this->endSection() ?>