<?php
/**
 * Student Portal — Timetable
 * SAVE TO: app/Views/student_portal/timetable.php
 */
$active_page = 'timetable';
echo view('student_portal/_layout_top', compact('student','school','title','active_page'));
$today = date('l');
?>
<div class="sp-card">
    <div class="sp-card-header">
        <div>
            <div class="sp-card-title"><i class="icon-base ti tabler-calendar-time me-1"></i>Weekly Timetable</div>
            <div style="font-size:.72rem;color:var(--muted);margin-top:2px">
                <?= esc(($student['class_name']??'').' — '.($student['sec_name']??'')) ?>
                <?php if(!empty($student['shift_name'])): ?>&nbsp;·&nbsp;<?= esc($student['shift_name']) ?><?php endif; ?>
            </div>
        </div>
        <span style="background:#e5f9ee;color:#28c76f;font-size:.72rem;font-weight:700;padding:4px 12px;border-radius:20px;border:1px solid rgba(40,199,111,.3)">
            <i class="icon-base ti tabler-sun me-1"></i>Today: <?= $today ?>
        </span>
    </div>
    <div class="sp-card-body" style="padding:0;overflow-x:auto">
        <?php if(empty($periods)): ?>
            <div style="text-align:center;padding:40px;color:var(--muted)">
                <i class="icon-base ti tabler-calendar-off" style="font-size:2.5rem;display:block;margin-bottom:8px;opacity:.3"></i>
                No timetable assigned for your class yet.
            </div>
        <?php else: ?>
        <table class="tt-table" style="min-width:600px">
            <thead>
                <tr>
                    <th style="width:80px">Day</th>
                    <?php foreach($periods as $p): ?>
                    <th>
                        <?= esc($p['period_name']) ?>
                        <?php if($p['period_type']==='Class' && !empty($p['start_time'])): ?>
                        <br><span style="font-size:.58rem;opacity:.7">
                            <?= substr($p['start_time'],0,5) ?>–<?= substr($p['end_time'],0,5) ?>
                        </span>
                        <?php endif; ?>
                    </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach($days as $day): ?>
                <tr>
                    <td class="tt-day <?= $day===$today?'tt-today':'' ?>"><?= $day ?></td>
                    <?php foreach($periods as $pid => $p): ?>
                        <?php if($p['period_type']!=='Class'): ?>
                            <td class="tt-break"><?= esc($p['period_name']) ?></td>
                        <?php else:
                            $slot = $grid[$day][$pid] ?? null; ?>
                            <td class="<?= $day===$today?'tt-today':'' ?>">
                                <?php if($slot): ?>
                                <div class="tt-slot">
                                    <div class="tt-slot-sub"><?= esc($slot['subject_name']??'') ?></div>
                                    <div class="tt-slot-tch"><?= esc($slot['teacher_name']??'') ?></div>
                                </div>
                                <?php else: ?>
                                <span style="font-size:.62rem;color:#ddd;display:block;text-align:center;padding:12px">—</span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Subject color legend -->
<?php if(!empty($periods)): ?>
<div style="font-size:.72rem;color:var(--muted);padding:6px 4px">
    <i class="icon-base ti tabler-info-circle me-1"></i>
    Highlighted column = Today (<?= $today ?>)
</div>
<?php endif; ?>

<?php echo view('student_portal/_layout_bottom'); ?>