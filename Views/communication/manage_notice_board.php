<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style {csp-style-nonce}>
.nb-card    { border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);margin-bottom:1.2rem;transition:box-shadow .15s; }
.nb-card:hover  { box-shadow:0 4px 24px rgba(105,108,255,.14); }
.nb-card.pinned  { border-left:4px solid #ff9f43; }
.nb-card.urgent  { border-left:4px solid #ea5455; }
.nb-card.general { border-left:4px solid #696cff; }
.nb-card.holiday { border-left:4px solid #28c76f; }
.nb-card.exam    { border-left:4px solid #00cfe8; }
.nb-card.fee     { border-left:4px solid #ff9f43; }
.type-badge { font-size:.68rem;padding:2px 8px;border-radius:10px;font-weight:700; }
.pin-badge  { background:#ff9f4318;color:#ff9f43;font-size:.66rem;padding:1px 6px;border-radius:8px; }
.nb-body    { font-size:.84rem;color:#5e5873;white-space:pre-wrap;line-height:1.7; }
.filter-btn { border:1.5px solid #eeeeff;border-radius:20px;padding:4px 14px;font-size:.74rem;background:#fff;cursor:pointer;transition:all .12s; }
.filter-btn.active { background:#696cff;color:#fff;border-color:#696cff; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h5 class="fw-bold mb-1">Notice Board</h5>
            <small class="text-muted">Post and manage school notices, circulars and announcements</small>
        </div>
        <button class="btn btn-primary" id="btnAddNotice">
            <i class="ti tabler-plus me-1"></i>Post New Notice
        </button>
    </div>

    <!-- Type filter pills -->
    <div class="d-flex gap-2 flex-wrap mb-4">
        <button class="filter-btn active" data-filter="">All</button>
        <button class="filter-btn" data-filter="General">General</button>
        <button class="filter-btn" data-filter="Urgent">Urgent</button>
        <button class="filter-btn" data-filter="Holiday">Holiday</button>
        <button class="filter-btn" data-filter="Exam">Exam</button>
        <button class="filter-btn" data-filter="Fee">Fee</button>
        <button class="filter-btn" data-filter="Event">Event</button>
        <button class="filter-btn" data-filter="Circular">Circular</button>
    </div>

    <!-- Summary pills (populated by JS) -->
    <div class="row g-3 mb-4" id="noticeSummary"></div>

    <!-- Notice cards (populated by JS) -->
    <div id="noticeCards">
        <div class="text-center py-5 text-muted">
            <span class="spinner-border spinner-border-sm me-2"></span>Loading...
        </div>
    </div>

</div>

<!-- Add / Edit Notice Modal -->
<div class="modal fade" id="noticeModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0"
                 style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="noticeModalTitle">Post New Notice</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="nm_id">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Title <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="nm_title" class="form-control"
                               placeholder="e.g. School Holiday on Eid — 3 Days Off">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Notice Type</label>
                        <select id="nm_type" class="form-select">
                            <option value="General">General</option>
                            <option value="Urgent">Urgent</option>
                            <option value="Holiday">Holiday</option>
                            <option value="Exam">Exam</option>
                            <option value="Fee">Fee</option>
                            <option value="Event">Event</option>
                            <option value="Circular">Circular</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Audience</label>
                        <select id="nm_role" class="form-select">
                            <option value="All">All (Students + Staff + Parents)</option>
                            <option value="Students">Students Only</option>
                            <option value="Staff">Staff Only</option>
                            <option value="Parents">Parents Only</option>
                            <option value="Teachers">Teachers Only</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Expire Date</label>
                        <input type="date" id="nm_until" class="form-control">
                        <small class="text-muted" style="font-size:.7rem;">Leave blank = never expires</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Notice Content <span class="text-danger">*</span>
                        </label>
                        <textarea id="nm_body" class="form-control" rows="6"
                                  placeholder="Write the notice content here..."></textarea>
                    </div>
                    <div class="col-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="nm_pinned" value="1">
                            <label class="form-check-label fw-semibold" for="nm_pinned" style="font-size:.78rem;">
                                <i class="ti tabler-pin me-1 text-warning"></i>Pin to top of board
                            </label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="nm_active" value="1" checked>
                            <label class="form-check-label fw-semibold" for="nm_active" style="font-size:.78rem;">
                                Active / Visible
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveNotice">
                    <i class="ti tabler-device-floppy me-1"></i>Post Notice
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/communication/notice-board.js') ?>
<?= $this->endSection() ?>