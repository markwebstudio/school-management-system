<?php
$mode  = service('request')->getGet('mode') ?? 'color';
$isBW  = ($mode === 'bw');

function cardImg(string $folder, ?string $file): string {
    if (empty($file)) return '';
    $abs = FCPATH . 'public/uploads/' . $folder . '/' . $file;
    return file_exists($abs) ? base_url('public/uploads/' . $folder . '/' . $file) : '';
}

$studentPic = cardImg('student', $student['student_pic'] ?? '');
$logoSrc    = cardImg('logo',    $schoolLogo ?? '');

// ── School contact info from school_regist table ──────────────────────────────
// schoolPhone  = schl_cont_primary  (Primary Contact from School Registration)
// schoolPhone2 = schl_cont_second   (Secondary Contact)
// schoolAddr   = schl_address       (School Address)
// schoolCity   = city_name of school
// schoolEmail  = schl_email
// schoolAbbr   = schl_abbr
$displayPhone   = ! empty($schoolPhone)    ? $schoolPhone    : (! empty($schoolPhone2) ? $schoolPhone2 : 'N/A');
$displayAddr    = trim(($schoolAddr ?? '') . ($schoolCity ? ', ' . $schoolCity : ''));
$displayAddr    = $displayAddr ?: 'N/A';
$displayEmail   = $schoolEmail ?? '';
$displayAbbr    = $schoolAbbr  ?? '';

$initials = strtoupper(implode('', array_map(fn($w)=>$w[0],
    array_slice(array_filter(explode(' ', trim($student['student_name']))), 0, 2))));

$padId       = $studentIdPadded  ?? str_pad($student['student_id'], 6, '0', STR_PAD_LEFT);
$barcodeVal  = $barcodeValue     ?? 'STU-' . $padId;
$isActive    = $student['st_status'] == 1;
$isMale      = $student['gender_id'] == 1;
$genderColor = $isBW ? '#555' : ($isMale ? '#3b82f6' : '#ec4899');
$dob         = ! empty($student['date_birth'])  ? date('d M Y', strtotime($student['date_birth']))  : '—';
$admDate     = ! empty($student['admisn_date']) ? date('d M Y', strtotime($student['admisn_date'])) : '—';

// Color variables — swap all to grayscale when BW mode
$c = $isBW ? [
    'dark'    => '#1a1a1a',
    'mid'     => '#555',
    'light'   => '#888',
    'ink'     => '#0b0f1a',
    'bg'      => '#f4f4f4',
    'accent'  => '#333',
    'gold'    => '#666',
    'success' => '#444',
    'danger'  => '#666',
    'band'    => '#333',
    'grad1'   => '#222',
    'grad2'   => '#444',
    'grad3'   => '#333',
    'text_on_dark' => 'rgba(255,255,255,.85)',
    'muted_on_dark'=> 'rgba(255,255,255,.45)',
] : [
    'dark'    => '#0f0c29',
    'mid'     => '#302b63',
    'light'   => '#24243e',
    'ink'     => '#0b0f1a',
    'bg'      => '#fafbff',
    'accent'  => '#4f46e5',
    'gold'    => '#f59e0b',
    'success' => '#22c55e',
    'danger'  => '#ef4444',
    'band'    => '#4f46e5',
    'grad1'   => '#4f46e5',
    'grad2'   => '#7c3aed',
    'grad3'   => '#8a84ff',
    'text_on_dark' => 'rgba(255,255,255,.9)',
    'muted_on_dark'=> 'rgba(255,255,255,.45)',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>ID Card — <?= esc($student['student_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
:root{
    -webkit-print-color-adjust:exact;
    print-color-adjust:exact;
    color-adjust:exact;
}
html{font-family:'DM Sans',sans-serif;background:#e8eaf6;color:<?= $c['ink'] ?>;}
@page{size:auto;margin:8mm;}
@media print{
    html{background:#fff;}
    .toolbar,.mode-toggle{display:none!important;}
    .page{padding:0!important;}
    .card-wrap+.card-wrap{margin-top:16px;}
}

/* ── Toolbar ── */
.toolbar{
    position:fixed;top:0;left:0;right:0;z-index:99;
    background:#fff;border-bottom:2px solid #4f46e5;
    padding:8px 24px;display:flex;align-items:center;gap:10px;
    box-shadow:0 2px 12px rgba(79,70,229,.12);
    font-family:'DM Sans',sans-serif;
}
.tb-title{font-family:'Syne',sans-serif;font-weight:700;font-size:13px;margin-right:auto;color:#0b0f1a;}
.tb-btn{display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;border:none;text-decoration:none;}
.btn-print{background:#4f46e5;color:#fff;}
.btn-bw{background:#4b5563;color:#fff;}
.btn-back{background:#f1f0fe;color:#4f46e5;border:1.5px solid #dddcfe;}
.mode-toggle{display:flex;gap:6px;align-items:center;}
.mode-btn{padding:5px 12px;border-radius:8px;font-size:11px;font-weight:700;cursor:pointer;border:1.5px solid;transition:all .15s;}
.mode-btn.active-color{background:#4f46e5;color:#fff;border-color:#4f46e5;}
.mode-btn.active-bw   {background:#374151;color:#fff;border-color:#374151;}
.mode-btn.inactive    {background:#fff;color:#888;border-color:#e0e0e0;}

/* ── Layout ── */
.page{padding:64px 20px 30px;min-height:100vh;display:flex;flex-direction:column;align-items:center;gap:30px;}
.section-label{font-family:'Syne',sans-serif;font-size:9px;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:#8892a4;margin-bottom:8px;text-align:center;}
.cards-row{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:center;gap:20px;}

/* ═══════════════════════════════════════
   PORTRAIT FRONT  (CR80 = 85.6 × 54mm)
═══════════════════════════════════════ */
.card-pf{
    width:85.6mm;height:54mm;
    border-radius:11px;overflow:hidden;position:relative;
    box-shadow:<?= $isBW?'0 6px 20px rgba(0,0,0,.2)':'0 20px 56px rgba(15,15,35,.35),0 4px 16px rgba(0,0,0,.18)' ?>;
}
.pf-bg{
    position:absolute;inset:0;z-index:0;
    background:<?= $isBW?"linear-gradient(145deg,#1a1a1a,#2d2d2d,#1a1a1a)":"linear-gradient(145deg,{$c['dark']} 0%,{$c['mid']} 55%,{$c['light']} 100%)" ?>;
}
.pf-bg::before{
    content:'';position:absolute;top:-35px;right:-35px;
    width:170px;height:170px;border-radius:50%;
    background:<?= $isBW?'radial-gradient(circle,rgba(255,255,255,.06) 0%,transparent 70%)':'radial-gradient(circle,rgba(99,102,241,.3) 0%,transparent 70%)' ?>;
}
.pf-bg::after{
    content:'';position:absolute;bottom:-45px;left:-10px;
    width:190px;height:190px;border-radius:50%;
    background:<?= $isBW?'radial-gradient(circle,rgba(255,255,255,.04) 0%,transparent 65%)':'radial-gradient(circle,rgba(245,158,11,.1) 0%,transparent 65%)' ?>;
}
/* Accent stripe */
.pf-stripe{position:absolute;top:0;left:0;right:0;height:3.5px;z-index:4;
    background:<?= $isBW?'linear-gradient(90deg,#555,#888,#555)':"linear-gradient(90deg,{$c['accent']},{$c['gold']},#ec4899)" ?>;}
/* School row */
.pf-school{position:absolute;top:3.5px;left:0;right:0;padding:6px 11px;display:flex;align-items:center;gap:7px;z-index:3;}
.pf-logo{width:26px;height:26px;border-radius:50%;object-fit:cover;border:1.5px solid rgba(255,255,255,.3);flex-shrink:0;}
.pf-logo-init{width:26px;height:26px;border-radius:50%;background:<?= $isBW?'rgba(255,255,255,.15)':"linear-gradient(135deg,{$c['accent']},{$c['gold']})" ?>;display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-size:9px;font-weight:800;color:#fff;flex-shrink:0;}
.pf-sname{font-family:'Syne',sans-serif;font-size:8px;font-weight:700;color:#fff;letter-spacing:.03em;}
.pf-ssub{font-size:6px;color:<?= $c['muted_on_dark'] ?>;letter-spacing:.07em;margin-top:1px;}
/* Photo */
.pf-photo{position:absolute;left:11px;top:40px;z-index:3;}
.pf-frame{width:56px;height:66px;border-radius:8px;overflow:hidden;border:2px solid rgba(255,255,255,.2);box-shadow:0 4px 18px rgba(0,0,0,.4),0 0 0 1px <?= $isBW?'rgba(255,255,255,.1)':"rgba({$c['gold']},0.3)" ?>;}
.pf-photo-img{width:100%;height:100%;object-fit:cover;}
.pf-initials{width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:<?= $isBW?'rgba(255,255,255,.12)':"linear-gradient(135deg,rgba(99,102,241,.6),rgba(245,158,11,.4))" ?>;font-family:'Syne',sans-serif;font-size:20px;font-weight:900;color:#fff;}
.pf-gdot{position:absolute;bottom:-4px;right:-4px;width:13px;height:13px;border-radius:50%;background:<?= $genderColor ?>;border:2px solid #1a1a3e;z-index:4;}
/* Info right */
.pf-info{position:absolute;left:80px;top:41px;right:9px;z-index:3;}
.pf-name{font-family:'Syne',sans-serif;font-size:11.5px;font-weight:800;color:#fff;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-shadow:0 2px 8px rgba(0,0,0,.4);}
.pf-ctag{display:inline-flex;align-items:center;background:<?= $isBW?'rgba(255,255,255,.12)':"rgba(99,102,241,.3)" ?>;border:1px solid <?= $isBW?'rgba(255,255,255,.2)':"rgba(99,102,241,.5)" ?>;color:<?= $c['text_on_dark'] ?>;padding:2px 7px;border-radius:20px;font-size:6.5px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;margin-top:4px;}
/* Big watermark ID */
.pf-wm{position:absolute;right:9px;top:41px;font-family:'Syne',sans-serif;font-size:30px;font-weight:900;color:rgba(255,255,255,.07);letter-spacing:-.04em;z-index:2;line-height:1;user-select:none;}
/* Status */
.pf-status{position:absolute;right:9px;top:42px;z-index:4;display:flex;align-items:center;gap:3px;padding:2px 7px;border-radius:20px;font-size:6px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;}
.pfs-active  {background:<?= $isBW?'rgba(255,255,255,.12)':"rgba(34,197,94,.2)" ?>;border:1px solid <?= $isBW?'rgba(255,255,255,.2)':"rgba(34,197,94,.4)" ?>;color:<?= $isBW?'rgba(255,255,255,.7)':'#4ade80' ?>;}
.pfs-withdrawn{background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.35);color:#f87171;}
.pf-sdot{width:5px;height:5px;border-radius:50%;}
.pfs-active .pf-sdot{background:<?= $isBW?'rgba(255,255,255,.6)':'#4ade80' ?>;animation:pulse 2s infinite;}
.pfs-withdrawn .pf-sdot{background:#f87171;}
@keyframes pulse{0%,100%{opacity:1;}50%{opacity:.3;}}
/* Bottom fields */
.pf-foot{position:absolute;bottom:0;left:0;right:0;padding:6px 11px;background:rgba(0,0,0,.38);backdrop-filter:blur(4px);display:flex;gap:0;z-index:3;border-top:1px solid rgba(255,255,255,.07);}
.pf-f{flex:1;border-right:1px solid rgba(255,255,255,.1);padding-right:7px;margin-right:7px;}
.pf-f:last-child{border-right:none;padding-right:0;margin-right:0;}
.pf-fl{font-size:5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:<?= $c['muted_on_dark'] ?>;margin-bottom:2px;}
.pf-fv{font-size:6.5px;font-weight:600;color:<?= $c['text_on_dark'] ?>;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
/* Barcode on front */
.pf-barcode{position:absolute;right:9px;bottom:18px;z-index:4;}

/* ═══════════════════════════════════════
   LANDSCAPE FRONT  (105 × 74mm)
═══════════════════════════════════════ */
.card-lf{
    width:105mm;height:74mm;
    border-radius:13px;overflow:hidden;position:relative;
    box-shadow:<?= $isBW?'0 6px 20px rgba(0,0,0,.15)':'0 24px 60px rgba(79,70,229,.2),0 4px 12px rgba(0,0,0,.08)' ?>;
}
.lf-bg{position:absolute;inset:0;background:<?= $c['bg'] ?>;z-index:0;}
.lf-band{position:absolute;left:0;top:0;bottom:0;width:31mm;background:<?= $isBW?"linear-gradient(180deg,#222,#444)":`linear-gradient(180deg,{$c['accent']},{$c['grad2']})` ?>;z-index:1;}
.lf-band::after{content:'';position:absolute;top:0;right:-16px;bottom:0;width:32px;background:inherit;clip-path:ellipse(16px 50% at 50% 50%);}
.lf-bc1{position:absolute;top:-22px;left:-22px;width:88px;height:88px;border-radius:50%;background:rgba(255,255,255,.06);z-index:2;}
.lf-bc2{position:absolute;bottom:-32px;right:-32px;width:110px;height:110px;border-radius:50%;background:<?= $isBW?'rgba(255,255,255,.04)':"rgba(245,158,11,.12)" ?>;z-index:2;}
.lf-inner{position:relative;width:100%;height:100%;z-index:3;}
/* School block on band */
.lf-school{position:absolute;left:0;top:0;width:31mm;padding:10px 7px 0;text-align:center;z-index:4;}
.lf-logo{width:30px;height:30px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,.35);margin:0 auto 3px;display:block;}
.lf-logo-init{width:30px;height:30px;border-radius:50%;background:rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-size:10px;font-weight:900;color:#fff;margin:0 auto 3px;border:2px solid rgba(255,255,255,.3);}
.lf-sname{font-family:'Syne',sans-serif;font-size:7px;font-weight:800;color:#fff;line-height:1.25;letter-spacing:.03em;}
.lf-stype{font-size:5.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.5);margin-top:5px;}
/* Photo */
.lf-photo{position:absolute;left:33mm;top:11px;z-index:4;}
.lf-frame{width:50px;height:58px;border-radius:9px;overflow:hidden;border:2.5px solid <?= $isBW?'#555':$c['accent'] ?>;box-shadow:0 6px 18px <?= $isBW?'rgba(0,0,0,.2)':"rgba(79,70,229,.28)" ?>;}
.lf-photo img,.lf-photo-blank{width:100%;height:100%;object-fit:cover;}
.lf-photo-blank{display:flex;align-items:center;justify-content:center;background:<?= $isBW?'#ddd':"linear-gradient(135deg,#e0e7ff,#f3e8ff)" ?>;font-family:'Syne',sans-serif;font-size:16px;font-weight:900;color:<?= $isBW?'#555':$c['accent'] ?>;}
.lf-idpill{margin-top:5px;text-align:center;background:<?= $isBW?'#333':$c['accent'] ?>;color:#fff;border-radius:5px;padding:2px 5px;font-family:'Syne',sans-serif;font-size:8.5px;font-weight:800;letter-spacing:.03em;}
/* Info */
.lf-info{position:absolute;left:calc(33mm + 60px);top:9px;right:10px;z-index:4;}
.lf-name{font-family:'Syne',sans-serif;font-size:12px;font-weight:800;color:<?= $c['ink'] ?>;line-height:1.2;}
.lf-ctag{display:inline-flex;align-items:center;background:<?= $isBW?"linear-gradient(90deg,#333,#555)":`linear-gradient(90deg,{$c['accent']},{$c['grad2']})` ?>;color:#fff;padding:2px 8px;border-radius:20px;font-size:7px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;margin-top:3px;}
.lf-detail-grid{margin-top:7px;display:flex;flex-direction:column;gap:4px;}
.lf-drow{display:flex;align-items:center;gap:5px;}
.lf-dlbl{font-size:5.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#8892a4;width:36px;flex-shrink:0;}
.lf-dval{font-size:8px;font-weight:600;color:<?= $c['ink'] ?>;}
/* Bottom strip */
.lf-bot{position:absolute;bottom:0;left:31mm;right:0;padding:7px 11px;background:<?= $isBW?'linear-gradient(90deg,#e8e8e8,#f0f0f0)':"linear-gradient(90deg,#f1f0fe,#faf5ff)" ?>;border-top:1.5px solid <?= $isBW?'#ccc':'#e0e7ff' ?>;display:flex;align-items:center;justify-content:space-between;z-index:4;}
.lf-spill{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:6.5px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;}
.lf-spill.active   {background:<?= $isBW?'#e0e0e0':'#dcfce7' ?>;color:<?= $isBW?'#333':'#15803d' ?>;border:1px solid <?= $isBW?'#ccc':'#bbf7d0' ?>;}
.lf-spill.withdrawn{background:#fee2e2;color:#dc2626;border:1px solid #fecaca;}
.lf-sdot{width:5px;height:5px;border-radius:50%;}
.lf-spill.active .lf-sdot   {background:<?= $isBW?'#666':'#22c55e' ?>;}
.lf-spill.withdrawn .lf-sdot{background:#ef4444;}
/* Barcode on landscape front bottom-right */
.lf-barcode{display:flex;flex-direction:column;align-items:flex-end;gap:1px;}
.lf-barcode-label{font-size:5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#8892a4;}

/* ═══════════════════════════════════════
   PORTRAIT BACK
═══════════════════════════════════════ */
.card-pb{
    width:85.6mm;height:54mm;
    border-radius:11px;overflow:hidden;position:relative;
    box-shadow:<?= $isBW?'0 6px 20px rgba(0,0,0,.2)':'0 20px 56px rgba(15,15,35,.3)' ?>;
}
.pb-bg{
    position:absolute;inset:0;z-index:0;
    background:
        repeating-linear-gradient(45deg,rgba(255,255,255,.02) 0px,rgba(255,255,255,.02) 1px,transparent 1px,transparent 11px),
        repeating-linear-gradient(-45deg,rgba(255,255,255,.02) 0px,rgba(255,255,255,.02) 1px,transparent 1px,transparent 11px),
        <?= $isBW?'linear-gradient(145deg,#1a1a1a,#2d2d2d,#1a1a1a)':"linear-gradient(145deg,#1a1a2e,#16213e,#0f3460)" ?>;
}
.pb-inner{position:relative;z-index:2;padding:11px 13px 8px;height:100%;display:flex;flex-direction:column;}
.pb-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:9px;}
.pb-sname{font-family:'Syne',sans-serif;font-size:8.5px;font-weight:800;color:#fff;letter-spacing:.04em;}
.pb-idchip{background:<?= $isBW?"linear-gradient(135deg,#444,#666)":`linear-gradient(135deg,{$c['accent']},{$c['gold']})` ?>;color:#fff;padding:2px 9px;border-radius:20px;font-family:'Syne',sans-serif;font-size:7.5px;font-weight:800;letter-spacing:.06em;}
.pb-grid{display:grid;grid-template-columns:1fr 1fr;gap:5px 11px;flex:1;}
.pb-lbl{font-size:5.5px;font-weight:700;letter-spacing:.11em;text-transform:uppercase;color:rgba(255,255,255,.4);margin-bottom:1.5px;}
.pb-val{font-size:7.5px;font-weight:600;color:<?= $c['text_on_dark'] ?>;}
.pb-val.hi{color:<?= $isBW?$c['gold']."!important":$c['gold'] ?>;}
/* Barcode row on back */
.pb-barcode-row{display:flex;align-items:center;justify-content:space-between;margin-top:auto;padding-top:5px;border-top:1px solid rgba(255,255,255,.07);}
.pb-barcode-label{font-size:5.5px;letter-spacing:.15em;text-transform:uppercase;color:rgba(255,255,255,.3);font-weight:600;}
/* Sig */
.pb-sig{height:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);border-radius:3px;display:flex;align-items:center;padding:0 7px;}
.pb-sig-txt{font-size:5.5px;color:rgba(255,255,255,.3);letter-spacing:.1em;text-transform:uppercase;}

/* ═══════════════════════════════════════
   LANDSCAPE BACK
═══════════════════════════════════════ */
.card-lb{
    width:105mm;height:74mm;
    border-radius:13px;overflow:hidden;position:relative;
    box-shadow:<?= $isBW?'0 6px 20px rgba(0,0,0,.15)':'0 24px 60px rgba(79,70,229,.18)' ?>;
}
.lb-bg{position:absolute;inset:0;background:<?= $c['bg'] ?>;z-index:0;}
.lb-band{position:absolute;left:0;top:0;bottom:0;width:31mm;background:<?= $isBW?"linear-gradient(180deg,#444,#222)":`linear-gradient(180deg,{$c['grad2']},{$c['accent']})` ?>;z-index:1;}
.lb-inner{position:relative;z-index:3;padding:12px 13px 12px;height:100%;display:flex;gap:14px;}
.lb-left{width:calc(31mm - 12px);flex-shrink:0;display:flex;flex-direction:column;align-items:center;justify-content:space-between;}
.lb-side-title{font-family:'Syne',sans-serif;font-size:6.5px;font-weight:800;color:#fff;letter-spacing:.12em;text-transform:uppercase;writing-mode:vertical-rl;text-orientation:mixed;transform:rotate(180deg);}
/* REAL QR look */
.lb-qr-wrap{background:#fff;border-radius:6px;padding:5px;width:48px;height:48px;display:flex;align-items:center;justify-content:center;}
.lb-qr-inner{display:grid;grid-template-columns:repeat(7,1fr);gap:1.2px;width:38px;height:38px;}
.qr-c{border-radius:1px;}
.lb-scan-lbl{font-size:5.5px;color:rgba(255,255,255,.4);letter-spacing:.1em;font-weight:600;text-transform:uppercase;}
.lb-right{flex:1;display:flex;flex-direction:column;gap:7px;}
.lb-rtitle{font-family:'Syne',sans-serif;font-size:8.5px;font-weight:800;color:<?= $c['ink'] ?>;border-bottom:1.5px solid <?= $isBW?'#ccc':'#e0e7ff' ?>;padding-bottom:4px;}
.lb-rules{list-style:none;display:flex;flex-direction:column;gap:3px;flex:1;}
.lb-rules li{display:flex;align-items:flex-start;gap:5px;font-size:6.5px;color:#8892a4;line-height:1.4;}
.lb-rules li::before{content:'';width:4px;height:4px;border-radius:50%;background:<?= $isBW?'#666':$c['accent'] ?>;margin-top:4px;flex-shrink:0;}
.lb-contact{background:<?= $isBW?'linear-gradient(90deg,#e8e8e8,#f0f0f0)':"linear-gradient(90deg,#f1f0fe,#faf5ff)" ?>;border-radius:7px;padding:5px 9px;border:1px solid <?= $isBW?'#ccc':'#e0e7ff' ?>;display:flex;align-items:center;justify-content:space-between;gap:8px;}
.lb-clbl{font-size:5.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#8892a4;margin-bottom:2px;}
.lb-cval{font-size:8px;font-weight:700;color:<?= $c['ink'] ?>;}
</style>
</head>
<body>

<!-- Toolbar -->
<div class="toolbar">
    <a href="javascript:history.back()" class="tb-btn btn-back"><i class="fas fa-arrow-left me-1"></i>Back</a>
    <span class="tb-title">ID Card — <?= esc($student['student_name']) ?></span>
    <div class="mode-toggle">
        <a href="?mode=color" class="mode-btn <?= $isBW ? 'inactive' : 'active-color' ?>">🎨 Color</a>
        <a href="?mode=bw"    class="mode-btn <?= $isBW ? 'active-bw' : 'inactive' ?>">⬛ B&amp;W</a>
    </div>
    <button onclick="window.print()" class="tb-btn <?= $isBW ? 'btn-bw' : 'btn-print' ?>">
        🖨 Print Cards
    </button>
</div>

<div class="page">

<!-- ── FRONT ROW ─────────────────────────────────────── -->
<div>
    <div class="section-label">Front — Portrait &amp; Landscape</div>
    <div class="cards-row">

        <!-- PORTRAIT FRONT -->
        <div class="card-pf">
            <div class="pf-bg"></div>
            <div class="pf-stripe"></div>

            <div class="pf-school">
                <?php if($logoSrc): ?><img src="<?=$logoSrc?>" class="pf-logo" alt="">
                <?php else: ?><div class="pf-logo-init"><?=strtoupper(substr($schoolName,0,1))?></div>
                <?php endif ?>
                <div>
                    <div class="pf-sname"><?=esc($schoolName)?></div>
                    <div class="pf-ssub"><?= $displayAbbr ? esc(strtoupper($displayAbbr)) . ' · ' : '' ?>STUDENT ID CARD</div>
                </div>
            </div>

            <div class="pf-wm">#<?=$padId?></div>

            <div class="pf-photo">
                <div class="pf-frame">
                    <?php if($studentPic): ?>
                        <img src="<?=$studentPic?>" class="pf-photo-img" alt="">
                    <?php else: ?>
                        <div class="pf-initials"><?=$initials?></div>
                    <?php endif ?>
                </div>
                <div class="pf-gdot"></div>
            </div>

            <div class="pf-info">
                <div class="pf-name"><?=esc($student['student_name'])?></div>
                <div class="pf-ctag">✦ <?=esc($className)?></div>
            </div>

            <div class="pf-status <?=$isActive?'pfs-active':'pfs-withdrawn'?>">
                <span class="pf-sdot"></span><?=$isActive?'ACTIVE':'WITHDRAWN'?>
            </div>

            <div class="pf-foot">
                <div class="pf-f"><div class="pf-fl">Reg. No.</div><div class="pf-fv"><?=esc($student['reg_num'])?></div></div>
                <div class="pf-f"><div class="pf-fl">Father</div><div class="pf-fv"><?=esc($student['father_name']??'—')?></div></div>
                <div class="pf-f"><div class="pf-fl">Admitted</div><div class="pf-fv"><?=$admDate?></div></div>
            </div>
        </div>

        <!-- LANDSCAPE FRONT -->
        <div class="card-lf">
            <div class="lf-bg"></div>
            <div class="lf-band"><div class="lf-bc1"></div><div class="lf-bc2"></div></div>
            <div class="lf-inner">

                <div class="lf-school">
                    <?php if($logoSrc): ?><img src="<?=$logoSrc?>" class="lf-logo" alt="">
                    <?php else: ?><div class="lf-logo-init"><?=strtoupper(substr($schoolName,0,2))?></div>
                    <?php endif ?>
                    <div class="lf-sname"><?=esc($schoolName)?></div>
                    <div class="lf-stype"><?= $displayAbbr ? esc($displayAbbr) . ' · ' : '' ?>ID Card</div>
                </div>

                <div class="lf-photo">
                    <div class="lf-frame">
                        <?php if($studentPic): ?><img src="<?=$studentPic?>" alt="">
                        <?php else: ?><div class="lf-photo-blank"><?=$initials?></div>
                        <?php endif ?>
                    </div>
                    <div class="lf-idpill">#<?=$padId?></div>
                </div>

                <div class="lf-info">
                    <div class="lf-name"><?=esc($student['student_name'])?></div>
                    <div class="lf-ctag"><?=esc($className)?></div>
                    <div class="lf-detail-grid">
                        <div class="lf-drow"><span class="lf-dlbl">Father</span><span class="lf-dval"><?=esc($student['father_name']??'—')?></span></div>
                        <div class="lf-drow"><span class="lf-dlbl">DOB</span><span class="lf-dval"><?=$dob?></span></div>
                        <div class="lf-drow"><span class="lf-dlbl">Contact</span><span class="lf-dval"><?=esc($student['fath_num']??'—')?></span></div>
                        <div class="lf-drow"><span class="lf-dlbl">City</span><span class="lf-dval"><?=esc($city_name??'—')?></span></div>
                    </div>
                </div>

                <div class="lf-bot">
                    <div class="lf-spill <?=$isActive?'active':'withdrawn'?>">
                        <span class="lf-sdot"></span>
                        <?=$isActive?'Active Student':'Withdrawn'?>
                    </div>
                    <div class="lf-barcode">
                        <svg id="bc-lf" style="height:28px;max-width:110px;"></svg>
                        <div class="lf-barcode-label">Scan for Attendance</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── BACK ROW ─────────────────────────────────────── -->
<div>
    <div class="section-label">Back — Portrait &amp; Landscape</div>
    <div class="cards-row">

        <!-- PORTRAIT BACK -->
        <div class="card-pb">
            <div class="pb-bg"></div>
            <div class="pb-inner">
                <div class="pb-header">
                    <div class="pb-sname"><?=esc($schoolName)?></div>
                    <div class="pb-idchip">#<?=$padId?></div>
                </div>
                <div class="pb-grid">
                    <div><div class="pb-lbl">Registration</div><div class="pb-val hi"><?=esc($student['reg_num'])?></div></div>
                    <div><div class="pb-lbl">Roll No.</div><div class="pb-val"><?=esc($student['roll_num'] ?: '—')?></div></div>
                    <div><div class="pb-lbl">Date of Birth</div><div class="pb-val"><?=$dob?></div></div>
                    <div><div class="pb-lbl">Admission Date</div><div class="pb-val"><?=$admDate?></div></div>
                    <div><div class="pb-lbl">Father CNIC</div><div class="pb-val"><?=esc($student['fath_cnic']??'—')?></div></div>
                    <div><div class="pb-lbl">B-Form No.</div><div class="pb-val"><?=esc($student['b_form'] ?: '—')?></div></div>
                </div>
                <div class="pb-barcode-row">
                    <div>
                        <svg id="bc-pb" style="height:22px;max-width:130px;filter:<?=($isBW?'none':'invert(1)')?>"></svg>
                        <div class="pb-barcode-label" style="font-size:5px;color:rgba(255,255,255,.3);letter-spacing:.1em;text-transform:uppercase;margin-top:2px;">
                            If found call: <?=esc($displayPhone)?>
                        </div>
                    </div>
                    <div class="pb-sig"><span class="pb-sig-txt">Signature ___________</span></div>
                </div>
            </div>
        </div>

        <!-- LANDSCAPE BACK -->
        <div class="card-lb">
            <div class="lb-bg"></div>
            <div class="lb-band"></div>
            <div class="lb-inner">
                <div class="lb-left">
                    <div class="lb-side-title">Student Card</div>
                    <div class="lb-qr-wrap">
                        <div class="lb-qr-inner" id="qr-grid"></div>
                    </div>
                    <div class="lb-scan-lbl">Scan QR</div>
                </div>
                <div class="lb-right">
                    <div class="lb-rtitle">Rules &amp; Information</div>
                    <ul class="lb-rules">
                        <li>This card must be carried at all times within school premises.</li>
                        <li>Card is non-transferable and property of the school.</li>
                        <li>Report loss immediately to school administration.</li>
                        <li>Misuse may result in disciplinary action.</li>
                    </ul>
                    <div class="lb-contact">
                        <div>
                            <div class="lb-clbl">📞 Contact</div>
                            <div class="lb-cval"><?=esc($displayPhone)?></div>
                            <?php if($displayEmail): ?>
                            <div class="lb-cval" style="font-size:6.5px;color:#8892a4;"><?=esc($displayEmail)?></div>
                            <?php endif ?>
                        </div>
                        <div>
                            <div class="lb-clbl">📍 Address</div>
                            <div class="lb-cval" style="font-size:7px;"><?=esc(mb_strimwidth($displayAddr,0,32,'…'))?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

</div><!-- /page -->

<script>
const BV = <?= json_encode($barcodeVal) ?>;
const BW = <?= json_encode($isBW) ?>;
const lc = BW ? '#000' : '#fff';

window.addEventListener('load', function () {
    // Barcode on landscape front
    try {
        JsBarcode('#bc-lf', BV, {
            format: 'CODE128', lineColor: '#0b0f1a',
            width: 1.3, height: 24, displayValue: false, margin: 0,
        });
    } catch(e) {}

    // Barcode on portrait back (light on dark)
    try {
        JsBarcode('#bc-pb', BV, {
            format: 'CODE128', lineColor: '#ffffff',
            width: 1.2, height: 18, displayValue: true,
            font: 'DM Sans', fontSize: 7, textMargin: 2, margin: 0,
        });
    } catch(e) {}

    // QR-style grid on landscape back (decorative pseudo-QR)
    const pattern = [
        1,1,1,0,1,1,1,  1,0,1,0,1,0,1,  1,0,1,0,1,0,1,
        1,0,0,0,0,0,1,  0,1,0,1,0,1,0,  1,0,0,0,0,0,1,
        1,1,1,0,1,1,1,  0,0,0,1,0,0,0,  1,1,1,0,1,1,1,
        0,0,0,0,0,0,0,  1,0,1,0,1,0,1,  0,0,0,0,0,0,0,
        1,1,0,1,0,1,1,  0,1,0,0,0,1,0,  1,1,0,1,0,1,1,
    ];
    const qr = document.getElementById('qr-grid');
    if (qr) {
        pattern.forEach(b => {
            const d = document.createElement('div');
            d.className = 'qr-c';
            d.style.background = b ? '#0b0f1a' : '#fff';
            qr.appendChild(d);
        });
    }
});
</script>
</body>
</html>