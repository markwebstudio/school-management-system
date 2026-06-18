<?php
/**
 * Staff Portal — Dashboard
 * SAVE TO: app/Views/staff_portal/dashboard.php
 */
$active_page = 'dashboard';
echo view('staff_portal/_layout_top', compact('staff', 'school', 'title', 'active_page'));
?>

<!-- ── Today Banner ─────────────────────────────────────────────────────── -->
<div style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));border-radius:14px;padding:20px 22px;margin-bottom:18px;color:#fff;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
    <div>
        <div style="font-size:.73rem;font-weight:600;opacity:.8;margin-bottom:3px">
            <?= date('l, d F Y') ?>
        </div>
        <div style="font-size:1.25rem;font-weight:800">
            Good <?= (date('H')<12?'Morning':(date('H')<17?'Afternoon':'Evening')) ?>, <?= esc(explode(' ', $staff['full_name'])[0]) ?>!
        </div>
        <div style="font-size:.8rem;opacity:.75;margin-top:2px">
            <?= esc($staff['desig_name'] ?? '') ?><?= !empty($staff['dept_name']) ? ' · '.$staff['dept_name'] : '' ?>
        </div>
    </div>
    <?php if ($todayAtt): ?>
    <div style="background:rgba(255,255,255,.18);border-radius:10px;padding:10px 16px;text-align:center">
        <div style="font-size:.68rem;font-weight:700;opacity:.75;text-transform:uppercase;letter-spacing:.07em">Today</div>
        <div style="font-size:1.1rem;font-weight:800;margin-top:2px"><?= esc($todayAtt['att_status']) ?></div>
        <?php if ($todayAtt['check_in']): ?>
        <div style="font-size:.7rem;opacity:.75">In: <?= date('h:i A', strtotime($todayAtt['check_in'])) ?></div>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div style="background:rgba(255,255,255,.12);border-radius:10px;padding:10px 16px;text-align:center">
        <div style="font-size:.68rem;opacity:.7;text-transform:uppercase;letter-spacing:.07em">Today</div>
        <div style="font-size:.88rem;font-weight:700;margin-top:3px">Not Marked</div>
    </div>
    <?php endif; ?>
</div>

<!-- ── Month Attendance Stats ─────────────────────────────────────────── -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background:#e5f9ee">
            <iconify-icon icon="tabler:check" width="22" style="color:#28c76f"></iconify-icon>
        </div>
        <div>
            <div class="stat-val" style="color:#28c76f"><?= $monthAtt['Present'] ?></div>
            <div class="stat-lbl">Present</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#ffeae9">
            <iconify-icon icon="tabler:x" width="22" style="color:#ea5455"></iconify-icon>
        </div>
        <div>
            <div class="stat-val" style="color:#ea5455"><?= $monthAtt['Absent'] ?></div>
            <div class="stat-lbl">Absent</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#fff5e0">
            <iconify-icon icon="tabler:clock" width="22" style="color:#ff9f43"></iconify-icon>
        </div>
        <div>
            <div class="stat-val" style="color:#ff9f43"><?= $monthAtt['Late'] ?></div>
            <div class="stat-lbl">Late</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#e8e8ff">
            <iconify-icon icon="tabler:beach" width="22" style="color:#696cff"></iconify-icon>
        </div>
        <div>
            <div class="stat-val" style="color:#696cff"><?= $monthAtt['Leave'] ?></div>
            <div class="stat-lbl">On Leave</div>
        </div>
    </div>
</div>

<!-- ── Bottom Row ─────────────────────────────────────────────────────── -->
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;flex-wrap:wrap">

    <!-- Leave Summary -->
    <div class="sp-card">
        <div class="sp-card-header">
            <div class="sp-card-title"><iconify-icon icon="tabler:beach" width="15"></iconify-icon> Leave (<?= date('Y') ?>)</div>
            <a href="<?= base_url('staff/leave') ?>" style="font-size:.75rem;color:var(--primary);font-weight:600">Apply →</a>
        </div>
        <div class="sp-card-body">
            <?php
            $leaveStats = ['Pending'=>0,'Approved'=>0,'Rejected'=>0,'Cancelled'=>0];
            if (!empty($leaveSummary)) foreach ($leaveSummary as $ls) {
                if (isset($leaveStats[$ls['status']])) $leaveStats[$ls['status']] = (int)$ls['count'];
            }
            ?>
            <?php foreach ($leaveStats as $status => $count): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #f0f8f5">
                <span style="font-size:.82rem;color:var(--muted)"><?= $status ?></span>
                <strong style="font-size:.88rem"><?= $count ?></strong>
            </div>
            <?php endforeach; ?>
            <?php if ($pendingLeaveCount > 0): ?>
            <div style="margin-top:10px;padding:8px;background:#fff5e0;border-radius:8px;font-size:.75rem;color:#ff9f43;font-weight:600">
                <iconify-icon icon="tabler:clock" width="13"></iconify-icon>
                <?= $pendingLeaveCount ?> leave(s) awaiting approval
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Latest Payslip -->
    <div class="sp-card">
        <div class="sp-card-header">
            <div class="sp-card-title"><iconify-icon icon="tabler:file-invoice" width="15"></iconify-icon> Latest Payslip</div>
            <a href="<?= base_url('staff/payslips') ?>" style="font-size:.75rem;color:var(--primary);font-weight:600">All →</a>
        </div>
        <div class="sp-card-body">
            <?php if ($latestPayslip): ?>
            <div style="font-size:1.4rem;font-weight:800;color:var(--text);margin-bottom:4px">
                PKR <?= number_format($latestPayslip['net_salary'], 0) ?>
            </div>
            <div style="font-size:.78rem;color:var(--muted);margin-bottom:10px">
                <?= date('F Y', strtotime($latestPayslip['pay_month'] . '-01')) ?>
            </div>
            <span class="badge-<?= strtolower($latestPayslip['status']) ?>">
                <?= esc($latestPayslip['status']) ?>
            </span>
            <?php if ($latestPayslip['status'] === 'Paid' && $latestPayslip['payment_date']): ?>
            <div style="font-size:.72rem;color:var(--muted);margin-top:6px">
                Paid: <?= date('d M Y', strtotime($latestPayslip['payment_date'])) ?>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div style="color:var(--muted);font-size:.84rem">No payslip generated yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Today's Timetable -->
    <div class="sp-card">
        <div class="sp-card-header">
            <div class="sp-card-title"><iconify-icon icon="tabler:calendar-time" width="15"></iconify-icon> Today's Classes</div>
            <a href="<?= base_url('staff/timetable') ?>" style="font-size:.75rem;color:var(--primary);font-weight:600">Full →</a>
        </div>
        <div class="sp-card-body" style="padding:0">
            <?php if (empty($todayTT)): ?>
            <div style="padding:16px 18px;color:var(--muted);font-size:.83rem">No classes scheduled today.</div>
            <?php else: ?>
            <?php foreach ($todayTT as $slot): ?>
            <div style="padding:10px 18px;border-bottom:1px solid #f0f8f5;display:flex;justify-content:space-between;align-items:center">
                <div>
                    <div style="font-size:.84rem;font-weight:700"><?= esc($slot['subject_name']) ?></div>
                    <div style="font-size:.72rem;color:var(--muted)"><?= esc($slot['class_name'].' '.$slot['sec_name']) ?></div>
                </div>
                <div style="font-size:.72rem;color:var(--primary);font-weight:600;text-align:right">
                    <?= date('h:i', strtotime($slot['start_time'])) ?>–<?= date('h:i A', strtotime($slot['end_time'])) ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php echo view('staff_portal/_layout_bottom'); ?>