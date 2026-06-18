<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fee Challan — <?= esc($challan['challan_number']) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Arial, sans-serif; }
body { background: #f0f0f0; color: #1a1a1a; font-size: 11pt; }

.no-print { background: #2e2b4a; padding: 10px 20px; display: flex; align-items: center; gap: 12px; }
.no-print a, .no-print button { padding: 6px 16px; border-radius: 6px; font-size: .82rem; cursor: pointer; border: none; text-decoration: none; }
.btn-back  { background: #888; color: #fff; }
.btn-print { background: #696cff; color: #fff; }

.page { width: 210mm; margin: 20px auto; }

/* Each challan copy */
.challan-copy {
    background: #fff;
    border: 1px solid #ccc;
    border-radius: 8px;
    padding: 14px 18px;
    margin-bottom: 12px;
    position: relative;
}
.copy-label {
    position: absolute; top: 10px; right: 12px;
    font-size: 8pt; font-weight: 700;
    padding: 2px 8px; border-radius: 10px;
    background: #696cff18; color: #696cff;
    border: 1px solid #696cff30;
}
.challan-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 2px solid #2e2b4a; }
.school-name { font-size: 13pt; font-weight: 800; color: #2e2b4a; }
.school-sub  { font-size: 8.5pt; color: #666; margin-top: 1px; }
.challan-title-box { text-align: right; }
.challan-title {
    font-size: 11pt; font-weight: 800; color: #fff;
    background: linear-gradient(135deg, #696cff, #8a84ff);
    padding: 4px 16px; border-radius: 20px; display: inline-block;
}
.challan-num   { font-size: 10pt; font-weight: 700; color: #696cff; margin-top: 3px; }
.challan-month { font-size: 8.5pt; color: #888; }

.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1px 16px; margin: 8px 0; }
.info-row  { display: flex; gap: 4px; font-size: 9pt; padding: 3px 0; border-bottom: 1px dashed #f0f0f0; }
.info-lbl  { font-weight: 600; color: #666; min-width: 85px; flex-shrink: 0; }
.info-val  { color: #1a1a1a; }

.fee-table { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 9.5pt; }
.fee-table th { background: #2e2b4a; color: #fff; padding: 5px 8px; text-align: left; font-size: 9pt; }
.fee-table td { padding: 4px 8px; border-bottom: 1px solid #f0f0f0; }
.fee-table tfoot td { border-top: 2px solid #696cff; font-weight: 800; background: #f8f8ff; }

.bank-box {
    background: #f8f8ff; border: 1.5px solid #eeeeff;
    border-radius: 8px; padding: 8px 12px; margin: 8px 0;
    display: flex; gap: 20px; align-items: center; font-size: 9pt;
}
.bank-label { font-weight: 700; color: #696cff; }

.status-badge {
    display: inline-block; padding: 2px 10px; border-radius: 10px;
    font-size: 8pt; font-weight: 700;
}
.status-Pending  { background: #ff9f4318; color: #ff9f43; border: 1px solid #ff9f4350; }
.status-Paid     { background: #28c76f18; color: #28c76f; border: 1px solid #28c76f50; }
.status-Overdue  { background: #ea545518; color: #ea5455; border: 1px solid #ea545550; }
.status-Partial  { background: #00cfe818; color: #00cfe8; border: 1px solid #00cfe850; }
.status-Cancelled{ background: #88888818; color: #888; border: 1px solid #88888850; }

.sig-row { display: flex; justify-content: space-between; margin-top: 10px; }
.sig-box  { text-align: center; width: 35%; }
.sig-line { border-top: 1px solid #999; margin-bottom: 3px; }
.sig-name { font-size: 8.5pt; font-weight: 700; }
.sig-role { font-size: 8pt; color: #666; }

.notice-box {
    background: #fffbf0; border: 1px solid #fde68a; border-radius: 6px;
    padding: 5px 10px; margin: 6px 0; font-size: 8pt; color: #92400e;
}

.divider { border: none; border-top: 2px dashed #ccc; margin: 8px 0; }

@media print {
    .no-print { display: none !important; }
    body { background: #fff; }
    .page { margin: 0; width: 100%; }
    .challan-copy { border: 1px solid #999; page-break-inside: avoid; margin-bottom: 6px; }
}
</style>
</head>
<body>

<div class="no-print">
    <a href="javascript:history.back()" class="btn-back"><i class="fas fa-arrow-left me-1"></i>Back</a>
    <span style="color:#fff;font-size:.84rem;flex:1;">
        Fee Challan — <?= esc($challan['challan_number']) ?> — <?= esc($challan['student_name']) ?>
    </span>
    <button onclick="window.print()" class="btn-print">🖨 Print Challan</button>
</div>

<div class="page">
<?php
$copies = ['Student Copy', 'School / Accounts Copy'];
foreach ($copies as $copy):
?>
<div class="challan-copy">
    <span class="copy-label"><?= $copy ?></span>

    <!-- Header -->
    <div class="challan-header">
        <div>
            <?php if (!empty($school['schl_logo'])): ?>
            <img src="<?= base_url('public/uploads/school/' . $school['schl_logo']) ?>"
                 style="height:40px;margin-bottom:4px;" alt="">
            <br>
            <?php endif ?>
            <div class="school-name"><?= esc($school['schl_name'] ?? 'School Name') ?></div>
            <div class="school-sub">
                <?= esc($school['schl_address'] ?? '') ?>
                <?php if (!empty($school['schl_cont_primary'])): ?>
                 · Tel: <?= esc($school['schl_cont_primary']) ?>
                <?php endif ?>
            </div>
        </div>
        <div class="challan-title-box">
            <div class="challan-title">FEE CHALLAN</div>
            <div class="challan-num"><?= esc($challan['challan_number']) ?></div>
            <div class="challan-month">
                Month: <?= date('F Y', strtotime($challan['month'] . '-01')) ?>
            </div>
            <div style="margin-top:3px;">
                <span class="status-badge status-<?= esc($challan['status']) ?>">
                    <?= esc($challan['status']) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Student Info -->
    <div class="info-grid">
        <div class="info-row">
            <span class="info-lbl">Student:</span>
            <span class="info-val fw-bold"><?= esc($challan['student_name']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-lbl">Reg No.:</span>
            <span class="info-val fw-bold"><?= esc($challan['reg_num']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-lbl">Father:</span>
            <span class="info-val"><?= esc($challan['father_name']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-lbl">Class:</span>
            <span class="info-val"><?= esc(($challan['class_name'] ?? '—') . ' (' . ($challan['sec_name'] ?? '—') . ')') ?></span>
        </div>
        <div class="info-row">
            <span class="info-lbl">Due Date:</span>
            <span class="info-val fw-bold" style="color:#ea5455;">
                <?= date('d M Y', strtotime($challan['due_date'])) ?>
            </span>
        </div>
        <div class="info-row">
            <span class="info-lbl">Contact:</span>
            <span class="info-val"><?= esc($challan['fath_num'] ?? '—') ?></span>
        </div>
    </div>

    <!-- Fee Breakdown -->
    <table class="fee-table">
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
                <td style="text-align:right;">Rs. <?= number_format($d['standard_amount'], 0) ?></td>
                <td style="text-align:right;color:#ea5455;">
                    <?= $d['discount_amount'] > 0 ? '- Rs. ' . number_format($d['discount_amount'], 0) : '—' ?>
                </td>
                <td style="text-align:right;font-weight:700;color:#696cff;">
                    Rs. <?= number_format($d['net_amount'], 0) ?>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" style="text-align:right;font-size:9pt;">Total Payable:</td>
                <td style="text-align:right;">Rs. <?= number_format($challan['total_amount'], 0) ?></td>
                <td style="text-align:right;color:#ea5455;">
                    <?= $challan['discount_amount'] > 0 ? '- Rs. ' . number_format($challan['discount_amount'], 0) : '—' ?>
                </td>
                <td style="text-align:right;color:#696cff;font-size:12pt;">
                    Rs. <?= number_format($challan['net_payable'], 0) ?>
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- Bank Details -->
    <?php if (!empty($challan['bank_name'])): ?>
    <div class="bank-box">
        <span class="bank-label">🏦 Pay via Bank:</span>
        <span><strong><?= esc($challan['bank_name']) ?></strong></span>
        <?php if (!empty($challan['account_title'])): ?>
        <span>Account Title: <strong><?= esc($challan['account_title']) ?></strong></span>
        <?php endif ?>
        <?php if (!empty($challan['account_num'])): ?>
        <span>Account No: <strong><?= esc($challan['account_num']) ?></strong></span>
        <?php endif ?>
    </div>
    <?php endif ?>

    <!-- Notice -->
    <div class="notice-box">
        <i class="fas fa-exclamation-triangle me-1"></i>Please pay fee by <strong><?= date('d M Y', strtotime($challan['due_date'])) ?></strong>.
        Late payment may attract a fine.
        Bring this challan when paying at the school accounts office.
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
            <div class="sig-name">Accountant / Cashier</div>
            <div class="sig-role"><?= esc($school['schl_name'] ?? '') ?></div>
        </div>
    </div>

</div>
<?php if ($copy === 'Student Copy'): ?><hr class="divider"><?php endif ?>
<?php endforeach ?>
</div>

</body>
</html>