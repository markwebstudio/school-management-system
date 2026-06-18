<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<style>
.tt-tbl{width:100%;border-collapse:collapse;}
.tt-tbl th,.tt-tbl td{border:1px solid #eeeeff;padding:6px 8px;text-align:center;font-size:.76rem;}
.tt-tbl thead th{background:#2e2b4a;color:#fff;}
.day-lbl{background:#f8f8ff;font-weight:700;color:#696cff;text-align:left!important;padding-left:10px!important;}
.fs{background:#696cff08;border-radius:6px;padding:4px;border:1px solid #696cff20;}
.fs-sub{font-weight:700;color:#696cff;font-size:.72rem;}
.fs-tch{color:#8892a4;font-size:.66rem;}
.bs{background:#fffbf0;color:#aaa;font-size:.66rem;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Filter Card -->
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Class</label>
                    <select id="vc" class="form-select">
                        <option value="">-- Class --</option>
                        <?php
                        $grouped = [];
                        foreach ($ActiveClasses as $r) {
                            $grouped[$r['class_id']] = $r['class_name'];
                        }
                        foreach ($grouped as $id => $name): ?>
                        <option value="<?= esc($id) ?>"><?= esc($name) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Section</label>
                    <select id="vs" class="form-select" disabled>
                        <option value="">-- Section --</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary" id="bv" disabled>
                        <i class="ti tabler-eye me-1"></i>View
                    </button>
                </div>
                <div class="col-md-2">
                    <a id="bp" href="#" target="_blank"
                       class="btn btn-label-primary" style="display:none;">
                        <i class="ti tabler-printer me-1"></i>Print
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Timetable Panel -->
    <div id="panel" style="display:none;">
        <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
            <div class="card-header">
                <h6 class="fw-bold mb-0" id="ttitle">Timetable</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="tt-tbl">
                        <thead id="thead"></thead>
                        <tbody id="tbody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Empty State -->
    <div id="empty" class="card"
         style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body text-center py-5 text-muted">
            <i class="ti tabler-calendar"
               style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>
            Select class and section to view timetable.
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script>
(function () {
    var sectionsMap = <?php
        $sectionsMap = [];
        foreach ($ActiveClasses as $r) {
            $sectionsMap[$r['class_id']][] = ['id' => (int)$r['section_id'], 'name' => $r['sec_name']];
        }
        echo json_encode($sectionsMap, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG);
    ?>;
    window._VT = {
        days: <?= json_encode($days) ?>,
        secs: sectionsMap,
    };
}());
</script>
    <?= script_tag('public/assets/js/modules/timetable/view-timetable.js') ?>
<?= $this->endSection() ?>