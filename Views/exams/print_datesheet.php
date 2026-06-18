<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Datesheet — <?= esc($exam['exam_name'] ?? '') ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif;}
body{background:#f0f0f0;font-size:9pt;color:#333;}

/* ── Toolbar ── */
.toolbar{
    background:linear-gradient(135deg,#2e2b4a,#3d3870);
    padding:10px 20px;display:flex;align-items:center;gap:10px;
    position:sticky;top:0;z-index:100;
}
.toolbar-title{color:#fff;font-size:.85rem;font-weight:600;flex:1;}
.btn-t{padding:6px 18px;border-radius:8px;font-size:.76rem;font-weight:700;cursor:pointer;border:none;}
.btn-back {background:rgba(255,255,255,.15);color:#fff;}
.btn-print{background:#696cff;color:#fff;}

/* ── Page ── */
.page-wrap{width:270mm;margin:16px auto;}
.page{background:#fff;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.1);overflow:hidden;}

/* ── Header Band ── */
.hdr{background:linear-gradient(135deg,#2e2b4a 0%,#3d3870 55%,#696cff 100%);padding:16px 20px;display:flex;align-items:center;gap:18px;}
.logo-wrap{width:65px;height:65px;border-radius:10px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;}
.logo-wrap img{width:100%;height:100%;object-fit:contain;}
.school-info{flex:1;}
.school-name{font-size:13pt;font-weight:800;color:#fff;}
.school-addr{font-size:8pt;color:rgba(255,255,255,.75);margin-top:2px;}
.school-phone{font-size:8pt;color:rgba(255,255,255,.8);margin-top:2px;}
.hdr-right{text-align:right;flex-shrink:0;}
.ds-badge{font-size:9pt;font-weight:800;color:#2e2b4a;background:#fff;padding:4px 14px;border-radius:20px;display:inline-block;}
.exam-name{font-size:10pt;font-weight:700;color:#fff;margin-top:7px;}
.exam-type{font-size:8pt;color:rgba(255,255,255,.7);margin-top:2px;}
.exam-dates{font-size:7.5pt;color:rgba(255,255,255,.6);margin-top:2px;}
.print-date{font-size:7pt;color:rgba(255,255,255,.45);margin-top:4px;}

/* ── Summary ── */
.summary-bar{display:flex;border-bottom:1px solid #eef0f8;background:#f9faff;}
.sum-item{flex:1;padding:9px 14px;text-align:center;border-right:1px solid #eef0f8;}
.sum-item:last-child{border-right:none;}
.sum-val{font-size:14pt;font-weight:800;line-height:1;}
.sum-lbl{font-size:6.5pt;color:#8892a4;margin-top:2px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;}
.sv-purple{color:#696cff;} .sv-green{color:#28c76f;} .sv-orange{color:#ff9f43;}

/* ── Section heading ── */
.section-hdr{
    background:#f0f1ff;padding:8px 16px;
    border-top:2px solid #696cff;
    display:flex;align-items:center;gap:8px;
}
.section-hdr-title{font-size:10pt;font-weight:800;color:#2e2b4a;}
.section-hdr-badge{font-size:7pt;font-weight:700;color:#696cff;background:#696cff15;border:1px solid #696cff30;padding:1px 8px;border-radius:10px;}

/* ── Table ── */
.tbl{width:100%;border-collapse:collapse;font-size:8pt;}
.tbl th{background:#2e2b4a;color:#fff;padding:6px 8px;text-align:left;font-size:7.5pt;}
.tbl td{padding:6px 8px;border:1px solid #eeeeff;vertical-align:middle;}
.tbl tbody tr:nth-child(even){background:#fafbff;}
.num-cell{font-weight:700;color:#696cff;width:28px;text-align:center;}
.date-cell{font-weight:700;color:#2e2b4a;white-space:nowrap;}
.day-cell{color:#28c76f;font-weight:600;font-size:7.5pt;}
.sub-cell{font-weight:700;}
.time-cell{color:#8892a4;font-size:7pt;white-space:nowrap;}
.marks-cell{font-weight:700;text-align:center;}
.pass-cell{color:#ff9f43;font-weight:700;text-align:center;}

/* ── Notice Band ── */
.notice-band{
    background:#fffbf0;border-top:2px solid #ff9f43;
    padding:8px 16px;
    font-size:7.5pt;color:#7a5c00;
    display:flex;align-items:center;gap:6px;
}

/* ── Footer ── */
.pf{background:#f9faff;border-top:1px solid #eef0f8;padding:7px 16px;display:flex;justify-content:space-between;}
.pf-text{font-size:7pt;color:#aaa;}

/* ── Print ── */
@media print{
    .toolbar{display:none!important;}
    body{background:#fff;}
    .page-wrap{width:100%;margin:0;}
    .page{border-radius:0;box-shadow:none;}
    .section-hdr{page-break-before:auto;}
}
</style>
</head>
<body>

<!-- Toolbar -->
<div class="toolbar">
    <button class="btn-t btn-back" onclick="history.back()">← Back</button>
    <span class="toolbar-title">Datesheet — <?= esc($exam['exam_name'] ?? '') ?></span>
    <button class="btn-t btn-print" onclick="window.print()">🖨 Print / Save PDF</button>
</div>

<div class="page-wrap">
<div class="page">

    <!-- Header -->
    <div class="hdr">
        <div class="logo-wrap">
            <?php if (!empty($school['schl_logo'])): ?>
            <img src="<?= base_url('public/uploads/logo/' . $school['schl_logo']) ?>" alt="Logo">
            <?php else: ?>
            <span style="color:rgba(255,255,255,.4);font-size:1.4rem;">🏫</span>
            <?php endif ?>
        </div>
        <div class="school-info">
            <div class="school-name"><?= esc($school['schl_name'] ?? '') ?></div>
            <?php if (!empty($school['schl_address'])): ?>
            <div class="school-addr">📍 <?= esc($school['schl_address']) ?></div>
            <?php endif ?>
            <?php if (!empty($school['schl_cont_primary'])): ?>
            <div class="school-phone">📞 <?= esc($school['schl_cont_primary']) ?>
                <?php if (!empty($school['schl_cont_second'])): ?> &nbsp;|&nbsp; <?= esc($school['schl_cont_second']) ?><?php endif ?>
            </div>
            <?php endif ?>
        </div>
        <div class="hdr-right">
            <div class="ds-badge">EXAM DATESHEET</div>
            <div class="exam-name"><?= esc($exam['exam_name'] ?? '') ?></div>
            <div class="exam-type"><?= esc($exam['exam_type'] ?? '') ?></div>
            <div class="exam-dates">
                <?= date('d M Y', strtotime($exam['start_date'])) ?> &mdash; <?= date('d M Y', strtotime($exam['end_date'])) ?>
            </div>
            <div class="print-date">Printed: <?= date('d M Y, H:i') ?></div>
        </div>
    </div>

    <?php
        // Flatten all subjects for summary
        $allSubjects = [];
        foreach ($byClass as $rows) $allSubjects = array_merge($allSubjects, $rows);
        $allDates    = array_unique(array_filter(array_column($allSubjects, 'exam_date')));
        $totalPapers = count($allSubjects);
        $totalClass  = count($byClass);
        $totalDays   = count($allDates);
    ?>

    <!-- Summary Bar -->
    <div class="summary-bar">
        <div class="sum-item"><div class="sum-val sv-purple"><?= $totalPapers ?></div><div class="sum-lbl">Total Papers</div></div>
        <div class="sum-item"><div class="sum-val sv-green"><?= $totalClass ?></div><div class="sum-lbl">Classes</div></div>
        <div class="sum-item"><div class="sum-val sv-orange"><?= $totalDays ?></div><div class="sum-lbl">Exam Days</div></div>
        <div class="sum-item"><div class="sum-val" style="color:#2e2b4a;"><?= $exam['total_marks'] ?></div><div class="sum-lbl">Default Total</div></div>
        <div class="sum-item"><div class="sum-val" style="color:#ea5455;"><?= $exam['passing_marks'] ?></div><div class="sum-lbl">Pass Marks</div></div>
    </div>

    <?php if (empty($byClass)): ?>
    <div style="text-align:center;padding:50px;color:#bbb;">
        <div style="font-size:2rem;margin-bottom:8px;">📅</div>
        No subjects scheduled yet for this exam.
    </div>
    <?php else: ?>

    <!-- Per-class sections -->
    <?php foreach ($byClass as $className => $subjects):
        usort($subjects, fn($a,$b) => strcmp($a['exam_date'], $b['exam_date']));
    ?>
    <div class="section-hdr">
        <i style="color:#696cff;font-size:1rem;">🎓</i>
        <span class="section-hdr-title"><?= esc($className) ?></span>
        <span class="section-hdr-badge"><?= count($subjects) ?> Paper<?= count($subjects) > 1 ? 's' : '' ?></span>
    </div>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:28px;text-align:center;">#</th>
                <th>Date</th>
                <th>Day</th>
                <th>Subject</th>
                <th>Time</th>
                <th style="text-align:center;">Total</th>
                <th style="text-align:center;">Theory</th>
                <th style="text-align:center;">Practical</th>
                <th style="text-align:center;">Pass</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($subjects as $i => $s):
                $d    = new DateTime($s['exam_date']);
                $day  = $d->format('l');
                $date = $d->format('d M Y');
                $time = !empty($s['start_time'])
                    ? substr($s['start_time'],0,5) . ' – ' . substr($s['end_time'] ?? '',0,5)
                    : '—';
            ?>
            <tr>
                <td class="num-cell"><?= $i+1 ?></td>
                <td class="date-cell"><?= $date ?></td>
                <td class="day-cell"><?= $day ?></td>
                <td class="sub-cell"><?= esc($s['subject_name'] ?? '—') ?></td>
                <td class="time-cell"><?= $time ?></td>
                <td class="marks-cell"><?= $s['total_marks'] ?></td>
                <td class="marks-cell" style="color:#696cff;"><?= $s['theory_marks'] ?></td>
                <td class="marks-cell" style="color:#28c76f;"><?= $s['practical_marks'] ?></td>
                <td class="pass-cell"><?= $s['passing_marks'] ?></td>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <?php endforeach ?>

    <!-- Notice Band -->
    <div class="notice-band">
        <span>⚠️</span>
        <span>
            <strong>Instructions:</strong>
            Students must bring their roll number slip &amp; school ID card.
            Use of mobile phones is strictly prohibited during examination.
            Arrive 15 minutes before the scheduled time.
        </span>
    </div>

    <?php endif ?>

    <!-- Footer -->
    <div class="pf">
        <span class="pf-text"><?= esc($school['schl_name'] ?? '') ?> — School ERP</span>
        <span class="pf-text">Generated: <?= date('d M Y, H:i') ?></span>
    </div>

</div><!-- .page -->
</div><!-- .page-wrap -->
</body>
</html>