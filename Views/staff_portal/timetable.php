<?php
/**
 * Staff Portal — Timetable
 * SAVE TO: app/Views/staff_portal/timetable.php
 */
$active_page = 'timetable';
echo view('staff_portal/_layout_top', compact('staff', 'school', 'title', 'active_page'));

$today = date('l'); // e.g. "Monday"
?>

<!-- Page Header -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px">
    <div>
        <div style="font-size:1rem;font-weight:800;color:var(--text)">Weekly Teaching Schedule</div>
        <div style="font-size:.78rem;color:var(--muted);margin-top:2px">
            Today is <strong><?= $today ?></strong>
        </div>
    </div>
    <a href="<?= base_url('staff/timetable') ?>" onclick="window.print();return false"
       style="display:inline-flex;align-items:center;gap:6px;background:var(--primary-light);
              color:var(--primary-dark);border-radius:9px;padding:9px 16px;font-size:.8rem;
              font-weight:700;text-decoration:none">
        <iconify-icon icon="tabler:printer" width="15"></iconify-icon> Print
    </a>
</div>

<?php if (empty($periods)): ?>
<div class="sp-card">
    <div class="sp-card-body" style="text-align:center;padding:40px;color:var(--muted)">
        <iconify-icon icon="tabler:calendar-off" width="40" style="opacity:.3;display:block;margin:0 auto 12px"></iconify-icon>
        No timetable assigned yet. Contact admin.
    </div>
</div>
<?php else: ?>

<!-- Desktop Table -->
<div class="sp-card" style="overflow:hidden">
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;min-width:640px">
            <thead>
                <tr style="background:#f5fbf9">
                    <th style="padding:11px 14px;font-size:.7rem;font-weight:700;color:var(--muted);
                               text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid var(--border);
                               min-width:100px">Period</th>
                    <?php foreach ($days as $day): ?>
                    <th style="padding:11px 10px;font-size:.75rem;font-weight:700;
                               color:<?= $day===$today?'var(--primary)':'var(--text)' ?>;
                               text-align:center;border-bottom:1px solid var(--border);
                               background:<?= $day===$today?'rgba(32,201,151,.06)':'' ?>;
                               min-width:120px">
                        <?= $day ?>
                        <?php if ($day === $today): ?>
                        <div style="font-size:.6rem;color:var(--primary);font-weight:800;margin-top:1px">TODAY</div>
                        <?php endif; ?>
                    </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($periods as $periodId => $period): ?>
            <tr>
                <td style="padding:10px 14px;border-bottom:1px solid #f0f8f5;background:#fafffe;
                           white-space:nowrap">
                    <div style="font-size:.8rem;font-weight:700;color:var(--text)">
                        <?= esc($period['period_name']) ?>
                    </div>
                    <div style="font-size:.68rem;color:var(--muted);margin-top:1px">
                        <?= date('h:i A', strtotime($period['start_time'])) ?> –
                        <?= date('h:i A', strtotime($period['end_time'])) ?>
                    </div>
                </td>
                <?php foreach ($days as $day): ?>
                <?php $slot = $grid[$day][$periodId] ?? null; ?>
                <td style="padding:8px 10px;border-bottom:1px solid #f0f8f5;text-align:center;
                           background:<?= $day===$today?'rgba(32,201,151,.04)':'' ?>">
                    <?php if ($slot): ?>
                    <div style="background:var(--primary-light);border-radius:8px;padding:7px 9px;
                                border-left:3px solid var(--primary)">
                        <div style="font-size:.78rem;font-weight:700;color:var(--primary-dark)">
                            <?= esc($slot['subject_name']) ?>
                        </div>
                        <div style="font-size:.68rem;color:var(--muted);margin-top:2px">
                            <?= esc($slot['class_name'].' '.$slot['sec_name']) ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <span style="color:#ddd;font-size:.7rem">—</span>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Summary -->
<?php
$totalClasses = 0;
foreach ($days as $d) {
    foreach ($periods as $pid => $_) {
        if (!empty($grid[$d][$pid])) $totalClasses++;
    }
}
?>
<div style="font-size:.78rem;color:var(--muted);text-align:right;margin-top:6px">
    Total weekly classes assigned: <strong style="color:var(--text)"><?= $totalClasses ?></strong>
</div>

<?php endif; ?>

<style>
@media print {
    .sp-sidebar,.sp-topbar,.sp-menu-toggle,a[onclick]{display:none!important}
    .sp-main{margin-left:0}
    .sp-card{box-shadow:none;border:1px solid #ddd}
}
</style>

<?php echo view('staff_portal/_layout_bottom'); ?>