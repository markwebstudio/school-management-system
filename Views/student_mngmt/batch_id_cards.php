<?php
$mode = service('request')->getGet('mode') ?? 'color';
$isBW = ($mode === 'bw');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Batch ID Cards (<?= count($students) ?>)</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;600&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
:root{-webkit-print-color-adjust:exact;print-color-adjust:exact;}
html{font-family:'DM Sans',sans-serif;background:#f0f0f8;}
@page{size:A4;margin:6mm;}
@media print{
    html{background:#fff;}
    .toolbar,.no-print{display:none!important;}
    .batch-page{padding:0;}
    .cards-page-grid{gap:4mm;}
    .mini-card{box-shadow:none!important;border:1px solid #ddd;}
}
.toolbar{
    position:fixed;top:0;left:0;right:0;z-index:99;
    background:#fff;border-bottom:2px solid #4f46e5;
    padding:8px 24px;display:flex;align-items:center;gap:10px;
    box-shadow:0 2px 12px rgba(79,70,229,.12);
}
.tb-title{font-family:'Syne',sans-serif;font-weight:700;font-size:13px;margin-right:auto;}
.tb-btn{display:inline-flex;align-items:center;gap:5px;padding:7px 16px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;border:none;text-decoration:none;}
.btn-print{background:#4f46e5;color:#fff;}
.btn-back{background:#f1f0fe;color:#4f46e5;border:1.5px solid #dddcfe;}

.batch-page{padding:64px 16px 24px;}
.batch-hint{text-align:center;font-size:.78rem;color:#8892a4;margin-bottom:16px;}

/* Grid: 2 cards per row on A4 portrait */
.cards-page-grid{
    display:grid;
    grid-template-columns:repeat(2, 85.6mm);
    gap:8mm;
    justify-content:center;
}
/* Mini portrait card */
.mini-card{
    width:85.6mm;height:54mm;
    border-radius:10px;overflow:hidden;position:relative;
    box-shadow:<?= $isBW?'0 3px 10px rgba(0,0,0,.15)':'0 12px 32px rgba(15,15,35,.25)' ?>;
}
.mc-bg{
    position:absolute;inset:0;z-index:0;
    background:<?= $isBW?'linear-gradient(145deg,#1a1a1a,#2d2d2d)':"linear-gradient(145deg,#0f0c29,#302b63,#24243e)" ?>;
}
.mc-stripe{position:absolute;top:0;left:0;right:0;height:3px;z-index:4;
    background:<?= $isBW?'linear-gradient(90deg,#555,#888,#555)':"linear-gradient(90deg,#4f46e5,#f59e0b,#ec4899)" ?>;}
.mc-school{position:absolute;top:3px;left:0;right:0;padding:5px 10px;display:flex;align-items:center;gap:6px;z-index:3;}
.mc-sname{font-family:'Syne',sans-serif;font-size:7.5px;font-weight:700;color:#fff;letter-spacing:.03em;}
.mc-ssub{font-size:5.5px;color:rgba(255,255,255,.45);letter-spacing:.07em;}
.mc-photo{position:absolute;left:10px;top:38px;z-index:3;}
.mc-frame{width:52px;height:62px;border-radius:7px;overflow:hidden;border:2px solid rgba(255,255,255,.18);box-shadow:0 3px 12px rgba(0,0,0,.35);}
.mc-photo-img{width:100%;height:100%;object-fit:cover;}
.mc-initials{width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:<?= $isBW?'rgba(255,255,255,.1)':"linear-gradient(135deg,rgba(99,102,241,.6),rgba(245,158,11,.4))" ?>;font-family:'Syne',sans-serif;font-size:18px;font-weight:900;color:#fff;}
.mc-info{position:absolute;left:74px;top:38px;right:8px;z-index:3;}
.mc-name{font-family:'Syne',sans-serif;font-size:11px;font-weight:800;color:#fff;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.mc-ctag{display:inline-flex;align-items:center;background:<?= $isBW?'rgba(255,255,255,.1)':"rgba(99,102,241,.3)" ?>;border:1px solid <?= $isBW?'rgba(255,255,255,.2)':"rgba(99,102,241,.5)" ?>;color:rgba(255,255,255,.9);padding:1.5px 6px;border-radius:16px;font-size:6px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;margin-top:3px;}
.mc-id{font-family:'Syne',sans-serif;font-size:8px;font-weight:800;color:<?= $isBW?'rgba(255,255,255,.5)':"#f59e0b" ?>;margin-top:4px;letter-spacing:.04em;}
.mc-foot{position:absolute;bottom:0;left:0;right:0;padding:5px 10px;background:rgba(0,0,0,.38);backdrop-filter:blur(3px);display:flex;align-items:center;justify-content:space-between;z-index:3;border-top:1px solid rgba(255,255,255,.07);}
.mc-fl{font-size:5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.4);margin-bottom:1px;}
.mc-fv{font-size:6.5px;font-weight:600;color:rgba(255,255,255,.85);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.mc-field{flex:1;border-right:1px solid rgba(255,255,255,.09);padding-right:6px;margin-right:6px;}
.mc-field:last-child{border-right:none;padding-right:0;margin-right:0;}
.mc-barcode-area{flex-shrink:0;}
</style>
</head>
<body>

<div class="toolbar no-print">
    <a href="javascript:history.back()" class="tb-btn btn-back">← Back</a>
    <span class="tb-title">
        Batch Print — <?= count($students) ?> Card(s) —
        <?= $isBW ? '⬛ B&W Mode' : '🎨 Color Mode' ?>
    </span>
    <a href="?mode=<?= $isBW ? 'color' : 'bw' ?>&ids=<?= service('request')->getGet('ids') ?>"
       class="tb-btn" style="background:#6b7280;color:#fff;">
        <?= $isBW ? '🎨 Switch to Color' : '⬛ Switch to B&W' ?>
    </a>
    <button onclick="window.print()" class="tb-btn btn-print">🖨 Print All</button>
</div>

<div class="batch-page">
    <div class="batch-hint no-print">
        <?= count($students) ?> cards below · <?= $isBW ? 'B&W mode' : 'Color mode' ?> ·
        Use <strong>Print All</strong> to send to printer
    </div>

    <div class="cards-page-grid">
        <?php foreach ($students as $i => $d):
            $s       = $d['student'];
            $pic     = function(string $folder, ?string $file): string {
                if (empty($file)) return '';
                $abs = FCPATH . 'public/uploads/' . $folder . '/' . $file;
                return file_exists($abs) ? base_url('public/uploads/' . $folder . '/' . $file) : '';
            };
            $sPic    = $pic('student', $s['student_pic'] ?? '');
            $padId   = $d['studentIdPadded'];
            $bv      = $d['barcodeValue'];
            $init    = strtoupper(implode('', array_map(fn($w)=>$w[0],
                           array_slice(array_filter(explode(' ', trim($s['student_name']))), 0, 2))));
            $admDate = !empty($s['admisn_date']) ? date('d M Y', strtotime($s['admisn_date'])) : '—';
        ?>
        <div class="mini-card">
            <div class="mc-bg"></div>
            <div class="mc-stripe"></div>
            <div class="mc-school">
                <div>
                    <div class="mc-sname"><?= esc($d['schoolName']) ?></div>
                    <div class="mc-ssub"><?= !empty($d['schoolAbbr']) ? esc(strtoupper($d['schoolAbbr'])).'  ·  ' : '' ?>ID CARD</div>
                </div>
            </div>
            <div class="mc-photo">
                <div class="mc-frame">
                    <?php if($sPic): ?>
                        <img src="<?=$sPic?>" class="mc-photo-img" alt="">
                    <?php else: ?>
                        <div class="mc-initials"><?=$init?></div>
                    <?php endif ?>
                </div>
            </div>
            <div class="mc-info">
                <div class="mc-name"><?=esc($s['student_name'])?></div>
                <div class="mc-ctag"><?=esc($d['className'])?></div>
                <div class="mc-id">#<?=$padId?></div>
            </div>
            <div class="mc-foot">
                <div class="mc-field">
                    <div class="mc-fl">Reg. No.</div>
                    <div class="mc-fv"><?=esc($s['reg_num'])?></div>
                </div>
                <div class="mc-field">
                    <div class="mc-fl">Father</div>
                    <div class="mc-fv"><?=esc($s['father_name']??'—')?></div>
                </div>
                <div class="mc-field">
                    <div class="mc-fl">Contact</div>
                    <div class="mc-fv"><?=esc(!empty($d['schoolPhone']) ? $d['schoolPhone'] : (!empty($d['schoolPhone2']) ? $d['schoolPhone2'] : ($s['fath_num'] ?? '—')))?></div>
                </div>
                <div class="mc-barcode-area">
                    <svg class="batch-bc" data-val="<?=esc($bv)?>" style="height:22px;max-width:70px;"></svg>
                </div>
            </div>
        </div>
        <?php endforeach ?>
    </div>
</div>

<script>
window.addEventListener('load', function () {
    document.querySelectorAll('.batch-bc').forEach(el => {
        try {
            JsBarcode(el, el.dataset.val, {
                format:'CODE128', lineColor:'#ffffff',
                width:1.1, height:18, displayValue:false, margin:0,
            });
        } catch(e) {}
    });
});
</script>
</body>
</html>