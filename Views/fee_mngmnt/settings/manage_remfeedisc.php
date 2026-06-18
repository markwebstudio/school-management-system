<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style {csp-style-nonce}>
/* ── Cards ────────────────────────────────────────────────────── */
.rfd-card { border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08); }

/* ── Stat pills ───────────────────────────────────────────────── */
.rfd-stat { border-radius:12px;padding:12px 14px;text-align:center;border:1.5px solid #eeeeff; }
.rfd-stat-val { font-size:1.15rem;font-weight:800;line-height:1; }
.rfd-stat-lbl { font-size:.68rem;color:#a0a8b8;font-weight:600;margin-top:3px; }

/* ── Student rows ─────────────────────────────────────────────── */
.rfd-student-row { border:1.5px solid #eeeeff;border-radius:12px;padding:14px 16px;
                   margin-bottom:10px;background:#fff;transition:all .15s; }
.rfd-student-row:hover { border-color:#696cff30;background:#fafbff; }
.rfd-student-row.selected { border-color:#696cff;background:#696cff06; }

/* ── Discount chip ────────────────────────────────────────────── */
.rfd-disc-chip { display:inline-flex;align-items:center;gap:5px;padding:3px 10px;
                 border-radius:20px;background:#ea545510;border:1px solid #ea545525;
                 color:#ea5455;font-size:.72rem;font-weight:600;margin:2px 3px 2px 0; }
.rfd-disc-chip .chip-remove { cursor:pointer;opacity:.7;transition:opacity .1s; }
.rfd-disc-chip .chip-remove:hover { opacity:1; }

/* ── Class section tabs ───────────────────────────────────────── */
.rfd-tab { border:none;padding:5px 16px;border-radius:8px;font-size:.78rem;font-weight:600;
           background:#f4f5fb;color:#8892a4;cursor:pointer;transition:all .15s;white-space:nowrap; }
.rfd-tab.active { background:#696cff;color:#fff;box-shadow:0 4px 12px #696cff40; }
.rfd-tab:hover:not(.active) { background:#eaebff;color:#696cff; }

/* ── Progress bar ─────────────────────────────────────────────── */
.rfd-prog { height:5px;border-radius:10px;background:#f0f1f8;overflow:hidden;margin-top:6px; }
.rfd-prog-bar { height:100%;border-radius:10px;background:linear-gradient(90deg,#ea5455,#ff9f43); }

/* ── Select all bar ───────────────────────────────────────────── */
.rfd-select-bar { background:linear-gradient(135deg,#f8f8ff,#fff);border:1.5px solid #eeeeff;
                  border-radius:10px;padding:10px 14px;margin-bottom:12px;
                  display:flex;align-items:center;justify-content:space-between; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- ── Page Header ─────────────────────────────────────────── -->
    <div class="card rfd-card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h5 class="mb-1 fw-bold" style="color:#ea5455;">
                    <i class="ti tabler-discount-off me-2"></i>Remove Fee Discount
                </h5>
                <small class="text-muted">
                    Remove all kinds of fee discounts from students. Use at the start of each new session.
                </small>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-danger btn-sm fw-bold px-3" id="btnBulkRemove"
                        style="display:none;" onclick="RemoveFeeDisc.bulkRemove()">
                    <i class="ti tabler-trash me-1"></i>Remove Selected Discounts
                    (<span id="bulkCount">0</span>)
                </button>
                <button class="btn btn-outline-danger btn-sm fw-bold px-3" id="btnRemoveAll"
                        style="display:none;" onclick="RemoveFeeDisc.removeAll()">
                    <i class="ti tabler-ban me-1"></i>Remove All Discounts
                </button>
            </div>
        </div>
        <div class="card-body">
            <!-- Filters -->
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Class</label>
                    <select id="filterClass" class="form-select"
                            style="border-radius:10px;border-color:#e5e7f0;font-size:.84rem;">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['class_id'] ?>"><?= esc($c['class_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Section</label>
                    <select id="filterSection" class="form-select"
                            style="border-radius:10px;border-color:#e5e7f0;font-size:.84rem;">
                        <option value="">All Sections</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100 fw-bold" onclick="RemoveFeeDisc.load()"
                            style="border-radius:10px;">
                        <i class="ti tabler-filter me-1"></i>Load Students
                    </button>
                </div>
            </div>

            <!-- Hidden: sections map for class→section cascade -->
            <div id="sectionsData"
                 data-sections="<?= htmlspecialchars(json_encode($sectionsMap), ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
    </div>

    <!-- ── Summary Stats (shown after load) ──────────────────── -->
    <div id="summaryRow" class="row g-3 mb-4" style="display:none;">
        <div class="col-6 col-md-3">
            <div class="rfd-stat" style="background:#f8f8ff;">
                <div class="rfd-stat-val text-primary" id="statTotal">0</div>
                <div class="rfd-stat-lbl">Students With Discounts</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rfd-stat" style="background:#fff9f0;">
                <div class="rfd-stat-val text-warning" id="statDiscItems">0</div>
                <div class="rfd-stat-lbl">Discount Entries</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rfd-stat" style="background:#fff5f5;">
                <div class="rfd-stat-val text-danger" id="statTotalDisc">Rs. 0</div>
                <div class="rfd-stat-lbl">Total Discount Amount</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rfd-stat" style="background:#f0fff8;">
                <div class="rfd-stat-val text-success" id="statRecoverable">Rs. 0</div>
                <div class="rfd-stat-lbl">Recoverable After Removal</div>
            </div>
        </div>
    </div>

    <!-- ── Student List ──────────────────────────────────────── -->
    <div class="card rfd-card" id="studentListCard" style="display:none;">
        <div class="card-body" style="padding:16px;">

            <!-- Select All bar -->
            <div class="rfd-select-bar">
                <div class="d-flex align-items-center gap-3">
                    <input type="checkbox" id="checkAll" class="form-check-input"
                           style="width:18px;height:18px;cursor:pointer;"
                           onchange="RemoveFeeDisc.toggleAll(this.checked)">
                    <label for="checkAll" style="font-size:.82rem;font-weight:600;cursor:pointer;margin:0;">
                        Select All Students
                    </label>
                    <span id="selectionInfo" style="font-size:.76rem;color:#a0a8b8;"></span>
                </div>
                <div style="font-size:.76rem;color:#a0a8b8;" id="listSubtitle"></div>
            </div>

            <!-- Student cards -->
            <div id="studentList"></div>

        </div>
    </div>

    <!-- Empty State -->
    <div id="emptyState" class="card rfd-card text-center py-5" style="display:none;">
        <div class="card-body">
            <i class="ti tabler-discount-off-2"
               style="font-size:3rem;opacity:.25;display:block;margin-bottom:12px;color:#696cff;"></i>
            <h6 class="fw-bold" style="color:#4b5563;">No Discounts Found</h6>
            <p class="text-muted" style="font-size:.84rem;margin:0;">
                All students in this selection are paying full fees. No discounts to remove.
            </p>
        </div>
    </div>

    <!-- Initial Prompt -->
    <div id="initialPrompt" class="card rfd-card text-center py-5">
        <div class="card-body">
            <i class="ti tabler-filter-search"
               style="font-size:3rem;opacity:.2;display:block;margin-bottom:12px;color:#696cff;"></i>
            <h6 class="fw-bold" style="color:#4b5563;">Select Filters & Load</h6>
            <p class="text-muted" style="font-size:.84rem;margin:0;">
                Choose a class and section above, then click <strong>Load Students</strong> to
                view students with active discounts.
            </p>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/fees/mws-remove-fee-disc.js') ?>
<?= $this->endSection() ?>