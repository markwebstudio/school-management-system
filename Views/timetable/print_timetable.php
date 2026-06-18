<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Timetable</title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif;}
body{background:#f0f0f0;font-size:9pt;}
.toolbar{background:#2e2b4a;padding:8px 18px;display:flex;align-items:center;gap:10px;}
.toolbar span{color:#fff;font-size:.84rem;flex:1;}
.btn-t{padding:5px 14px;border-radius:7px;font-size:.76rem;font-weight:600;cursor:pointer;border:none;}
.btn-back{background:rgba(255,255,255,.2);color:#fff;}
.btn-print{background:#696cff;color:#fff;}
.page{width:250mm;margin:16px auto;background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 12px rgba(0,0,0,.1);}
.ph{display:flex;align-items:flex-start;justify-content:space-between;padding-bottom:8px;border-bottom:2px solid #2e2b4a;margin-bottom:10px;}
.school-name{font-size:12pt;font-weight:800;color:#2e2b4a;}
.tt-title{text-align:right;}
.tt-badge{font-size:10pt;font-weight:800;color:#fff;background:linear-gradient(135deg,#696cff,#8a84ff);padding:3px 12px;border-radius:16px;display:inline-block;}
.tbl{width:100%;border-collapse:collapse;font-size:8pt;}
.tbl th{background:#2e2b4a;color:#fff;padding:5px 6px;text-align:center;font-size:7.5pt;}
.tbl td{padding:4px 6px;border:1px solid #eeeeff;text-align:center;vertical-align:middle;}
.day-col{background:#f8f8ff;font-weight:700;color:#696cff;text-align:left!important;padding-left:8px!important;}
.fs{background:#696cff08;border-radius:4px;padding:3px;}
.fs-sub{font-weight:700;color:#696cff;}
.fs-tch{color:#8892a4;font-size:7pt;}
.break-cell{background:#fffbf0;color:#aaa;font-size:7pt;}
@media print{.toolbar{display:none!important;}body{background:#fff;}.page{margin:0;box-shadow:none;width:100%;}}
</style>
</head>
<body>
<div class="toolbar">
    <button class="btn-t btn-back" onclick="history.back()">← Back</button>
    <span>Timetable — <?= esc(($classInfo['class_name']??'').' ('.($classInfo['sec_name']??')')) ?></span>
    <button class="btn-t btn-print" onclick="window.print()">🖨 Print</button>
</div>
<div class="page">
    <div class="ph">
        <div>
            <?php if(!empty($school['schl_logo'])):?>
            <img src="<?=base_url('public/uploads/school/'.$school['schl_logo'])?>" style="height:36px;margin-bottom:3px;" alt=""><br>
            <?php endif?>
            <div class="school-name"><?=esc($school['schl_name']??'')?></div>
            <div style="font-size:8pt;color:#666;"><?=esc($school['schl_address']??'')?></div>
        </div>
        <div class="tt-title">
            <div class="tt-badge">WEEKLY TIMETABLE</div>
            <div style="font-size:9pt;font-weight:700;color:#696cff;margin-top:4px;">
                <?=esc(($classInfo['class_name']??'').' ('.($classInfo['sec_name']??'').')')?>
            </div>
            <div style="font-size:8pt;color:#888;">Printed: <?=date('d M Y')?></div>
        </div>
    </div>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:80px;text-align:left;padding-left:8px;">Day</th>
                <?php foreach($periods as $p):?>
                <th><?=esc($p['period_name'])?><br><span style="font-size:6.5pt;opacity:.7;"><?=substr($p['start_time'],0,5)?>-<?=substr($p['end_time'],0,5)?></span></th>
                <?php endforeach?>
            </tr>
        </thead>
        <tbody>
            <?php foreach($days as $day):?>
            <tr>
                <td class="day-col"><?=$day?></td>
                <?php foreach($periods as $p):
                    $slot = $grid[$day][$p['period_id']] ?? null;
                    if($p['period_type'] !== 'Class'):?>
                <td class="break-cell"><?=esc($p['period_name'])?></td>
                <?php else:?>
                <td><?php if($slot):?>
                    <div class="fs">
                        <div class="fs-sub"><?=esc($slot['subject_name']??'')?></div>
                        <div class="fs-tch"><?=esc($slot['teacher_name']??'—')?></div>
                        <?php if(!empty($slot['room_num'])):?><div style="font-size:6.5pt;color:#aaa;"><?=esc($slot['room_num'])?></div><?php endif?>
                    </div>
                <?php else:?><span style="color:#ddd;">—</span><?php endif?></td>
                <?php endif?>
                <?php endforeach?>
            </tr>
            <?php endforeach?>
        </tbody>
    </table>
    <div style="font-size:7.5pt;color:#aaa;text-align:right;margin-top:8px;">
        <?=esc($school['schl_name']??'')?> ERP · Generated <?=date('d M Y, H:i')?>
    </div>
</div>
</body>
</html>