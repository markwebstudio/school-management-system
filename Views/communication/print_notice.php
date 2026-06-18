<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notice — <?= esc($notice['notice_title']) ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif;}
body{background:#f0f0f0;font-size:10.5pt;}
.toolbar{background:#2e2b4a;padding:8px 18px;display:flex;align-items:center;gap:10px;}
.toolbar span{color:#fff;font-size:.84rem;flex:1;}
.btn-t{padding:5px 14px;border-radius:7px;font-size:.76rem;font-weight:600;cursor:pointer;border:none;}
.btn-back{background:rgba(255,255,255,.2);color:#fff;}
.btn-print{background:#696cff;color:#fff;}
.page{width:210mm;margin:16px auto;background:#fff;border-radius:8px;padding:20px 24px;box-shadow:0 2px 12px rgba(0,0,0,.1);}
.ph{display:flex;align-items:flex-start;justify-content:space-between;padding-bottom:10px;border-bottom:2.5px solid #2e2b4a;margin-bottom:14px;}
.school-name{font-size:13pt;font-weight:800;color:#2e2b4a;}
.school-sub{font-size:8pt;color:#666;}
<?php
$typeColors=['General'=>'#696cff','Urgent'=>'#ea5455','Holiday'=>'#28c76f','Exam'=>'#00cfe8','Fee'=>'#ff9f43','Event'=>'#8a84ff','Circular'=>'#2e2b4a','Other'=>'#8892a4'];
$c = $typeColors[$notice['notice_type']] ?? '#696cff';
?>
.type-badge{font-size:9pt;font-weight:700;padding:3px 14px;border-radius:20px;background:<?=$c?>18;color:<?=$c?>;border:1px solid <?=$c?>30;display:inline-block;}
.notice-title{font-size:15pt;font-weight:800;color:#2e2b4a;margin:10px 0 6px;}
.notice-meta{font-size:8.5pt;color:#888;margin-bottom:14px;}
.notice-body{font-size:11pt;color:#2e2b4a;line-height:1.9;white-space:pre-wrap;}
.sig-row{display:flex;justify-content:space-between;margin-top:24px;padding-top:12px;border-top:1px solid #eee;}
.sb{text-align:center;width:30%;}
.sl{border-top:1px solid #aaa;margin-bottom:3px;}
.sn{font-size:8.5pt;font-weight:700;}
@media print{.toolbar{display:none!important;}body{background:#fff;}.page{margin:0;box-shadow:none;border-radius:0;}}
</style>
</head>
<body>
<div class="toolbar">
    <button class="btn-t btn-back" onclick="history.back()">← Back</button>
    <span>Notice — <?=esc($notice['notice_title'])?></span>
    <button class="btn-t btn-print" onclick="window.print()">🖨 Print</button>
</div>
<div class="page">
    <div class="ph">
        <div>
            <?php if(!empty($school['schl_logo'])):?>
            <img src="<?=base_url('public/uploads/school/'.$school['schl_logo'])?>" style="height:38px;margin-bottom:3px;" alt=""><br>
            <?php endif?>
            <div class="school-name"><?=esc($school['schl_name']??'')?></div>
            <div class="school-sub"><?=esc($school['schl_address']??'')?></div>
        </div>
        <div style="text-align:right;">
            <div class="type-badge"><?=esc($notice['notice_type'])?></div>
            <div style="font-size:8pt;color:#888;margin-top:4px;">Date: <?=date('d M Y',strtotime($notice['created_at']))?></div>
            <?php if($notice['show_until']):?>
            <div style="font-size:8pt;color:#ea5455;">Valid Until: <?=date('d M Y',strtotime($notice['show_until']))?></div>
            <?php endif?>
        </div>
    </div>
    <?php if($notice['is_pinned']):?><div style="font-size:8pt;color:#ff9f43;font-weight:700;margin-bottom:4px;">📌 Pinned Notice</div><?php endif?>
    <div class="notice-title"><?=esc($notice['notice_title'])?></div>
    <div class="notice-meta">
        For: <strong><?=esc($notice['target_role'])?></strong> &nbsp;·&nbsp;
        Posted by: <?=esc($notice['created_by_name']??'Management')?> &nbsp;·&nbsp;
        <?=date('d M Y H:i',strtotime($notice['created_at']))?>
    </div>
    <div class="notice-body"><?=esc($notice['notice_body'])?></div>
    <div class="sig-row">
        <div class="sb"><div class="sl"></div><div class="sn">Prepared By</div></div>
        <div class="sb"><div class="sl"></div><div class="sn"><?=esc($school['dir1_name']??'Principal')?></div></div>
        <div class="sb"><div class="sl"></div><div class="sn">School Stamp</div></div>
    </div>
    <div style="font-size:7.5pt;color:#aaa;text-align:right;margin-top:8px;">
        <?=esc($school['schl_name']??'')?> ERP · Printed <?=date('d M Y, H:i')?>
    </div>
</div>
</body>
</html>