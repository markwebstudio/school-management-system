<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
.tt-grid{width:100%;border-collapse:collapse;}
.tt-grid th,.tt-grid td{border:1px solid #eeeeff;padding:0;text-align:center;vertical-align:middle;}
.tt-grid thead th{background:#2e2b4a;color:#fff;font-size:.72rem;font-weight:700;letter-spacing:.05em;padding:8px 4px;}
.tt-grid .day-col{background:#f8f8ff;font-size:.72rem;font-weight:700;color:#696cff;padding:8px 6px;width:90px;}
.tt-slot{
    min-height:72px;padding:4px;cursor:pointer;transition:background .12s;position:relative;
}
.tt-slot:hover{background:#696cff08;}
.tt-slot.filled{background:#696cff08;cursor:pointer;}
.tt-slot.break-slot{background:#f9fbe7;cursor:default;}
.slot-inner{
    font-size:.72rem;line-height:1.4;padding:3px;border-radius:6px;
    background:#fff;border:1.5px solid #696cff30;
}
.slot-subject{font-weight:700;color:#696cff;}
.slot-teacher{color:#8892a4;font-size:.68rem;}
.slot-clear{
    position:absolute;top:2px;right:2px;font-size:.62rem;
    background:#ea545520;color:#ea5455;border:none;border-radius:4px;
    padding:1px 4px;cursor:pointer;display:none;
}
.tt-slot:hover .slot-clear{display:block;}
.period-header{font-size:.7rem;}
.period-time{font-size:.64rem;color:#ccc;display:block;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Filter Row -->
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                    <select id="ttClass" class="form-select">
                        <option value="">-- Select Class --</option>
                        <?php
                        $grouped = [];
                        foreach ($ActiveClasses as $r) {
                            $grouped[$r['class_id']]['name'] = $r['class_name'];
                            $grouped[$r['class_id']]['secs'][] = $r;
                        }
                        foreach ($grouped as $cId => $c): ?>
                        <option value="<?= $cId ?>"><?= esc($c['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Section</label>
                    <select id="ttSection" class="form-select" disabled>
                        <option value="">-- Section --</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary" id="btnLoadTT" disabled>
                        <i class="ti tabler-layout-grid me-1"></i>Load Timetable
                    </button>
                </div>
                <div class="col-md-2">
                    <a href="<?= base_url('mws-timetable/print') ?>?class_id=0&section_id=0"
                       id="btnPrintTT" class="btn btn-label-primary" style="display:none;" target="_blank">
                        <i class="ti tabler-printer me-1"></i>Print
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Timetable Grid -->
    <div id="ttPanel" style="display:none;">
        <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0 fw-bold" id="ttTitle">Timetable</h5>
                <span class="badge bg-label-primary" style="font-size:.76rem;">Click any slot to assign subject</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="tt-grid" id="ttTable">
                        <thead id="ttHead"></thead>
                        <tbody id="ttBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Slot Assignment Modal -->
<div class="modal fade" id="slotModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0"
                 style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="slotModalTitle">Assign Slot</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="sm_class_id">
                <input type="hidden" id="sm_section_id">
                <input type="hidden" id="sm_day">
                <input type="hidden" id="sm_period_id">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Subject <span class="text-danger">*</span></label>
                        <select id="sm_subject" class="form-select">
                            <option value="">-- Select Subject --</option>
                            <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['subject_id'] ?>"><?= esc($s['subj_name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Teacher</label>
                        <select id="sm_teacher" class="form-select">
                            <option value="">-- No Teacher --</option>
                            <?php foreach ($teachers as $t): ?>
                            <option value="<?= $t['staff_id'] ?>"><?= esc($t['full_name']) ?> (<?= esc($t['emp_num']) ?>)</option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Room No.</label>
                        <input type="text" id="sm_room" class="form-control" placeholder="e.g. Room 5, Lab-1">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveSlot">
                    <i class="ti tabler-device-floppy me-1"></i>Save Slot
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
(function () {
    var sectionsMap = <?php
        $sectionsMap = [];
        foreach ($ActiveClasses as $r) {
            $sectionsMap[$r['class_id']][] = ['id' => (int)$r['section_id'], 'name' => $r['sec_name']];
        }
        echo json_encode($sectionsMap, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG);
    ?>;
    window._PAGE = {
        DAYS:           <?= json_encode($days) ?>,
        PERIODS:        <?= json_encode($periods) ?>,
        CLASS_SECTIONS: sectionsMap,
    };
}());
</script>
    <?= script_tag('public/assets/js/modules/timetable/manage-timetable.js') ?>
<?= $this->endSection() ?>