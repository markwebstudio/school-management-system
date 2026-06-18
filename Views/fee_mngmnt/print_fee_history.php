<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Fee History — <?= esc($student['student_name']) ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif;}
body{background:#f0f0f0;color:#1a1a1a;font-size:10pt;}
.no-print{background:#2e2b4a;padding:8px 18px;display:flex;align-items:center;gap:10px;}
.no-print a,.no-print button{padding:5px 14px;border-radius:6px;font-size:.78rem;cursor:pointer;border:none;text-decoration:none;}
.btn-back {background:#888;color:#fff;}
.btn-print{background:#696cff;color:#fff;}
.page{width:210mm;margin:16px auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 16px rgba(0,0,0,.1);}
.page-inner{padding:16px 18px;}

/* Header */
.ph{display:flex;align-items:flex-start;justify-content:space-between;padding-bottom:10px;border-bottom:2px solid #2e2b4a;margin-bottom:12px;}
.school-name{font-size:13pt;font-weight:800;color:#2e2b4a;}
.school-sub {font-size:8pt;color:#666;}
.ph-right{text-align:right;}
.doc-title{font-size:12pt;font-weight:800;color:#fff;background:linear-gradient(135deg,#696cff,#8a84ff);padding:4px 16px;border-radius:20px;display:inline-block;}
.doc-sub{font-size:8pt;color:#888;margin-top:3px;}

/* Student Info */
.stu-box{background:#f8f8ff;border:1px solid #eeeeff;border-radius:8px;padding:10px 14px;margin-bottom:12px;}
.stu-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:4px 16px;}
.stu-row{font-size:8.5pt;padding:2px 0;}
.stu-lbl{font-weight:600;color:#666;}
.stu-val{color:#1a1a1a;}

/* Summary Row */
.summary-row{display:grid;grid-template-columns:repeat(auto-fill,minmax(80px,1fr));gap:6px;margin-bottom:12px;}
.sum-box{text-align:center;padding:8px;border-radius:8px;}
.sum-val{font-size:11pt;font-weight:800;}
.sum-lbl{font-size:7.5pt;color:#888;margin-top:1px;}

/* Tables */
.tbl{width:100%;border-collapse:collapse;margin-bottom:14px;font-size:8.5pt;}
.tbl th{background:#2e2b4a;color:#fff;padding:5px 7px;text-align:left;font-size:8pt;}
.tbl td{padding:4px 7px;border-bottom:1px solid #f0f0f0;}
.tbl tfoot td{border-top:2px solid #696cff;background:#f8f8ff;font-weight:800;}
.sec-title{font-size:10pt;font-weight:700;color:#2e2b4a;margin-bottom:6px;padding-left:2px;border-left:3px solid #696cff;padding-left:8px;}

.st-Paid    {background:#28c76f18;color:#28c76f;}
.st-Pending {background:#ff9f4318;color:#ff9f43;}
.st-Partial {background:#00cfe818;color:#00cfe8;}
.st-Overdue {background:#ea545518;color:#ea5455;}
.st-Cancelled{background:#88888818;color:#888;}
.st-badge{display:inline-block;padding:1px 7px;border-radius:8px;font-size:7.5pt;font-weight:700;}

.sig-row{display:flex;justify-content:space-between;margin-top:16px;padding-top:10px;border-top:1px solid #eee;}
.sig-box{text-align:center;width:30%;}
.sig-line{border-top:1px solid #aaa;margin-bottom:3px;}
.sig-name{font-size:8pt;font-weight:700;}
.sig-role{font-size:7.5pt;color:#777;}

.printed-on{font-size:7.5pt;color:#aaa;text-align:right;margin-top:6px;}

@media print{
    .no-print{display:none!important;}
    body{background:#fff;}
    .page{margin:0;box-shadow:none;border-radius:0;}
}
</style>
</head>
<body>

<div class="no-print">
    <a href="javascript:history.back()" class="btn-back">← Back</a>
    <span style="color:#fff;font-size:.82rem;flex:1;">Fee History — <?= esc($student['student_name']) ?></span>
    <button onclick="window.print()" class="btn-print">🖨 Print</button>
</div>

<div class="page">
<div class="page-inner">

    <!-- Header -->
    <div class="ph">
        <div>
            <?php if (!empty($school['schl_logo'])): ?>
            <img src="<?= base_url('public/uploads/school/' . $school['schl_logo']) ?>"
                 style="height:38px;margin-bottom:3px;" alt=""><br>
            <?php endif ?>
            <div class="school-name"><?= esc($school['schl_name'] ?? '') ?></div>
            <div class="school-sub">
                <?= esc($school['schl_address'] ?? '') ?>
                <?php if (!empty($school['schl_cont_primary'])): ?>
                 · Tel: <?= esc($school['schl_cont_primary']) ?>
                <?php endif ?>
            </div>
        </div>
        <div class="ph-right">
            <div class="doc-title">STUDENT FEE LEDGER</div>
            <div class="doc-sub">Printed: <?= date('d M Y, H:i') ?></div>
        </div>
    </div>

    <!-- Student Info -->
    <div class="stu-box">
        <div class="stu-grid">
            <div class="stu-row"><span class="stu-lbl">Student:</span> <span class="stu-val fw-bold"><?= esc($student['student_name']) ?></span></div>
            <div class="stu-row"><span class="stu-lbl">Reg No.:</span> <span class="stu-val"><?= esc($student['reg_num']) ?></span></div>
            <div class="stu-row"><span class="stu-lbl">Class:</span> <span class="stu-val"><?= esc(($student['class_name'] ?? '') . ' (' . ($student['sec_name'] ?? '') . ')') ?></span></div>
            <div class="stu-row"><span class="stu-lbl">Status:</span> <span class="stu-val"><?= $student['st_status'] == 1 ? 'Active' : 'Withdrawn' ?></span></div>
            <div class="stu-row"><span class="stu-lbl">Father:</span> <span class="stu-val"><?= esc($student['father_name']) ?></span></div>
            <div class="stu-row"><span class="stu-lbl">Contact:</span> <span class="stu-val"><?= esc($student['fath_num'] ?? '—') ?></span></div>
            <div class="stu-row"><span class="stu-lbl">Admitted:</span> <span class="stu-val"><?= $student['admisn_date'] ? date('d M Y', strtotime($student['admisn_date'])) : '—' ?></span></div>
            <div class="stu-row"><span class="stu-lbl">WhatsApp:</span> <span class="stu-val"><?= esc($student['whatsapp_num'] ?? '—') ?></span></div>
        </div>
    </div>

    <!-- Summary -->
    <div class="summary-row">
        <div class="sum-box" style="background:#696cff15;border:1px solid #696cff30;">
            <div class="sum-val" style="color:#696cff;"><?= $currency ?> <?= number_format($totalBilled, 0) ?></div>
            <div class="sum-lbl">Total Billed</div>
        </div>
        <div class="sum-box" style="background:#28c76f15;border:1px solid #28c76f30;">
            <div class="sum-val" style="color:#28c76f;"><?= $currency ?> <?= number_format($totalReceived, 0) ?></div>
            <div class="sum-lbl">Total Received</div>
        </div>
        <div class="sum-box" style="background:<?= $totalBalance > 0 ? '#ea545515' : '#28c76f10' ?>;border:1px solid <?= $totalBalance > 0 ? '#ea545530' : '#28c76f30' ?>;">
            <div class="sum-val" style="color:<?= $totalBalance > 0 ? '#ea5455' : '#28c76f' ?>;">
                <?= $totalBalance > 0 ? $currency . ' ' . number_format($totalBalance, 0) : '✓ Cleared' ?>
            </div>
            <div class="sum-lbl">Outstanding Balance</div>
        </div>
        <div class="sum-box" style="background:#ff9f4315;border:1px solid #ff9f4330;">
            <div class="sum-val" style="color:#ff9f43;"><?= $currency ?> <?= number_format($totalFine ?? 0, 0) ?></div>
            <div class="sum-lbl">Fine Charged</div>
        </div>
        <div class="sum-box" style="background:#00cfe815;border:1px solid #00cfe830;">
            <div class="sum-val" style="color:#00cfe8;"><?= count($challans) ?></div>
            <div class="sum-lbl">Total Challans</div>
        </div>
        <?php if (!empty($summary)): ?>
        <div class="sum-box" style="background:#28c76f15;border:1px solid #28c76f30;">
            <div class="sum-val" style="color:#28c76f;"><?= $summary['paid_challans'] ?? 0 ?></div>
            <div class="sum-lbl">Paid</div>
        </div>
        <div class="sum-box" style="background:#ff9f4315;border:1px solid #ff9f4330;">
            <div class="sum-val" style="color:#ff9f43;"><?= ($summary['pending_challans'] ?? 0) + ($summary['overdue_challans'] ?? 0) ?></div>
            <div class="sum-lbl">Pending / Overdue</div>
        </div>
        <?php endif ?>
    </div>

    <div class="sec-title">Challan Ledger</div>
    <table class="tbl">
        <thead>
            <tr>
                <th>#</th>
                <th>Month</th>
                <th>Challan No.</th>
                <th>Due Date</th>
                <th>Billed</th>
                <th>Discount</th>
                <th>Fine</th>
                <th>Received</th>
                <th>Balance</th>
                <th>Mode</th>
                <th>Collected By</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $months = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'May','06'=>'Jun',
                       '07'=>'Jul','08'=>'Aug','09'=>'Sep','10'=>'Oct','11'=>'Nov','12'=>'Dec'];
            foreach ($challans as $i => $ch):
                $bal     = max(0, (float)$ch['balance']);
                $parts   = explode('-', $ch['month'] ?? '');
                $mLabel  = isset($parts[1], $months[$parts[1]]) ? $months[$parts[1]] . ' ' . ($parts[0] ?? '') : ($ch['month'] ?? '—');
                $isDue   = !empty($ch['due_date']) && strtotime($ch['due_date']) < time() && !in_array($ch['status'], ['Paid','Cancelled']);
            ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td style="font-weight:700;"><?= esc($mLabel) ?></td>
                <td style="font-weight:700;color:#696cff;"><?= esc($ch['challan_number']) ?></td>
                <td style="<?= $isDue ? 'color:#ea5455;font-weight:700;' : '' ?>"><?= esc($ch['due_date']) ?></td>
                <td><?= $currency ?> <?= number_format($ch['total_amount'] ?? $ch['net_payable'], 0) ?></td>
                <td style="color:#ff9f43;">
                    <?= $ch['discount_amount'] > 0 ? '- '.$currency.' '.number_format($ch['discount_amount'],0) : '—' ?>
                </td>
                <td style="color:#ea5455;">
                    <?= $ch['fine_amount'] > 0 ? $currency.' '.number_format($ch['fine_amount'],0) : '—' ?>
                </td>
                <td style="font-weight:700;color:#28c76f;">
                    <?= $currency ?> <?= number_format($ch['received'], 0) ?>
                </td>
                <td style="font-weight:700;color:<?= $bal > 0 ? '#ea5455' : '#28c76f' ?>;">
                    <?= $bal > 0 ? $currency.' '.number_format($bal,0) : '✓' ?>
                </td>
                <td style="font-size:7.5pt;"><?= esc($ch['payment_method'] ?? '—') ?></td>
                <td style="font-size:7.5pt;"><?= esc($ch['collected_by'] ?? '—') ?></td>
                <td>
                    <span class="st-badge st-<?= esc($ch['status']) ?>"><?= esc($ch['status']) ?></span>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" style="text-align:right;">Totals:</td>
                <td><?= $currency ?> <?= number_format($totalBilled, 0) ?></td>
                <td style="color:#ff9f43;">– <?= $currency ?> <?= number_format($totalDiscount ?? 0, 0) ?></td>
                <td style="color:#ea5455;"><?= $currency ?> <?= number_format($totalFine ?? 0, 0) ?></td>
                <td style="color:#28c76f;"><?= $currency ?> <?= number_format($totalReceived, 0) ?></td>
                <td style="color:<?= $totalBalance > 0 ? '#ea5455' : '#28c76f' ?>;">
                    <?= $totalBalance > 0 ? $currency.' '.number_format($totalBalance,0) : '✓ Cleared' ?>
                </td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>

    <!-- Signatures -->
    <div class="sig-row">
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-name">Parent / Guardian</div>
            <div class="sig-role">Signature</div>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-name">Accountant</div>
            <div class="sig-role"><?= esc($school['schl_name'] ?? '') ?></div>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-name"><?= esc($school['dir1_name'] ?? 'Principal') ?></div>
            <div class="sig-role"><?= esc($school['dir1_desig_name'] ?? 'Principal') ?></div>
        </div>
    </div>

    <div class="printed-on">
        Generated by <?= esc(session()->get('full_name') ?? '') ?> on <?= date('d M Y, H:i:s') ?>
        · <?= esc($school['schl_name'] ?? '') ?> ERP System
    </div>

</div><!-- /page-inner -->
</div><!-- /page -->

</body>
</html>