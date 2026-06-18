<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Report Card — <?= esc($student['student_name'] ?? '') ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif;}
body{background:#f0f0f0;font-size:10pt;color:#1a1a1a;}
.toolbar{background:#2e2b4a;padding:8px 18px;display:flex;align-items:center;gap:10px;}
.toolbar span{color:#fff;font-size:.84rem;flex:1;}
.btn-t{padding:5px 14px;border-radius:7px;font-size:.76rem;font-weight:600;cursor:pointer;border:none;}
.btn-back{background:rgba(255,255,255,.2);color:#fff;}
.btn-print{background:#696cff;color:#fff;}
.page{width:190mm;margin:16px auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 16px rgba(0,0,0,.1);padding:16px;}

/* Header */
.rc-header{display:flex;align-items:flex-start;justify-content:space-between;padding-bottom:10px;border-bottom:2.5px solid #2e2b4a;margin-bottom:10px;}
.school-name{font-size:13pt;font-weight:800;color:#2e2b4a;}
.school-sub{font-size:8pt;color:#666;}
.rc-title{text-align:right;}
.rc-title-badge{font-size:11pt;font-weight:800;color:#fff;background:linear-gradient(135deg,#696cff,#8a84ff);padding:4px 14px;border-radius:20px;}
.rc-exam{font-size:9pt;font-weight:700;color:#696cff;margin-top:4px;}

/* Student Info */
.stu-box{background:#f8f8ff;border:1px solid #eeeeff;border-radius:8px;padding:10px 14px;margin:8px 0;}
.stu-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:3px 14px;}
.si{font-size:8.5pt;padding:2px 0;border-bottom:1px dashed #eeeeff;}
.sil{font-weight:600;color:#666;}

/* Marks Table */
.marks-tbl{width:100%;border-collapse:collapse;margin:8px 0;font-size:9pt;}
.marks-tbl th{background:#2e2b4a;color:#fff;padding:5px 8px;text-align:left;font-size:8.5pt;}
.marks-tbl td{padding:4px 8px;border-bottom:1px solid #f0f0f0;}
.marks-tbl .pass-row{} .marks-tbl .fail-row{background:#fff0f0;}
.marks-tbl .absent-row{background:#f8f8f8;color:#888;}
.marks-tbl tfoot td{border-top:2px solid #696cff;background:#f8f8ff;font-weight:800;font-size:9.5pt;}
.grade-badge{display:inline-block;padding:1px 8px;border-radius:8px;font-size:8pt;font-weight:700;}
.grade-A-plus{background:#28c76f18;color:#28c76f;}
.grade-A    {background:#28c76f18;color:#28c76f;}
.grade-B    {background:#00cfe818;color:#00cfe8;}
.grade-C    {background:#ff9f4318;color:#ff9f43;}
.grade-D    {background:#ea545518;color:#ea5455;}
.grade-E    {background:#ea545518;color:#ea5455;}
.grade-F    {background:#ea545518;color:#ea5455;}
.grade-ABS  {background:#88888818;color:#888;}

/* Result Summary */
.result-box{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:8px 0;}
.rb{text-align:center;padding:8px;border-radius:8px;}
.rb-val{font-size:12pt;font-weight:800;}
.rb-lbl{font-size:7.5pt;color:#888;margin-top:1px;}

/* Grade Scale */
.gs-row{display:flex;gap:4px;flex-wrap:wrap;margin:6px 0;}
.gs-item{font-size:7.5pt;padding:2px 8px;border-radius:8px;background:#f8f8ff;border:1px solid #eeeeff;}

/* Signatures */
.sig-row{display:flex;justify-content:space-between;margin-top:14px;padding-top:10px;border-top:1px solid #eee;}
.sb{text-align:center;width:28%;}
.sl{border-top:1px solid #aaa;margin-bottom:3px;}
.sn{font-size:8pt;font-weight:700;}
.sr{font-size:7.5pt;color:#777;}

@media print{
    .toolbar{display:none!important;}
    body{background:#fff;}
    .page{margin:0;box-shadow:none;border-radius:0;padding:12px;}
}
</style>
</head>
<body>
<div class="toolbar">
    <button class="btn-t btn-back" onclick="history.back()">← Back</button>
    <span>Report Card — <?= esc($student['student_name'] ?? '') ?> — <?= esc($exam['exam_name'] ?? '') ?></span>
    <button class="btn-t btn-print" onclick="window.print()">🖨 Print</button>
</div>

<div class="page">

    <!-- Header -->
    <div class="rc-header">
        <div>
            <?php if (!empty($school['schl_logo'])): ?>
            <img src="<?= base_url('public/uploads/school/'.$school['schl_logo']) ?>" style="height:40px;margin-bottom:3px;" alt=""><br>
            <?php endif ?>
            <div class="school-name"><?= esc($school['schl_name'] ?? '') ?></div>
            <div class="school-sub"><?= esc($school['schl_address'] ?? '') ?></div>
        </div>
        <div class="rc-title">
            <div class="rc-title-badge">REPORT CARD</div>
            <div class="rc-exam"><?= esc($exam['exam_name'] ?? '') ?></div>
            <div style="font-size:8pt;color:#888;margin-top:2px;">
                <?= date('d M Y', strtotime($exam['start_date'] ?? 'now')) ?>
                — <?= date('d M Y', strtotime($exam['end_date'] ?? 'now')) ?>
            </div>
        </div>
    </div>

    <!-- Student Info -->
    <div class="stu-box">
        <div class="stu-grid">
            <div class="si"><span class="sil">Name: </span><?= esc($student['student_name'] ?? '') ?></div>
            <div class="si"><span class="sil">Reg No.: </span><?= esc($student['reg_num'] ?? '') ?></div>
            <div class="si"><span class="sil">Roll No.: </span><?= esc($student['roll_num'] ?? '—') ?></div>
            <div class="si"><span class="sil">Class: </span><?= esc(($student['class_name'] ?? '').($student['sec_name'] ? ' ('.$student['sec_name'].')' : '')) ?></div>
            <div class="si"><span class="sil">Father: </span><?= esc($student['father_name'] ?? '—') ?></div>
            <div class="si"><span class="sil">Contact: </span><?= esc($student['fath_num'] ?? '—') ?></div>
        </div>
    </div>

    <!-- Marks Table -->
    <table class="marks-tbl">
        <thead>
            <tr>
                <th>#</th>
                <th>Subject</th>
                <th style="text-align:right;">Theory</th>
                <th style="text-align:right;">Practical</th>
                <th style="text-align:right;">Total</th>
                <th style="text-align:right;">Max Marks</th>
                <th>Grade</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $subjectsPassed = 0;
            $subjectsFailed = 0;
            $subjectsAbsent = 0;
            $totalObtained  = 0;
            $grandTotal     = 0;
            foreach ($marks as $i => $m):
                $rowClass = $m['is_absent'] ? 'absent-row' : ($m['obtained_marks'] >= ($m['total_marks'] * 0.33) ? 'pass-row' : 'fail-row');
                if ($m['is_absent']) $subjectsAbsent++;
                elseif ($m['obtained_marks'] >= ($m['total_marks'] * 0.33)) $subjectsPassed++;
                else $subjectsFailed++;
                $totalObtained += $m['obtained_marks'];
                $grandTotal    += $m['total_marks'];
                $gcls = 'grade-' . str_replace('+','-plus', $m['grade'] ?? '');
            ?>
            <tr class="<?= $rowClass ?>">
                <td><?= $i+1 ?></td>
                <td class="fw-semibold"><?= esc($m['subject_name']) ?></td>
                <td style="text-align:right;"><?= $m['is_absent'] ? 'Abs' : number_format($m['theory_marks']??0, 0) ?></td>
                <td style="text-align:right;"><?= $m['is_absent'] ? 'Abs' : number_format($m['practical_marks']??0, 0) ?></td>
                <td style="text-align:right;font-weight:600;"><?= $m['is_absent'] ? 'ABS' : number_format($m['obtained_marks']??0, 0) ?></td>
                <td style="text-align:right;color:#888;"><?= $m['total_marks'] ?></td>
                <td><span class="grade-badge <?= $gcls ?>"><?= $m['grade'] ?? '—' ?></span></td>
                <td style="font-size:8pt;<?= $m['is_absent'] ? 'color:#888;' : ($rowClass==='fail-row' ? 'color:#ea5455;font-weight:700;' : 'color:#28c76f;') ?>">
                    <?= $m['is_absent'] ? 'Absent' : ($rowClass==='fail-row' ? 'Fail' : 'Pass') ?>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" style="text-align:right;">Total:</td>
                <td style="text-align:right;color:#696cff;"><?= number_format($totalObtained, 0) ?></td>
                <td style="text-align:right;"><?= $grandTotal ?></td>
                <td colspan="2">
                    <span class="grade-badge grade-<?= str_replace('+','-plus', $result['grade'] ?? '') ?>">
                        <?= $result['grade'] ?? '—' ?>
                    </span>
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- Result Summary -->
    <?php
    $pct = $grandTotal > 0 ? round(($totalObtained / $grandTotal) * 100, 1) : 0;
    $isPassed = ($result['status'] ?? '') === 'Pass';
    ?>
    <div class="result-box">
        <div class="rb" style="background:#696cff15;border:1px solid #696cff30;">
            <div class="rb-val" style="color:#696cff;"><?= number_format($totalObtained,0) ?>/<?= $grandTotal ?></div>
            <div class="rb-lbl">Total Marks</div>
        </div>
        <div class="rb" style="background:#696cff15;border:1px solid #696cff30;">
            <div class="rb-val" style="color:#696cff;"><?= $pct ?>%</div>
            <div class="rb-lbl">Percentage</div>
        </div>
        <div class="rb" style="background:<?= $isPassed ? '#28c76f' : '#ea5455' ?>15;border:1px solid <?= $isPassed ? '#28c76f' : '#ea5455' ?>30;">
            <div class="rb-val" style="color:<?= $isPassed ? '#28c76f' : '#ea5455' ?>;">
                <?= $isPassed ? '✓ PASS' : '✗ FAIL' ?>
            </div>
            <div class="rb-lbl">Result</div>
        </div>
        <div class="rb" style="background:#00cfe815;border:1px solid #00cfe830;">
            <div class="rb-val" style="color:#00cfe8;"><?= $result['position'] ? '#'.$result['position'] : '—' ?></div>
            <div class="rb-lbl">Position</div>
        </div>
    </div>

    <!-- Grade Scale Legend -->
    <?php if (!empty($gradeScale)): ?>
    <div style="margin:6px 0;">
        <div style="font-size:8pt;font-weight:700;margin-bottom:4px;">Grade Scale:</div>
        <div class="gs-row">
            <?php foreach ($gradeScale as $g): ?>
            <div class="gs-item">
                <strong><?= esc($g['grade_letter']) ?></strong>:
                <?= $g['min_percent'] ?>%<?= !empty($g['max_percent']) ? '–'.$g['max_percent'].'%' : '+' ?>
                <?= !empty($g['grade_description']) ? ' ('.$g['grade_description'].')' : '' ?>
            </div>
            <?php endforeach ?>
        </div>
    </div>
    <?php endif ?>

    <!-- Signatures -->
    <div class="sig-row">
        <div class="sb"><div class="sl"></div><div class="sn">Class Teacher</div><div class="sr">Signature & Stamp</div></div>
        <div class="sb"><div class="sl"></div><div class="sn">Parent / Guardian</div><div class="sr">Signature</div></div>
        <div class="sb"><div class="sl"></div><div class="sn"><?= esc($school['dir1_name'] ?? 'Principal') ?></div><div class="sr"><?= esc($school['dir1_desig_name'] ?? 'Principal') ?></div></div>
    </div>

    <div style="font-size:7.5pt;color:#aaa;text-align:right;margin-top:6px;">
        Printed: <?= date('d M Y, H:i') ?> · <?= esc($school['schl_name'] ?? '') ?> ERP
    </div>
</div>
</body>
</html>