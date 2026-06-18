<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Report Card — <?= esc($student['student_name'] ?? '') ?></title>
<style>
/* ═══════════════════════════════════════════════════════════
   PROFESSIONAL REPORT CARD — PORTRAIT A4
   Design: Gujranwala Board–inspired with modern ERP styling
═══════════════════════════════════════════════════════════ */
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Segoe UI',Calibri,Arial,sans-serif;background:#e8eaf6;font-size:10pt;color:#1a1a2e;}

/* ── Screen Toolbar ── */
.toolbar{background:linear-gradient(135deg,#1a1a2e,#2d2b55,#696cff);padding:10px 20px;
         display:flex;align-items:center;gap:10px;position:sticky;top:0;z-index:100;}
.toolbar-title{color:#fff;font-size:.85rem;font-weight:600;flex:1;}
.btn-t{padding:7px 20px;border-radius:8px;font-size:.78rem;font-weight:700;cursor:pointer;border:none;letter-spacing:.03em;}
.btn-back{background:rgba(255,255,255,.15);color:#fff;}
.btn-print{background:linear-gradient(135deg,#28c76f,#20a85a);color:#fff;box-shadow:0 2px 10px rgba(40,199,111,.4);}

/* ── Page wrapper ── */
.page-wrap{width:210mm;margin:16px auto 32px;}

/* ══════════════════════════════════════════════
   REPORT CARD BODY
══════════════════════════════════════════════ */
.rc{background:#fff;overflow:hidden;box-shadow:0 6px 30px rgba(0,0,0,.15);}

/* ── TOP HEADER BAND ── */
.rc-top{
    background:linear-gradient(135deg,#1a1a2e 0%,#2d2b55 45%,#4a4780 100%);
    padding:0;
    display:grid;
    grid-template-columns:1fr auto;
}
.rc-top-left{padding:14px 18px;display:flex;align-items:center;gap:14px;}
.logo-box{width:62px;height:62px;border-radius:8px;background:rgba(255,255,255,.12);
           display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;
           border:2px solid rgba(255,255,255,.25);}
.logo-box img{width:100%;height:100%;object-fit:contain;}
.school-hdr{}
.school-nm{font-size:14pt;font-weight:800;color:#fff;letter-spacing:-.01em;line-height:1.2;}
.school-sub{font-size:8pt;color:rgba(255,255,255,.75);margin-top:2px;line-height:1.5;}
.rc-top-right{
    background:linear-gradient(135deg,rgba(105,108,255,.5),rgba(105,108,255,.15));
    padding:14px 18px;
    text-align:right;
    border-left:1px solid rgba(255,255,255,.1);
    display:flex;flex-direction:column;justify-content:center;gap:3px;
}
.rc-badge{font-size:10pt;font-weight:900;color:#fff;letter-spacing:.12em;
           background:rgba(255,255,255,.15);padding:4px 14px;border-radius:20px;
           border:1.5px solid rgba(255,255,255,.3);display:inline-block;}
.rc-examname{font-size:9pt;font-weight:700;color:#c5c3ff;margin-top:5px;}
.rc-dates{font-size:7.5pt;color:rgba(255,255,255,.6);}
.rc-session{font-size:7pt;color:rgba(255,255,255,.5);}

/* ── RESULT STATUS RIBBON ── */
.status-ribbon{
    padding:5px 18px;
    display:flex;align-items:center;justify-content:space-between;
}
.ribbon-pass{background:linear-gradient(90deg,#1a5c38,#28c76f,#1a5c38);}
.ribbon-fail{background:linear-gradient(90deg,#7a1111,#ea5455,#7a1111);}
.ribbon-abs {background:linear-gradient(90deg,#3a3a3a,#666,#3a3a3a);}
.ribbon-txt{font-size:10pt;font-weight:900;color:#fff;letter-spacing:.2em;text-transform:uppercase;}
.ribbon-pct{font-size:10pt;font-weight:800;color:rgba(255,255,255,.9);}
.ribbon-pos{font-size:9pt;font-weight:700;color:rgba(255,255,255,.85);}

/* ── STUDENT PANEL ── */
.stu-panel{
    display:grid;
    grid-template-columns:1fr auto;
    gap:0;
    border-bottom:2px solid #eef0f8;
    padding:12px 18px;
    background:#fafbff;
}
.stu-info{}
.stu-name{font-size:13pt;font-weight:800;color:#1a1a2e;margin-bottom:6px;}
.stu-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:2px 12px;}
.sg{font-size:8pt;padding:3px 0;border-bottom:1px dashed #e8eaf0;display:flex;gap:4px;}
.sg-lbl{font-weight:700;color:#696cff;min-width:62px;flex-shrink:0;}
.sg-val{color:#333;}

/* Student photo */
.stu-photo{
    width:90px;height:110px;border-radius:6px;overflow:hidden;
    border:2.5px solid #696cff;box-shadow:0 2px 10px rgba(105,108,255,.25);
    background:#f0f0f8;display:flex;align-items:center;justify-content:center;
    flex-shrink:0;margin-left:14px;
}
.stu-photo img{width:100%;height:100%;object-fit:cover;}
.stu-photo-placeholder{font-size:2rem;color:#ccc;}

/* ── SECTION HEADING ── */
.sec-head{
    background:#1a1a2e;color:#fff;
    font-size:8pt;font-weight:700;letter-spacing:.1em;text-transform:uppercase;
    padding:4px 18px;
}

/* ── MARKS TABLE ── */
.marks-wrap{padding:0 0 4px;}
.marks-tbl{width:100%;border-collapse:collapse;font-size:8.5pt;}
.marks-tbl th{
    background:#2d2b55;color:#c5c3ff;
    padding:6px 8px;text-align:center;font-size:8pt;font-weight:700;
    letter-spacing:.04em;
}
.marks-tbl th:first-child{text-align:left;padding-left:14px;width:22px;}
.marks-tbl th:nth-child(2){text-align:left;}
.marks-tbl td{padding:5px 8px;border-bottom:1px solid #f0f0f8;text-align:center;vertical-align:middle;font-size:8.5pt;}
.marks-tbl td:first-child{text-align:center;font-weight:700;color:#696cff;width:22px;padding-left:14px;}
.marks-tbl td:nth-child(2){text-align:left;font-weight:600;}
.marks-tbl .row-pass{background:#fff;}
.marks-tbl .row-fail{background:#fff8f8;}
.marks-tbl .row-abs {background:#f8f8f8;color:#888;}
.marks-tbl tbody tr:hover{background:#f5f6ff;}

/* Grade badge */
.gb{display:inline-block;padding:1px 8px;border-radius:10px;font-size:7.5pt;font-weight:800;}
.gAp,.gA{background:#28c76f18;color:#28c76f;border:1px solid #28c76f30;}
.gBp,.gB{background:#00cfe818;color:#00cfe8;border:1px solid #00cfe830;}
.gCp,.gC{background:#ff9f4318;color:#ff9f43;border:1px solid #ff9f4330;}
.gD,.gE {background:#ea545518;color:#ea5455;border:1px solid #ea545530;}
.gF    {background:#ea545518;color:#ea5455;border:1px solid #ea545530;}
.gABS  {background:#88888818;color:#888;border:1px solid #88888830;}

.tbl-footer td{
    background:#eef0f8;border-top:2px solid #2d2b55;
    font-weight:800;font-size:9pt;padding:7px 8px;text-align:center;
}
.tbl-footer td:first-child,.tbl-footer td:nth-child(2){text-align:right;padding-left:14px;}

/* ── RESULT SUMMARY STRIP ── */
.result-strip{
    display:grid;grid-template-columns:repeat(4,1fr);
    border-top:1px solid #eef0f8;
    border-bottom:1px solid #eef0f8;
    margin:0;
}
.rs{text-align:center;padding:10px 6px;border-right:1px solid #eef0f8;}
.rs:last-child{border-right:none;}
.rs-val{font-size:13pt;font-weight:900;line-height:1.1;}
.rs-lbl{font-size:7pt;color:#8892a4;margin-top:2px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;}
.rs-purple .rs-val{color:#696cff;}
.rs-green  .rs-val{color:#28c76f;}
.rs-orange .rs-val{color:#ff9f43;}
.rs-cyan   .rs-val{color:#00cfe8;}

/* ── ATTENDANCE STRIP ── */
.att-strip{
    display:grid;grid-template-columns:repeat(6,1fr);
    background:#fafbff;
    border-bottom:1px solid #eef0f8;
    padding:6px 0;
}
.att-item{text-align:center;padding:4px 4px;border-right:1px solid #eef0f8;}
.att-item:last-child{border-right:none;}
.att-val{font-size:10pt;font-weight:800;}
.att-lbl{font-size:6.5pt;color:#8892a4;margin-top:1px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;}
.att-present .att-val{color:#28c76f;}
.att-absent  .att-val{color:#ea5455;}
.att-late    .att-val{color:#ff9f43;}
.att-leave   .att-val{color:#00cfe8;}
.att-half    .att-val{color:#8892a4;}
.att-pct     .att-val{color:#696cff;}

/* ── GRADE SCALE ── */
.gs-section{padding:6px 18px;background:#f5f6ff;border-bottom:1px solid #eef0f8;}
.gs-title{font-size:7pt;font-weight:700;color:#8892a4;letter-spacing:.06em;text-transform:uppercase;margin-bottom:3px;}
.gs-row{display:flex;flex-wrap:wrap;gap:4px;}
.gs-pill{font-size:7pt;padding:2px 8px;border-radius:10px;
         background:#fff;border:1px solid #eef0f8;color:#555;font-weight:600;}

/* ── SUBJECTS SUMMARY ── */
.sub-summary{display:flex;gap:16px;padding:5px 18px;font-size:7.5pt;color:#8892a4;background:#fafbff;border-bottom:1px solid #eef0f8;}
.ss-pass{color:#28c76f;font-weight:700;}
.ss-fail{color:#ea5455;font-weight:700;}
.ss-abs {color:#888;font-weight:700;}

/* ── REMARKS SECTION ── */
.remarks-row{padding:6px 18px;font-size:8pt;background:#fffbf0;border-bottom:1px solid #eef0f8;display:flex;gap:8px;align-items:flex-start;}
.rem-lbl{font-weight:700;color:#ff9f43;flex-shrink:0;}
.rem-box{border-bottom:1px solid #ddd;flex:1;min-height:16px;}

/* ── SIGNATURES ── */
.sig-section{padding:12px 18px;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;}
.sig-box{text-align:center;}
.sig-line{border-top:1.5px solid #2d2b55;margin-bottom:4px;height:28px;}
.sig-name{font-size:8pt;font-weight:800;color:#1a1a2e;}
.sig-role{font-size:7pt;color:#8892a4;}
.sig-stamp{font-size:6.5pt;color:#aaa;margin-top:1px;}

/* ── FOOTER ── */
.rc-footer{
    background:#1a1a2e;color:rgba(255,255,255,.5);
    padding:5px 18px;font-size:7pt;
    display:flex;justify-content:space-between;align-items:center;
}

/* ── PRINT ── */
@media print{
    .toolbar{display:none!important;}
    body{background:#fff;}
    .page-wrap{width:100%;margin:0;}
    .rc{box-shadow:none;}
}
</style>
</head>
<body>

<!-- Screen Toolbar -->
<div class="toolbar">
    <button class="btn-t btn-back" onclick="history.back()">← Back</button>
    <span class="toolbar-title">Report Card — <?= esc($student['student_name'] ?? '') ?> · <?= esc($exam['exam_name'] ?? '') ?></span>
    <button class="btn-t btn-print" onclick="window.print()">🖨&nbsp; Print / Save PDF</button>
</div>

<?php
/* ── Pre-calculate totals ────────────────────────────────────── */
$subjectsPassed = 0; $subjectsFailed = 0; $subjectsAbsent = 0;
$totalObtained  = 0; $grandTotal     = 0;

foreach ($marks as $m) {
    if ($m['is_absent']) { $subjectsAbsent++; }
    elseif (($m['obtained_marks'] ?? 0) >= ($m['total_marks'] * 0.33)) { $subjectsPassed++; }
    else { $subjectsFailed++; }
    $totalObtained += (float)($m['obtained_marks'] ?? 0);
    $grandTotal    += (int)($m['total_marks']    ?? 0);
}

$pct       = $grandTotal > 0 ? round(($totalObtained / $grandTotal) * 100, 1) : 0;
$isPassed  = ($result['status'] ?? '') === 'Pass';
$isAbsent  = ($result['status'] ?? '') === 'Absent';
$isFail    = !$isPassed && !$isAbsent && !empty($result);

/* Status ribbon class */
$ribbonCls = $isPassed ? 'ribbon-pass' : ($isAbsent ? 'ribbon-abs' : 'ribbon-fail');
$ribbonTxt = $isPassed ? '✓ PASS'      : ($isAbsent ? 'ABSENT'     : '✗ FAIL');
$resGrade  = $result['grade']    ?? '—';
$position  = $result['position'] ?? null;

/* Attendance */
$attTotal   = (int)($attSummary['total_days'] ?? 0);
$attPresent = (int)($attSummary['present']    ?? 0);
$attAbsent  = (int)($attSummary['absent']     ?? 0);
$attLate    = (int)($attSummary['late']        ?? 0);
$attLeave   = (int)($attSummary['leave']       ?? 0);
$attHalf    = (int)($attSummary['half_day']    ?? 0);
$attPct     = $attTotal > 0 ? round(($attPresent / $attTotal) * 100, 1) : 0;

/* Student photo path */
$studentPicPath = !empty($student['student_pic'])
    ? base_url('public/uploads/student/' . $student['student_pic'])
    : null;
/* School logo path */
$logoPath = !empty($school['schl_logo'])
    ? base_url('public/uploads/logo/' . $school['schl_logo'])
    : null;
?>

<div class="page-wrap">
<div class="rc">

    <!-- ══ TOP HEADER ══ -->
    <div class="rc-top">
        <div class="rc-top-left">
            <?php if ($logoPath): ?>
            <div class="logo-box"><img src="<?= $logoPath ?>" alt="Logo"></div>
            <?php endif ?>
            <div class="school-hdr">
                <div class="school-nm"><?= esc($school['schl_name'] ?? '') ?></div>
                <div class="school-sub">
                    <?php if (!empty($school['schl_address'])): ?>📍 <?= esc($school['schl_address']) ?><br><?php endif ?>
                    <?php if (!empty($school['schl_cont_primary'])): ?>📞 <?= esc($school['schl_cont_primary']) ?><?php if (!empty($school['schl_email'])): ?> &nbsp;✉ <?= esc($school['schl_email']) ?><?php endif ?><?php endif ?>
                </div>
            </div>
        </div>
        <div class="rc-top-right">
            <div class="rc-badge">REPORT CARD</div>
            <div class="rc-examname"><?= esc($exam['exam_name'] ?? '') ?></div>
            <div class="rc-dates">
                <?= !empty($exam['start_date']) ? date('d M Y', strtotime($exam['start_date'])) : '' ?>
                <?= !empty($exam['end_date'])   ? ' — ' . date('d M Y', strtotime($exam['end_date'])) : '' ?>
            </div>
            <div class="rc-session"><?= esc($session['acadsess_name'] ?? '') ?></div>
        </div>
    </div>

    <!-- ══ STATUS RIBBON ══ -->
    <div class="status-ribbon <?= $ribbonCls ?>">
        <div class="ribbon-txt"><?= $ribbonTxt ?></div>
        <div class="ribbon-pct"><?= $pct ?>%</div>
        <div class="ribbon-pos">
            <?= $position ? 'Class Position: #' . $position : ($resGrade !== '—' ? 'Grade: ' . $resGrade : '') ?>
        </div>
    </div>

    <!-- ══ STUDENT PANEL ══ -->
    <div class="stu-panel">
        <div class="stu-info">
            <div class="stu-name"><?= esc($student['student_name'] ?? '') ?></div>
            <div class="stu-grid">
                <div class="sg"><span class="sg-lbl">Reg. No:</span><span class="sg-val"><?= esc($student['reg_num'] ?? '—') ?></span></div>
                <div class="sg"><span class="sg-lbl">Roll No:</span><span class="sg-val"><?= esc($student['roll_num'] ?? '—') ?></span></div>
                <div class="sg"><span class="sg-lbl">Class:</span><span class="sg-val"><?= esc(($student['class_name'] ?? '') . ' (' . ($student['sec_name'] ?? '') . ')') ?></span></div>
                <div class="sg"><span class="sg-lbl">Father:</span><span class="sg-val"><?= esc($student['father_name'] ?? '—') ?></span></div>
                <div class="sg"><span class="sg-lbl">Contact:</span><span class="sg-val"><?= esc($student['fath_num'] ?? '—') ?></span></div>
                <div class="sg"><span class="sg-lbl">D.O.B:</span><span class="sg-val"><?= !empty($student['date_birth']) ? date('d M Y', strtotime($student['date_birth'])) : '—' ?></span></div>
                <div class="sg"><span class="sg-lbl">B-Form:</span><span class="sg-val"><?= esc($student['b_form'] ?? '—') ?></span></div>
                <div class="sg"><span class="sg-lbl">Gender:</span><span class="sg-val"><?= ($student['gender_id'] ?? 0) == 1 ? 'Male' : 'Female' ?></span></div>
                <div class="sg"><span class="sg-lbl">Admitted:</span><span class="sg-val"><?= !empty($student['admisn_date']) ? date('d M Y', strtotime($student['admisn_date'])) : '—' ?></span></div>
            </div>
        </div>
        <div class="stu-photo">
            <?php if ($studentPicPath): ?>
            <img src="<?= $studentPicPath ?>" alt="Student Photo">
            <?php else: ?>
            <span class="stu-photo-placeholder">👤</span>
            <?php endif ?>
        </div>
    </div>

    <!-- ══ MARKS TABLE ══ -->
    <div class="sec-head">📋 Subject-wise Marks</div>
    <div class="marks-wrap">
    <table class="marks-tbl">
        <thead>
            <tr>
                <th>#</th>
                <th>Subject</th>
                <th>Theory</th>
                <th>Practical</th>
                <th>Obtained</th>
                <th>Max Marks</th>
                <th>Pass Marks</th>
                <th>Grade</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($marks as $i => $m):
            $isAbs    = (bool)($m['is_absent'] ?? false);
            $obtPct   = ($m['total_marks'] > 0) ? (($m['obtained_marks'] ?? 0) / $m['total_marks']) * 100 : 0;
            $isSubPass= !$isAbs && $obtPct >= 33;
            $rowCls   = $isAbs ? 'row-abs' : ($isSubPass ? 'row-pass' : 'row-fail');
            $gc       = 'g' . str_replace('+','p', $m['grade'] ?? 'F');
            $stColor  = $isAbs ? '#888' : ($isSubPass ? '#28c76f' : '#ea5455');
            $stTxt    = $isAbs ? 'Absent' : ($isSubPass ? 'Pass' : 'Fail');
        ?>
        <tr class="<?= $rowCls ?>">
            <td><?= $i+1 ?></td>
            <td><?= esc($m['subject_name'] ?? '') ?></td>
            <td><?= $isAbs ? '<span style="color:#aaa;">Abs</span>' : number_format($m['theory_marks'] ?? 0, 0) ?></td>
            <td><?= $isAbs ? '<span style="color:#aaa;">Abs</span>' : number_format($m['practical_marks'] ?? 0, 0) ?></td>
            <td style="font-weight:800;color:<?= $isAbs ? '#aaa' : '#1a1a2e' ?>">
                <?= $isAbs ? 'ABS' : number_format($m['obtained_marks'] ?? 0, 0) ?>
            </td>
            <td style="color:#888;"><?= $m['total_marks'] ?></td>
            <td style="color:#888;"><?= $m['pass_marks'] ?? '—' ?></td>
            <td><span class="gb <?= $gc ?>"><?= esc($m['grade'] ?? '—') ?></span></td>
            <td style="font-weight:700;font-size:8pt;color:<?= $stColor ?>;"><?= $stTxt ?></td>
        </tr>
        <?php endforeach ?>
        </tbody>
        <tfoot>
            <tr class="tbl-footer">
                <td colspan="2" style="text-align:right;">GRAND TOTAL:</td>
                <td colspan="2"></td>
                <td style="color:#696cff;font-size:11pt;"><?= number_format($totalObtained, 0) ?></td>
                <td><?= $grandTotal ?></td>
                <td></td>
                <td><span class="gb g<?= str_replace('+','p',$resGrade) ?>"><?= $resGrade ?></span></td>
                <td style="font-weight:800;color:<?= $isPassed ? '#28c76f' : ($isAbsent ? '#888' : '#ea5455') ?>;">
                    <?= $ribbonTxt ?>
                </td>
            </tr>
        </tfoot>
    </table>
    </div>

    <!-- ══ RESULT SUMMARY STRIP ══ -->
    <div class="result-strip">
        <div class="rs rs-purple">
            <div class="rs-val"><?= number_format($totalObtained,0) ?>/<?= $grandTotal ?></div>
            <div class="rs-lbl">Total Marks</div>
        </div>
        <div class="rs rs-green">
            <div class="rs-val"><?= $pct ?>%</div>
            <div class="rs-lbl">Percentage</div>
        </div>
        <div class="rs rs-orange">
            <div class="rs-val"><?= $resGrade ?></div>
            <div class="rs-lbl">Overall Grade</div>
        </div>
        <div class="rs rs-cyan">
            <div class="rs-val"><?= $position ? '#'.$position : '—' ?></div>
            <div class="rs-lbl">Class Position</div>
        </div>
    </div>

    <!-- ══ SUBJECT COUNTS ══ -->
    <div class="sub-summary">
        <span>Subjects Passed: <span class="ss-pass"><?= $subjectsPassed ?></span></span>
        <span>|</span>
        <span>Subjects Failed: <span class="ss-fail"><?= $subjectsFailed ?></span></span>
        <span>|</span>
        <span>Absent: <span class="ss-abs"><?= $subjectsAbsent ?></span></span>
        <span>|</span>
        <span>Total Subjects: <strong><?= count($marks) ?></strong></span>
    </div>

    <!-- ══ ATTENDANCE SECTION ══ -->
    <div class="sec-head">📅 Attendance Summary</div>
    <div class="att-strip">
        <div class="att-item att-present">
            <div class="att-val"><?= $attPresent ?></div>
            <div class="att-lbl">Present</div>
        </div>
        <div class="att-item att-absent">
            <div class="att-val"><?= $attAbsent ?></div>
            <div class="att-lbl">Absent</div>
        </div>
        <div class="att-item att-late">
            <div class="att-val"><?= $attLate ?></div>
            <div class="att-lbl">Late</div>
        </div>
        <div class="att-item att-leave">
            <div class="att-val"><?= $attLeave ?></div>
            <div class="att-lbl">Leave</div>
        </div>
        <div class="att-item att-half">
            <div class="att-val"><?= $attHalf ?></div>
            <div class="att-lbl">Half Day</div>
        </div>
        <div class="att-item att-pct">
            <div class="att-val"><?= $attPct ?>%</div>
            <div class="att-lbl">Attendance %</div>
        </div>
    </div>

    <!-- ══ GRADE SCALE ══ -->
    <?php if (!empty($gradeScale)): ?>
    <div class="gs-section">
        <div class="gs-title">Grade Scale</div>
        <div class="gs-row">
            <?php foreach ($gradeScale as $g): ?>
            <div class="gs-pill">
                <strong><?= esc($g['grade_name'] ?? '') ?></strong>:
                <?= number_format((float)($g['min_marks'] ?? 0), 0) ?>%–<?= number_format((float)($g['max_marks'] ?? 0), 0) ?>%
                <?= !empty($g['remarks']) ? ' (' . esc($g['remarks']) . ')' : '' ?>
            </div>
            <?php endforeach ?>
        </div>
    </div>
    <?php endif ?>

    <!-- ══ REMARKS ══ -->
    <div class="remarks-row">
        <span class="rem-lbl">Remarks:</span>
        <div class="rem-box"></div>
    </div>

    <!-- ══ SIGNATURES ══ -->
    <div class="sig-section">
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-name">Class Teacher</div>
            <div class="sig-role">Signature &amp; Stamp</div>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-name">Parent / Guardian</div>
            <div class="sig-role">Signature</div>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-name"><?= esc($school['dir1_name'] ?? $school['principal_name'] ?? 'Principal') ?></div>
            <div class="sig-role"><?= esc($school['dir1_desig_name'] ?? $school['principal_desig_name'] ?? 'Principal') ?></div>
            <div class="sig-stamp">Signature &amp; School Stamp</div>
        </div>
    </div>

    <!-- ══ FOOTER ══ -->
    <div class="rc-footer">
        <span><?= esc($school['schl_name'] ?? '') ?> · School Management System</span>
        <span>Printed: <?= date('d M Y, H:i') ?></span>
    </div>

</div><!-- /rc -->
</div><!-- /page-wrap -->
</body>
</html>