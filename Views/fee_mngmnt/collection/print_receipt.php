<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt — <?= esc($payment['receipt_number']) ?></title>
<?php
$currency  = $payment['currency_symbol'] ?? 'Rs.';
$netPayable= (float) ($payment['net_payable'] ?? 0);
$amountPaid= (float) ($payment['amount_paid'] ?? 0);
$fineCollected = (float) ($payment['fine_collected'] ?? 0);
$totalPaid = $amountPaid + $fineCollected;
$balance   = max(0, $netPayable - $amountPaid);
$isPaid    = ($payment['challan_status'] ?? '') === 'Paid';
?>
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Segoe UI',Arial,sans-serif;background:#f0f0f0;color:#1a1a1a;font-size:10.5pt;}

/* ── Toolbar ── */
.toolbar{
    background:linear-gradient(135deg,#2e2b4a,#696cff);
    padding:10px 20px;
    display:flex;align-items:center;gap:10px;
    position:sticky;top:0;z-index:100;box-shadow:0 2px 8px rgba(0,0,0,.2);
}
.toolbar-title{color:#fff;font-size:.88rem;font-weight:600;flex:1;}
.btn-tool{padding:6px 14px;border-radius:8px;font-size:.78rem;font-weight:600;cursor:pointer;border:none;transition:all .15s;}
.btn-single{background:#28c76f;color:#fff;}
.btn-multi {background:#696cff;color:#fff;}
.btn-back  {background:rgba(255,255,255,.15);color:#fff;}
.btn-tool:hover{opacity:.85;}

.copy-select-bar{
    display:flex;align-items:center;gap:10px;background:#fff3cd;
    padding:8px 20px;font-size:.82rem;color:#856404;border-bottom:1px solid #ffc107;
}
.copy-select-bar select{padding:3px 8px;border-radius:6px;border:1px solid #ffc107;font-size:.78rem;}

/* ── Page ── */
.page{width:210mm;margin:16px auto;}

/* ── Receipt copy ── */
.receipt{
    background:#fff;
    border:1px solid #ddd;
    border-radius:10px;
    padding:16px 18px;
    margin-bottom:10px;
    position:relative;
    overflow:hidden;
}
.copy-label{
    position:absolute;top:10px;right:12px;
    font-size:7.5pt;font-weight:700;
    padding:2px 8px;border-radius:10px;
    background:#696cff18;color:#696cff;
    border:1px solid #696cff30;
}

/* ── PAID Stamp ── */
.paid-stamp{
    position:absolute;
    top:50%;left:50%;
    transform:translate(-50%,-50%) rotate(-25deg);
    font-size:48pt;font-weight:900;
    color:rgba(40,199,111,.12);
    letter-spacing:.1em;
    pointer-events:none;
    user-select:none;
    white-space:nowrap;
    z-index:0;
}
.partial-stamp{
    position:absolute;
    top:50%;left:50%;
    transform:translate(-50%,-50%) rotate(-25deg);
    font-size:36pt;font-weight:900;
    color:rgba(255,159,67,.1);
    letter-spacing:.1em;
    pointer-events:none;
    user-select:none;
    white-space:nowrap;
    z-index:0;
}
.receipt-content{position:relative;z-index:1;}

/* ── Header ── */
.rcpt-header{
    display:flex;align-items:flex-start;justify-content:space-between;
    margin-bottom:10px;padding-bottom:8px;
    border-bottom:2px solid #2e2b4a;
}
.school-logo{height:44px;margin-bottom:4px;}
.school-name{font-size:13pt;font-weight:800;color:#2e2b4a;}
.school-sub {font-size:8pt;color:#666;margin-top:1px;}
.rcpt-title-box{text-align:right;}
.rcpt-title{
    font-size:10.5pt;font-weight:800;color:#fff;
    background:linear-gradient(135deg,#696cff,#8a84ff);
    padding:4px 16px;border-radius:20px;display:inline-block;
}
.rcpt-num  {font-size:9.5pt;font-weight:700;color:#696cff;margin-top:3px;}
.rcpt-date {font-size:8pt;color:#888;}

/* ── Info grid ── */
.info-grid{
    display:grid;grid-template-columns:1fr 1fr;
    gap:1px 16px;margin:8px 0;
}
.info-row {display:flex;gap:4px;font-size:8.5pt;padding:3px 0;border-bottom:1px dashed #f0f0f0;}
.info-lbl {font-weight:600;color:#666;min-width:80px;flex-shrink:0;}
.info-val  {color:#1a1a1a;}

/* ── Fee table ── */
.fee-tbl{width:100%;border-collapse:collapse;margin:8px 0;font-size:9pt;}
.fee-tbl th{background:#2e2b4a;color:#fff;padding:5px 8px;text-align:left;font-size:8.5pt;}
.fee-tbl td{padding:4px 8px;border-bottom:1px solid #f0f0f0;}
.fee-tbl .tr-total{border-top:2px solid #696cff;background:#f8f8ff;}
.fee-tbl .tr-total td{font-weight:700;font-size:9.5pt;}

/* ── Balance summary ── */
.balance-grid{
    display:grid;grid-template-columns:repeat(3,1fr);
    gap:6px;margin:8px 0;
}
.bal-cell{
    text-align:center;padding:8px 4px;border-radius:8px;
}
.bal-label{font-size:7.5pt;color:#888;margin-bottom:2px;}
.bal-val  {font-size:12pt;font-weight:800;}
.bal-total   {background:#696cff15;border:1px solid #696cff30;}
.bal-paid    {background:#28c76f15;border:1px solid #28c76f30;}
.bal-balance {background:#ea545515;border:1px solid #ea545530;}
.bal-balance-zero{background:#28c76f10;border:1px solid #28c76f30;}

/* ── Status badge ── */
.st-badge{
    display:inline-block;padding:3px 12px;border-radius:20px;
    font-size:9pt;font-weight:800;letter-spacing:.04em;
}
.st-Paid    {background:#28c76f18;color:#28c76f;border:1.5px solid #28c76f50;}
.st-Partial {background:#ff9f4318;color:#ff9f43;border:1.5px solid #ff9f4350;}
.st-Overdue {background:#ea545518;color:#ea5455;border:1.5px solid #ea545550;}
.st-Pending {background:#ff9f4318;color:#ff9f43;border:1.5px solid #ff9f4350;}

/* ── Signatures ── */
.sig-row{display:flex;justify-content:space-between;margin-top:12px;}
.sig-box{text-align:center;width:32%;}
.sig-line{border-top:1px solid #aaa;margin-bottom:3px;}
.sig-name{font-size:8pt;font-weight:700;}
.sig-role{font-size:7.5pt;color:#777;}

.divider{border:none;border-top:2px dashed #ccc;margin:10px 0;}

/* ── Half page mode ── */
.half-page .receipt{width:148mm;margin:0 auto;}

@media print {
    .toolbar,.copy-select-bar{display:none !important;}
    body{background:#fff;}
    .page{margin:0;width:100%;}
    .half-page .receipt{width:100%;margin:0;}
    .receipt{border:1px solid #999;page-break-inside:avoid;margin-bottom:6px;}
}
</style>
</head>
<body>

<!-- Toolbar -->
<div class="toolbar">
    <button class="btn-tool btn-back" onclick="history.back()"><i class="fas fa-arrow-left me-1"></i>Back</button>
    <div class="toolbar-title">
        Receipt — <?= esc($payment['receipt_number']) ?> &nbsp;·&nbsp; <?= esc($payment['student_name']) ?>
    </div>
    <button class="btn-tool btn-single" onclick="setSingle()">🖨 Single Copy</button>
    <button class="btn-tool btn-multi"  onclick="setMulti()">🖨 3 Copies</button>
</div>

<!-- Copy selector bar -->
<div class="copy-select-bar" id="copyBar">
    <i class="fas fa-print me-1"></i>Printing mode: <strong id="modeLabel">3 Copies (Student, School, Accounts)</strong>
    &nbsp;|&nbsp;
    <button class="btn-tool" style="background:#856404;color:#fff;padding:4px 12px;font-size:.76rem;" onclick="window.print()">Print Now</button>
</div>

<div class="page" id="receiptPage">

<?php
$copies = ['Student Copy', 'School Copy', 'Accounts Copy'];
foreach ($copies as $copyIdx => $copyLabel):
    $isLast = ($copyIdx === count($copies) - 1);
?>
<div class="receipt <?= $copyIdx === 0 ? 'single-only' : 'multi-only' ?>" id="copy-<?= $copyIdx ?>">

    <!-- Watermark stamp -->
    <?php if ($isPaid): ?>
    <div class="paid-stamp">PAID</div>
    <?php elseif (($payment['challan_status'] ?? '') === 'Partial'): ?>
    <div class="partial-stamp">PARTIAL</div>
    <?php endif ?>

    <div class="receipt-content">
        <span class="copy-label"><?= $copyLabel ?></span>

        <!-- Header -->
        <div class="rcpt-header">
            <div>
                <?php if (!empty($school['schl_logo'])): ?>
                <img src="<?= base_url('public/uploads/school/' . $school['schl_logo']) ?>"
                     class="school-logo" alt="">
                <br>
                <?php endif ?>
                <div class="school-name"><?= esc($school['schl_name'] ?? '') ?></div>
                <div class="school-sub">
                    <?= esc($school['schl_address'] ?? '') ?>
                    <?php if (!empty($school['schl_cont_primary'])): ?>
                     · <?= esc($school['schl_cont_primary']) ?>
                    <?php endif ?>
                </div>
            </div>
            <div class="rcpt-title-box">
                <div class="rcpt-title">FEE RECEIPT</div>
                <div class="rcpt-num"><?= esc($payment['receipt_number']) ?></div>
                <div class="rcpt-date">
                    Date: <?= date('d M Y', strtotime($payment['payment_date'])) ?>
                </div>
                <div style="margin-top:4px;">
                    <span class="st-badge st-<?= esc($payment['challan_status'] ?? 'Paid') ?>">
                        <?= $isPaid ? '✓ PAID' : esc($payment['challan_status'] ?? 'Paid') ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Info Grid -->
        <div class="info-grid">
            <div class="info-row"><span class="info-lbl">Student:</span>
                <span class="info-val" style="font-weight:700;"><?= esc($payment['student_name']) ?></span></div>
            <div class="info-row"><span class="info-lbl">Reg No.:</span>
                <span class="info-val"><?= esc($payment['reg_num']) ?></span></div>
            <div class="info-row"><span class="info-lbl">Father:</span>
                <span class="info-val"><?= esc($payment['father_name']) ?></span></div>
            <div class="info-row"><span class="info-lbl">Class:</span>
                <span class="info-val"><?= esc(($payment['class_name'] ?? '') . ' (' . ($payment['sec_name'] ?? '') . ')') ?></span></div>
            <div class="info-row"><span class="info-lbl">Month:</span>
                <span class="info-val" style="font-weight:700;"><?= esc($payment['month']) ?></span></div>
            <div class="info-row"><span class="info-lbl">Challan:</span>
                <span class="info-val"><?= esc($payment['challan_number']) ?></span></div>
            <div class="info-row"><span class="info-lbl">Method:</span>
                <span class="info-val"><?= esc($payment['payment_method']) ?></span></div>
            <div class="info-row"><span class="info-lbl">Collected By:</span>
                <span class="info-val"><?= esc($payment['collected_by_name'] ?? '—') ?></span></div>
        </div>

        <!-- Fee Breakdown Table -->
        <table class="fee-tbl">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fee Type</th>
                    <th style="text-align:right;">Amount</th>
                    <th style="text-align:right;">Discount</th>
                    <th style="text-align:right;">Net</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $i => $d): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= esc($d['ftype_name']) ?></td>
                    <td style="text-align:right;"><?= $currency ?> <?= number_format($d['standard_amount'], 0) ?></td>
                    <td style="text-align:right;color:#ea5455;">
                        <?= $d['discount_amount'] > 0 ? '- '.$currency.' '.number_format($d['discount_amount'],0) : '—' ?>
                    </td>
                    <td style="text-align:right;font-weight:600;color:#696cff;">
                        <?= $currency ?> <?= number_format($d['net_amount'], 0) ?>
                    </td>
                </tr>
                <?php endforeach ?>
                <?php if ($fineCollected > 0): ?>
                <tr>
                    <td colspan="2" style="color:#ea5455;">Late Fine</td>
                    <td colspan="2"></td>
                    <td style="text-align:right;color:#ea5455;font-weight:600;">
                        + <?= $currency ?> <?= number_format($fineCollected, 0) ?>
                    </td>
                </tr>
                <?php endif ?>
            </tbody>
            <tfoot>
                <tr class="tr-total">
                    <td colspan="4" style="text-align:right;">Total Fee Payable:</td>
                    <td style="text-align:right;color:#2e2b4a;">
                        <?= $currency ?> <?= number_format($netPayable, 0) ?>

                    </td>
                </tr>
            </tfoot>
        </table>

        <!-- Balance Summary: Total | Paid | Remaining -->
        <div class="balance-grid">
            <div class="bal-cell bal-total">
                <div class="bal-label">Total Payable</div>
                <div class="bal-val" style="color:#696cff;">
                    <?= $currency ?> <?= number_format($netPayable, 0) ?>
                </div>
            </div>
            <div class="bal-cell bal-paid">
                <div class="bal-label">Amount Paid</div>
                <div class="bal-val" style="color:#28c76f;">
                    <?= $currency ?> <?= number_format($totalPaid, 0) ?>
                </div>
            </div>
            <div class="bal-cell <?= $balance > 0 ? 'bal-balance' : 'bal-balance-zero' ?>">
                <div class="bal-label">Remaining Balance</div>
                <div class="bal-val" style="color:<?= $balance > 0 ? '#ea5455' : '#28c76f' ?>;">
                    <?php if ($balance > 0): ?>
                    <?= $currency ?> <?= number_format($balance, 0) ?>
                    <?php else: ?>
                    ✓ Cleared
                    <?php endif ?>
                </div>
            </div>
        </div>

        <!-- Signatures -->
        <div class="sig-row">
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-name">Parent / Guardian</div>
                <div class="sig-role">Signature</div>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-name"><?= esc($school['dir1_name'] ?? 'Principal') ?></div>
                <div class="sig-role"><?= esc($school['dir1_desig_name'] ?? 'Principal') ?></div>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-name">Cashier / Accountant</div>
                <div class="sig-role"><?= esc($school['schl_name'] ?? '') ?></div>
            </div>
        </div>

    </div><!-- /receipt-content -->
</div><!-- /receipt -->
<?php if (!$isLast): ?><hr class="divider multi-only"><?php endif ?>
<?php endforeach ?>

</div><!-- /page -->

<script>
let mode = 'multi';

function setSingle() {
    mode = 'single';
    document.querySelectorAll('.multi-only').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.single-only').forEach(el => el.style.display = '');
    document.getElementById('modeLabel').textContent = 'Single Copy (Student only — half page)';
    document.getElementById('receiptPage').classList.add('half-page');
    // Trigger print
    setTimeout(() => window.print(), 200);
}

function setMulti() {
    mode = 'multi';
    document.querySelectorAll('.multi-only').forEach(el => el.style.display = '');
    document.querySelectorAll('.single-only').forEach(el => el.style.display = '');
    document.getElementById('modeLabel').textContent = '3 Copies (Student, School, Accounts)';
    document.getElementById('receiptPage').classList.remove('half-page');
    setTimeout(() => window.print(), 200);
}

// Default: show all
document.querySelectorAll('.multi-only').forEach(el => el.style.display = '');
</script>
</body>
</html>