<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Salary Slips — Bulk Print</title>
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Segoe UI',Helvetica,Arial,sans-serif;background:#eef0f5;font-size:10pt;color:#1a1a2e;}

/* ── Screen Toolbar ──────────────────────────── */
.toolbar{background:#1a1a2e;padding:10px 20px;display:flex;align-items:center;gap:10px;position:sticky;top:0;z-index:100;}
.toolbar-title{color:#fff;font-size:.82rem;font-weight:600;flex:1;}
.toolbar-title span{color:#AFA9EC;font-size:.72rem;font-weight:400;margin-left:8px;}
.tbtn{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:.75rem;font-weight:600;cursor:pointer;border:none;transition:all .15s;}
.tbtn-back{background:rgba(255,255,255,.12);color:#ddd;}
.tbtn-back:hover{background:rgba(255,255,255,.2);}
.tbtn-print{background:#534AB7;color:#fff;}
.tbtn-print:hover{background:#3C3489;}

/* ── Page ──────────────────────────────────── */
.page{width:210mm;margin:16px auto;}

/* ── Slip Card ─────────────────────────────── */
.slip{background:#fff;border:1px solid #dde0ec;border-radius:10px;padding:18px 22px;margin-bottom:0;}
.copy-lbl{float:right;font-size:7.5pt;font-weight:700;background:#EEEDFE;color:#534AB7;border:1px solid #AFA9EC;padding:2px 10px;border-radius:99px;}

/* ── Slip Header ───────────────────────────── */
.slip-head{display:flex;align-items:flex-start;justify-content:space-between;padding-bottom:12px;border-bottom:2.5px solid #1a1a2e;margin-bottom:14px;clear:both;}
.school-logo{height:38px;margin-bottom:4px;display:block;}
.school-name{font-size:12.5pt;font-weight:800;color:#1a1a2e;}
.school-addr{font-size:7.5pt;color:#888;margin-top:2px;line-height:1.5;}
.slip-title-wrap{text-align:right;}
.slip-title-badge{font-size:9.5pt;font-weight:800;color:#fff;background:#534AB7;padding:4px 16px;border-radius:99px;display:inline-block;letter-spacing:.5px;}
.slip-month{font-size:8pt;color:#888;margin-top:5px;}
.slip-status{display:inline-block;font-size:7.5pt;font-weight:700;padding:2px 10px;border-radius:99px;margin-top:4px;}

/* ── Info Grid ─────────────────────────────── */
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 16px;margin-bottom:12px;}
.ir{display:flex;gap:6px;font-size:8.2pt;padding:3px 0;border-bottom:1px dashed #f0f0f4;}
.il{font-weight:700;color:#888;min-width:82px;flex-shrink:0;}
.iv{color:#1a1a2e;font-weight:500;}

/* ── Tables ─────────────────────────────────── */
.tables-wrap{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;}
.calc-table{width:100%;border-collapse:collapse;font-size:8.5pt;}
.calc-table thead th{background:#1a1a2e;color:#fff;padding:5px 9px;text-align:left;font-size:8pt;font-weight:700;}
.calc-table thead th:last-child{text-align:right;}
.calc-table tbody td{padding:4px 9px;border-bottom:1px solid #f5f5f8;}
.calc-table tbody td:last-child{text-align:right;}
.calc-table tfoot td{border-top:2px solid #534AB7;background:#EEEDFE;font-weight:800;padding:5px 9px;}
.calc-table tfoot td:last-child{text-align:right;}

/* ── Net Box ───────────────────────────────── */
.net-row{display:grid;grid-template-columns:1fr 1fr 1.2fr;gap:8px;margin-bottom:12px;}
.nb{text-align:center;padding:10px 8px;border-radius:8px;}
.nb-val{font-size:10.5pt;font-weight:800;line-height:1.1;}
.nb-lbl{font-size:7pt;margin-top:3px;font-weight:600;letter-spacing:.2px;}

/* ── Signatures ─────────────────────────────── */
.sig-row{display:flex;justify-content:space-between;margin-top:12px;padding-top:10px;border-top:1px solid #f0f0f4;}
.sb{text-align:center;width:30%;}
.sig-line{border-top:1px solid #aaa;margin-bottom:4px;}
.sig-name{font-size:8pt;font-weight:700;color:#1a1a2e;}
.sig-role{font-size:7pt;color:#999;}

/* ── Staff Divider (between bulk staff, not copies) ── */
.staff-break{
    page-break-after:always;
    border:none;
    border-top:3px dashed #ccc;
    margin:14px 0;
}
.staff-break:last-child{page-break-after:auto;}

/* ── Print ──────────────────────────────────── */
@media print {
    .toolbar{display:none!important;}
    body{background:#fff;}
    .page{margin:0;width:100%;}
    .slip{border:1px solid #bbb;border-radius:0;margin-bottom:0;page-break-inside:avoid;}
    .staff-break{margin:10px 0;}
}
</style>
</head>
<body>

<div class="toolbar">
    <button class="tbtn tbtn-back" onclick="history.back()">← Back</button>
    <div class="toolbar-title">
        Bulk Salary Slips
        <span>— <?= count($slips) ?> staff members</span>
    </div>
    <button class="tbtn tbtn-print" onclick="window.print()">🖨 Print All</button>
</div>

<div class="page">

<?php foreach ($slips as $idx => $payroll): ?>
<?php
    $allowanceBreakdown = $payroll['allowance_breakdown'] ?? [];
    $deductionBreakdown = $payroll['deduction_breakdown'] ?? [];
    $stBg    = match($payroll['status']) { 'Paid'=>'#E1F5EE','Pending'=>'#FAEEDA','Hold'=>'#FCEBEB',default=>'#EEEDFE' };
    $stColor = match($payroll['status']) { 'Paid'=>'#085041','Pending'=>'#633806','Hold'=>'#791F1F',default=>'#3C3489' };
    $logoUrl = !empty($school['schl_logo'])
        ? base_url('public/uploads/logo/' . $school['schl_logo'])
        : base_url('public/assets/img/school-default-logo.png');
?>

<!-- Employee Copy -->
<div class="slip">
    <span class="copy-lbl">Employee Copy</span>

    <div class="slip-head">
        <div>
            <?php if ($logoUrl): ?>
            <img src="<?= $logoUrl ?>" class="school-logo" alt="">
            <?php endif ?>
            <div class="school-name"><?= esc($school['schl_name'] ?? '') ?></div>
            <?php if (!empty($school['schl_address'])): ?>
            <div class="school-addr"><?= esc($school['schl_address']) ?></div>
            <?php endif ?>
            <?php if (!empty($school['schl_phone'])): ?>
            <div class="school-addr">Tel: <?= esc($school['schl_phone']) ?></div>
            <?php endif ?>
        </div>
        <div class="slip-title-wrap">
            <div class="slip-title-badge">SALARY SLIP</div>
            <div class="slip-month"><?= date('F Y', strtotime($payroll['pay_month'])) ?></div>
            <div class="slip-status" style="background:<?= $stBg ?>;color:<?= $stColor ?>;">
                <?= esc($payroll['status']) ?>
            </div>
        </div>
    </div>

    <div class="info-grid">
        <div class="ir"><span class="il">Name:</span><span class="iv" style="font-weight:800;"><?= esc($payroll['full_name']) ?></span></div>
        <div class="ir"><span class="il">Emp No.:</span><span class="iv"><?= esc($payroll['emp_num']) ?></span></div>
        <div class="ir"><span class="il">Department:</span><span class="iv"><?= esc($payroll['dept_name'] ?? '—') ?></span></div>
        <div class="ir"><span class="il">Designation:</span><span class="iv"><?= esc($payroll['desig_name'] ?? '—') ?></span></div>
        <div class="ir"><span class="il">Present Days:</span><span class="iv" style="color:#0F6E56;font-weight:800;"><?= $payroll['present_days'] ?></span></div>
        <div class="ir"><span class="il">Absent Days:</span><span class="iv" style="color:#993C1D;font-weight:800;"><?= $payroll['absent_days'] ?></span></div>
        <?php if (!empty($payroll['payment_date']) && $payroll['status'] === 'Paid'): ?>
        <div class="ir"><span class="il">Paid On:</span><span class="iv" style="color:#0F6E56;"><?= date('d M Y', strtotime($payroll['payment_date'])) ?></span></div>
        <div class="ir"><span class="il">Method:</span><span class="iv"><?= esc($payroll['payment_method'] ?? '—') ?></span></div>
        <?php endif ?>
    </div>

    <div class="tables-wrap">
        <table class="calc-table">
            <thead><tr><th colspan="2">EARNINGS</th></tr></thead>
            <tbody>
                <tr><td>Basic Salary</td><td><?= $currency ?> <?= number_format($payroll['basic_salary'],0) ?></td></tr>
                <?php foreach ($allowanceBreakdown as $a): ?>
                <tr><td><?= esc($a['name']) ?></td><td><?= $currency ?> <?= number_format($a['amount'],0) ?></td></tr>
                <?php endforeach ?>
            </tbody>
            <tfoot>
                <tr>
                    <td style="color:#0F6E56;">Gross Salary</td>
                    <td style="color:#0F6E56;"><?= $currency ?> <?= number_format($payroll['gross_salary'],0) ?></td>
                </tr>
            </tfoot>
        </table>
        <table class="calc-table">
            <thead><tr><th colspan="2">DEDUCTIONS</th></tr></thead>
            <tbody>
                <?php if (!empty($deductionBreakdown)): ?>
                <?php foreach ($deductionBreakdown as $d): ?>
                <tr>
                    <td><?= esc($d['name']) ?></td>
                    <td style="color:#993C1D;"><?= $currency ?> <?= number_format($d['amount'],0) ?></td>
                </tr>
                <?php endforeach ?>
                <?php else: ?>
                <tr><td colspan="2" style="color:#aaa;font-size:8pt;padding:8px;">No deductions</td></tr>
                <?php endif ?>
            </tbody>
            <tfoot>
                <tr>
                    <td style="color:#993C1D;">Total Deductions</td>
                    <td style="color:#993C1D;"><?= $currency ?> <?= number_format($payroll['deductions'],0) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="net-row">
        <div class="nb" style="background:#E1F5EE;border:1px solid #9FE1CB;">
            <div class="nb-val" style="color:#0F6E56;"><?= $currency ?> <?= number_format($payroll['gross_salary'],0) ?></div>
            <div class="nb-lbl" style="color:#085041;">GROSS SALARY</div>
        </div>
        <div class="nb" style="background:#FAECE7;border:1px solid #F5C4B3;">
            <div class="nb-val" style="color:#993C1D;"><?= $currency ?> <?= number_format($payroll['deductions'],0) ?></div>
            <div class="nb-lbl" style="color:#711B13;">DEDUCTIONS</div>
        </div>
        <div class="nb" style="background:#EEEDFE;border:2px solid #534AB7;">
            <div class="nb-val" style="color:#534AB7;font-size:12pt;"><?= $currency ?> <?= number_format($payroll['net_salary'],0) ?></div>
            <div class="nb-lbl" style="color:#3C3489;">NET SALARY</div>
        </div>
    </div>

    <?php if (!empty($payroll['notes'])): ?>
    <div style="font-size:7.5pt;color:#888;margin:4px 0 10px;padding:5px 10px;background:#fafafa;border-radius:6px;border-left:3px solid #AFA9EC;">
        <strong style="color:#534AB7;">Note:</strong> <?= esc($payroll['notes']) ?>
    </div>
    <?php endif ?>

    <div class="sig-row">
        <div class="sb"><div class="sig-line"></div><div class="sig-name">Employee Signature</div><div class="sig-role"><?= esc($payroll['full_name']) ?></div></div>
        <div class="sb"><div class="sig-line"></div><div class="sig-name">Accounts / HR</div><div class="sig-role"><?= esc($school['schl_name'] ?? '') ?></div></div>
        <div class="sb"><div class="sig-line"></div><div class="sig-name"><?= esc($school['dir1_name'] ?? 'Principal') ?></div><div class="sig-role"><?= esc($school['dir1_desig_name'] ?? 'Director') ?></div></div>
    </div>
</div>

<!-- HR Copy (2nd slip same page) -->
<div class="slip" style="margin-top:10px;">
    <span class="copy-lbl">HR / Accounts Copy</span>

    <div class="slip-head">
        <div>
            <?php if ($logoUrl): ?>
            <img src="<?= $logoUrl ?>" class="school-logo" alt="">
            <?php endif ?>
            <div class="school-name"><?= esc($school['schl_name'] ?? '') ?></div>
            <?php if (!empty($school['schl_address'])): ?>
            <div class="school-addr"><?= esc($school['schl_address']) ?></div>
            <?php endif ?>
        </div>
        <div class="slip-title-wrap">
            <div class="slip-title-badge">SALARY SLIP</div>
            <div class="slip-month"><?= date('F Y', strtotime($payroll['pay_month'])) ?></div>
        </div>
    </div>

    <div class="info-grid">
        <div class="ir"><span class="il">Name:</span><span class="iv" style="font-weight:800;"><?= esc($payroll['full_name']) ?></span></div>
        <div class="ir"><span class="il">Emp No.:</span><span class="iv"><?= esc($payroll['emp_num']) ?></span></div>
        <div class="ir"><span class="il">Department:</span><span class="iv"><?= esc($payroll['dept_name'] ?? '—') ?></span></div>
        <div class="ir"><span class="il">Designation:</span><span class="iv"><?= esc($payroll['desig_name'] ?? '—') ?></span></div>
        <div class="ir"><span class="il">Present Days:</span><span class="iv" style="color:#0F6E56;font-weight:800;"><?= $payroll['present_days'] ?></span></div>
        <div class="ir"><span class="il">Absent Days:</span><span class="iv" style="color:#993C1D;font-weight:800;"><?= $payroll['absent_days'] ?></span></div>
    </div>

    <div class="tables-wrap">
        <table class="calc-table">
            <thead><tr><th colspan="2">EARNINGS</th></tr></thead>
            <tbody>
                <tr><td>Basic Salary</td><td><?= $currency ?> <?= number_format($payroll['basic_salary'],0) ?></td></tr>
                <?php foreach ($allowanceBreakdown as $a): ?>
                <tr><td><?= esc($a['name']) ?></td><td><?= $currency ?> <?= number_format($a['amount'],0) ?></td></tr>
                <?php endforeach ?>
            </tbody>
            <tfoot>
                <tr>
                    <td style="color:#0F6E56;">Gross Salary</td>
                    <td style="color:#0F6E56;"><?= $currency ?> <?= number_format($payroll['gross_salary'],0) ?></td>
                </tr>
            </tfoot>
        </table>
        <table class="calc-table">
            <thead><tr><th colspan="2">DEDUCTIONS</th></tr></thead>
            <tbody>
                <?php if (!empty($deductionBreakdown)): ?>
                <?php foreach ($deductionBreakdown as $d): ?>
                <tr><td><?= esc($d['name']) ?></td><td style="color:#993C1D;"><?= $currency ?> <?= number_format($d['amount'],0) ?></td></tr>
                <?php endforeach ?>
                <?php else: ?>
                <tr><td colspan="2" style="color:#aaa;font-size:8pt;padding:8px;">No deductions</td></tr>
                <?php endif ?>
            </tbody>
            <tfoot>
                <tr>
                    <td style="color:#993C1D;">Total Deductions</td>
                    <td style="color:#993C1D;"><?= $currency ?> <?= number_format($payroll['deductions'],0) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="net-row">
        <div class="nb" style="background:#E1F5EE;border:1px solid #9FE1CB;">
            <div class="nb-val" style="color:#0F6E56;"><?= $currency ?> <?= number_format($payroll['gross_salary'],0) ?></div>
            <div class="nb-lbl" style="color:#085041;">GROSS SALARY</div>
        </div>
        <div class="nb" style="background:#FAECE7;border:1px solid #F5C4B3;">
            <div class="nb-val" style="color:#993C1D;"><?= $currency ?> <?= number_format($payroll['deductions'],0) ?></div>
            <div class="nb-lbl" style="color:#711B13;">DEDUCTIONS</div>
        </div>
        <div class="nb" style="background:#EEEDFE;border:2px solid #534AB7;">
            <div class="nb-val" style="color:#534AB7;font-size:12pt;"><?= $currency ?> <?= number_format($payroll['net_salary'],0) ?></div>
            <div class="nb-lbl" style="color:#3C3489;">NET SALARY</div>
        </div>
    </div>

    <div class="sig-row">
        <div class="sb"><div class="sig-line"></div><div class="sig-name">Employee Signature</div><div class="sig-role"><?= esc($payroll['full_name']) ?></div></div>
        <div class="sb"><div class="sig-line"></div><div class="sig-name">Accounts / HR</div><div class="sig-role"><?= esc($school['schl_name'] ?? '') ?></div></div>
        <div class="sb"><div class="sig-line"></div><div class="sig-name"><?= esc($school['dir1_name'] ?? 'Principal') ?></div><div class="sig-role"><?= esc($school['dir1_desig_name'] ?? 'Director') ?></div></div>
    </div>
</div>

<?php if ($idx < count($slips) - 1): ?>
<div class="staff-break"></div>
<?php endif ?>

<?php endforeach ?>
</div>
</body>
</html>