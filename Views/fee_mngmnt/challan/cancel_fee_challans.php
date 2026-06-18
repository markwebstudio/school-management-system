<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style {csp-style-nonce}>
.cancel-card { border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08); }
.ch-pending   { border-left:3px solid #ff9f43; }
.ch-overdue   { border-left:3px solid #ea5455; }
.ch-cancelled { border-left:3px solid #a8adb5;opacity:.7; }

/* Status filter tabs */
.cc-tab { border:none;padding:5px 14px;border-radius:8px;font-size:.78rem;font-weight:600;
          background:#f4f5fb;color:#8892a4;cursor:pointer;transition:all .15s; }
.cc-tab.active         { background:#696cff;color:#fff; }
.cc-tab.active-danger  { background:#ea5455;color:#fff; }
.cc-tab.active-warning { background:#ff9f43;color:#fff; }
.cc-tab.active-secondary { background:#6c757d;color:#fff; }
.cc-tab:hover:not(.active):not(.active-danger):not(.active-warning):not(.active-secondary)
    { background:#eaebff;color:#696cff; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Filter Bar -->
    <div class="card cancel-card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#ea5455;">
                    <i class="ti tabler-ban me-2"></i>Cancel Fee Challans
                </h5>
                <small class="text-muted">View, cancel, and review challan history</small>
            </div>
            <button class="btn btn-danger btn-sm" id="btnBulkCancel" style="display:none;"
                    onclick="CancelChallans.bulkCancel()">
                <i class="ti tabler-ban me-1"></i>Cancel Selected
                (<span id="selectedCount">0</span>)
            </button>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Class</label>
                    <select id="filterClass" class="form-select">
                        <option value="">All Classes</option>
                        <?php
                        $grouped = [];
                        foreach ($ActiveClasses as $row) {
                            $grouped[$row['class_id']]['name'] = $row['class_name'];
                        }
                        foreach ($grouped as $classId => $cls): ?>
                        <option value="<?= $classId ?>"><?= esc($cls['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Section</label>
                    <select id="filterSection" class="form-select">
                        <option value="">All Sections</option>
                        <?php
                        $sections = [];
                        foreach ($ActiveClasses as $r) {
                            if (!in_array($r['section_id'], array_column($sections, 'id')))
                                $sections[] = ['id' => $r['section_id'], 'name' => $r['sec_name']];
                        }
                        foreach ($sections as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Month</label>
                    <input type="month" id="filterMonth" class="form-control"
                           value="<?= date('Y-m') ?>">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" onclick="CancelChallans.loadChallans()">
                        <i class="ti tabler-filter me-1"></i>Load
                    </button>
                </div>
            </div>

            <!-- Status filter tabs -->
            <div class="d-flex gap-2 mt-3 flex-wrap" id="statusTabs">
                <button class="cc-tab active-warning" id="tab_cancellable"
                        onclick="CancelChallans.setTab('cancellable', this)">
                    <i class="ti tabler-clock me-1"></i>Pending / Overdue
                </button>
                <button class="cc-tab active-secondary" id="tab_cancelled"
                        onclick="CancelChallans.setTab('cancelled', this)">
                    <i class="ti tabler-ban me-1"></i>Cancelled
                </button>

            </div>
        </div>
    </div>

    <!-- Summary Pills -->
    <div class="row g-3 mb-4" id="summaryRow"></div>

    <!-- Challans Table -->
    <div class="card cancel-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0" id="cancelTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width:40px;" id="thCheck">
                                <input type="checkbox" id="checkAll" title="Select All">
                            </th>
                            <th>#</th>
                            <th>Challan No.</th>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Month</th>
                            <th>Due Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th id="thReason">Cancel Reason</th>
                            <th id="thAction">Action</th>
                        </tr>
                    </thead>
                    <tbody id="cancelTbody">
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">
                                Select filters and click <strong>Load</strong> to view cancellable challans.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/fees/cancel-fee-challans.js') ?>
<?= $this->endSection() ?>