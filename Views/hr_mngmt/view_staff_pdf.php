<?php
/**
 * view_staff_pdf.php
 *
 * Consistent layout with Student Profile PDF.
 * Variables passed from PrintStaffProfile():
 *   $staff, $leaves, $schoolData, $schoolName, $autoPrint (bool)
 */
$autoPrint  = $autoPrint  ?? false;
$schoolData = $schoolData ?? [];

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

// Build absolute image URLs
function absImg(string $folder, ?string $file): string {
    if (empty($file)) return '';
    $path = FCPATH . 'public/uploads/' . $folder . '/' . $file;
    if (! file_exists($path)) return '';
    if (class_exists('Dompdf\Dompdf')) {
        return $path;
    }
    return base_url('public/uploads/' . $folder . '/' . $file);
}

$staffPic   = absImg('staff',     $staff['profile_pic'] ?? '');
$logoPath   = absImg('logo',      $schoolData['schl_logo'] ?? '');

$dir1SigPath = absImg('signature', $dir1SigFile);
$dir2SigPath = absImg('signature', $dir2SigFile);
$prinSigPath = absImg('signature', $prinSigFile);

$initials = strtoupper(substr($staff['full_name'], 0, 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Staff Profile — <?= esc($staff['full_name']) ?></title>
<style>
@page { size: A4 portrait; margin: 10mm 12mm 10mm 12mm; }
* { margin: 0; padding: 0; box-sizing: border-box; }
html, body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5px; color: #2e2e3a; background: #f0f0f8; }
.page { width: 186mm; min-height: 277mm; background: #fff; margin: 8mm auto; box-shadow: 0 0 18px rgba(0,0,0,.15); display: flex; flex-direction: column; }
@media print {
    html, body { background: #fff; }
    .page { width: 100%; margin: 0; box-shadow: none; min-height: auto; }
    .no-print { display: none !important; }
}
.toolbar { position: fixed; top: 0; left: 0; right: 0; z-index: 999; background: #fff; border-bottom: 2px solid #696cff; padding: 8px 20px; display: flex; align-items: center; gap: 10px; box-shadow: 0 2px 10px rgba(105,108,255,.2); }
.page-screen-pad { height: 52px; }
@media print { .page-screen-pad { display: none; } }
.toolbar .btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; border: none; text-decoration: none; }
.btn-print  { background: #696cff; color: #fff; }
.btn-bw     { background: #6c757d; color: #fff; }
.btn-back   { background: #f0f0ff; color: #696cff; border: 1.5px solid #dcdcff; }
.toolbar-title { font-weight: 700; font-size: 13px; color: #2e2e3a; margin-right: auto; }
.hd { background: linear-gradient(135deg,#696cff,#8a84ff); color: #fff; padding: 10px 14px; display: flex; align-items: center; justify-content: space-between; }
.hd-logo { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; margin-right: 8px; }
.hd-name { font-size: 13px; font-weight: 700; }
.hd-sub  { font-size: 8.5px; opacity: .8; margin-top: 1px; }
.hd-right { text-align: right; font-size: 8.5px; opacity: .9; }
.hd-right strong { font-size: 10px; display: block; }
.ps { background: #f8f8ff; border-bottom: 2px solid #eeeeff; padding: 10px 14px; display: flex; align-items: center; gap: 12px; }
.ps-avatar { width: 62px; height: 62px; border-radius: 50%; border: 3px solid #696cff; object-fit: cover; flex-shrink: 0; }
.ps-initials { width: 62px; height: 62px; border-radius: 50%; background: #696cff; color: #fff; font-size: 20px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ps-name  { font-size: 14px; font-weight: 700; }
.ps-emp   { font-size: 9px; color: #8d8d9f; margin-top: 1px; }
.ps-dept  { font-size: 9px; color: #696cff; font-weight: 600; margin-top: 2px; }
.badge-active { background: #e8fff0; color: #28c76f; border: 1px solid #c3e6cb; padding: 2px 8px; border-radius: 10px; font-size: 8.5px; font-weight: 700; display: inline-block; margin-top: 3px; }
.body { padding: 10px 14px; flex: 1; }
.row  { display: flex; gap: 10px; margin-bottom: 10px; }
.col  { flex: 1; min-width: 0; }
.sec-title { font-size: 8.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #696cff; border-bottom: 1.5px solid #eeeeff; padding-bottom: 3px; margin-bottom: 6px; }
table.dt { width: 100%; border-collapse: collapse; }
table.dt td { padding: 3px; border-bottom: 1px solid #f5f5ff; font-size: 9.5px; vertical-align: top; }
table.dt td:first-child { color: #8d8d9f; font-weight: 600; font-size: 8px; text-transform: uppercase; letter-spacing: .03em; width: 40%; }
.sig-section { border-top: 1.5px solid #eeeeff; padding: 8px 14px 6px; display: flex; gap: 0; }
.sig-col { flex: 1; text-align: center; padding: 0 8px; border-right: 1px dashed #ddd; }
.sig-col:last-child { border-right: none; }
.sig-img { height: 38px; max-width: 130px; object-fit: contain; display: block; margin: 6px auto 4px; }
.sig-line { width: 80%; border-bottom: 1.5px solid #444; margin: 28px auto 4px; }
.sig-label { font-size: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #555; }
.sig-name { font-size: 9px; font-weight: 600; color: #2e2e3a; margin-top: 2px; }
.sig-desig { font-size: 8px; color: #8d8d9f; }
.stamp-box { width: 70px; height: 70px; border: 2px dashed #bbb; border-radius: 50%; margin: 4px auto 4px; display: flex; align-items: center; justify-content: center; font-size: 7.5px; color: #bbb; font-weight: 600; text-align: center; padding: 4px; }
.foot { border-top: 1px solid #eeeeff; padding: 5px 14px; font-size: 8px; color: #a5a5b8; display: flex; justify-content: space-between; align-items: center; }
</style>
</head>
<body>

<div class="no-print">
    <div class="toolbar">
        <a href="javascript:history.back()" class="btn btn-back"><i class="fas fa-arrow-left me-1"></i>Back</a>
        <span class="toolbar-title">Staff Profile — <?= esc($staff['full_name']) ?></span>
        <button class="btn btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
    </div>
    <div class="page-screen-pad"></div>
</div>

<div class="page">
    <div class="hd">
        <div style="display:flex;align-items:center;">
            <?php if ($logoPath) : ?>
                <img src="<?= $logoPath ?>" class="hd-logo" alt="">
            <?php endif ?>
            <div>
                <div class="hd-name"><?= esc($schoolName) ?></div>
                <div class="hd-sub">Staff Profile Report</div>
            </div>
        </div>
        <div class="hd-right">
            <strong>Staff Profile</strong>
            Generated: <?= date('d M Y, h:i A') ?>
        </div>
    </div>

    <div class="ps">
        <?php if ($staffPic) : ?>
            <img src="<?= $staffPic ?>" class="ps-avatar" alt="">
        <?php else : ?>
            <div class="ps-initials"><?= $initials ?></div>
        <?php endif ?>
        <div>
            <div class="ps-name"><?= esc($staff['full_name']) ?></div>
            <div class="ps-emp"><?= esc($staff['emp_num']) ?></div>
            <div class="ps-dept"><?= esc($staff['desig_name']) ?> · <?= esc($staff['dept_name']) ?></div>
            <span class="badge-active"><i class="fas fa-check me-1"></i><?= esc($staff['status']) ?></span>
        </div>
    </div>

    <div class="body">
        <div class="row">
            <div class="col">
                <div class="sec-title">Personal Information</div>
                <table class="dt">
                    <tr><td>Father Name</td><td><?= esc($staff['father_name'] ?? '—') ?></td></tr>
                    <tr><td>Gender</td><td><?= esc($staff['gender']) ?></td></tr>
                    <tr><td>Date of Birth</td><td><?= esc($staff['date_birth'] ?? '—') ?></td></tr>
                    <tr><td>CNIC</td><td><?= esc($staff['cnic'] ?? '—') ?></td></tr>
                    <tr><td>Religion</td><td><?= esc($staff['religion']) ?></td></tr>
                    <tr><td>Phone</td><td><?= esc($staff['phone'] ?? '—') ?></td></tr>
                    <tr><td>WhatsApp</td><td><?= esc($staff['whatsapp_num'] ?? '—') ?></td></tr>
                    <tr><td>Email</td><td><?= esc($staff['email'] ?? '—') ?></td></tr>
                    <tr><td>City</td><td><?= esc($staff['city_name'] ?? '—') ?></td></tr>
                    <tr><td>Address</td><td><?= esc($staff['address'] ?? '—') ?></td></tr>
                </table>
            </div>
            <div class="col">
                <div class="sec-title">Employment Details</div>
                <table class="dt">
                    <tr><td>Joining Date</td><td><?= esc($staff['joining_date']) ?></td></tr>
                    <tr><td>Department</td><td><?= esc($staff['dept_name']) ?></td></tr>
                    <tr><td>Designation</td><td><?= esc($staff['desig_name']) ?></td></tr>
                    <tr><td>Qualification</td><td><?= esc($staff['qualification'] ?? '—') ?></td></tr>
                    <tr><td>Experience</td><td><?= esc($staff['experience'] ?? '—') ?></td></tr>
                </table>

                <div class="sec-title" style="margin-top:10px;">Salary & Bank</div>
                <table class="dt">
                    <tr><td>Basic Salary</td><td>Rs. <?= number_format($staff['basic_salary']) ?></td></tr>
                    <tr><td>Allowances</td><td>Rs. <?= number_format($staff['allowances']) ?></td></tr>
                    <tr><td>Deductions</td><td>Rs. <?= number_format($staff['deductions']) ?></td></tr>
                    <tr style="font-weight:bold;"><td>Net Salary</td><td>Rs. <?= number_format($staff['basic_salary'] + $staff['allowances'] - $staff['deductions']) ?></td></tr>
                    <tr><td>Bank Name</td><td><?= esc($staff['bank_name'] ?? '—') ?></td></tr>
                    <tr><td>Account #</td><td><?= esc($staff['bank_account'] ?? '—') ?></td></tr>
                </table>
            </div>
        </div>

        <?php if (! empty($leaves)) : ?>
        <div class="row">
            <div class="col">
                <div class="sec-title">Recent Leave History</div>
                <table class="dt">
                    <thead>
                        <tr style="background:#f8f8ff; font-weight:bold; font-size:8px;">
                            <td>Type</td>
                            <td>From</td>
                            <td>To</td>
                            <td>Days</td>
                            <td>Status</td>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($leaves, 0, 5) as $l) : ?>
                        <tr>
                            <td><?= esc($l['leave_name']) ?></td>
                            <td><?= esc($l['from_date']) ?></td>
                            <td><?= esc($l['to_date']) ?></td>
                            <td><?= esc($l['total_days']) ?></td>
                            <td><?= esc($l['status']) ?></td>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif ?>

        <div class="row">
            <div class="col">
                <div class="sec-title">Remarks</div>
                <p style="font-size:9.5px; color:#555;"><?= nl2br(esc($staff['remarks'] ?: 'No remarks recorded.')) ?></p>
            </div>
        </div>
    </div>

    <div class="sig-section">
        <?php if ($dir1Name || $dir1SigPath) : ?>
        <div class="sig-col">
            <?php if ($dir1SigPath) : ?>
                <img src="<?= $dir1SigPath ?>" class="sig-img" alt="">
            <?php else : ?>
                <div class="sig-line"></div>
            <?php endif ?>
            <div class="sig-label">Signature</div>
            <div class="sig-name"><?= esc($dir1Name) ?></div>
            <div class="sig-desig"><?= esc($dir1Desig ?: 'Director') ?></div>
        </div>
        <?php endif ?>

        <?php if ($prinName || $prinSigPath) : ?>
        <div class="sig-col">
            <?php if ($prinSigPath) : ?>
                <img src="<?= $prinSigPath ?>" class="sig-img" alt="">
            <?php else : ?>
                <div class="sig-line"></div>
            <?php endif ?>
            <div class="sig-label">Signature</div>
            <div class="sig-name"><?= esc($prinName) ?></div>
            <div class="sig-desig"><?= esc($prinDesig ?: 'Principal') ?></div>
        </div>
        <?php endif ?>

        <div class="sig-col">
            <div class="stamp-box">OFFICIAL<br>STAMP</div>
            <div class="sig-label">School Stamp</div>
        </div>
    </div>

    <div class="foot">
        <span><?= esc($schoolName) ?> — Confidential Staff Record</span>
        <span>Emp: <?= esc($staff['emp_num']) ?> | Printed: <?= date('d M Y') ?></span>
    </div>
</div>

<?php if ($autoPrint) : ?>
<script>window.onload = function() { setTimeout(function(){ window.print(); }, 500); }</script>
<?php endif ?>
</body>
</html>