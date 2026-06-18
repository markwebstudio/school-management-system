<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Report Cards — <?= esc($exam['exam_name'] ?? '') ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif;}
body{background:#e8e8e8;font-size:10pt;color:#1a1a1a;}

/* ── Toolbar (hidden on print) ── */
.toolbar{
    background:linear-gradient(135deg,#2e2b4a,#696cff);
    padding:10px 20px;display:flex;align-items:center;gap:10px;
    position:sticky;top:0;z-index:100;
}
.toolbar span{color:#fff;font-size:.84rem;flex:1;}
.btn-t{padding:6px 16px;border-radius:8px;font-size:.78rem;font-weight:600;cursor:pointer;border:none;}
.btn-back{background:rgba(255,255,255,.15);color:#fff;}
.btn-print{background:#28c76f;color:#fff;}

/* ── Page wrapper ── */
.page{width:210mm;margin:20px auto;}

/* ── Each report card = one printed page ── */
.report-card{
    background:#fff;
    border:1px solid #ddd;
    border-radius:10px;
    padding:16px 18px;
    margin-bottom:20px;
    page-break-after:always;
    page-break-inside:avoid;
    position:relative;
    overflow:hidden;
}
.report-card:last-child{page-break-after:auto;}

/* ── Watermark ── */
.wm-pass{
    position:absolute;top:50%;left:50%;
    transform:translate(-50%,-50%) rotate(-25deg);
    font-size:50pt;font-weight:900;
    color:rgba(40,199,111,.08);letter-spacing:.1em;
    pointer-events:none;user-select:none;z-index:0;white-space:nowrap;
}
.wm-fail{
    position:absolute;top:50%;left:50%;
    transform:translate(-50%,-50%) rotate(-25deg);
    font-size:50pt;font-weight:900;
    color:rgba(234,84,85,.08);letter-spacing:.1em;
    pointer-events:none;user-select:none;z-index:0;white-space:nowrap;
}
.card-content{position:relative;z-index:1;}

/* ── Header ── */
.rc-header{
    display:flex;align-items:flex-start;justify-content:space-between;
    padding-bottom:8px;border-bottom:2.5px solid #2e2b4a;margin-bottom:10px;
}
.school-name{font-size:13pt;font-weight:800;color:#2e2b4a;}
.school-sub{font-size:8pt;color:#666;margin-top:1px;}
.rc-title-box{text-align:right;}
.rc-badge{font-size:10.5pt;font-weight:800;color:#fff;background:linear-gradient(135deg,#696cff,#8a84ff);padding:4px 14px;border-radius:20px;display:inline-block;}
.rc-exam{font-size:8.5pt;font-weight:700;color:#696cff;margin-top:3px;}
.rc-dates{font-size:7.5pt;color:#888;}

/* ── Student info ── */
.stu-box{background:#f8f8ff;border:1px solid #eeeeff;border-radius:8px;padding:8px 12px;margin:8px 0;}
.stu-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:1px 12px;}
.sr{display:flex;gap:4px;font-size:8.5pt;padding:2px 0;border-bottom:1px dashed #f0f0f0;}
.sl{font-weight:600;color:#666;min-width:76px;flex-shrink:0;}

/* ── Marks table ── */
.mt{width:100%;border-collapse:collapse;margin:8px 0;font-size:9pt;}
.mt th{background:#2e2b4a;color:#fff;padding:5px 7px;text-align:left;font-size:8.5pt;}
.mt td{padding:4px 7px;border-bottom:1px solid #f0f0f0;vertical-align:middle;}
.mt .tr-total{border-top:2px solid #696cff;background:#f8f8ff;font-weight:800;}
.pass-row{} .fail-row{background:#fff8f8;} .abs-row{background:#f8f8f8;color:#888;}
.gb{display:inline-block;padding:1px 7px;border-radius:8px;font-size:7.5pt;font-weight:700;}
.gAp{background:#28c76f18;color:#28c76f;} .gA{background:#28c76f18;color:#28c76f;}
.gB{background:#00cfe818;color:#00cfe8;} .gC{background:#ff9f4318;color:#ff9f43;}
.gD{background:#ea545518;color:#ea5455;} .gE{background:#ea545518;color:#ea5455;}
.gF{background:#ea545518;color:#ea5455;} .gABS{background:#88888818;color:#888;}

/* ── Result summary ── */
.res-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:5px;margin:8px 0;}
.rb{text-align:center;padding:7px;border-radius:8px;}
.rb-val{font-size:12pt;font-weight:800;}
.rb-lbl{font-size:7pt;color:#888;margin-top:1px;}

/* ── Grade scale ── */
.gs{display:flex;gap:4px;flex-wrap:wrap;margin:4px 0;}
.gi{font-size:7pt;padding:1px 7px;border-radius:8px;background:#f8f8ff;border:1px solid #eeeeff;}

/* ── Signatures ── */
.sig-row{display:flex;justify-content:space-between;margin-top:12px;}
.sb{text-align:center;width:30%;}
.sline{border-top:1px solid #aaa;margin-bottom:3px;}
.sname{font-size:8pt;font-weight:700;}
.srole{font-size:7.5pt;color:#777;}

/* ── Card counter ── */
.card-num{position:absolute;top:10px;right:12px;font-size:7pt;font-weight:700;padding:2px 8px;border-radius:10px;background:#696cff18;color:#696cff;border:1px solid #696cff30;}

/* ── Print styles ── */
@media print{
    .toolbar{display:none!important;}
    body{background:#fff;}
    .page{margin:0;width:100%;}
    .report-card{border:1px solid #999;padding:12px 14px;margin-bottom:0;border-radius:0;}
}
</style>
</head>
<body>

<div class="toolbar">
    <button class="btn-t btn-back" onclick="history.back()">← Back</button>
    <span>
        Report Cards — <?= esc($exam['exam_name'] ?? '') ?>
        &nbsp;·&nbsp; <?= count($students) ?> Students
    </span>
    <button class="btn-t btn-print" onclick="window.print()">🖨 Print All (<?= count($students) ?>)</button>
</div>

<div class="page">
<?php
$schoolName = $school['schl_name']    ?? '';
$schoolAddr = $school['schl_address'] ?? '';
$schoolPhone= $school['schl_cont_primary'] ?? '';
$schoolLogo = $school['schl_logo']    ?? '';
$dir1Name   = $school['dir1_name']    ?? 'Principal';
$dir1Desig  = $school['dir1_desig_name'] ?? 'Principal';

foreach ($students as $idx => $student):
    $studentId = $student['student_id'];
    $marks     = $marksByStudent[$studentId] ?? [];
    $result    = $resultByStudent[$studentId] ?? [];

    $totalObtained = 0;
    $grandTotal    = 0;
    foreach ($marks as $m) {
        $totalObtained += (float)($m['obtained_marks'] ?? 0);
        $grandTotal    += (int)($m['total_marks'] ?? 0);
    }
    $pct       = $grandTotal > 0 ? round(($totalObtained / $grandTotal) * 100, 1) : 0;
    $isPassed  = ($result['status'] ?? '') === 'Pass';
    $isAbsent  = ($result['status'] ?? '') === 'Absent';
    $position  = $result['position'] ?? null;
    $resGrade  = $result['grade'] ?? '—';
    $resStatus = $result['status'] ?? '—';
?>
<div class="report-card">

    <!-- Watermark -->
    <?php if ($isPassed): ?>
    <div class="wm-pass">PASS</div>
    <?php elseif (!$isAbsent): ?>
    <div class="wm-fail">FAIL</div>
    <?php endif ?>

    <div class="card-content">

        <!-- Card counter -->
        <span class="card-num"><?= $idx + 1 ?> / <?= count($students) ?></span>

        <!-- School Header -->
        <div class="rc-header">
            <div>
                <?php if (!empty($schoolLogo)): ?>
                <img src="<?= base_url('public/uploads/school/' . $schoolLogo) ?>"
                     style="height:38px;margin-bottom:3px;" alt=""><br>
                <?php endif ?>
                <div class="school-name"><?= esc($schoolName) ?></div>
                <div class="school-sub">
                    <?= esc($schoolAddr) ?>
                    <?php if ($schoolPhone): ?> · <?= esc($schoolPhone) ?><?php endif ?>
                </div>
            </div>
            <div class="rc-title-box">
                <div class="rc-badge">REPORT CARD</div>
                <div class="rc-exam"><?= esc($exam['exam_name'] ?? '') ?></div>
                <div class="rc-dates">
                    <?= !empty($exam['start_date']) ? date('d M Y', strtotime($exam['start_date'])) : '' ?>
                    <?= !empty($exam['end_date'])   ? ' — ' . date('d M Y', strtotime($exam['end_date'])) : '' ?>
                </div>
                <?php
                $stColor = $isPassed ? '#28c76f' : ($isAbsent ? '#888' : '#ea5455');
                ?>
                <div style="margin-top:4px;">
                    <span style="font-size:8pt;padding:2px 10px;border-radius:10px;display:inline-block;
                                 background:<?= $stColor ?>18;color:<?= $stColor ?>;font-weight:700;
                                 border:1px solid <?= $stColor ?>40;">
                        <?= $isPassed ? '✓ PASS' : ($isAbsent ? 'ABSENT' : '✗ FAIL') ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Student Info -->
        <div class="stu-box">
            <div class="stu-grid">
                <div class="sr"><span class="sl">Student:</span><strong><?= esc($student['student_name']) ?></strong></div>
                <div class="sr"><span class="sl">Reg No.:</span><?= esc($student['reg_num']) ?></div>
                <div class="sr"><span class="sl">Roll No.:</span><?= esc($student['roll_num'] ?? '—') ?></div>
                <div class="sr"><span class="sl">Father:</span><?= esc($student['father_name'] ?? '—') ?></div>
                <div class="sr"><span class="sl">Class:</span><?= esc(($student['class_name'] ?? '') . ' (' . ($student['sec_name'] ?? '') . ')') ?></div>
                <div class="sr"><span class="sl">Position:</span>
                    <strong style="color:#696cff;"><?= $position ? '#' . $position : '—' ?></strong>
                </div>
            </div>
        </div>

        <!-- Marks Table -->
        <table class="mt">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Subject</th>
                    <th style="text-align:right;">Theory</th>
                    <th style="text-align:right;">Practical</th>
                    <th style="text-align:right;">Total Obtained</th>
                    <th style="text-align:right;">Max Marks</th>
                    <th>Grade</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $subPass = 0; $subFail = 0; $subAbs = 0;
                foreach ($marks as $mi => $m):
                    $passPct  = ($m['total_marks'] > 0) ? 33 : 0;
                    $obtPct   = ($m['total_marks'] > 0) ? (($m['obtained_marks'] ?? 0) / $m['total_marks']) * 100 : 0;
                    $rowClass = $m['is_absent'] ? 'abs-row' : ($obtPct >= $passPct ? 'pass-row' : 'fail-row');
                    if ($m['is_absent']) $subAbs++; elseif ($obtPct >= $passPct) $subPass++; else $subFail++;
                    $gc = 'g' . str_replace('+','p', $m['grade'] ?? 'F');
                    $subStatus = $m['is_absent'] ? 'Absent' : ($obtPct >= $passPct ? 'Pass' : 'Fail');
                    $subStatusColor = $m['is_absent'] ? '#888' : ($obtPct >= $passPct ? '#28c76f' : '#ea5455');
                ?>
                <tr class="<?= $rowClass ?>">
                    <td><?= $mi + 1 ?></td>
                    <td class="fw-semibold" style="font-weight:600;"><?= esc($m['subject_name'] ?? '') ?></td>
                    <td style="text-align:right;"><?= $m['is_absent'] ? 'Abs' : number_format($m['theory_marks'] ?? 0, 0) ?></td>
                    <td style="text-align:right;"><?= $m['is_absent'] ? 'Abs' : number_format($m['practical_marks'] ?? 0, 0) ?></td>
                    <td style="text-align:right;font-weight:600;"><?= $m['is_absent'] ? 'ABS' : number_format($m['obtained_marks'] ?? 0, 0) ?></td>
                    <td style="text-align:right;color:#888;"><?= $m['total_marks'] ?></td>
                    <td><span class="gb <?= $gc ?>"><?= esc($m['grade'] ?? '—') ?></span></td>
                    <td style="font-size:7.5pt;font-weight:700;color:<?= $subStatusColor ?>;"><?= $subStatus ?></td>
                </tr>
                <?php endforeach ?>
            </tbody>
            <tfoot>
                <tr class="tr-total">
                    <td colspan="4" style="text-align:right;font-size:8.5pt;">Grand Total:</td>
                    <td style="text-align:right;color:#696cff;font-size:10pt;"><?= number_format($totalObtained, 0) ?></td>
                    <td style="text-align:right;"><?= $grandTotal ?></td>
                    <td>
                        <?php $gc2 = 'g' . str_replace('+','p', $resGrade); ?>
                        <span class="gb <?= $gc2 ?>"><?= esc($resGrade) ?></span>
                    </td>
                    <td style="font-size:7.5pt;font-weight:800;color:<?= $stColor ?>;"><?= esc($resStatus) ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- Result Summary Grid -->
        <div class="res-grid">
            <div class="rb" style="background:#696cff15;border:1px solid #696cff30;">
                <div class="rb-val" style="color:#696cff;"><?= number_format($totalObtained,0) ?>/<?= $grandTotal ?></div>
                <div class="rb-lbl">Total Marks</div>
            </div>
            <div class="rb" style="background:#696cff15;border:1px solid #696cff30;">
                <div class="rb-val" style="color:#696cff;"><?= $pct ?>%</div>
                <div class="rb-lbl">Percentage</div>
            </div>
            <div class="rb" style="background:<?= $stColor ?>15;border:1px solid <?= $stColor ?>30;">
                <div class="rb-val" style="color:<?= $stColor ?>;"><?= esc($resGrade) ?></div>
                <div class="rb-lbl">Grade</div>
            </div>
            <div class="rb" style="background:#00cfe815;border:1px solid #00cfe830;">
                <div class="rb-val" style="color:#00cfe8;"><?= $position ? '#' . $position : '—' ?></div>
                <div class="rb-lbl">Position</div>
            </div>
        </div>

        <!-- Subject Summary -->
        <div style="font-size:7.5pt;color:#8892a4;margin:4px 0;">
            Subjects Passed: <strong style="color:#28c76f;"><?= $subPass ?></strong> &nbsp;|&nbsp;
            Failed: <strong style="color:#ea5455;"><?= $subFail ?></strong> &nbsp;|&nbsp;
            Absent: <strong style="color:#888;"><?= $subAbs ?></strong>
        </div>

        <!-- Grade Scale -->
        <?php if (!empty($gradeScale)): ?>
        <div style="margin:4px 0;">
            <span style="font-size:7.5pt;font-weight:700;margin-right:6px;">Grade Scale:</span>
            <div class="gs">
                <?php foreach ($gradeScale as $g): ?>
                <div class="gi">
                    <strong><?= esc($g['grade_letter']) ?></strong>:
                    <?= $g['min_percent'] ?>%<?= !empty($g['max_percent']) ? '–'.$g['max_percent'].'%' : '+' ?>
                </div>
                <?php endforeach ?>
            </div>
        </div>
        <?php endif ?>

        <!-- Signatures -->
        <div class="sig-row">
            <div class="sb">
                <div class="sline"></div>
                <div class="sname">Class Teacher</div>
                <div class="srole">Signature &amp; Stamp</div>
            </div>
            <div class="sb">
                <div class="sline"></div>
                <div class="sname">Parent / Guardian</div>
                <div class="srole">Signature</div>
            </div>
            <div class="sb">
                <div class="sline"></div>
                <div class="sname"><?= esc($dir1Name) ?></div>
                <div class="srole"><?= esc($dir1Desig) ?></div>
            </div>
        </div>

    </div><!-- /card-content -->
</div><!-- /report-card -->
<?php endforeach ?>
</div><!-- /page -->

</body>
</html>