<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
.filter-bar { background:#fff; border-radius:14px; box-shadow:0 2px 16px rgba(105,108,255,.08); padding:1.25rem 1.5rem; margin-bottom:1.5rem; }
.card-preview-thumb {
    width:36px; height:22px; border-radius:4px; border:1px solid #e0e0f0;
    background:linear-gradient(135deg,#0f0c29,#302b63);
    display:inline-flex; align-items:center; justify-content:center;
    font-size:7px; color:rgba(255,255,255,.6); font-weight:700;
}
.sel-bar {
    position:sticky; bottom:20px; z-index:99;
    background:linear-gradient(135deg,#696cff,#8a84ff);
    color:#fff; border-radius:14px; padding:12px 20px;
    box-shadow:0 8px 32px rgba(105,108,255,.35);
    display:none; align-items:center; justify-content:space-between; gap:12px;
    flex-wrap:wrap;
}
.sel-bar.show { display:flex; }
.sel-bar .count { font-weight:800; font-size:1rem; }
.sel-bar .sub   { font-size:.78rem; opacity:.8; }
.print-mode-btn {
    display:inline-flex; align-items:center; gap:6px;
    padding:8px 16px; border-radius:10px; font-size:.82rem;
    font-weight:700; cursor:pointer; border:none; transition:all .18s;
}
.pm-color { background:rgba(255,255,255,.2); color:#fff; border:1.5px solid rgba(255,255,255,.4); }
.pm-color:hover { background:rgba(255,255,255,.35); }
.pm-bw    { background:#fff; color:#696cff; }
.pm-bw:hover { background:#f0f0ff; }
.pm-single { background:rgba(255,255,255,.15); color:#fff; border:1.5px solid rgba(255,255,255,.3); font-size:.75rem; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Filter bar -->
    <div class="filter-bar">
        <div class="row g-3 align-items-end">
            <div class="col-md-4 col-12">
                <label class="form-label fw-semibold" style="font-size:.78rem;">Filter by Class</label>
                <select id="filterClass" class="selectpicker w-100" data-style="btn-default"
                        data-live-search="true" title="All Classes">
                    <?php
                    $grouped = [];
                    foreach ($ActiveClasses as $c) {
                        $grouped[$c['class_id'].'_'.$c['class_name']][] = $c;
                    }
                    foreach ($grouped as $key => $sections):
                        $cname = $sections[0]['class_name'];
                    ?>
                    <optgroup label="<?= esc($cname) ?>">
                        <?php foreach ($sections as $s): ?>
                        <option value="<?= $s['class_id'].','.$s['section_id'] ?>">
                            <?= esc($cname.' ('.$s['sec_name'].')') ?>
                        </option>
                        <?php endforeach ?>
                    </optgroup>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-3 col-12">
                <button type="button" id="loadBtn" class="btn btn-primary w-100">
                    <i class="ti tabler-refresh me-1"></i> Load Students
                </button>
            </div>
            <div class="col-md-5 col-12 d-flex align-items-center gap-2 flex-wrap">
                <button type="button" id="selectAllBtn" class="btn btn-outline-primary btn-sm d-none">
                    <i class="ti tabler-checkbox me-1"></i> Select All
                </button>
                <button type="button" id="clearSelBtn" class="btn btn-outline-secondary btn-sm d-none">
                    <i class="ti tabler-x me-1"></i> Clear
                </button>
                <span class="text-muted ms-auto" style="font-size:.78rem;" id="countLabel"></span>
            </div>
        </div>
    </div>

    <!-- DataTable -->
    <div class="card" style="border:none;border-radius:14px;box-shadow:0 2px 16px rgba(105,108,255,.08);">
        <div class="card-datatable table-responsive">
            <table id="cardsTable" class="datatables-users table table-bordered table-sm">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="chkAll" class="form-check-input"></th>
                        <th></th>
                        <th>Reg. #</th>
                        <th>Student Name</th>
                        <th>Father Name</th>
                        <th>Class</th>
                        <th>Barcode</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="cardsTableBody">
                    <tr><td colspan="8" class="text-center text-muted py-4">
                        Select a class and click Load Students
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sticky selection bar -->
    <div class="sel-bar mt-3" id="selBar">
        <div>
            <div class="count"><span id="selCount">0</span> Students Selected</div>
            <div class="sub">Choose print mode and click Print</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="print-mode-btn pm-bw" onclick="batchPrint('bw')">
                <i class="ti tabler-printer"></i> B&amp;W Print
            </button>
            <button type="button" class="print-mode-btn pm-color" onclick="batchPrint('color')">
                <i class="ti tabler-color-swatch"></i> Color Print
            </button>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/datatables-bs5/datatables-bootstrap5.js') ?>
    <?= script_tag('public/assets/libs/bootstrap-select/bootstrap-select.js') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>
    <?= script_tag('public/assets/js/modules/students/manage-student-cards.js') ?>
<?= $this->endSection() ?>