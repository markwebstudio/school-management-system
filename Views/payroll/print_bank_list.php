<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Bank Transfer List — <?= esc($month) ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif;}
body{background:#f0f0f0;font-size:10pt;}
.toolbar{background:#2e2b4a;padding:8px 18px;display:flex;align-items:center;gap:10px;}
.toolbar span{color:#fff;font-size:.84rem;flex:1;}
.btn-t{padding:5px 14px;border-radius:7px;font-size:.76rem;cursor:pointer;border:none;font-weight:600;}
.btn-back{background:rgba(255,255,255,.2);color:#fff;}
.btn-print{background:#696cff;color:#fff;}
.page{width:210mm;margin:16px auto;background:#fff;border-radius:8px;padding:16px 18px;}
.ph{display:flex;align-items:flex-start;justify-content:space-between;padding-bottom:8px;border-bottom:2px solid #2e2b4a;margin-bottom:12px;}
.school-name{font-size:13pt;font-weight:800;color:#2e2b4a;}
.school-sub{font-size:8pt;color:#666;}
.doc-title{font-size:11pt;font-weight:800;color:#fff;background:linear-gradient(135deg,#696cff,#8a84ff);padding:4px 14px;border-radius:20px;display:inline-block;}
.tbl{width:100%;border-collapse:collapse;font-size:8.5pt;}
.tbl th{background:#2e2b4a;color:#fff;padding:5px 7px;text-align:left;}
.tbl td{padding:4px 7px;border-bottom:1px solid #f0f0f0;}
.tbl tfoot td{border-top:2px solid #696cff;font-weight:800;background:#f8f8ff;}
.sig-row{display:flex;justify-content:space-between;margin-top:16px;}
.sb{text-align:center;width:30%;}
.sl{border-top:1px solid #999;margin-bottom:3px;}
.sn{font-size:8pt;font-weight:700;}
.sr{font-size:7.5pt;color:#777;}
@media print{.toolbar{display:none!important;}body{background:#fff;}.page{margin:0;box-shadow:none;}}
</style>
</head>
<body>
<div class="toolbar">
    <button class="btn-t btn-back" onclick="history.back()">← Back</button>
    <span>Bank Transfer List — <?= esc($month) ?></span>
    <button class="btn-t btn-print" onclick="window.print()">🖨 Print</button>
</div>
<div class="page">
    <div class="ph">
        <div>
            <?php if (!empty($school['schl_logo'])): ?>
            <img src="<?= base_url('public/uploads/school/'.$school['schl_logo']) ?>" style="height:38px;margin-bottom:3px;" alt=""><br>
            <?php endif ?>
            <div class="school-name"><?= esc($school['schl_name'] ?? '') ?></div>
            <div class="school-sub"><?= esc($school['schl_address'] ?? '') ?></div>
        </div>
        <div style="text-align:right;">
            <div class="doc-title">BANK TRANSFER LIST</div>
            <div style="font-size:8.5pt;color:#888;margin-top:3px;">
                Month: <strong><?= date('F Y', strtotime($month.'-01')) ?></strong> &nbsp;·&nbsp;
                Date: <?= date('d M Y') ?>
            </div>
        </div>
    </div>

    <table class="tbl">
        <thead>
            <tr>
                <th>#</th>
                <th>Emp No.</th>
                <th>Name</th>
                <th>Department</th>
                <th>Designation</th>
                <th>Bank Name</th>
                <th>Account No.</th>
                <th style="text-align:right;">Net Salary</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= esc($r['emp_num']) ?></td>
                <td style="font-weight:600;"><?= esc($r['full_name']) ?></td>
                <td><?= esc($r['dept_name'] ?? '—') ?></td>
                <td><?= esc($r['desig_name'] ?? '—') ?></td>
                <td><?= esc($r['bank_name'] ?? '—') ?></td>
                <td><?= esc($r['bank_account'] ?? '—') ?></td>
                <td style="text-align:right;font-weight:700;color:#696cff;">
                    <?= $currency ?> <?= number_format($r['net_salary'],0) ?>
                </td>
                <td>
                    <?php $sc = match($r['status']) { 'Paid'=>'#28c76f','Pending'=>'#ff9f43',default=>'#696cff' }; ?>
                    <span style="font-size:7.5pt;padding:1px 6px;border-radius:8px;background:<?=$sc?>18;color:<?=$sc?>;font-weight:700;">
                        <?= esc($r['status']) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7" style="text-align:right;">Total:</td>
                <td style="text-align:right;color:#696cff;font-size:11pt;">
                    <?= $currency ?> <?= number_format($totalNet,0) ?>
                </td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="sig-row">
        <div class="sb"><div class="sl"></div><div class="sn">Prepared By</div><div class="sr">HR / Accounts</div></div>
        <div class="sb"><div class="sl"></div><div class="sn">Approved By</div><div class="sr"><?= esc($school['schl_name'] ?? '') ?></div></div>
        <div class="sb"><div class="sl"></div><div class="sn"><?= esc($school['dir1_name'] ?? 'Principal') ?></div><div class="sr"><?= esc($school['dir1_desig_name'] ?? '') ?></div></div>
    </div>
    <div style="font-size:7.5pt;color:#aaa;text-align:right;margin-top:8px;">
        Printed: <?= date('d M Y, H:i:s') ?> · <?= esc($school['schl_name'] ?? '') ?> ERP
    </div>
</div>
</body>
</html>