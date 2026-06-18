<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
    <?= link_tag('public/assets/libs/datatables/datatables.bootstrap5.css') ?>
<style {csp-style-nonce}>
/* ── Page Layout ──────────────────────────────────────────────────────────── */
.sfh-card{border-radius:16px;border:none;box-shadow:0 2px 20px rgba(105,108,255,.07);}
.sfh-card .card-header{background:#fff;border-bottom:1.5px solid #f0f0f8;padding:16px 20px;}

/* ── Student Hero Card ────────────────────────────────────────────────────── */
.stu-hero{background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:16px;padding:22px 24px;color:#fff;position:relative;overflow:hidden;}
.stu-hero::after{content:'';position:absolute;top:-60px;right:-60px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,.07);pointer-events:none;}
.stu-hero-avatar{width:56px;height:56px;border-radius:50%;background:rgba(255,255,255,.25);display:flex;align-items:center;justify-content:center;font-size:1.1rem;font-weight:800;color:#fff;flex-shrink:0;border:2px solid rgba(255,255,255,.4);}
.stu-hero-avatar img{width:56px;height:56px;border-radius:50%;object-fit:cover;}

/* ── Summary Cards ────────────────────────────────────────────────────────── */
.sum-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px;margin-bottom:20px;}
.sum-card{background:#fff;border-radius:13px;border:1.5px solid #f0f0f8;padding:14px 16px;text-align:center;transition:all .2s;}
.sum-card:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,0,0,.07);}
.sum-card-val{font-size:1.15rem;font-weight:800;line-height:1.2;margin-bottom:3px;}
.sum-card-lbl{font-size:.68rem;color:#8892a4;font-weight:600;text-transform:uppercase;letter-spacing:.4px;}
.sum-card-icon{font-size:1.4rem;margin-bottom:6px;opacity:.6;}

/* ── Status Badges ────────────────────────────────────────────────────────── */
.st-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:12px;font-size:.7rem;font-weight:700;white-space:nowrap;}
.st-Paid      {background:#28c76f18;color:#28c76f;}
.st-Partial   {background:#00cfe818;color:#00b0cc;}
.st-Pending   {background:#ff9f4318;color:#e08800;}
.st-Overdue   {background:#ea545518;color:#d63939;}
.st-Cancelled {background:#88888818;color:#666;}
.st-Free      {background:#7367f018;color:#7367f0;}

/* ── DataTable customisation ──────────────────────────────────────────────── */
.dataTables_wrapper .dataTables_filter input{border-radius:8px;border:1.5px solid #e5e7eb;padding:5px 10px;font-size:.82rem;}
.dataTables_wrapper .dataTables_length select{border-radius:8px;border:1.5px solid #e5e7eb;padding:4px 8px;font-size:.82rem;}
#challanTable thead th{background:#f8f8ff;color:#374151;font-size:.74rem;font-weight:700;text-transform:uppercase;letter-spacing:.4px;border-bottom:2px solid #eeeeff;white-space:nowrap;}
#challanTable td{font-size:.8rem;vertical-align:middle;}
.dt-action-btn{border:none;background:transparent;cursor:pointer;padding:3px 6px;border-radius:6px;font-size:.78rem;transition:all .15s;}

/* ── Search Dropdown ──────────────────────────────────────────────────────── */
.stu-drop-item{padding:9px 14px;font-size:.82rem;cursor:pointer;border-bottom:1px solid #f4f4f8;transition:background .1s;}
.stu-drop-item:hover{background:#f8f8ff;}
.stu-drop-item:last-child{border-bottom:none;}

/* ── Challan Detail Modal ─────────────────────────────────────────────────── */
.cdm-overlay{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;}
.cdm-bg{position:absolute;inset:0;background:rgba(10,10,30,.72);backdrop-filter:blur(6px);}
.cdm-box{position:relative;z-index:1;background:#fff;border-radius:18px;width:92%;max-width:700px;max-height:90vh;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 32px 80px rgba(0,0,0,.3);}
.cdm-header{background:linear-gradient(135deg,#696cff,#8a84ff);color:#fff;padding:20px 24px;position:relative;overflow:hidden;flex-shrink:0;}
.cdm-header::after{content:'';position:absolute;top:-50px;right:-50px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.1);pointer-events:none;}
.cdm-body{overflow-y:auto;flex:1;padding:20px 24px;}
.cdm-table{width:100%;border-collapse:collapse;font-size:.8rem;margin-bottom:14px;}
.cdm-table th{background:#f8f8ff;padding:6px 10px;font-weight:700;font-size:.72rem;text-transform:uppercase;letter-spacing:.3px;color:#374151;border-bottom:2px solid #eeeeff;}
.cdm-table td{padding:7px 10px;border-bottom:1px solid #f4f4f8;}
.cdm-table tfoot td{background:#f8f8ff;font-weight:800;border-top:2px solid #696cff33;}
.cdm-info-grid{display:grid;grid-template-columns:1fr 1fr;gap:4px 16px;font-size:.78rem;margin-bottom:14px;}
.cdm-info-row{padding:3px 0;}
.cdm-info-lbl{color:#8892a4;font-size:.72rem;}
.cdm-info-val{font-weight:600;color:#1e1b4b;}
.cdm-section-title{font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:#696cff;margin:14px 0 8px;padding-left:8px;border-left:3px solid #696cff;}
.cdm-total-row{display:flex;gap:10px;flex-wrap:wrap;background:#f8f8ff;border-radius:10px;padding:12px 16px;margin:10px 0;}
.cdm-total-item{flex:1;min-width:100px;text-align:center;}
.cdm-total-val{font-size:1rem;font-weight:800;}
.cdm-total-lbl{font-size:.66rem;color:#8892a4;margin-top:2px;}

@media(max-width:600px){
    .cdm-box{border-radius:0;max-height:100vh;width:100%;}
    .sum-grid{grid-template-columns:repeat(2,1fr);}
    .cdm-info-grid{grid-template-columns:1fr;}
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- ── Page Title ───────────────────────────────────────────────────────── -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="ti tabler-history me-2 text-primary"></i>Student Fee History
            </h4>
            <p class="text-muted mb-0" style="font-size:.82rem;">
                Complete challan ledger & payment history per student
            </p>
        </div>
    </div>

    <!-- ── Student Search ───────────────────────────────────────────────────── -->
    <div class="card sfh-card mb-4">
        <div class="card-body py-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <div id="stuSearchWrapper" style="position:relative;">
                        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:1rem;z-index:1;">
                            <i class="ti tabler-search"></i>
                        </span>
                        <input type="text" id="stuSearch" class="form-control ps-5"
                               placeholder="Search student by name or registration number..."
                               autocomplete="off">
                    </div>
                    <!-- stuDrop is OUTSIDE any overflow:hidden parent so it's never clipped -->
                    <div id="stuDrop"
                         style="position:absolute;z-index:99999;background:#fff;border:1.5px solid #eeeeff;
                                border-radius:12px;width:100%;top:0;left:0;
                                box-shadow:0 12px 40px rgba(105,108,255,.18);display:none;overflow:hidden;max-height:360px;overflow-y:auto;"></div>
                </div>
                <div class="col-auto">
                    <button id="btnClear" class="btn btn-label-secondary btn-sm" style="display:none;">
                        <i class="ti tabler-x me-1"></i>Clear
                    </button>
                </div>
                <div class="col-auto ms-auto">
                    <a id="btnPrintHistory" href="#" target="_blank"
                       class="btn btn-label-primary btn-sm" style="display:none;">
                        <i class="ti tabler-printer me-1"></i>Print Ledger
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Empty State ──────────────────────────────────────────────────────── -->
    <div id="emptyState" class="card sfh-card">
        <div class="card-body text-center py-5">
            <i class="ti tabler-history" style="font-size:3.5rem;opacity:.12;display:block;margin-bottom:12px;color:#696cff;"></i>
            <div class="fw-bold text-muted mb-1">No Student Selected</div>
            <div class="text-muted" style="font-size:.82rem;">Search a student above to view their complete fee history</div>
        </div>
    </div>

    <!-- ── History Panel (populated by JS) ─────────────────────────────────── -->
    <div id="historyPanel" style="display:none;">

        <!-- Student Hero + Summary -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-5">
                <div class="stu-hero h-100">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div id="stuAvatar" class="stu-hero-avatar">?</div>
                        <div style="min-width:0;">
                            <div id="stuName" class="fw-bold" style="font-size:.95rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></div>
                            <div id="stuClass" style="font-size:.75rem;opacity:.85;margin-top:2px;"></div>
                        </div>
                    </div>
                    <div id="stuMeta" style="font-size:.76rem;opacity:.85;line-height:1.9;"></div>
                </div>
            </div>
            <div class="col-xl-9 col-md-7">
                <div id="summaryGrid" class="sum-grid"></div>
            </div>
        </div>

        <!-- Challan Ledger Table -->
        <div class="card sfh-card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h6 class="mb-0 fw-bold">
                        <i class="ti tabler-file-invoice me-2 text-primary"></i>Fee Challan Ledger
                    </h6>
                    <small class="text-muted">All vouchers with payment status</small>
                </div>
                <div class="d-flex gap-2 flex-wrap" id="exportBtns">
                    <button id="btnExportExcel" class="btn btn-sm btn-label-success">
                        <i class="ti tabler-file-spreadsheet me-1"></i>Excel
                    </button>
                    <button id="btnExportPdf" class="btn btn-sm btn-label-danger">
                        <i class="ti tabler-file-type-pdf me-1"></i>PDF
                    </button>
                    <button id="btnExportPrint" class="btn btn-sm btn-label-secondary">
                        <i class="ti tabler-printer me-1"></i>Print
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="challanTable" class="table table-hover mb-0" style="width:100%;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Month</th>
                                <th>Challan No.</th>
                                <th>Challan Date</th>
                                <th>Due Date</th>
                                <th>Total Amount</th>
                                <th>Discount</th>
                                <th>Fine</th>
                                <th>Net Payable</th>
                                <th>Received</th>
                                <th>Balance</th>
                                <th>Mode</th>
                                <th>Received By</th>
                                <th>Last Receipt</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="challanTbody"></tbody>
                        <tfoot id="challanFoot"></tfoot>
                    </table>

                </div>
            </div>
        </div>

        <!-- Payment Log Table -->
        <div class="card sfh-card">
            <div class="card-header">
                <h6 class="mb-0 fw-bold">
                    <i class="ti tabler-receipt me-2 text-success"></i>Individual Payment Receipts
                </h6>
                <small class="text-muted">Every transaction recorded against this student</small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="paymentTable" class="table table-hover mb-0" style="width:100%;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Receipt No.</th>
                                <th>Payment Date</th>
                                <th>Challan</th>
                                <th>Month</th>
                                <th>Amount Paid</th>
                                <th>Fine</th>
                                <th>Discount</th>
                                <th>Mode</th>
                                <th>Bank</th>
                                <th>Collected By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="paymentTbody"></tbody>
                    </table>
                </div>
            </div>
        </div>

    </div><!-- /historyPanel -->

</div><!-- /container -->

<!-- ── Challan Detail Modal (injected by JS) ──────────────────────────────── -->
<div id="challanDetailModal" class="cdm-overlay" style="display:none;">
    <div class="cdm-bg" id="cdmBg"></div>
    <div class="cdm-box">
        <div id="cdmContent">
            <div style="padding:60px;text-align:center;color:#8892a4;">
                <div class="spinner-border spinner-border-sm me-2" style="color:#696cff;"></div>
                Loading challan details...
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/libs/datatables/datatables.js') ?>
    <?= script_tag('public/assets/libs/datatables/datatables.bootstrap5.js') ?>
    <?= script_tag('public/assets/js/modules/fees/student-fee-history.js') ?>
<?= $this->endSection() ?>