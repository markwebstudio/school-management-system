<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<style>
/* ── Timetable grid ── */
.tt-tbl{width:100%;border-collapse:collapse;}
.tt-tbl th,.tt-tbl td{border:1px solid #eeeeff;padding:7px 8px;text-align:center;font-size:.76rem;}
.tt-tbl thead th{background:#2e2b4a;color:#fff;}
.day-lbl{background:#f8f8ff;font-weight:700;color:#696cff;text-align:left!important;padding-left:12px!important;}
.fs{background:#696cff08;border-radius:6px;padding:5px 6px;border:1px solid #696cff20;}
.fs-sub{font-weight:700;color:#696cff;font-size:.72rem;}
.fs-cls{color:#28c76f;font-size:.68rem;font-weight:600;margin-top:2px;}
.fs-room{color:#aaa;font-size:.64rem;margin-top:1px;}

/* ── Filter card layout ── */
.filter-row{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;}
.filter-select-wrap{flex:1;min-width:220px;max-width:400px;}
.filter-btns{display:flex;gap:8px;align-items:center;flex-shrink:0;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Filter Card -->
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header">
            <h5 class="fw-bold mb-0">Teacher Timetable</h5>
            <small class="text-muted">View individual teacher's weekly schedule</small>
        </div>
        <div class="card-body">
            <div class="filter-row">
                <!-- Teacher dropdown -->
                <div class="filter-select-wrap">
                    <label class="form-label fw-semibold mb-1">Select Teacher <span class="text-danger">*</span></label>
                    <select id="tSelect" class="form-select">
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['staff_id'] ?>"><?= esc($t['full_name']) ?> (<?= esc($t['emp_num']) ?>)</option>
                        <?php endforeach ?>
                    </select>
                </div>
                <!-- Buttons inline -->
                <div class="filter-btns">
                    <button class="btn btn-primary" id="btnLoad" disabled>
                        <i class="ti tabler-layout-grid me-1"></i>View
                    </button>
                    <button class="btn btn-outline-secondary" id="btnPrint" disabled title="Print timetable">
                        <i class="ti tabler-printer me-1"></i>Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Pills -->
    <div class="row g-3 mb-4" id="summaryRow" style="display:none;">
        <div class="col-auto">
            <div style="padding:8px 16px;border-radius:10px;background:#696cff15;border:1px solid #696cff30;">
                <span id="totalPeriods" style="font-size:1.1rem;font-weight:700;color:#696cff;">0</span>
                <span style="font-size:.76rem;color:#8892a4;margin-left:4px;">Total Periods/Week</span>
            </div>
        </div>
        <div class="col-auto">
            <div style="padding:8px 16px;border-radius:10px;background:#28c76f15;border:1px solid #28c76f30;">
                <span id="totalSubjects" style="font-size:1.1rem;font-weight:700;color:#28c76f;">0</span>
                <span style="font-size:.76rem;color:#8892a4;margin-left:4px;">Subjects</span>
            </div>
        </div>
        <div class="col-auto">
            <div style="padding:8px 16px;border-radius:10px;background:#ff9f4315;border:1px solid #ff9f4330;">
                <span id="totalClasses" style="font-size:1.1rem;font-weight:700;color:#ff9f43;">0</span>
                <span style="font-size:.76rem;color:#8892a4;margin-left:4px;">Classes</span>
            </div>
        </div>
    </div>

    <!-- Timetable Grid -->
    <div id="ttPanel" style="display:none;">
        <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0" id="ttTitle">Teacher Timetable</h6>
                <span class="badge bg-label-primary" style="font-size:.74rem;">
                    Shows all classes assigned to this teacher
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="tt-tbl">
                        <thead id="ttHead"></thead>
                        <tbody id="ttBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Empty state -->
    <div id="emptyState" class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body text-center py-5 text-muted">
            <i class="ti tabler-user-search" style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>
            Select a teacher and click View to see their weekly timetable.
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script>
window._PAGE = { DAYS: <?= json_encode($days) ?> };
</script>
<?= script_tag('public/assets/js/modules/timetable/teacher-timetable.js') ?>
<?= $this->endSection() ?>