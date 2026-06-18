<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
:root{
    --pay-purple:#534AB7;--pay-purple-light:#EEEDFE;--pay-purple-dark:#3C3489;
    --pay-teal:#0F6E56;--pay-teal-light:#E1F5EE;
    --pay-amber:#BA7517;--pay-amber-light:#FAEEDA;
    --pay-coral:#993C1D;--pay-coral-light:#FAECE7;
    --pay-blue:#185FA5;--pay-blue-light:#E6F1FB;
    --pay-red:#A32D2D;--pay-red-light:#FCEBEB;
    --pay-border:#e8e8f0;--pay-bg:#f5f5fb;
}
.pay-pg{padding:0 0 32px;}
.pay-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;padding:20px 0 0;}
.pay-title{font-size:1.25rem;font-weight:700;color:#1a1a2e;display:flex;align-items:center;gap:8px;}
.pay-title i{color:var(--pay-purple);font-size:1.3rem;}
.pay-subtitle{font-size:.75rem;color:#888;margin-top:2px;}

/* ── Stat Cards ──────────────────────────────── */
.stats-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:20px;}
@media(max-width:900px){.stats-grid{grid-template-columns:repeat(3,1fr);}}
@media(max-width:600px){.stats-grid{grid-template-columns:repeat(2,1fr);}}
.stat-card{background:#fff;border:1px solid var(--pay-border);border-radius:14px;padding:16px 18px;position:relative;overflow:hidden;transition:box-shadow .2s,transform .2s;}
.stat-card:hover{box-shadow:0 4px 20px rgba(0,0,0,.08);transform:translateY(-2px);}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;border-radius:14px 14px 0 0;}
.sc-purple::before{background:var(--pay-purple);}
.sc-teal::before{background:var(--pay-teal);}
.sc-amber::before{background:var(--pay-amber);}
.sc-coral::before{background:var(--pay-coral);}
.sc-blue::before{background:var(--pay-blue);}
.stat-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:12px;font-size:1.1rem;}
.sc-purple .stat-icon{background:var(--pay-purple-light);color:var(--pay-purple);}
.sc-teal .stat-icon{background:var(--pay-teal-light);color:var(--pay-teal);}
.sc-amber .stat-icon{background:var(--pay-amber-light);color:var(--pay-amber);}
.sc-coral .stat-icon{background:var(--pay-coral-light);color:var(--pay-coral);}
.sc-blue .stat-icon{background:var(--pay-blue-light);color:var(--pay-blue);}
.stat-val{font-size:1.4rem;font-weight:800;line-height:1;color:#1a1a2e;}
.stat-lbl{font-size:.7rem;color:#999;margin-top:5px;font-weight:500;letter-spacing:.3px;text-transform:uppercase;}

/* ── Filter Bar ──────────────────────────────── */
.filter-card{background:#fff;border:1px solid var(--pay-border);border-radius:14px;padding:16px 20px;margin-bottom:16px;}
.filter-row{display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;}
.fld{display:flex;flex-direction:column;gap:5px;}
.fld label{font-size:.68rem;font-weight:700;color:#999;letter-spacing:.4px;text-transform:uppercase;}
.fld input,.fld select{height:38px;border:1px solid var(--pay-border);border-radius:9px;padding:0 11px;background:#fff;color:#1a1a2e;font-size:.82rem;outline:none;transition:border-color .2s,box-shadow .2s;}
.fld input:focus,.fld select:focus{border-color:var(--pay-purple);box-shadow:0 0 0 3px #534AB720;}
.fld-days{width:72px;}
.btn-group-actions{display:flex;gap:8px;align-items:center;margin-top:1px;}

/* ── Premium Buttons ──────────────────────────── */
.pbtn{display:inline-flex;align-items:center;gap:6px;height:38px;padding:0 16px;border-radius:9px;font-size:.8rem;font-weight:600;cursor:pointer;border:1px solid transparent;transition:all .18s;letter-spacing:.1px;}
.pbtn i{font-size:.95rem;}
.pbtn-default{background:#fff;color:#555;border-color:var(--pay-border);}
.pbtn-default:hover{background:#f8f8ff;border-color:#c0c0d8;}
.pbtn-primary{background:var(--pay-purple);color:#fff;border-color:var(--pay-purple);}
.pbtn-primary:hover{background:var(--pay-purple-dark);}
.pbtn-success{background:var(--pay-teal);color:#fff;border-color:var(--pay-teal);}
.pbtn-success:hover{background:#085041;}
.pbtn-warning{background:var(--pay-amber);color:#fff;border-color:var(--pay-amber);}
.pbtn-warning:hover{background:#854F0B;}
.pbtn-info{background:var(--pay-blue);color:#fff;border-color:var(--pay-blue);}
.pbtn-info:hover{background:#0C447C;}
.pbtn-danger{background:var(--pay-red);color:#fff;border-color:var(--pay-red);}
.pbtn-danger:hover{background:#791F1F;}
.pbtn-sm{height:32px;padding:0 12px;font-size:.75rem;}
.pbtn-icon{width:34px;height:34px;padding:0;justify-content:center;border-radius:8px;}

/* ── Payroll Table ──────────────────────────── */
.table-card{background:#fff;border:1px solid var(--pay-border);border-radius:14px;overflow:hidden;}
.table-hd{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--pay-border);}
.table-hd-title{font-size:.9rem;font-weight:700;color:#1a1a2e;}
.table-hd-actions{display:flex;gap:8px;}
.ptable{width:100%;border-collapse:collapse;}
.ptable thead th{font-size:.67rem;font-weight:700;color:#999;letter-spacing:.4px;text-transform:uppercase;padding:10px 14px;text-align:left;background:#fafafa;border-bottom:1px solid var(--pay-border);white-space:nowrap;}
.ptable tbody td{padding:12px 14px;font-size:.8rem;border-bottom:1px solid #f5f5f8;vertical-align:middle;}
.ptable tbody tr:last-child td{border-bottom:none;}
.ptable tbody tr:hover td{background:#fdfcff;}
.staff-name{font-weight:700;font-size:.82rem;color:#1a1a2e;}
.staff-meta{font-size:.68rem;color:#aaa;margin-top:1px;}
.dept-badge{font-size:.7rem;color:#777;background:#f5f5f5;padding:2px 8px;border-radius:6px;display:inline-block;}
.amt{font-size:.8rem;font-weight:600;}
.amt-earn{color:var(--pay-teal);}
.amt-deduct{color:var(--pay-coral);}
.amt-net{color:var(--pay-purple);font-size:.88rem;}
.days-chip{display:inline-flex;align-items:center;gap:3px;font-size:.68rem;padding:3px 8px;border-radius:99px;background:#f5f5f8;border:1px solid #eee;white-space:nowrap;}
.dp{color:var(--pay-teal);font-weight:700;}
.da{color:var(--pay-coral);font-weight:700;}
.status-pill{display:inline-flex;align-items:center;gap:4px;font-size:.68rem;padding:3px 10px;border-radius:99px;font-weight:700;}
.sp-paid{background:var(--pay-teal-light);color:#085041;}
.sp-pending{background:var(--pay-amber-light);color:#633806;}
.sp-hold{background:var(--pay-red-light);color:#791F1F;}
.ptable tfoot td{background:#fafafa;font-weight:700;font-size:.78rem;padding:10px 14px;border-top:2px solid var(--pay-border);}

/* ── Bulk Bar ──────────────────────────────── */
.bulk-bar{background:#fff;border:1px solid var(--pay-border);border-radius:12px;padding:10px 16px;margin-bottom:12px;display:none;align-items:center;gap:12px;flex-wrap:wrap;}
.bulk-bar.show{display:flex;}
.bulk-bar span{font-size:.8rem;font-weight:600;color:#1a1a2e;}

/* ── Summary Pills Row ──────────────────────── */
.sum-row{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;}
.sum-pill{display:flex;flex-direction:column;align-items:center;padding:10px 18px;border-radius:12px;min-width:110px;}
.sum-val{font-size:1rem;font-weight:800;}
.sum-lbl{font-size:.65rem;font-weight:600;letter-spacing:.3px;margin-top:2px;opacity:.8;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y pay-pg">

    <!-- Page Header -->
    <div class="pay-header">
        <div>
            <div class="pay-title"><i class="ti tabler-cash"></i>Payroll Management</div>
            <div class="pay-subtitle">Manage monthly salaries, generate payroll and print salary slips</div>
        </div>
        <div style="display:flex;gap:8px;">
            <a id="btnBankList" href="#" target="_blank" class="pbtn pbtn-default">
                <i class="ti tabler-building-bank"></i>Bank List
            </a>
            <button class="pbtn pbtn-default" onclick="showFormulaInfo()">
                <i class="ti tabler-calculator"></i>Formula
            </button>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="stats-grid" id="statsGrid">
        <div class="stat-card sc-purple">
            <div class="stat-icon"><i class="ti tabler-users"></i></div>
            <div class="stat-val" id="sc-staff">—</div>
            <div class="stat-lbl">Total Staff</div>
        </div>
        <div class="stat-card sc-teal">
            <div class="stat-icon"><i class="ti tabler-currency-rupee"></i></div>
            <div class="stat-val" id="sc-total">—</div>
            <div class="stat-lbl">Total Payable</div>
        </div>
        <div class="stat-card sc-amber">
            <div class="stat-icon"><i class="ti tabler-clock"></i></div>
            <div class="stat-val" id="sc-pending">—</div>
            <div class="stat-lbl">Pending</div>
        </div>
        <div class="stat-card sc-coral">
            <div class="stat-icon"><i class="ti tabler-circle-check"></i></div>
            <div class="stat-val" id="sc-paid">—</div>
            <div class="stat-lbl">Paid</div>
        </div>
        <div class="stat-card sc-blue">
            <div class="stat-icon"><i class="ti tabler-pause"></i></div>
            <div class="stat-val" id="sc-hold">—</div>
            <div class="stat-lbl">On Hold</div>
        </div>
    </div>

    <!-- Filter & Action Bar -->
    <div class="filter-card">
        <div class="filter-row">
            <div class="fld">
                <label>Month</label>
                <input type="month" id="payMonth" value="<?= date('Y-m') ?>" style="width:148px;">
            </div>
            <div class="fld">
                <label>Department</label>
                <select id="filterDept" style="width:168px;">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['dept_id'] ?>"><?= esc($d['dept_name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="fld">
                <label>Status</label>
                <select id="filterStatus" style="width:128px;">
                    <option value="">All</option>
                    <option value="Pending">Pending</option>
                    <option value="Paid">Paid</option>
                    <option value="Hold">Hold</option>
                </select>
            </div>
            <div class="fld">
                <label>Pay Date</label>
                <input type="date" id="payDate" value="<?= date('Y-m-d') ?>" style="width:148px;">
            </div>
            <div class="fld">
                <label>Days</label>
                <input type="number" id="totalDays" class="fld-days" min="1" max="31" value="30"
                       title="Total calendar days in month">
            </div>
            <div class="btn-group-actions">
                <button class="pbtn pbtn-default" onclick="loadPayroll()">
                    <i class="ti tabler-search"></i>Load
                </button>
                <button class="pbtn pbtn-warning" onclick="showPreviewModal()">
                    <i class="ti tabler-eye"></i>Preview
                </button>
                <button class="pbtn pbtn-success" onclick="showGenerateModal()">
                    <i class="ti tabler-refresh"></i>Generate
                </button>
            </div>
        </div>
    </div>

    <!-- Bulk Bar -->
    <div class="bulk-bar" id="bulkBar">
        <span><span id="selCount">0</span> selected</span>
        <select id="bulkMethod" class="fld" style="height:32px;width:160px;border:1px solid var(--pay-border);border-radius:8px;padding:0 10px;font-size:.78rem;">
            <option value="Cash">Cash</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="Cheque">Cheque</option>
        </select>
        <button class="pbtn pbtn-success pbtn-sm" onclick="bulkMarkPaid()">
            <i class="ti tabler-check"></i>Mark as Paid
        </button>
        <a id="btnPrintAll" href="#" target="_blank" class="pbtn pbtn-primary pbtn-sm disabled">
            <i class="ti tabler-printer"></i>Print Selected
        </a>
        <button class="pbtn pbtn-default pbtn-sm" onclick="deselectAll()">
            <i class="ti tabler-x"></i>Deselect
        </button>
    </div>

    <!-- Payroll Table Card -->
    <div class="table-card">
        <div class="table-hd">
            <div class="table-hd-title" id="tableTitle">Payroll — <?= date('F Y') ?></div>
            <div class="table-hd-actions">
                <button class="pbtn pbtn-default pbtn-sm" onclick="loadPayroll()">
                    <i class="ti tabler-refresh"></i>Refresh
                </button>
                <a href="#" id="btnExportCsv" class="pbtn pbtn-default pbtn-sm" onclick="exportPayroll(event)">
                    <i class="ti tabler-download"></i>Export CSV
                </a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="ptable" id="payrollTable">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="checkAll"></th>
                        <th>#</th>
                        <th>Staff</th>
                        <th>Department</th>
                        <th>Basic</th>
                        <th>Allowances</th>
                        <th>Gross</th>
                        <th>Deductions</th>
                        <th>Net Salary</th>
                        <th>Days</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="payrollTbody">
                    <tr><td colspan="12" class="text-center text-muted py-4" style="font-size:.82rem;">
                        Select month and click <strong>Load</strong> or <strong>Generate</strong> to begin.
                    </td></tr>
                </tbody>
                <tfoot id="payrollFoot"></tfoot>
            </table>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/payroll/manage-payroll.js') ?>
<?= $this->endSection() ?>