<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
/* ── Page layout ─────────────────────────────────────────────────────────── */
.filter-card {
    border: none; border-radius: 14px;
    box-shadow: 0 2px 16px rgba(105,108,255,.1);
}
.filter-card .card-header {
    background: linear-gradient(135deg,#696cff,#8a84ff);
    border-radius: 14px 14px 0 0;
    padding: 1rem 1.5rem;
}
.filter-card .card-header h6 { color:#fff; margin:0; font-size:.82rem; letter-spacing:.07em; text-transform:uppercase; font-weight:700; }

/* ── Load Data button ────────────────────────────────────────────────────── */
.load-data-btn {
    width: 100%;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 0 20px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(135deg, #696cff 0%, #8a84ff 100%);
    color: #fff;
    cursor: pointer;
    position: relative;
    overflow: hidden;
    transition: all .22s cubic-bezier(.4,0,.2,1);
    box-shadow: 0 4px 14px rgba(105,108,255,.35);
    white-space: nowrap;
    font-family: inherit;
}
.load-data-btn::before {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,.18) 0%, transparent 55%);
    opacity: 0; transition: opacity .2s;
}
.load-data-btn::after {
    content: '';
    position: absolute; top: 0; left: -100%;
    width: 60%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.15), transparent);
    transition: left .5s ease;
}
.load-data-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(105,108,255,.48); }
.load-data-btn:hover::before { opacity: 1; }
.load-data-btn:hover::after  { left: 160%; }
.load-data-btn:active { transform: translateY(0) scale(.98); box-shadow: 0 3px 10px rgba(105,108,255,.3); }
.load-data-btn.loading { pointer-events: none; opacity: .85; }

.ldb-icon-wrap {
    width: 28px; height: 28px; border-radius: 7px;
    background: rgba(255,255,255,.2);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    transition: transform .25s;
}
.load-data-btn:hover .ldb-icon-wrap { transform: rotate(-10deg) scale(1.12); }
.ldb-icon { font-size: 1rem; color: #fff; line-height: 1; }

.ldb-text { flex: none; text-align: left; }
.ldb-main { display: block; font-size: .88rem; font-weight: 700; letter-spacing: .02em; line-height: 1; }
.ldb-sub  { display: block; font-size: .62rem; opacity: .72; margin-top: 2px; line-height: 1; }

.ldb-arrow {
    width: 22px; height: 22px; border-radius: 50%;
    background: rgba(255,255,255,.18);
    display: flex; align-items: center; justify-content: center;
    font-size: .78rem; flex-shrink: 0;
    transition: transform .2s, background .2s;
}
.load-data-btn:hover .ldb-arrow { transform: translateX(3px); background: rgba(255,255,255,.32); }

/* Loaded badge */
.loaded-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: linear-gradient(135deg,#f0fff4,#e8fff0);
    border: 1.5px solid #c3e6cb;
    color: #155724; border-radius: 20px;
    padding: 5px 14px;
    font-size: .78rem; font-weight: 700;
    animation: popIn .3s cubic-bezier(.34,1.56,.64,1);
}
@keyframes popIn {
    from { transform: scale(.7); opacity: 0; }
    to   { transform: scale(1);  opacity: 1; }
}
@keyframes spin {
    from { transform: rotate(0deg); }
    to   { transform: rotate(360deg); }
}

/* Select all button */
.sel-all-btn {
    display: inline-flex; align-items: center;
    gap: 6px; padding: 6px 16px;
    border-radius: 20px; font-size: .78rem; font-weight: 700;
    cursor: pointer;
    border: 1.5px solid #696cff;
    background: #fff; color: #696cff;
    transition: all .18s;
}
.sel-all-btn:hover { background: #696cff; color: #fff; transform: translateY(-1px); box-shadow: 0 3px 10px rgba(105,108,255,.25); }

/* ── Action toggle ───────────────────────────────────────────────────────── */
.action-toggle { display:flex; gap:10px; }
.action-btn {
    flex:1; padding:10px; border-radius:10px; border:2px solid #e0e0f0;
    background:#fff; cursor:pointer; text-align:center; transition:all .18s;
    font-weight:600; font-size:.82rem;
}
.action-btn.promote.active { background:#e8fff0; border-color:#28c76f; color:#28c76f; }
.action-btn.demote.active  { background:#fff0f0; border-color:#ea5455; color:#ea5455; }
.action-btn:not(.active)   { color:#8d8d9f; }

/* ── Student cards ───────────────────────────────────────────────────────── */
.student-select-card {
    border:2px solid #e0e0f0; border-radius:12px;
    padding:12px 14px; cursor:pointer;
    transition:all .18s; background:#fff; position:relative;
    display:flex; align-items:center; gap:12px;
}
.student-select-card:hover { border-color:#696cff; box-shadow:0 2px 12px rgba(105,108,255,.12); }
.student-select-card.selected { border-color:#696cff; background:#f0f0ff; }
.student-select-card .stu-avatar {
    width:44px; height:44px; border-radius:50%; object-fit:cover;
    border:2px solid #eeeeff; flex-shrink:0;
}
.student-select-card .stu-initials {
    width:44px; height:44px; border-radius:50%;
    background:linear-gradient(135deg,#696cff,#8a84ff);
    color:#fff; font-size:1rem; font-weight:700;
    display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.student-select-card .check-icon {
    position:absolute; top:8px; right:8px;
    width:20px; height:20px; border-radius:50%;
    background:#696cff; color:#fff;
    display:none; align-items:center; justify-content:center;
    font-size:.65rem;
}
.student-select-card.selected .check-icon { display:flex; }
.sel-count-badge {
    display:inline-flex; align-items:center; gap:6px;
    background:#696cff; color:#fff; border-radius:20px;
    padding:4px 12px; font-size:.78rem; font-weight:700;
}

/* ── Target class card ───────────────────────────────────────────────────── */
.target-card {
    border:none; border-radius:14px;
    box-shadow:0 2px 16px rgba(40,199,111,.1);
    position:sticky; top:80px;
}
.target-card .card-header {
    border-radius:14px 14px 0 0;
    padding:.75rem 1.25rem;
}

/* ── Promote chip ────────────────────────────────────────────────────────── */
.promote-chip {
    display:inline-flex; align-items:center; gap:6px;
    padding:4px 12px; border-radius:20px; font-size:.75rem; font-weight:700;
    border:1.5px solid;
}
.chip-promote { background:#e8fff0; color:#28c76f; border-color:#c3e6cb; }
.chip-demote  { background:#fff0f0; color:#ea5455; border-color:#ffd0d0; }

/* ── History timeline ────────────────────────────────────────────────────── */
.timeline { position:relative; padding-left:28px; }
.timeline::before { content:''; position:absolute; left:9px; top:6px; bottom:6px; width:2px; background:#eeeeff; }
.timeline-item { position:relative; margin-bottom:14px; }
.timeline-dot {
    position:absolute; left:-24px; top:3px;
    width:14px; height:14px; border-radius:50%;
    border:2px solid; display:flex; align-items:center; justify-content:center;
    background:#fff;
}
.dot-promote { border-color:#28c76f; }
.dot-demote  { border-color:#ea5455; }
.timeline-content {
    background:#f8f8ff; border-radius:8px; padding:8px 12px;
    font-size:.8rem; border-left:3px solid #eeeeff;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

<div class="row g-4">

    <!-- ── LEFT: Filter + Student List ───────────────────────────────────── -->
    <div class="col-lg-8 col-12">

        <!-- Filter card -->
        <div class="card filter-card mb-4">
            <div class="card-header">
                <h6><i class="ti tabler-arrow-autofit-up me-2"></i>Select Class to Promote / Demote</h6>
            </div>
            <div class="card-body">
                <div class="row g-3 align-items-end">

                    <!-- Source class selector -->
                    <div class="col-md-5 col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Source Class &amp; Section
                        </label>
                        <select id="sourceClass" class="selectpicker w-100" data-style="btn-default"
                                data-live-search="true" data-width="100%" title="Select class...">
                            <?php
                            $grouped = [];
                            foreach ($ActiveClasses as $c) {
                                $grouped[$c['class_id'].'_'.$c['class_name']][] = $c;
                            }
                            foreach ($grouped as $key => $sections) :
                                $cname = $sections[0]['class_name'];
                            ?>
                            <optgroup label="<?= esc($cname) ?>">
                                <?php foreach ($sections as $s) : ?>
                                <option value="<?= esc($s['class_id'] . ',' . $s['section_id']) ?>">
                                    <?= esc($cname . ' (' . $s['sec_name'] . ')') ?>
                                </option>
                                <?php endforeach ?>
                            </optgroup>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <!-- Load Data button -->
                    <div class="col-md-3 col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;opacity:0;">Action</label>
                        <button type="button" id="loadStudentsBtn" class="load-data-btn">
                            <span class="ldb-icon-wrap">
                                <i class="ti tabler-database-search ldb-icon"></i>
                            </span>
                            <span class="ldb-text">
                                <span class="ldb-main">Load Data</span>
                                <span class="ldb-sub">Fetch students</span>
                            </span>
                            <span class="ldb-arrow">
                                <i class="ti tabler-arrow-right"></i>
                            </span>
                        </button>
                    </div>

                    <!-- Result info + select all -->
                    <div class="col-md-4 col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;opacity:0;">Result</label>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div id="loadedCountWrap" class="d-none">
                                <div class="loaded-badge">
                                    <i class="ti tabler-users" style="font-size:.85rem;"></i>
                                    <span id="loadedCount"></span>
                                </div>
                            </div>
                            <button type="button" id="selectAllBtn" class="sel-all-btn d-none">
                                <i class="ti tabler-checkbox me-1"></i> Select All
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Loading state -->
        <div id="loadingState" class="text-center py-5 d-none">
            <div class="spinner-border text-primary mb-2"></div>
            <p class="text-muted mb-0">Loading students...</p>
        </div>

        <!-- Empty state -->
        <div id="emptyState" class="text-center py-5 d-none">
            <i class="ti tabler-users-group" style="font-size:3rem;color:#ddd;"></i>
            <p class="text-muted mt-2 mb-0">No active students found in this class.</p>
        </div>

        <!-- Intro state -->
        <div id="introState" class="text-center py-5">
            <i class="ti tabler-arrow-autofit-up" style="font-size:3rem;color:#ddd;"></i>
            <p class="text-muted mt-2 mb-0">Select a source class and click <strong>Load Data</strong>.</p>
        </div>

        <!-- Students grid -->
        <div id="studentsGrid" class="row g-3 d-none"></div>

        <!-- Bottom selection bar -->
        <div id="selectionBar" class="d-none mt-3 p-3 rounded-3"
             style="background:#f0f0ff;border:1.5px solid #dcdcff;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="sel-count-badge">
                    <i class="ti tabler-users"></i>
                    <span id="selCount">0</span> selected
                </span>
                <div class="d-flex gap-2">
                    <button type="button" id="clearSelBtn"
                            class="btn btn-label-secondary btn-sm">
                        <i class="ti tabler-x me-1"></i> Clear
                    </button>
                    <button type="button" id="promoteBtn"
                            class="btn btn-success btn-sm">
                        <i class="ti tabler-arrow-up me-1"></i>
                        <span id="promoteActionLabel">Promote Selected</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ── RIGHT: Target class + action ──────────────────────────────────── -->
    <div class="col-lg-4 col-12">
        <div class="card target-card">
            <div class="card-header" id="targetCardHeader"
                 style="background:linear-gradient(135deg,#28c76f,#48da89);">
                <h6 class="text-white mb-0" style="font-size:.82rem;letter-spacing:.07em;text-transform:uppercase;font-weight:700;">
                    <i class="ti tabler-target me-2"></i>Promotion Settings
                </h6>
            </div>
            <div class="card-body">

                <!-- Action type -->
                <label class="form-label fw-semibold" style="font-size:.78rem;">Action</label>
                <div class="action-toggle mb-3">
                    <div class="action-btn promote active" id="actionPromote">
                        <i class="ti tabler-arrow-up me-1"></i> Promote
                    </div>
                    <div class="action-btn demote" id="actionDemote">
                        <i class="ti tabler-arrow-down me-1"></i> Demote
                    </div>
                </div>
                <input type="hidden" id="actionType" value="promote">

                <!-- Target class -->
                <label class="form-label fw-semibold" style="font-size:.78rem;">
                    Target Class <span class="text-danger">*</span>
                </label>
                <select id="targetClass" class="selectpicker w-100 mb-3" data-style="btn-default"
                        data-live-search="true" title="Select target class...">
                    <?php
                    foreach ($grouped as $key => $sections) :
                        $cname = $sections[0]['class_name'];
                    ?>
                    <optgroup label="<?= esc($cname) ?>">
                        <?php foreach ($sections as $s) : ?>
                        <option value="<?= esc($s['class_id'] . ',' . $s['section_id']) ?>">
                            <?= esc($cname . ' (' . $s['sec_name'] . ')') ?>
                        </option>
                        <?php endforeach ?>
                    </optgroup>
                    <?php endforeach ?>
                </select>

                <!-- Fee update option -->
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="updateFees" checked>
                    <label class="form-check-label fw-semibold" for="updateFees" style="font-size:.82rem;">
                        Update fee structure for new class
                        <small class="text-muted d-block" style="font-size:.72rem;">
                            Replaces current fees with the target class's standard fee structure (discounts reset to 0).
                        </small>
                    </label>
                </div>

                <!-- Fee preview -->
                <div id="feePreview" class="d-none mb-3">
                    <div class="p-2 rounded-3" style="background:#f8f8ff;border:1px solid #eeeeff;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="ti tabler-cash text-primary" style="font-size:.9rem;"></i>
                            <span style="font-size:.72rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#696cff;">New Fee Preview</span>
                        </div>
                        <div id="feePreviewBody"></div>
                    </div>
                </div>

                <!-- Remarks -->
                <label class="form-label fw-semibold" style="font-size:.78rem;">Remarks (optional)</label>
                <textarea id="promotionRemarks" class="form-control form-control-sm mb-3" rows="2"
                          placeholder="e.g. End of academic year promotion"></textarea>

                <!-- Summary -->
                <div id="promotionSummary" class="d-none p-2 rounded-3 mb-3"
                     style="background:#f0fff4;border:1px solid #c3e6cb;font-size:.8rem;">
                </div>

                <button type="button" id="confirmPromoteBtn"
                        class="btn btn-success w-100">
                    <i class="ti tabler-arrow-up me-1"></i>
                    <span id="confirmBtnLabel">Confirm Promotion</span>
                </button>

                <hr class="my-3">

                <!-- History lookup -->
                <label class="form-label fw-semibold" style="font-size:.78rem;">View Student History</label>
                <div class="d-flex gap-2">
                    <input type="text" id="historyStudentSearch"
                           class="form-control form-control-sm"
                           placeholder="Search student name...">
                    <button type="button" id="historySearchBtn"
                            class="btn btn-label-primary btn-sm flex-shrink-0">
                        <i class="ti tabler-history"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
</div><!-- /container -->

<!-- ── History Modal ──────────────────────────────────────────────────────── -->
<div class="modal fade" id="historyModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">
                    <i class="ti tabler-history me-2 text-primary"></i>
                    Promotion History — <span id="historyStudentName"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div id="historyBody">
                    <div class="text-center py-4 text-muted">
                        <span class="spinner-border spinner-border-sm me-2"></span>Loading...
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/bootstrap-select/bootstrap-select.js') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/mws-student-promotion.js') ?>
<script>
const SESSION_ID = <?= json_encode($sessionId) ?>;
</script>
<?= $this->endSection() ?>