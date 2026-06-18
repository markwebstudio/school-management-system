<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher Timetable — <?= esc($teacher['full_name'] ?? '') ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Tahoma,Arial,sans-serif;}
body{background:#eef0f5;font-size:9pt;color:#333;}

/* ── Toolbar ── */
.toolbar{
    background:linear-gradient(135deg,#2e2b4a,#3d3870);
    padding:10px 20px;display:flex;align-items:center;gap:10px;
    position:sticky;top:0;z-index:100;box-shadow:0 2px 8px rgba(0,0,0,.2);
}
.toolbar-title{color:#fff;font-size:.85rem;font-weight:600;flex:1;letter-spacing:.02em;}
.btn-t{
    padding:6px 18px;border-radius:8px;
    font-size:.76rem;font-weight:700;cursor:pointer;border:none;
    letter-spacing:.03em;transition:all .15s;
}
.btn-back {background:rgba(255,255,255,.15);color:#fff;}
.btn-print{background:#696cff;color:#fff;box-shadow:0 2px 8px rgba(105,108,255,.4);}
.btn-back:hover {background:rgba(255,255,255,.25);}
.btn-print:hover{background:#5a5de8;transform:translateY(-1px);}

/* ── Page wrapper ── */
.page-wrap{width:270mm;margin:20px auto;}

/* ── Page card ── */
.page{
    background:#fff;border-radius:10px;
    box-shadow:0 4px 24px rgba(0,0,0,.10);
    overflow:hidden;
}

/* ── Header band ── */
.hdr-band{
    background:linear-gradient(135deg,#2e2b4a 0%,#3d3870 60%,#696cff 100%);
    padding:18px 22px;display:flex;align-items:center;gap:20px;
}
.hdr-logo-wrap{
    width:70px;height:70px;border-radius:10px;
    background:rgba(255,255,255,.15);
    display:flex;align-items:center;justify-content:center;
    overflow:hidden;flex-shrink:0;
}
.hdr-logo-wrap img{width:100%;height:100%;object-fit:contain;}
.hdr-logo-placeholder{color:rgba(255,255,255,.4);font-size:1.6rem;}
.hdr-school{flex:1;}
.hdr-school-name{font-size:14pt;font-weight:800;color:#fff;line-height:1.2;letter-spacing:-.01em;}
.hdr-school-addr{font-size:8pt;color:rgba(255,255,255,.75);margin-top:3px;line-height:1.5;}
.hdr-school-phone{font-size:8pt;color:rgba(255,255,255,.85);margin-top:2px;}
.hdr-right{text-align:right;flex-shrink:0;}
.hdr-badge{
    font-size:9pt;font-weight:800;color:#2e2b4a;letter-spacing:.08em;
    background:#fff;padding:5px 16px;border-radius:20px;
    display:inline-block;box-shadow:0 2px 8px rgba(0,0,0,.15);
}
.hdr-teacher{font-size:10pt;font-weight:700;color:#fff;margin-top:8px;}
.hdr-emp{font-size:7.5pt;color:rgba(255,255,255,.7);margin-top:2px;}
.hdr-date{font-size:7pt;color:rgba(255,255,255,.55);margin-top:4px;}

/* ── Summary pills ── */
.summary-bar{
    display:flex;gap:0;border-bottom:1px solid #eef0f8;
    background:#f9faff;
}
.sum-item{
    flex:1;padding:10px 16px;text-align:center;
    border-right:1px solid #eef0f8;
}
.sum-item:last-child{border-right:none;}
.sum-val{font-size:16pt;font-weight:800;line-height:1;}
.sum-lbl{font-size:7pt;color:#8892a4;margin-top:3px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;}
.sum-purple .sum-val{color:#696cff;}
.sum-green  .sum-val{color:#28c76f;}
.sum-orange .sum-val{color:#ff9f43;}

/* ── Table ── */
.tbl-wrap{padding:0;}
.tbl{width:100%;border-collapse:collapse;font-size:8pt;}
.tbl thead tr th{
    background:#2e2b4a;color:#fff;
    padding:8px 8px;text-align:center;font-size:7.5pt;
    font-weight:700;letter-spacing:.03em;border:none;
}
.tbl thead tr th.day-hdr{
    text-align:left;padding-left:14px;width:80px;
    background:#252241;
}
.tbl tbody tr:nth-child(even){background:#fafbff;}
.tbl tbody tr:hover{background:#f5f6ff;}
.tbl td{
    padding:7px 7px;border:1px solid #eeeeff;
    text-align:center;vertical-align:middle;
}
.day-col{
    background:#f0f1ff !important;font-weight:700;color:#696cff;
    text-align:left !important;padding-left:14px !important;
    font-size:8pt;border-right:2px solid #696cff20 !important;
}
.free-cell{color:#d0d4e8;font-size:8pt;}

/* ── Slot card ── */
.slot{
    background:linear-gradient(135deg,#696cff0d,#696cff18);

    border-radius:6px;padding:5px 6px;
    border:1px solid #696cff25;
}
.slot-sub{font-weight:700;color:#696cff;font-size:8pt;line-height:1.2;}
.slot-cls{
    color:#28c76f;font-size:7pt;font-weight:600;
    margin-top:3px;
    background:#28c76f12;border-radius:10px;
    padding:1px 6px;display:inline-block;
}
.slot-room{color:#aaa;font-size:6.5pt;margin-top:2px;}

/* ── Footer ── */
.page-footer{
    background:#f9faff;border-top:1px solid #eef0f8;
    padding:8px 18px;
    display:flex;align-items:center;justify-content:space-between;
}
.pf-left{font-size:7pt;color:#aaa;}
.pf-right{font-size:7pt;color:#aaa;}

/* ── No timetable ── */
.no-tt{
    text-align:center;padding:50px 0;
    background:#fafbff;
}
.no-tt-icon{font-size:2.5rem;margin-bottom:10px;opacity:.3;}
.no-tt-text{color:#bbb;font-size:10pt;}

/* ── Print ── */
@media print{
    .toolbar{display:none!important;}
    body{background:#fff;}
    .page-wrap{width:100%;margin:0;}
    .page{border-radius:0;box-shadow:none;}
    .tbl tbody tr:hover{background:inherit;}
}
</style>
</head>
<body>

<!-- Toolbar (screen only) -->
<div class="toolbar">
    <button class="btn-t btn-back" onclick="history.back()">← Back</button>
    <span class="toolbar-title">
        Teacher Timetable &mdash; <?= esc($teacher['full_name'] ?? '') ?>
        <?php if (!empty($teacher['emp_num'])): ?>(<?= esc($teacher['emp_num']) ?>)<?php endif ?>
    </span>
    <button class="btn-t btn-print" onclick="window.print()">🖨&nbsp; Print / Save PDF</button>
</div>

<div class="page-wrap">
<div class="page">

    <!-- Header Band -->
    <div class="hdr-band">
        <!-- Logo -->
        <div class="hdr-logo-wrap">
            <?php if (!empty($school['schl_logo'])): ?>
            <img src="<?= base_url('public/uploads/logo/' . $school['schl_logo']) ?>" alt="School Logo">
            <?php else: ?>
            <span class="hdr-logo-placeholder">🏫</span>
            <?php endif ?>
        </div>

        <!-- School Info -->
        <div class="hdr-school">
            <div class="hdr-school-name"><?= esc($school['schl_name'] ?? 'School Name') ?></div>
            <?php if (!empty($school['schl_address'])): ?>
            <div class="hdr-school-addr">📍 <?= esc($school['schl_address']) ?></div>
            <?php endif ?>
            <?php if (!empty($school['schl_cont_primary'])): ?>
            <div class="hdr-school-phone">📞 <?= esc($school['schl_cont_primary']) ?>
                <?php if (!empty($school['schl_cont_second'])): ?>
                &nbsp;|&nbsp; <?= esc($school['schl_cont_second']) ?>
                <?php endif ?>
            </div>
            <?php endif ?>
            <?php if (!empty($school['schl_email'])): ?>
            <div class="hdr-school-addr">✉ <?= esc($school['schl_email']) ?></div>
            <?php endif ?>
        </div>

        <!-- Right: Badge + Teacher -->
        <div class="hdr-right">
            <div class="hdr-badge">TEACHER TIMETABLE</div>
            <div class="hdr-teacher"><?= esc($teacher['full_name'] ?? '') ?></div>
            <?php if (!empty($teacher['emp_num'])): ?>
            <div class="hdr-emp">Employee # <?= esc($teacher['emp_num']) ?></div>
            <?php endif ?>
            <div class="hdr-date">Printed: <?= date('d M Y, H:i') ?></div>
        </div>
    </div>

    <?php if (empty($slots)): ?>
    <!-- No timetable state -->
    <div class="no-tt">
        <div class="no-tt-icon">📅</div>
        <div class="no-tt-text">No timetable has been assigned to this teacher yet.</div>
    </div>

    <?php else:
        $uniqSubjects = array_unique(array_filter(array_column($slots, 'subject_name')));
        $uniqClasses  = array_unique(array_filter(array_map(fn($s) => trim(($s['class_name'] ?? '') . ($s['sec_name'] ?? '')), $slots)));
    ?>

    <!-- Summary Bar -->
    <div class="summary-bar">
        <div class="sum-item sum-purple">
            <div class="sum-val"><?= count($slots) ?></div>
            <div class="sum-lbl">Periods / Week</div>
        </div>
        <div class="sum-item sum-green">
            <div class="sum-val"><?= count($uniqSubjects) ?></div>
            <div class="sum-lbl">Subjects</div>
        </div>
        <div class="sum-item sum-orange">
            <div class="sum-val"><?= count($uniqClasses) ?></div>
            <div class="sum-lbl">Classes</div>
        </div>
    </div>

    <!-- Timetable Grid -->
    <div class="tbl-wrap">
    <table class="tbl">
        <thead>
            <tr>
                <th class="day-hdr">Day</th>
                <?php foreach ($periods as $p): ?>
                <th>
                    <?= esc($p['period_name']) ?>
                    <br><span style="font-size:6.5pt;font-weight:400;opacity:.75;">
                        <?= substr($p['start_time'], 0, 5) ?>–<?= substr($p['end_time'], 0, 5) ?>
                    </span>
                </th>
                <?php endforeach ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($days as $day): ?>
            <tr>
                <td class="day-col"><?= $day ?></td>
                <?php foreach ($periods as $p):
                    $slot = $grid[$day][$p['period_id']] ?? null;
                ?>
                <td>
                    <?php if ($slot): ?>
                    <div class="slot">
                        <div class="slot-sub"><?= esc($slot['subject_name'] ?? '—') ?></div>
                        <div class="slot-cls">
                            <?= esc($slot['class_name'] ?? '') ?>
                            <?php if (!empty($slot['sec_name'])): ?>(<?= esc($slot['sec_name']) ?>)<?php endif ?>
                        </div>
                        <?php if (!empty($slot['room_num'])): ?>
                        <div class="slot-room">Room: <?= esc($slot['room_num']) ?></div>
                        <?php endif ?>
                    </div>
                    <?php else: ?>
                    <span class="free-cell">—</span>
                    <?php endif ?>
                </td>
                <?php endforeach ?>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    </div>

    <?php endif ?>

    <!-- Page Footer -->
    <div class="page-footer">
        <span class="pf-left"><?= esc($school['schl_name'] ?? '') ?> &mdash; School ERP</span>
        <span class="pf-right">Generated: <?= date('d M Y, H:i') ?></span>
    </div>

</div><!-- .page -->
</div><!-- .page-wrap -->

</body>
</html>