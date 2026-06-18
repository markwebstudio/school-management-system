<?php
/**
 * view_student_pdf.php
 *
 * FIX #1 — Consistent layout whether "Download PDF" or "Save as PDF" from browser.
 *           The toolbar is hidden via @media print, so the page always looks identical.
 * FIX #2 — School stamp / signature / designation section at bottom.
 *           Reads Director 1, Director 2, and Principal from school_regist table.
 *           DB columns: dir1_name, dir1_desig_name, dir1_signature,
 *                       dir2_name, dir2_desig_name, dir2_signature,
 *                       principal_name, principal_desig_name, principal_signature.
 *
 * Variables passed from PrintStudentProfile():
 *   $student, $className, $feeRows, $city_name, $schoolData (full), $schoolName,
 *   $religions, $heardAbout, $autoPrint (bool)
 */
$autoPrint  = $autoPrint  ?? false;
$schoolData = $schoolData ?? [];

// ── School authority fields — column names match school_regist DB table ──────

// Director 1
$dir1Name    = trim($schoolData['dir1_name']       ?? '');
$dir1Desig   = trim($schoolData['dir1_desig_name'] ?? '');
$dir1SigFile = $schoolData['dir1_signature']       ?? '';

// Director 2
$dir2Name    = trim($schoolData['dir2_name']       ?? '');
$dir2Desig   = trim($schoolData['dir2_desig_name'] ?? '');
$dir2SigFile = $schoolData['dir2_signature']       ?? '';

// Principal
$prinName    = trim($schoolData['principal_name']       ?? '');
$prinDesig   = trim($schoolData['principal_desig_name'] ?? '');
$prinSigFile = $schoolData['principal_signature']       ?? '';

// Build absolute image URLs (works for both browser and dompdf)
function absImg(string $folder, ?string $file): string {
    if (empty($file)) return '';
    $path = FCPATH . 'public/uploads/' . $folder . '/' . $file;
    if (! file_exists($path)) return '';
    if (class_exists('Dompdf\Dompdf')) {
        return $path;
    }
    return base_url('public/uploads/' . $folder . '/' . $file);
}

$studentPic  = absImg('student',   $student['student_pic'] ?? '');
$fathPic     = absImg('parents',   $student['fath_pic']    ?? '');
$mothPic     = absImg('parents',   $student['moth_pic']    ?? '');
$guardPic    = absImg('parents',   $student['guard_pic']   ?? '');
$logoPath    = absImg('logo',      $schoolData['schl_logo'] ?? '');

// Resolve signature image absolute paths
$dir1SigPath = absImg('signature', $dir1SigFile);
$dir2SigPath = absImg('signature', $dir2SigFile);
$prinSigPath = absImg('signature', $prinSigFile);

$initials = implode('', array_map(
    fn($w) => strtoupper($w[0]),
    array_slice(explode(' ', trim($student['student_name'])), 0, 2)
));

$totalFee = array_sum(array_column($feeRows ?? [], 'actual_fee'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Profile — <?= esc($student['student_name']) ?></title>
<style>
/* ── Page layout — forces A4, same on screen and in print/Save-as-PDF ── */
@page {
    size: A4 portrait;
    margin: 10mm 12mm 10mm 12mm;
}

/* FIX #1 — remove margin-top caused by toolbar so screen == printed PDF */
* { margin: 0; padding: 0; box-sizing: border-box; }

html, body {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 10.5px;
    color: #2e2e3a;
    background: #f0f0f8;
}

/* The .page wrapper matches A4 minus margins on screen */
.page {
    width: 186mm;    /* 210mm - 12mm*2 */
    min-height: 277mm;  /* 297mm - 10mm*2 */
    background: #fff;
    margin: 8mm auto;
    box-shadow: 0 0 18px rgba(0,0,0,.15);
    display: flex;
    flex-direction: column;
}

/* On print/Save-as-PDF the browser already applies @page margins, so just reset */
@media print {
    html, body    { background: #fff; }
    .page         { width: 100%; margin: 0; box-shadow: none; min-height: auto; }
    .no-print     { display: none !important; }
}

/* ── Toolbar (screen only) ── */
.toolbar {
    position: fixed; top: 0; left: 0; right: 0; z-index: 999;
    background: #fff; border-bottom: 2px solid #696cff;
    padding: 8px 20px;
    display: flex; align-items: center; gap: 10px;
    box-shadow: 0 2px 10px rgba(105,108,255,.2);
}
/* ── leave space under toolbar on screen only ── */
.page-screen-pad { height: 52px; }
@media print { .page-screen-pad { display: none; } }

.toolbar .btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 8px; font-size: 12px;
    font-weight: 600; cursor: pointer; border: none; text-decoration: none;
}
.btn-print  { background: #696cff; color: #fff; }
.btn-bw     { background: #6c757d; color: #fff; }
.btn-back   { background: #f0f0ff; color: #696cff; border: 1.5px solid #dcdcff; }
.toolbar-title { font-weight: 700; font-size: 13px; color: #2e2e3a; margin-right: auto; }

/* ── Header ── */
.hd {
    background: linear-gradient(135deg,#696cff,#8a84ff);
    color: #fff; padding: 10px 14px;
    display: flex; align-items: center; justify-content: space-between;
}
.hd-logo { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; margin-right: 8px; }
.hd-name { font-size: 13px; font-weight: 700; }
.hd-sub  { font-size: 8.5px; opacity: .8; margin-top: 1px; }
.hd-right { text-align: right; font-size: 8.5px; opacity: .9; }
.hd-right strong { font-size: 10px; display: block; }

/* ── Profile strip ── */
.ps {
    background: #f8f8ff;
    border-bottom: 2px solid #eeeeff;
    padding: 10px 14px;
    display: flex; align-items: center; gap: 12px;
}
.ps-avatar {
    width: 62px; height: 62px; border-radius: 50%;
    border: 3px solid #696cff; object-fit: cover; flex-shrink: 0;
}
.ps-initials {
    width: 62px; height: 62px; border-radius: 50%;
    background: #696cff; color: #fff;
    font-size: 20px; font-weight: 700;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.ps-name  { font-size: 14px; font-weight: 700; }
.ps-reg   { font-size: 9px; color: #8d8d9f; margin-top: 1px; }
.ps-class { font-size: 9px; color: #696cff; font-weight: 600; margin-top: 2px; }
.badge-active    { background: #e8fff0; color: #28c76f; border: 1px solid #c3e6cb; padding: 2px 8px; border-radius: 10px; font-size: 8.5px; font-weight: 700; display: inline-block; margin-top: 3px; }
.badge-withdrawn { background: #fff0f0; color: #ea5455; border: 1px solid #ffd0d0; padding: 2px 8px; border-radius: 10px; font-size: 8.5px; font-weight: 700; display: inline-block; margin-top: 3px; }

/* ── Body ── */
.body { padding: 10px 14px; flex: 1; }
.row  { display: flex; gap: 10px; margin-bottom: 10px; }
.col  { flex: 1; min-width: 0; }

/* ── Section ── */
.sec-title {
    font-size: 8.5px; font-weight: 700; letter-spacing: .06em;
    text-transform: uppercase; color: #696cff;
    border-bottom: 1.5px solid #eeeeff;
    padding-bottom: 3px; margin-bottom: 6px;
    display: flex; align-items: center; justify-content: space-between;
}
.parent-pic { width: 36px; height: 36px; border-radius: 6px; object-fit: cover; border: 1px solid #e0e0f0; }

table.dt { width: 100%; border-collapse: collapse; }
table.dt td { padding: 2.5px 3px; border-bottom: 1px solid #f5f5ff; font-size: 9.5px; vertical-align: top; }
table.dt td:first-child {
    color: #8d8d9f; font-weight: 600; font-size: 8px;
    text-transform: uppercase; letter-spacing: .03em; width: 40%;
}

/* ── Fee table ── */
table.ft { width: 100%; border-collapse: collapse; }
table.ft th {
    background: #696cff; color: #fff; padding: 3px 5px;
    font-size: 8px; text-transform: uppercase; letter-spacing: .04em;
}
table.ft td { padding: 2.5px 5px; font-size: 9.5px; border-bottom: 1px solid #f0f0f8; }
table.ft tr.total td { background: #f8f8ff; font-weight: 700; border-top: 1.5px solid #ddd; }
.green  { color: #28c76f; font-weight: 700; }
.red    { color: #ea5455; }
.strike { text-decoration: line-through; color: #aaa; font-size: 8.5px; }

/* ── Signature / Stamp section ── */
.sig-section {
    border-top: 1.5px solid #eeeeff;
    padding: 8px 14px 6px;
    display: flex;
    gap: 0;
}
.sig-col {
    flex: 1;
    text-align: center;
    padding: 0 8px;
    border-right: 1px dashed #ddd;
}


.sig-col:last-child { border-right: none; }

/* Signature image — shown instead of a drawn line when uploaded */
.sig-img {
    height: 38px;
    max-width: 130px;
    object-fit: contain;
    display: block;
    margin: 6px auto 4px;
}

.sig-line {
    width: 80%;
    border-bottom: 1.5px solid #444;
    margin: 28px auto 4px;   /* 28px gap = space to write */
}
.sig-label {
    font-size: 8px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #555;
}
.sig-name {
    font-size: 9px;
    font-weight: 600;
    color: #2e2e3a;
    margin-top: 2px;
}
.sig-desig {
    font-size: 8px;
    color: #8d8d9f;
}
/* Stamp box — last column */
.stamp-box {
    width: 70px; height: 70px;
    border: 2px dashed #bbb;
    border-radius: 50%;
    margin: 4px auto 4px;
    display: flex; align-items: center; justify-content: center;
    font-size: 7.5px; color: #bbb; font-weight: 600;
    text-align: center; padding: 4px;
}

/* ── Footer ── */
.foot {
    border-top: 1px solid #eeeeff; padding: 5px 14px;
    font-size: 8px; color: #a5a5b8;
    display: flex; justify-content: space-between; align-items: center;
}
</style>
</head>
<body>

<!-- ── Toolbar (screen only, hidden on print) ── -->
<div class="no-print">
    <div class="toolbar">
        <a href="javascript:history.back()" class="btn btn-back">← Back</a>
        <span class="toolbar-title">Student Profile — <?= esc($student['student_name']) ?></span>
        <a href="?mode=bw" class="btn btn-bw">⬛ B&amp;W Print</a>
        <button class="btn btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
    </div>
    <div class="page-screen-pad"></div>
</div>

<div class="page">

    <!-- Header -->
    <div class="hd">
        <div style="display:flex;align-items:center;">
            <?php if ($logoPath) : ?>
                <img src="<?= $logoPath ?>" class="hd-logo" alt="">
            <?php endif ?>
            <div>
                <div class="hd-name"><?= esc($schoolName) ?></div>
                <div class="hd-sub">Student Profile Report</div>
            </div>
        </div>
        <div class="hd-right">
            <strong>Student Profile</strong>
            Generated: <?= date('d M Y, h:i A') ?>
        </div>
    </div>

    <!-- Profile strip -->
    <div class="ps">
        <?php if ($studentPic) : ?>
            <img src="<?= $studentPic ?>" class="ps-avatar" alt="">
        <?php else : ?>
            <div class="ps-initials"><?= $initials ?></div>
        <?php endif ?>
        <div>
            <div class="ps-name"><?= esc($student['student_name']) ?></div>
            <div class="ps-reg"><?= esc($student['reg_num']) ?></div>
            <div class="ps-class"><?= esc($className) ?></div>
            <?php if ($student['st_status'] == 1) : ?>
                <span class="badge-active">✔ Active</span>
            <?php else : ?>
                <span class="badge-withdrawn">✘ Withdrawn</span>
            <?php endif ?>
        </div>
    </div>

    <div class="body">

        <!-- Row 1: Student Info + Father/Mother/Guardian -->
        <div class="row">

            <div class="col">
                <div class="sec-title">Student Information</div>
                <table class="dt">
                    <tr><td>Admission Date</td><td><?= esc($student['admisn_date'] ?? '—') ?></td></tr>
                    <tr><td>Date of Birth</td><td><?= esc($student['date_birth']   ?? '—') ?></td></tr>
                    <tr><td>Gender</td><td><?= $student['gender_id'] == 1 ? 'Male' : 'Female' ?></td></tr>
                    <tr><td>Religion</td><td><?= esc($religions[$student['religion_id']] ?? '—') ?></td></tr>
                    <tr><td>B-Form No.</td><td><?= esc($student['b_form']        ?: '—') ?></td></tr>
                    <tr><td>WhatsApp</td><td><?= esc($student['whatsapp_num']    ?: '—') ?></td></tr>
                    <tr><td>City</td><td><?= esc($city_name ?? '—') ?></td></tr>
                    <tr><td>Address</td><td><?= esc($student['st_address']       ?: '—') ?></td></tr>
                    <tr><td>Roll No.</td><td><?= esc($student['roll_num']        ?: '—') ?></td></tr>
                    <?php if ($student['st_status'] == 0) : ?>
                    <tr><td>Withdrawn On</td><td class="red"><?= esc($student['disch_date']      ?? '—') ?></td></tr>
                    <tr><td>Reason</td>      <td class="red"><?= esc($student['disch_reason'] ?: '—') ?></td></tr>
                    <?php elseif (! empty($student['readmission_date'])) : ?>
                    <tr><td>Re-Admission</td><td class="c-g"><?= esc($student['readmission_date']) ?></td></tr>
                    <?php endif ?>
                </table>
            </div>

            <div class="col">
                <div class="sec-title">
                    Father Information
                    <?php if ($fathPic) : ?>
                        <img src="<?= $fathPic ?>" class="parent-pic" alt="">
                    <?php endif ?>
                </div>
                <table class="dt">
                    <tr><td>Name</td><td><?= esc($student['father_name'] ?? '—') ?></td></tr>
                    <tr><td>CNIC</td><td><?= esc($student['fath_cnic']   ?? '—') ?></td></tr>
                    <tr><td>Contact</td><td><?= esc($student['fath_num'] ?: '—') ?></td></tr>
                    <tr><td>Occupation</td><td><?= esc($student['fath_occup'] ?: '—') ?></td></tr>
                </table>

                <div class="sec-title" style="margin-top:8px;">
                    Mother Information
                    <?php if ($mothPic) : ?>
                        <img src="<?= $mothPic ?>" class="parent-pic" alt="">
                    <?php endif ?>
                </div>
                <table class="dt">
                    <tr><td>Name</td><td><?= esc($student['mother_name'] ?: '—') ?></td></tr>
                    <tr><td>CNIC</td><td><?= esc($student['moth_cnic']   ?: '—') ?></td></tr>
                    <tr><td>Contact</td><td><?= esc($student['moth_num'] ?: '—') ?></td></tr>
                    <tr><td>Occupation</td><td><?= esc($student['moth_occup'] ?: '—') ?></td></tr>
                </table>

                <?php if (! empty($student['guardian_name'])) : ?>
                <div class="sec-title" style="margin-top:8px;">
                    Guardian Information
                    <?php if ($guardPic) : ?>
                        <img src="<?= $guardPic ?>" class="parent-pic" alt="">
                    <?php endif ?>
                </div>
                <table class="dt">
                    <tr><td>Name</td><td><?= esc($student['guardian_name']) ?></td></tr>
                    <tr><td>CNIC</td><td><?= esc($student['guard_cnic'] ?: '—') ?></td></tr>
                    <tr><td>Contact</td><td><?= esc($student['guard_num'] ?: '—') ?></td></tr>
                    <tr><td>Address</td><td><?= esc($student['family_add'] ?: '—') ?></td></tr>
                </table>
                <?php endif ?>
            </div>

        </div><!-- /row1 -->

        <!-- Row 2: Fee + Admission Test -->
        <div class="row">

            <?php if (! empty($feeRows)) : ?>
            <div class="col">
                <div class="sec-title">Fee Structure</div>
                <table class="ft">
                    <thead>
                        <tr>
                            <th>Fee Type</th>
                            <th style="text-align:right;">Standard</th>
                            <th style="text-align:right;">Discount</th>
                            <th style="text-align:right;">Payable</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($feeRows as $fee) : ?>
                        <tr>
                            <td><?= esc($fee['ftype_name'] ?? '—') ?></td>
                            <td style="text-align:right;">
                                <?php if ($fee['discount_amt'] > 0) : ?>
                                    <span class="strike">Rs.<?= number_format($fee['standard_fee']) ?></span>
                                <?php else : ?>
                                    Rs.<?= number_format($fee['standard_fee']) ?>
                                <?php endif ?>
                            </td>
                            <td style="text-align:right;" class="red">
                                <?= $fee['discount_amt'] > 0 ? 'Rs.' . number_format($fee['discount_amt']) : '—' ?>
                            </td>
                            <td style="text-align:right;" class="green">
                                Rs.<?= number_format($fee['actual_fee']) ?>
                            </td>
                        </tr>
                        <?php endforeach ?>
                        <tr class="total">
                            <td colspan="3" style="text-align:right;">Net Monthly Payable</td>
                            <td style="text-align:right;" class="green">Rs.<?= number_format($totalFee) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <?php endif ?>

            <div class="col">
                <div class="sec-title">Admission Test &amp; Other Info</div>
                <table class="dt">
                    <tr><td>Previous School</td><td><?= esc($student['prev_school']    ?: '—') ?></td></tr>
                    <tr><td>Test Marks</td><td><?= esc($student['test_marks']           ?: '—') ?></td></tr>
                    <tr><td>Reference</td><td><?= esc($student['any_reference']         ?: '—') ?></td></tr>
                    <tr><td>Heard About Us</td><td><?= esc($heardAbout[$student['heard_about_us']] ?? '—') ?></td></tr>
                    <tr><td>Disability</td><td><?= esc($student['st_disability']        ?: '—') ?></td></tr>
                    <?php if (! empty($student['st_remarks'])) : ?>
                    <tr><td>Remarks</td><td><?= esc($student['st_remarks']) ?></td></tr>
                    <?php endif ?>
                    <tr><td>Family Code</td><td><?= esc($student['family_id'] ?? '—') ?></td></tr>
                    <tr><td>Family Address</td><td><?= esc($student['family_add'] ?: '—') ?></td></tr>
                </table>
            </div>

        </div><!-- /row2 -->

    </div><!-- /body -->

    <!-- ── Signature / Designation / Stamp section ── -->
    <!--
        Shows up to 3 signatories (Director 1, Director 2, Principal) + School Stamp.
        Each column is only rendered if a name OR a signature image exists for it.
        If a signature image was uploaded it is shown; otherwise a hand-sign line is shown.
    -->
    <div class="sig-section">

        <?php if ($dir1Name || $dir1SigPath) : ?>
        <div class="sig-col">
            <?php if ($dir1SigPath) : ?>
                <img src="<?= $dir1SigPath ?>" class="sig-img" alt="Director 1 Signature">
            <?php else : ?>
                <div class="sig-line"></div>
            <?php endif ?>
            <div class="sig-label">Signature</div>
            <?php if ($dir1Name)  : ?><div class="sig-name"><?= esc($dir1Name) ?></div><?php endif ?>
            <div class="sig-desig"><?= esc($dir1Desig ?: 'Director') ?></div>
        </div>
        <?php endif ?>

        <?php if ($dir2Name || $dir2SigPath) : ?>
        <div class="sig-col">
            <?php if ($dir2SigPath) : ?>
                <img src="<?= $dir2SigPath ?>" class="sig-img" alt="Director 2 Signature">
            <?php else : ?>
                <div class="sig-line"></div>
            <?php endif ?>
            <div class="sig-label">Signature</div>
            <?php if ($dir2Name)  : ?><div class="sig-name"><?= esc($dir2Name) ?></div><?php endif ?>
            <div class="sig-desig"><?= esc($dir2Desig ?: 'Director 2') ?></div>
        </div>
        <?php endif ?>

        <?php if ($prinName || $prinSigPath) : ?>
        <div class="sig-col">
            <?php if ($prinSigPath) : ?>
                <img src="<?= $prinSigPath ?>" class="sig-img" alt="Principal Signature">
            <?php else : ?>
                <div class="sig-line"></div>
            <?php endif ?>
            <div class="sig-label">Signature</div>
            <?php if ($prinName)  : ?><div class="sig-name"><?= esc($prinName) ?></div><?php endif ?>
            <div class="sig-desig"><?= esc($prinDesig ?: 'Principal') ?></div>
        </div>
        <?php endif ?>

        <!-- Stamp column — always shown -->
        <div class="sig-col">
            <div class="stamp-box">OFFICIAL<br>STAMP</div>
            <div class="sig-label">School Stamp</div>
        </div>

    </div>

    <!-- Footer -->
    <div class="foot">
        <span><?= esc($schoolName) ?> — Confidential Student Record</span>
        <span>Reg: <?= esc($student['reg_num']) ?> | Printed: <?= date('d M Y') ?></span>
    </div>

</div><!-- /page -->

<?php if ($autoPrint) : ?>
<script>
window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 400);
});
</script>
<?php endif ?>

</body>
</html>