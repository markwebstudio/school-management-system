<?php
/**
 * Staff Portal — Payslips
 * SAVE TO: app/Views/staff_portal/payslips.php
 */
$active_page = 'payslips';
echo view('staff_portal/_layout_top', compact('staff', 'school', 'title', 'active_page'));

$totalNet   = array_sum(array_column($payslips, 'net_salary'));
$paidCount  = count(array_filter($payslips, fn($p) => $p['status'] === 'Paid'));
$pendCount  = count(array_filter($payslips, fn($p) => $p['status'] === 'Pending'));
?>

<!-- Summary -->
<div class="stat-grid" style="grid-template-columns:repeat(3,1fr)">
    <div class="stat-card">
        <div class="stat-icon" style="background:#e8e8ff">
            <iconify-icon icon="tabler:file-invoice" width="22" style="color:#696cff"></iconify-icon>
        </div>
        <div>
            <div class="stat-val" style="color:#696cff"><?= count($payslips) ?></div>
            <div class="stat-lbl">Total Payslips</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#e5f9ee">
            <iconify-icon icon="tabler:check" width="22" style="color:#28c76f"></iconify-icon>
        </div>
        <div>
            <div class="stat-val" style="color:#28c76f"><?= $paidCount ?></div>
            <div class="stat-lbl">Paid</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#fff5e0">
            <iconify-icon icon="tabler:clock" width="22" style="color:#ff9f43"></iconify-icon>
        </div>
        <div>
            <div class="stat-val" style="color:#ff9f43"><?= $pendCount ?></div>
            <div class="stat-lbl">Pending</div>
        </div>
    </div>
</div>

<!-- Payslip Table -->
<div class="sp-card">
    <div class="sp-card-header">
        <div class="sp-card-title"><iconify-icon icon="tabler:file-invoice" width="15"></iconify-icon>&nbsp;Salary Payslips</div>
    </div>
    <div class="sp-card-body" style="padding:0">
        <?php if (empty($payslips)): ?>
        <div style="padding:30px;text-align:center;color:var(--muted)">No payslips generated yet.</div>
        <?php else: ?>
        <div style="overflow-x:auto">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Basic</th>
                        <th>Allowances</th>
                        <th>Gross</th>
                        <th>Deductions</th>
                        <th>Net Salary</th>
                        <th>Status</th>
                        <th>Paid On</th>
                        <th style="text-align:center">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($payslips as $p):
                    $currency = $school['currency'] ?? 'PKR';
                ?>
                <tr>
                    <td style="font-weight:700"><?= date('M Y', strtotime($p['pay_month'].'-01')) ?></td>
                    <td><?= $currency ?> <?= number_format($p['basic_salary'], 0) ?></td>
                    <td style="color:#28c76f">+ <?= $currency ?> <?= number_format($p['allowances'], 0) ?></td>
                    <td style="font-weight:700"><?= $currency ?> <?= number_format($p['gross_salary'], 0) ?></td>
                    <td style="color:#ea5455">- <?= $currency ?> <?= number_format($p['deductions'], 0) ?></td>
                    <td style="font-weight:800;color:var(--primary);font-size:.92rem">
                        <?= $currency ?> <?= number_format($p['net_salary'], 0) ?>
                    </td>
                    <td>
                        <span class="badge-<?= strtolower($p['status']) ?>"><?= esc($p['status']) ?></span>
                    </td>
                    <td style="color:var(--muted)">
                        <?= $p['payment_date'] ? date('d M Y', strtotime($p['payment_date'])) : '—' ?>
                    </td>
                    <td style="text-align:center">
                        <a href="<?= base_url('staff/payslip/'.$p['payroll_id']) ?>"
                           target="_blank"
                           style="display:inline-flex;align-items:center;gap:5px;
                                  background:var(--primary-light);color:var(--primary-dark);
                                  border-radius:7px;padding:5px 11px;font-size:.74rem;font-weight:700;
                                  text-decoration:none;transition:background .15s"
                           onmouseover="this.style.background='#c5f0e4'"
                           onmouseout="this.style.background='var(--primary-light)'">
                            <iconify-icon icon="tabler:printer" width="13"></iconify-icon> Print
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#f5fbf9">
                        <td colspan="5" style="font-weight:700;padding:12px 14px;text-align:right">Total Net Paid:</td>
                        <td colspan="4" style="font-weight:800;color:var(--primary);font-size:.95rem;padding:12px 14px">
                            <?= ($school['currency'] ?? 'PKR') ?> <?= number_format($totalNet, 0) ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php echo view('staff_portal/_layout_bottom'); ?>