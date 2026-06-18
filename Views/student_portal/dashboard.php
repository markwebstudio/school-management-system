<?php
/**
 * Student Portal — Dashboard
 * SAVE TO: app/Views/student_portal/dashboard.php
 */
$active_page = 'dashboard';
echo view('student_portal/_layout_top', compact('student','school','title','active_page'));

$attIcons = ['Present'=>'tabler-circle-check','Absent'=>'tabler-circle-x','Late'=>'tabler-clock','Leave'=>'tabler-calendar-off',null=>'tabler-question-mark'];
$attClrs  = ['Present'=>'#28c76f','Absent'=>'#ea5455','Late'=>'#ff9f43','Leave'=>'#696cff'];
$attBg    = ['Present'=>'#e5f9ee','Absent'=>'#ffeae9','Late'=>'#fff5e0','Leave'=>'#e8e8ff'];
$todayIco = $attIcons[$todayAtt ?? null] ?? 'tabler-question-mark';
$todayClr = $attClrs[$todayAtt ?? ''] ?? '#aaa';
$todayBg  = $attBg[$todayAtt ?? ''] ?? '#f3f3f3';
$totalAtt = array_sum($monthAtt);
$pctAtt   = $totalAtt > 0 ? round(($monthAtt['Present'] + ($monthAtt['Late']??0)) / $totalAtt * 100) : 0;
?>

<!-- ── Welcome Banner ── -->
<div style="background:linear-gradient(135deg,#28c76f,#48da89);border-radius:14px;padding:20px 24px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <div>
        <div style="font-size:1.1rem;font-weight:800;color:#fff;margin-bottom:3px">
            Assalam-o-Alaikum, <?= esc(explode(' ', $student['student_name']??'')[0]) ?>! 👋
        </div>
        <div style="font-size:.8rem;color:rgba(255,255,255,.8)">
            <?php if($activeSession): ?><?= esc($activeSession['acadsess_name']) ?> &nbsp;·&nbsp;<?php endif; ?>
            <?= date('l, d M Y') ?>
        </div>
    </div>
    <div style="text-align:right">
        <div style="font-size:.68rem;color:rgba(255,255,255,.7);text-transform:uppercase;letter-spacing:.06em">Today's Status</div>
        <span style="display:inline-flex;align-items:center;gap:5px;background:<?= $todayBg ?>;color:<?= $todayClr ?>;font-size:.78rem;font-weight:700;padding:5px 12px;border-radius:20px;margin-top:3px">
            <i class="icon-base ti <?= $todayIco ?>"></i>
            <?= $todayAtt ?? 'Not Marked' ?>
        </span>
    </div>
</div>

<!-- ── Stat Cards ── -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background:#e5f9ee;color:#28c76f"><i class="icon-base ti tabler-clipboard-check" style="font-size:1.25rem"></i></div>
        <div>
            <div class="stat-val" style="color:#28c76f"><?= $pctAtt ?>%</div>
            <div class="stat-lbl">Attendance This Month</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#ffeae9;color:#ea5455"><i class="icon-base ti tabler-receipt" style="font-size:1.25rem"></i></div>
        <div>
            <div class="stat-val" style="color:<?= $outstanding>0?'#ea5455':'#28c76f' ?>">Rs.<?= number_format($outstanding,0) ?></div>
            <div class="stat-lbl"><?= $outstanding>0 ? 'Outstanding Fee' : 'Fee Clear ✓' ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#e8e8ff;color:#696cff"><i class="icon-base ti tabler-calendar-time" style="font-size:1.25rem"></i></div>
        <div>
            <div class="stat-val" style="color:#696cff"><?= count($todayTT) ?></div>
            <div class="stat-lbl">Periods Today</div>
        </div>
    </div>
    <?php if($latestResult): ?>
    <div class="stat-card">
        <div class="stat-icon" style="background:#fff5e0;color:#ff9f43"><i class="icon-base ti tabler-chart-bar" style="font-size:1.25rem"></i></div>
        <div>
            <div class="stat-val" style="color:#ff9f43"><?= round($latestResult['percentage']??0,1) ?>%</div>
            <div class="stat-lbl">Latest Result</div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="row g-3" style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

    <!-- Today's Timetable -->
    <div class="sp-card">
        <div class="sp-card-header">
            <div class="sp-card-title"><i class="icon-base ti tabler-calendar-time me-1"></i>Today's Schedule</div>
            <a href="<?= base_url('student/timetable') ?>" style="font-size:.75rem;color:var(--accent)">View Full →</a>
        </div>
        <div class="sp-card-body" style="padding:12px">
            <?php if(empty($todayTT)): ?>
                <div style="text-align:center;padding:20px;color:var(--muted);font-size:.82rem">
                    <i class="icon-base ti tabler-coffee" style="font-size:2rem;display:block;margin-bottom:6px;opacity:.3"></i>
                    No classes scheduled today
                </div>
            <?php else: ?>
                <?php foreach($todayTT as $p): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--border)">
                    <div style="text-align:center;min-width:50px">
                        <div style="font-size:.65rem;color:var(--muted)"><?= substr($p['start_time']??'',0,5) ?></div>
                        <div style="font-size:.6rem;color:var(--muted)">↓</div>
                        <div style="font-size:.65rem;color:var(--muted)"><?= substr($p['end_time']??'',0,5) ?></div>
                    </div>
                    <div style="flex:1">
                        <div style="font-size:.82rem;font-weight:700;color:var(--text)"><?= esc($p['subject_name']??'') ?></div>
                        <div style="font-size:.7rem;color:var(--muted)"><?= esc($p['teacher_name']??'') ?></div>
                    </div>
                    <div style="font-size:.65rem;color:var(--primary);font-weight:700"><?= esc($p['period_name']??'') ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- This Month Attendance -->
    <div class="sp-card">
        <div class="sp-card-header">
            <div class="sp-card-title"><i class="icon-base ti tabler-clipboard-check me-1"></i>This Month</div>
            <a href="<?= base_url('student/attendance') ?>" style="font-size:.75rem;color:var(--accent)">View All →</a>
        </div>
        <div class="sp-card-body">
            <?php
            $attData = [
                ['label'=>'Present','val'=>$monthAtt['Present'],'clr'=>'#28c76f','bg'=>'#e5f9ee'],
                ['label'=>'Absent', 'val'=>$monthAtt['Absent'], 'clr'=>'#ea5455','bg'=>'#ffeae9'],
                ['label'=>'Late',   'val'=>$monthAtt['Late'],   'clr'=>'#ff9f43','bg'=>'#fff5e0'],
                ['label'=>'Leave',  'val'=>$monthAtt['Leave'],  'clr'=>'#696cff','bg'=>'#e8e8ff'],
            ];
            foreach($attData as $a): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
                <div style="display:flex;align-items:center;gap:8px">
                    <div style="width:8px;height:8px;border-radius:50%;background:<?= $a['clr'] ?>"></div>
                    <span style="font-size:.8rem;color:var(--muted)"><?= $a['label'] ?></span>
                </div>
                <span style="background:<?= $a['bg'] ?>;color:<?= $a['clr'] ?>;font-size:.75rem;font-weight:700;padding:2px 10px;border-radius:20px"><?= $a['val'] ?> days</span>
            </div>
            <?php endforeach; ?>
            <div style="margin-top:12px">
                <div style="display:flex;justify-content:space-between;font-size:.72rem;color:var(--muted);margin-bottom:4px">
                    <span>Attendance Rate</span><span><?= $pctAtt ?>%</span>
                </div>
                <div class="progress-wrap"><div class="progress-bar" style="width:<?= $pctAtt ?>%"></div></div>
            </div>
        </div>
    </div>

    <!-- Next Exam -->
    <div class="sp-card">
        <div class="sp-card-header">
            <div class="sp-card-title"><i class="icon-base ti tabler-writing me-1"></i>Next Exam</div>
            <a href="<?= base_url('student/results') ?>" style="font-size:.75rem;color:var(--accent)">Results →</a>
        </div>
        <div class="sp-card-body">
            <?php if($nextExam): ?>
                <div style="display:flex;align-items:center;gap:14px">
                    <div style="width:52px;height:52px;border-radius:12px;background:#fff5e0;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0">
                        <div style="font-size:1.1rem;font-weight:800;color:#ff9f43;line-height:1"><?= date('d',strtotime($nextExam['exam_date'])) ?></div>
                        <div style="font-size:.6rem;color:#ff9f43;font-weight:700"><?= strtoupper(date('M',strtotime($nextExam['exam_date']))) ?></div>
                    </div>
                    <div>
                        <div style="font-size:.88rem;font-weight:700;color:var(--text)"><?= esc($nextExam['subject_name']) ?></div>
                        <div style="font-size:.75rem;color:var(--muted)"><?= esc($nextExam['exam_title']) ?></div>
                        <?php if($nextExam['start_time']): ?>
                        <div style="font-size:.72rem;color:#ff9f43;margin-top:3px"><i class="icon-base ti tabler-clock me-1"></i><?= substr($nextExam['start_time'],0,5) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
                $daysLeft = (int)((strtotime($nextExam['exam_date']) - time()) / 86400);
                $urgency  = $daysLeft <= 3 ? '#ea5455' : ($daysLeft <= 7 ? '#ff9f43' : '#28c76f');
                ?>
                <div style="margin-top:12px;padding:8px 12px;background:#f8f9ff;border-radius:8px;font-size:.75rem;color:<?= $urgency ?>;font-weight:700;text-align:center">
                    <?= $daysLeft <= 0 ? 'Today!' : "{$daysLeft} days to go" ?>
                </div>
            <?php else: ?>
                <div style="text-align:center;padding:20px;color:var(--muted);font-size:.82rem">
                    <i class="icon-base ti tabler-calendar-off" style="font-size:2rem;display:block;margin-bottom:6px;opacity:.3"></i>
                    No upcoming exams scheduled
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Latest Result -->
    <div class="sp-card">
        <div class="sp-card-header">
            <div class="sp-card-title"><i class="icon-base ti tabler-chart-bar me-1"></i>Latest Result</div>
            <a href="<?= base_url('student/results') ?>" style="font-size:.75rem;color:var(--accent)">View All →</a>
        </div>
        <div class="sp-card-body">
            <?php if($latestResult): ?>
                <div style="text-align:center;margin-bottom:16px">
                    <div style="font-size:2rem;font-weight:800;color:<?= (float)($latestResult['percentage']??0)>=50?'#28c76f':'#ea5455' ?>">
                        <?= round($latestResult['percentage']??0,1) ?>%
                    </div>
                    <div style="font-size:.75rem;color:var(--muted)"><?= esc($latestResult['exam_title']??'') ?></div>
                    <span class="pill <?= ($latestResult['result_status']??'')==='Pass'?'pill-pass':'pill-fail' ?>" style="margin-top:6px">
                        <?= esc($latestResult['result_status']??'—') ?>
                    </span>
                </div>
                <div class="progress-wrap"><div class="progress-bar" style="width:<?= min(100,round($latestResult['percentage']??0)) ?>%"></div></div>
                <?php if($latestResult['position_in_class']): ?>
                <div style="text-align:center;margin-top:10px;font-size:.76rem;color:var(--muted)">
                    Class Rank: <strong style="color:var(--accent)">#<?= $latestResult['position_in_class'] ?></strong>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <div style="text-align:center;padding:20px;color:var(--muted);font-size:.82rem">
                    <i class="icon-base ti tabler-chart-bar" style="font-size:2rem;display:block;margin-bottom:6px;opacity:.3"></i>
                    No published results yet
                </div>
            <?php endif; ?>
        </div>
    </div>


</div>
<!-- row end -->

<?php echo view('student_portal/_layout_bottom'); ?>