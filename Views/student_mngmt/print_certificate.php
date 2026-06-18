<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= esc($cert['cert_type']) ?> — <?= esc($cert['cert_number']) ?></title>
    <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Times New Roman', serif; background: #f0f0f0; color: #1a1a1a; }

    .no-print { background: #2e2b4a; padding: 10px 20px; display: flex; align-items: center; gap: 12px; }
    .no-print a, .no-print button {
        padding: 6px 16px; border-radius: 6px; font-size: .82rem;
        cursor: pointer; border: none; font-family: sans-serif;
    }
    .btn-back    { background: #888; color: #fff; text-decoration: none; }
    .btn-print   { background: #696cff; color: #fff; }

    .page {
        width: 210mm; min-height: 297mm;
        margin: 20px auto; background: #fff;
        padding: 20mm 20mm 15mm; position: relative;
    }

    /* Border */
    .page::before {
        content: '';
        position: absolute; top: 8mm; left: 8mm; right: 8mm; bottom: 8mm;
        border: 2px solid #2e2b4a; pointer-events: none;
    }
    .page::after {
        content: '';
        position: absolute; top: 10mm; left: 10mm; right: 10mm; bottom: 10mm;
        border: 1px solid #b8b8d0; pointer-events: none;
    }

    /* Header */
    .cert-header { text-align: center; border-bottom: 2px solid #2e2b4a; padding-bottom: 12px; margin-bottom: 16px; }
    .school-name { font-size: 22pt; font-weight: bold; color: #2e2b4a; }
    .school-sub  { font-size: 11pt; color: #555; margin: 3px 0; }
    .cert-title  {
        display: inline-block;
        background: #2e2b4a; color: #fff;
        font-size: 14pt; font-weight: bold;
        padding: 6px 30px; border-radius: 30px;
        margin: 12px 0 4px;
        letter-spacing: .08em;
    }
    .cert-number { font-size: 10pt; color: #696cff; font-weight: bold; margin-top: 4px; }

    /* Body */
    .cert-body  { line-height: 2; font-size: 12pt; text-align: justify; }
    .cert-body p { margin-bottom: 12px; }
    .blank { display: inline-block; border-bottom: 1px solid #333; min-width: 120px; text-align: center; font-weight: bold; padding: 0 4px; }
    .blank-long { min-width: 220px; }

    /* Info table */
    .info-table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 11pt; }
    .info-table td { padding: 6px 10px; border: 1px solid #ddd; vertical-align: top; }
    .info-table td:first-child { font-weight: bold; background: #f8f8ff; width: 200px; }

    /* Signatures */
    .sig-row { display: flex; justify-content: space-between; margin-top: 30mm; }
    .sig-box  { text-align: center; width: 40%; }
    .sig-line { border-top: 1px solid #333; margin-bottom: 6px; }
    .sig-name { font-size: 10pt; font-weight: bold; }
    .sig-role { font-size: 9pt; color: #555; }

    /* Stamp area */
    .stamp-area {
        position: absolute; bottom: 35mm; right: 25mm;
        width: 80px; height: 80px;
        border: 2px dashed #999; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 8pt; color: #999; text-align: center; line-height: 1.3;
    }

    @media print {
        .no-print { display: none !important; }
        body { background: #fff; }
        .page { margin: 0; padding: 15mm; width: 100%; min-height: auto; }
    }
    </style>
</head>
<body>

<div class="no-print">
    <a href="javascript:history.back()" class="btn-back">← Back</a>
    <span style="color:#fff;font-size:.84rem;flex:1;">
        <?= esc($cert['cert_type']) ?> — <?= esc($cert['cert_number']) ?>
    </span>
    <button onclick="window.print()" class="btn-print">🖨 Print Certificate</button>
</div>

<div class="page">

    <!-- Header -->
    <div class="cert-header">
        <?php if (!empty($school['schl_logo'])): ?>
        <img src="<?= base_url('public/uploads/school/' . $school['schl_logo']) ?>"
             style="height:60px;margin-bottom:6px;" alt="">
        <br>
        <?php endif ?>
        <div class="school-name"><?= esc($school['schl_name'] ?? 'School Name') ?></div>
        <div class="school-sub">
            <?= esc($school['schl_address'] ?? '') ?>
            <?php if (!empty($school['schl_cont_primary'])): ?>
             · Tel: <?= esc($school['schl_cont_primary']) ?>
            <?php endif ?>
        </div>
        <div class="cert-title"><?= esc($cert['cert_type']) ?></div>
        <div class="cert-number">Certificate No.: <?= esc($cert['cert_number']) ?></div>
    </div>

    <!-- Date -->
    <div style="text-align:right;font-size:11pt;margin-bottom:14px;">
        Date: <strong><?= date('d F Y', strtotime($cert['issue_date'])) ?></strong>
    </div>

    <!-- Certificate body based on type -->
    <?php if ($cert['cert_type'] === 'Transfer Certificate'): ?>
    <div class="cert-body">
        <p>This is to certify that <span class="blank blank-long"><?= esc($cert['student_name']) ?></span>
        son/daughter of <span class="blank blank-long"><?= esc($cert['father_name']) ?></span>
        bearing Registration No. <span class="blank"><?= esc($cert['reg_num']) ?></span>
        was a student of this institution in Class <span class="blank"><?= esc($cert['class_name'] ?? '—') ?></span>.</p>

        <p>He/She was admitted on <span class="blank"><?= $cert['admisn_date'] ? date('d M Y', strtotime($cert['admisn_date'])) : '—' ?></span>
        and left the school on <span class="blank"><?= $cert['disch_date'] && $cert['disch_date'] !== '0000-00-00' ? date('d M Y', strtotime($cert['disch_date'])) : date('d M Y', strtotime($cert['issue_date'])) ?></span>.</p>

        <p>During his/her stay at this institution, his/her conduct and character were <span class="blank">Good</span>.</p>

        <?php if (!empty($cert['reason'])): ?>
        <p>Reason for leaving: <span class="blank blank-long"><?= esc($cert['reason']) ?></span></p>
        <?php endif ?>

        <p>This certificate is issued on request and for such legitimate purpose as it may serve.</p>
    </div>

    <?php elseif ($cert['cert_type'] === 'Character Certificate'): ?>
    <div class="cert-body">
        <p>This is to certify that <span class="blank blank-long"><?= esc($cert['student_name']) ?></span>
        son/daughter of <span class="blank blank-long"><?= esc($cert['father_name']) ?></span>
        bearing Registration No. <span class="blank"><?= esc($cert['reg_num']) ?></span>
        is/was a student of this institution in Class <span class="blank"><?= esc($cert['class_name'] ?? '—') ?></span>.</p>

        <p>During his/her period of study at this institution, his/her character and conduct were found to be
        <span class="blank">Excellent</span>. He/She was a sincere, hardworking and honest student.</p>

        <p>This character certificate is issued on the request of the student and on the basis of the school records.</p>
    </div>

    <?php elseif ($cert['cert_type'] === 'Bonafide Certificate'): ?>
    <div class="cert-body">
        <p>This is to certify that <span class="blank blank-long"><?= esc($cert['student_name']) ?></span>
        son/daughter of <span class="blank blank-long"><?= esc($cert['father_name']) ?></span>
        bearing Registration No. <span class="blank"><?= esc($cert['reg_num']) ?></span>
        is a <em>bonafide</em> student of this institution, currently studying in Class
        <span class="blank"><?= esc($cert['class_name'] ?? '—') ?></span>.</p>

        <p>He/She was admitted on <span class="blank"><?= $cert['admisn_date'] ? date('d M Y', strtotime($cert['admisn_date'])) : '—' ?></span>
        and is currently enrolled in the academic session.</p>

        <p>This certificate is issued for the purpose of <?= esc($cert['reason'] ?: 'obtaining scholarship / official requirement') ?>.</p>
    </div>

    <?php else: ?>
    <div class="cert-body">
        <p>This is to certify that <span class="blank blank-long"><?= esc($cert['student_name']) ?></span>
        son/daughter of <span class="blank blank-long"><?= esc($cert['father_name']) ?></span>

        bearing Registration No. <span class="blank"><?= esc($cert['reg_num']) ?></span>
        is/was a student of this institution in Class <span class="blank"><?= esc($cert['class_name'] ?? '—') ?></span>.</p>

        <?php if (!empty($cert['remarks'])): ?>
        <p><?= nl2br(esc($cert['remarks'])) ?></p>
        <?php endif ?>

        <p>This certificate is issued on request.</p>
    </div>
    <?php endif ?>

    <!-- Remarks -->
    <?php if (!empty($cert['remarks']) && $cert['cert_type'] !== 'Other'): ?>
    <div style="margin-top:12px;font-size:10pt;color:#555;">
        <strong>Remarks:</strong> <?= esc($cert['remarks']) ?>
    </div>
    <?php endif ?>

    <!-- Stamp area -->
    <div class="stamp-area">Official<br>Stamp</div>

    <!-- Signatures -->
    <div class="sig-row">
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-name">Class Teacher</div>
            <div class="sig-role"><?= esc($school['schl_name'] ?? '') ?></div>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-name"><?= esc($cert['issued_by_name'] ?? 'Principal') ?></div>
            <div class="sig-role">Principal / Issuing Authority</div>
            <div class="sig-role"><?= esc($school['schl_name'] ?? '') ?></div>
        </div>
    </div>

</div><!-- /page -->

</body>
</html>