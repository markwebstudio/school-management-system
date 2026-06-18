<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Route List — <?= esc($route['route_name']) ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif;}
body{background:#f0f0f0;font-size:9.5pt;}
.toolbar{background:#2e2b4a;padding:8px 18px;display:flex;align-items:center;gap:10px;}
.toolbar span{color:#fff;font-size:.84rem;flex:1;}
.btn-t{padding:5px 14px;border-radius:7px;font-size:.76rem;font-weight:600;cursor:pointer;border:none;}
.btn-back{background:rgba(255,255,255,.2);color:#fff;}.btn-print{background:#696cff;color:#fff;}
.page{width:210mm;margin:16px auto;background:#fff;border-radius:8px;padding:16px 18px;box-shadow:0 2px 12px rgba(0,0,0,.1);}
.ph{display:flex;align-items:flex-start;justify-content:space-between;padding-bottom:8px;border-bottom:2.5px solid #2e2b4a;margin-bottom:12px;}
.school-name{font-size:12.5pt;font-weight:800;color:#2e2b4a;}.school-sub{font-size:8pt;color:#666;}
.rt-badge{font-size:10pt;font-weight:800;color:#fff;background:linear-gradient(135deg,#696cff,#8a84ff);padding:3px 12px;border-radius:16px;display:inline-block;}
.info-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:1px 12px;background:#f8f8ff;border-radius:8px;padding:8px 10px;margin:8px 0;}
.ir{font-size:8.5pt;padding:2px 0;border-bottom:1px dashed #f0f0f0;}
.il{font-weight:600;color:#666;}
.tbl{width:100%;border-collapse:collapse;font-size:8.5pt;margin-top:10px;}
.tbl th{background:#2e2b4a;color:#fff;padding:5px 7px;}
.tbl td{padding:4px 7px;border-bottom:1px solid #f0f0f0;vertical-align:middle;}
.tbl .stop-row{background:#f8f8ff;font-weight:700;color:#696cff;font-size:8pt;}
@media print{.toolbar{display:none!important;}body{background:#fff;}.page{margin:0;box-shadow:none;border-radius:0;}}
</style>
</head>
<body>
<div class="toolbar">
    <button class="btn-t btn-back" onclick="history.back()"><i class="fas fa-arrow-left me-1"></i>Back</button>
    <span>Route List — <?= esc($route['route_name']) ?></span>
    <button class="btn-t btn-print" onclick="window.print()">🖨 Print</button>
</div>
<div class="page">
    <div class="ph">
        <div>
            <?php if(!empty($school['schl_logo'])):?><img src="<?=base_url('public/uploads/school/'.$school['schl_logo'])?>" style="height:36px;margin-bottom:3px;" alt=""><br><?php endif?>
            <div class="school-name"><?=esc($school['schl_name']??'')?></div>
            <div class="school-sub"><?=esc($school['schl_address']??'')?></div>
        </div>
        <div style="text-align:right;">
            <div class="rt-badge"><i class="fas fa-bus me-1"></i>ROUTE LIST</div>
            <div style="font-size:9pt;font-weight:700;color:#696cff;margin-top:4px;"><?=esc($route['route_name'])?></div>
            <div style="font-size:8pt;color:#888;">Printed: <?=date('d M Y')?></div>
        </div>
    </div>
    <div class="info-grid">
        <div class="ir"><span class="il">Vehicle: </span><?=esc($route['vehicle_name']??'N/A')?> (<?=esc($route['reg_number']??'—')?>)</div>
        <div class="ir"><span class="il">Driver: </span><?=esc($route['driver_name']??'—')?></div>
        <div class="ir"><span class="il">Driver Phone: </span><?=esc($route['driver_phone']??'—')?></div>
        <div class="ir"><span class="il">Departure: </span><?=!empty($route['departure_time'])?substr($route['departure_time'],0,5):'—'?></div>
        <div class="ir"><span class="il">Arrival: </span><?=!empty($route['arrival_time'])?substr($route['arrival_time'],0,5):'—'?></div>
        <div class="ir"><span class="il">Return: </span><?=!empty($route['return_time'])?substr($route['return_time'],0,5):'—'?></div>
        <div class="ir"><span class="il">Capacity: </span><?=esc($route['capacity']??'—')?></div>
        <div class="ir"><span class="il">Students: </span><?=count($students)?></div>
        <div class="ir"><span class="il">Monthly Fee: </span>Rs. <?=number_format($route['monthly_fee']??0,0)?></div>
    </div>
    <table class="tbl">
        <thead><tr><th>#</th><th>Stop</th><th>Reg No.</th><th>Student Name</th><th>Class</th><th>Father</th><th>Phone</th><th>Type</th><th>Fee</th></tr></thead>
        <tbody>
            <?php
            $currentStop='';$i=1;
            foreach($students as $s):
                if($s['stop_name']!==$currentStop):
                    $currentStop=$s['stop_name'];
                    if($currentStop):?>
            <tr class="stop-row"><td colspan="9">📍 <?=esc($currentStop)?></td></tr>
                    <?php endif; endif;?>
            <tr>
                <td><?=$i++?></td>
                <td style="font-size:.76rem;color:#8892a4;"><?=esc($s['stop_name']??'—')?></td>
                <td><?=esc($s['reg_num'])?></td>
                <td class="fw-semibold"><?=esc($s['student_name'])?></td>
                <td style="font-size:.78rem;"><?=esc($s['class_name']??'').($s['sec_name']?' ('.$s['sec_name'].')':'')?></td>
                <td style="font-size:.78rem;"><?=esc($s['father_name']??'—')?></td>
                <td style="font-size:.78rem;"><?=esc($s['fath_num']??'—')?></td>
                <td><span style="font-size:.7rem;padding:1px 6px;border-radius:8px;background:#696cff18;color:#696cff;font-weight:700;"><?=esc($s['transport_type'])?></span></td>
                <td style="font-size:.78rem;">Rs.<?=number_format($s['monthly_fee']??0,0)?></td>
            </tr>
            <?php endforeach?>
        </tbody>
        <tfoot>
            <tr style="background:#f8f8ff;font-weight:800;border-top:2px solid #696cff;">
                <td colspan="8" style="text-align:right;">Total Monthly Revenue:</td>
                <td style="color:#696cff;">Rs.<?=number_format(array_sum(array_column($students,'monthly_fee')),0)?></td>
            </tr>
        </tfoot>
    </table>
    <div style="font-size:7.5pt;color:#aaa;text-align:right;margin-top:8px;"><?=esc($school['schl_name']??'')?> ERP · <?=date('d M Y, H:i')?></div>
</div>
</body>
</html>