<?php
/**
 * Student Welcome Letter — Single A4 Page
 * app/Views/student_mngmt/welcome_letter.php
 */
function wlImg(string $folder, ?string $file): string {
    if (empty($file)) return '';
    $abs = FCPATH . 'public/uploads/' . $folder . '/' . $file;
    return file_exists($abs) ? base_url('public/uploads/'.$folder.'/'.$file) : '';
}
$studentPic   = wlImg('student',   $student['student_pic']      ?? '');
$fatherPic    = wlImg('parents',   $student['fath_pic']         ?? '');
$logoSrc      = wlImg('logo',      $school['schl_logo']         ?? '');
$dir1Sig      = wlImg('signature', $school['dir1_signature']    ?? '');
$principalSig = wlImg('signature', $school['principal_signature'] ?? '');
$schoolName   = $school['schl_name']         ?? 'School Management System';
$schoolAddr   = $school['schl_address']      ?? '';
$schoolPhone  = $school['schl_cont_primary'] ?? '';
$schoolEmail  = $school['schl_email']        ?? '';
$schoolWA     = $school['schl_whatsapp']     ?? $schoolPhone;
$dir1Name     = $school['dir1_name']         ?? '';
$dir1Title    = $school['dir1_desig_name']   ?? 'Director';
$principalName  = $school['principal_name']       ?? $school['dir2_name']       ?? '';
$principalTitle = $school['principal_desig_name'] ?? $school['dir2_desig_name'] ?? 'Principal';
$studentName = $student['student_name'] ?? '—';
$fatherName  = $student['father_name']  ?? '—';
$admDate     = !empty($student['admisn_date']) ? date('d F Y', strtotime($student['admisn_date'])) : '—';
$dob         = !empty($student['date_birth'])  ? date('d F Y', strtotime($student['date_birth']))  : '—';
$regNum      = $student['reg_num']  ?? '—';
$rollNum     = $student['roll_num'] ?? '—';
$fatherPhone = $student['fath_num'] ?? $student['whatsapp_num'] ?? '—';
$className   = $className           ?? '—';
$sessionName = $activeSession['year_name'] ?? ($activeSession['acadsess_name'] ?? date('Y').'–'.(date('Y')+1));
$shiftName   = $student['shift_name'] ?? '';
$padId       = str_pad($student['student_id'] ?? 0, 4, '0', STR_PAD_LEFT);
$today       = date('d F Y');
$initials    = strtoupper(implode('', array_map(fn($w)=>$w[0], array_slice(array_filter(explode(' ', trim($studentName))),0,2))));
$qrData      = urlencode('Name:'.$studentName.'|Reg:'.$regNum.'|Class:'.$className.'|School:'.$schoolName.'|Adm:'.$admDate);
$qrUrl       = 'https://api.qrserver.com/v1/create-qr-code/?size=90x90&qzone=1&data='.$qrData;
$waMsg       = urlencode("🎓 *Welcome to {$schoolName}!*\n\nDear {$fatherName},\n\nWe are delighted to welcome *{$studentName}* to our school family.\n\n📋 Reg: {$regNum} | Class: {$className}\n📅 Adm: {$admDate}\n\n🌟 — *{$schoolName}*");
$waNum       = preg_replace('/[^0-9]/', '', $schoolWA ?: $fatherPhone);
$waLink      = 'https://wa.me/'.$waNum.'?text='.$waMsg;
$emailLink   = 'mailto:?subject='.urlencode('Welcome to '.$schoolName).'&body='.urlencode("Dear {$fatherName},\n\nWelcome to {$schoolName}.\nStudent: {$studentName} | Reg: {$regNum} | Class: {$className}\n\nBest regards,\n{$schoolName}");
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Welcome Letter — <?= esc($studentName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet">
<style>
/* ── reset ── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
/* ── screen chrome ── */
body{font-family:'Lato',sans-serif;background:#c8cdd5;min-height:100vh;}
/* ── toolbar ── */
.toolbar{position:fixed;inset:0 0 auto 0;z-index:9999;background:#0d1b36;
  display:flex;align-items:center;gap:6px;padding:7px 14px;
  box-shadow:0 2px 12px rgba(0,0,0,.4);}
.toolbar-title{flex:1;color:rgba(255,255,255,.55);font-size:.72rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.tb{display:inline-flex;align-items:center;gap:4px;padding:5px 11px;border-radius:6px;
  font-size:.72rem;font-weight:700;cursor:pointer;border:none;text-decoration:none;
  white-space:nowrap;letter-spacing:.03em;transition:filter .12s;}
.tb:hover{filter:brightness(1.12);}
.tback{background:rgba(255,255,255,.1);color:#fff;}
.tpdf{background:#d94040;color:#fff;}
.tprt{background:#27a85f;color:#fff;}
.twa{background:#1db954;color:#fff;}
.timg{background:#c9a84c;color:#0d1b36;}
.twsc{background:linear-gradient(135deg,#25d366,#128c7e);color:#fff;}
.space{height:48px;}
/* ── share panel ── */
.share-row{max-width:800px;margin:12px auto 10px;padding:0 12px;display:flex;gap:8px;flex-wrap:wrap;}
.sb{flex:1;min-width:100px;display:flex;align-items:center;justify-content:center;gap:6px;
  padding:9px 10px;border-radius:8px;font-size:.75rem;font-weight:700;cursor:pointer;
  border:none;text-decoration:none;letter-spacing:.03em;transition:filter .12s;}
.sb:hover{filter:brightness(1.1);}
.spdf{background:#d94040;color:#fff;} .sprt{background:#27a85f;color:#fff;}
.swa{background:#1db954;color:#fff;} .simg{background:#c9a84c;color:#0d1b36;}
.swsc{background:linear-gradient(135deg,#25d366,#128c7e);color:#fff;flex:2;}
.sem{background:#5b5fc7;color:#fff;}
/* ── A4 card ── */
.a4-wrap{max-width:860px;margin:0 auto 30px;padding:0 12px;}
.a4{
  background:#fff;
  border-radius:10px;
  overflow:hidden;
  box-shadow:0 8px 48px rgba(0,0,0,.22);
  position:relative;
  font-size:14px;          /* screen preview — bigger so content fills the card */
  line-height:1.4;
  display:flex;
  flex-direction:column;
}
/* ═══════════════════════════════════════
   LETTER INTERNALS
   All sizing in em so it scales together
   ═══════════════════════════════════════ */

/* ── gold accent bars ── */
.bar-top{height:5px;background:linear-gradient(90deg,#0d1b36,#c9a84c,#1a2e52,#e8c86b,#0d1b36);}
.bar-bot{height:5px;background:linear-gradient(90deg,#e8c86b,#0d1b36,#c9a84c,#1a2e52,#e8c86b);}

/* ── corner ornaments (SVG inline) ── */
.corner-tl{position:absolute;top:5px;left:0;pointer-events:none;z-index:0;}
.corner-br{position:absolute;bottom:5px;right:0;pointer-events:none;z-index:0;}

/* ── header ── */
.hdr{
  background:linear-gradient(135deg,#0d1b36 0%,#1a2e52 55%,#243a63 100%);
  padding:.9em 1.5em .75em;
  display:flex;align-items:center;gap:1em;
  position:relative;z-index:1;
}
.hdr-logo{
  width:4.4em;height:4.4em;border-radius:50%;
  border:2px solid rgba(201,168,76,.55);
  overflow:hidden;display:flex;align-items:center;justify-content:center;
  background:rgba(255,255,255,.08);flex-shrink:0;
}
.hdr-logo img{width:100%;height:100%;object-fit:cover;}
.hdr-logo-init{font-family:'Cinzel',serif;font-size:1.8em;font-weight:600;color:#c9a84c;}
.hdr-mid{flex:1;min-width:0;}
.hdr-badge{display:inline-block;background:rgba(201,168,76,.18);border:1px solid rgba(201,168,76,.38);
  color:#e8c86b;font-size:.8em;font-weight:700;letter-spacing:.18em;text-transform:uppercase;
  padding:.2em .7em;border-radius:20px;margin-bottom:.3em;}
.hdr-school{font-family:'Cinzel',serif;font-size:1.45em;font-weight:700;color:#fff;line-height:1.2;
  white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.hdr-sub{color:rgba(255,255,255,.5);font-size:.85em;margin-top:.2em;line-height:1.4;}
.hdr-sub span{color:rgba(255,255,255,.35);}
.hdr-right{text-align:right;flex-shrink:0;}
.hdrl{color:rgba(255,255,255,.38);font-size:.75em;letter-spacing:.1em;text-transform:uppercase;}
.hdrv{color:#e8c86b;font-size:.9em;font-weight:700;margin-top:.15em;}

/* ── gold rule ── */
.gr{height:1px;background:linear-gradient(90deg,transparent,#c9a84c,transparent);}

/* ── banner ── */
.banner{
  background:linear-gradient(135deg,#fdf8f0 0%,#f7f0e3 100%);
  padding:.55em 1.5em;text-align:center;
  border-bottom:1px solid rgba(201,168,76,.2);
  position:relative;
}
.ban-wings::before,.ban-wings::after{
  content:'❧';position:absolute;top:50%;transform:translateY(-50%);
  color:#c9a84c;font-size:1.2em;opacity:.45;
}
.ban-wings::before{left:.9em;} .ban-wings::after{right:.9em;}
.ban-eye{font-size:.72em;font-weight:700;letter-spacing:.22em;text-transform:uppercase;color:#c9a84c;margin-bottom:.2em;}
.ban-title{font-family:'Cinzel',serif;font-size:1.55em;font-weight:700;color:#0d1b36;line-height:1.15;}
.ban-title em{color:#c9a84c;font-style:normal;}
.ban-sub{color:#7a849a;font-size:.82em;font-style:italic;margin-top:.15em;}

/* ── main body ── */
.body{padding:.85em 1.5em;display:flex;flex-direction:column;gap:.7em;position:relative;z-index:1;}

/* ── student hero ── */
.stu{
  background:linear-gradient(135deg,#0d1b36 0%,#1a2e52 100%);
  border-radius:.65em;padding:.8em 1em;
  display:flex;align-items:flex-start;gap:.9em;
  position:relative;overflow:hidden;
}
/* decorative rings inside student card */
.stu::before{content:'';position:absolute;right:-1.5em;top:-1.5em;
  width:6em;height:6em;border-radius:50%;
  border:1.5px solid rgba(201,168,76,.12);}
.stu::after{content:'';position:absolute;right:-.5em;top:-.5em;
  width:3.5em;height:3.5em;border-radius:50%;
  border:1.5px solid rgba(201,168,76,.08);}
.stu-pic{flex-shrink:0;width:5.2em;height:6em;border-radius:.55em;overflow:hidden;
  border:2px solid rgba(201,168,76,.5);
  display:flex;align-items:center;justify-content:center;
  background:rgba(255,255,255,.07);position:relative;z-index:1;}
.stu-pic img{width:100%;height:100%;object-fit:cover;}
.stu-pic-init{font-family:'Cinzel',serif;font-size:1.6em;font-weight:600;color:#c9a84c;}
.stu-inf{flex:1;min-width:0;position:relative;z-index:1;}
.stu-tag{display:inline-flex;align-items:center;gap:.3em;
  background:rgba(201,168,76,.17);border:1px solid rgba(201,168,76,.32);
  color:#e8c86b;font-size:.72em;font-weight:700;letter-spacing:.15em;text-transform:uppercase;
  padding:.2em .65em;border-radius:20px;margin-bottom:.35em;}
.stu-name{font-family:'Cinzel',serif;font-size:1.5em;font-weight:700;color:#fff;line-height:1.15;}
.stu-cls{color:rgba(255,255,255,.55);font-size:.85em;margin-top:.2em;}
/* 4-col meta grid */
.stu-meta{display:grid;grid-template-columns:repeat(4,1fr);gap:.4em .6em;margin-top:.6em;}
.sm-lbl{color:rgba(255,255,255,.38);font-size:.7em;letter-spacing:.08em;text-transform:uppercase;margin-bottom:.15em;}
.sm-val{color:#fff;font-size:.82em;font-weight:700;}
.stu-badge{flex-shrink:0;background:rgba(201,168,76,.13);border:1px solid rgba(201,168,76,.28);
  border-radius:.55em;padding:.55em .9em;text-align:center;position:relative;z-index:1;align-self:center;}
.sb-num{font-family:'Cinzel',serif;font-size:1.5em;font-weight:700;color:#e8c86b;line-height:1;}
.sb-lbl{color:rgba(255,255,255,.35);font-size:.65em;letter-spacing:.1em;text-transform:uppercase;margin-top:.2em;}

/* ── two col ── */
.two{display:grid;grid-template-columns:1fr 1fr;gap:.7em;}

/* ── info block ── */
.ib{border:1px solid rgba(201,168,76,.2);border-radius:.6em;overflow:hidden;background:#fdf8f0;}
.ibh{background:linear-gradient(135deg,#0d1b36,#1a2e52);padding:.4em .8em;
  display:flex;align-items:center;gap:.5em;}
.ibh-ic{width:1.7em;height:1.7em;border-radius:.35em;background:rgba(201,168,76,.22);
  display:flex;align-items:center;justify-content:center;font-size:.95em;flex-shrink:0;}
.ibh-t{color:#e8c86b;font-size:.72em;font-weight:700;letter-spacing:.12em;text-transform:uppercase;}
.ibb{padding:.45em .8em;}
.ir{display:flex;align-items:baseline;padding:.22em 0;border-bottom:1px solid rgba(201,168,76,.09);gap:.5em;}
.ir:last-child{border-bottom:none;}
.il{color:#7a849a;font-size:.72em;font-weight:700;min-width:9em;flex-shrink:0;text-transform:uppercase;letter-spacing:.04em;}
.iv{color:#1a1a2e;font-size:.82em;font-weight:400;flex:1;}

/* ── parent strip ── */
.par{background:#fdf8f0;border:1px solid rgba(201,168,76,.2);border-radius:.6em;overflow:hidden;}
.par-inner{padding:.5em .8em;display:flex;align-items:center;gap:.7em;}
.par-av{flex-shrink:0;width:2.8em;height:2.8em;border-radius:50%;overflow:hidden;
  border:1.5px solid rgba(201,168,76,.4);background:rgba(13,27,54,.08);
  display:flex;align-items:center;justify-content:center;
  font-family:'Cinzel',serif;font-size:.95em;font-weight:700;color:#0d1b36;}
.par-av img{width:100%;height:100%;object-fit:cover;}
.par-lbl{color:#7a849a;font-size:.65em;letter-spacing:.13em;text-transform:uppercase;margin-bottom:.15em;}
.par-name{font-family:'Cinzel',serif;font-size:.95em;font-weight:600;color:#0d1b36;}
.par-cont{color:#7a849a;font-size:.75em;margin-top:.1em;}
.par-row{display:flex;border-top:1px solid rgba(201,168,76,.15);}
.pc{flex:1;padding:.35em .8em;border-right:1px solid rgba(201,168,76,.15);}
.pc:last-child{border-right:none;}
.pcl{color:#7a849a;font-size:.63em;letter-spacing:.08em;text-transform:uppercase;margin-bottom:.12em;}
.pcv{color:#0d1b36;font-size:.78em;font-weight:700;}

/* ── welcome message ── */
.msg{
  background:linear-gradient(135deg,#fdf8f0 0%,#f7f0e3 100%);
  border:1px solid rgba(201,168,76,.2);border-radius:.6em;
  padding:.7em 1em;position:relative;overflow:hidden;
}
.msg::before{content:'\201C';position:absolute;top:-.3em;left:.4em;
  font-family:'Cinzel',serif;font-size:5em;color:#c9a84c;opacity:.1;line-height:1;}
.msg-eye{font-size:.68em;font-weight:700;letter-spacing:.18em;text-transform:uppercase;
  color:#c9a84c;margin-bottom:.3em;position:relative;z-index:1;}
.msg-sal{font-family:'Cinzel',serif;font-size:.92em;font-weight:600;color:#0d1b36;
  margin-bottom:.35em;position:relative;z-index:1;}
.msg-body{color:#5a6478;font-size:.8em;line-height:1.7;position:relative;z-index:1;}
.msg-body p{margin-bottom:.3em;}
.msg-body p:last-child{margin-bottom:0;}

/* ── bottom strip: instructions + sig + qr ── */
.bottom{display:grid;grid-template-columns:1fr auto auto;gap:.7em;align-items:stretch;}

/* ── instructions ── */
.instr{border:1px solid rgba(201,168,76,.2);border-left:3px solid #c9a84c;
  border-radius:0 .6em .6em 0;padding:.55em .75em;}
.instr-ttl{font-family:'Cinzel',serif;font-size:.82em;font-weight:600;color:#0d1b36;
  margin-bottom:.45em;display:flex;align-items:center;gap:.4em;}
.instr-list{display:flex;flex-direction:column;gap:.22em;}
.ii{display:flex;align-items:flex-start;gap:.4em;}
.ii-n{width:1.35em;height:1.35em;border-radius:50%;
  background:linear-gradient(135deg,#0d1b36,#1a2e52);
  display:flex;align-items:center;justify-content:center;
  color:#c9a84c;font-size:.65em;font-weight:900;flex-shrink:0;margin-top:.1em;}
.ii-t{color:#5a6478;font-size:.73em;line-height:1.45;}

/* ── signatures ── */
.sigs{display:flex;flex-direction:column;justify-content:space-between;gap:.5em;
  min-width:8em;max-width:10em;}
.sig{text-align:center;}
.sig-img-h{height:3em;display:flex;align-items:flex-end;justify-content:center;margin-bottom:.35em;}
.sig-img{max-height:2.8em;max-width:7.5em;filter:grayscale(10%);}
.sig-stamp{width:4em;height:4em;border-radius:50%;border:1.5px dashed #c9a84c;
  display:flex;align-items:center;justify-content:center;margin:0 auto .35em;
  font-family:'Cinzel',serif;font-size:.5em;font-weight:600;color:#0d1b36;
  text-align:center;line-height:1.3;text-transform:uppercase;letter-spacing:.04em;opacity:.5;}
.sig-line{height:1px;background:linear-gradient(90deg,transparent,#c9a84c,transparent);margin-bottom:.3em;}
.sig-name{font-weight:700;color:#0d1b36;font-size:.74em;}
.sig-ttl{color:#7a849a;font-size:.65em;margin-top:.1em;}

/* ── QR block ── */
.qr-blk{display:flex;flex-direction:column;align-items:center;gap:.35em;
  background:#fdf8f0;border:1px solid rgba(201,168,76,.2);border-radius:.6em;
  padding:.6em .7em;min-width:6.5em;text-align:center;}
.qr-img{width:5.5em;height:5.5em;border-radius:.35em;border:1px solid rgba(201,168,76,.3);}
.qr-lbl{color:#7a849a;font-size:.62em;letter-spacing:.1em;text-transform:uppercase;}
.qr-ref{font-weight:700;color:#0d1b36;font-size:.72em;margin-top:.1em;
  font-family:'Cinzel',serif;}

/* ── footer ── */
.ftr{background:linear-gradient(135deg,#0d1b36 0%,#1a2e52 100%);
  padding:.55em 1.5em;display:flex;align-items:center;justify-content:space-between;
  gap:1em;flex-wrap:wrap;position:relative;z-index:1;}
.ftr-school{color:rgba(255,255,255,.85);font-family:'Cinzel',serif;font-size:.9em;font-weight:600;}
.ftr-contacts{display:flex;gap:1.2em;flex-wrap:wrap;}
.ftr-contacts span{color:rgba(255,255,255,.45);font-size:.7em;display:flex;align-items:center;gap:.3em;}
.ftr-contacts strong{color:rgba(255,255,255,.72);}

/* ═══════ DECORATIVE SVG WATERMARK ═══════ */
.wm{position:absolute;inset:0;pointer-events:none;z-index:0;opacity:.028;}

/* ═══════ PRINT ═══════ */
@media print {
  body{background:#fff;}
  .toolbar,.space,.share-row{display:none!important;}
  .a4-wrap{max-width:100%;margin:0;padding:0;}
  .a4{
    width:210mm;
    height:297mm;
    border-radius:0;
    box-shadow:none;
    overflow:hidden;
    font-size:13.2px;
  }
  .a4 .body{flex:1;justify-content:space-between;}
  @page{size:A4 portrait;margin:0;}

  /* ── All text → black for sharp print ── */
  .a4 *{
    color:#000 !important;
    -webkit-print-color-adjust:exact;
    print-color-adjust:exact;
  }
  /* ── Keep coloured backgrounds (header, student card, footer) ── */
  .hdr,.stu,.ftr,.ibh,.p2-hdr{
    -webkit-print-color-adjust:exact;
    print-color-adjust:exact;
  }
  /* ── Text ON dark backgrounds → white ── */
  .hdr *,.stu *,.ftr *,.ibh *{color:#fff !important;}
  /* Text inside info-block body → black */
  .ibb *,.msg *,.par *,.instr *,.qr-blk *,.sig *,.banner *{color:#000 !important;}
  /* Gold accents stay readable */
  .hdr-badge,.stu-tag,.stu-badge *,.hdrv,.sb-num,.ban-title em,.ban-eye{color:#c9a84c !important;}
  /* Labels in dark headers */
  .hdrl,.sm-lbl,.sb-lbl,.ibh-t{color:rgba(255,255,255,.7) !important;}

  /* ── All images → grayscale ── */
  .a4 img{
    filter:grayscale(100%) !important;
    -webkit-filter:grayscale(100%) !important;
  }

  /* ── QR stays full color (needs to scan) ── */
  .qr-img{filter:none !important; -webkit-filter:none !important;}
}
/* ═══════ RESPONSIVE ═══════ */
@media(max-width:560px){
  .two,.bottom{grid-template-columns:1fr;}
  .sigs{flex-direction:row;max-width:100%;} .sig{flex:1;}
  .stu-meta{grid-template-columns:repeat(2,1fr);}
  .stu{flex-direction:column;align-items:center;text-align:center;}
  .stu-badge{align-self:stretch;}
  .toolbar{flex-wrap:wrap;gap:5px;}
}
</style>
</head>
<body>

<div class="toolbar">
  <a href="javascript:history.back()" class="tb tback"><i class="fas fa-arrow-left me-1"></i>Back</a>
  <span class="toolbar-title">Welcome Letter — <?= esc($studentName) ?></span>
  <button class="tb tpdf" data-wl-action="print">📄 PDF</button>
  <button class="tb tprt" data-wl-action="print">🖨 Print</button>
  <a class="tb twa" href="<?= $waLink ?>" target="_blank">💬 WhatsApp</a>
  <button class="tb timg" data-wl-action="save-image">🖼 Image</button>
  <button class="tb twsc" data-wsc-action="share">
    <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>
    Generate &amp; Share WA
  </button>
</div>
<div class="space"></div>

<div class="share-row">
  <button class="sb spdf" data-wl-action="print">📄 Download PDF</button>
  <button class="sb sprt" data-wl-action="print">🖨 Print Letter</button>
  <a class="sb swa" href="<?= $waLink ?>" target="_blank">💬 WhatsApp</a>
  <button class="sb simg" data-wl-action="save-image">🖼 Save Image</button>
  <button class="sb swsc" data-wsc-action="share">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>
    Generate &amp; Share on WhatsApp
  </button>
  <a class="sb sem" href="<?= $emailLink ?>">📧 Email</a>
</div>

<div class="a4-wrap">
<div class="a4" id="letter"
     data-reg="<?= esc($regNum) ?>"
     data-name="<?= esc($studentName) ?>">

<!-- ── SVG watermark / decorative background ── -->
<svg class="wm" viewBox="0 0 595 842" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet">
  <!-- large central crest ring -->
  <circle cx="297" cy="421" r="195" fill="none" stroke="#c9a84c" stroke-width="1.5"/>
  <circle cx="297" cy="421" r="185" fill="none" stroke="#c9a84c" stroke-width=".5"/>
  <!-- top ornamental star -->
  <polygon points="297,230 302,245 318,245 306,254 310,269 297,261 284,269 288,254 276,245 292,245" fill="#c9a84c"/>
  <!-- bottom ornamental star -->
  <polygon points="297,612 302,627 318,627 306,636 310,651 297,643 284,651 288,636 276,627 292,627" fill="#c9a84c"/>
  <!-- side diamonds -->
  <polygon points="95,421 102,408 109,421 102,434" fill="#c9a84c"/>
  <polygon points="499,421 506,408 513,421 506,434" fill="#c9a84c"/>
  <!-- inner cross lines -->
  <line x1="297" y1="240" x2="297" y2="602" stroke="#c9a84c" stroke-width=".4" stroke-dasharray="4,6"/>
  <line x1="105" y1="421" x2="489" y2="421" stroke="#c9a84c" stroke-width=".4" stroke-dasharray="4,6"/>
  <!-- corner flourishes -->
  <path d="M 40 60 Q 55 42 75 40" fill="none" stroke="#c9a84c" stroke-width="1.2"/>
  <path d="M 40 60 Q 42 75 60 80" fill="none" stroke="#c9a84c" stroke-width="1.2"/>
  <circle cx="40" cy="60" r="3" fill="#c9a84c"/>
  <path d="M 555 60 Q 540 42 520 40" fill="none" stroke="#c9a84c" stroke-width="1.2"/>
  <path d="M 555 60 Q 553 75 535 80" fill="none" stroke="#c9a84c" stroke-width="1.2"/>
  <circle cx="555" cy="60" r="3" fill="#c9a84c"/>
  <path d="M 40 782 Q 55 800 75 802" fill="none" stroke="#c9a84c" stroke-width="1.2"/>
  <path d="M 40 782 Q 42 767 60 762" fill="none" stroke="#c9a84c" stroke-width="1.2"/>
  <circle cx="40" cy="782" r="3" fill="#c9a84c"/>
  <path d="M 555 782 Q 540 800 520 802" fill="none" stroke="#c9a84c" stroke-width="1.2"/>
  <path d="M 555 782 Q 553 767 535 762" fill="none" stroke="#c9a84c" stroke-width="1.2"/>
  <circle cx="555" cy="782" r="3" fill="#c9a84c"/>
  <!-- inner border rect -->
  <rect x="18" y="14" width="559" height="814" rx="6" fill="none" stroke="#c9a84c" stroke-width=".8"/>
  <rect x="24" y="20" width="547" height="802" rx="4" fill="none" stroke="#c9a84c" stroke-width=".4"/>
</svg>

<div class="bar-top"></div>

<!-- ══════ HEADER ══════ -->
<div class="hdr">
  <div class="hdr-logo">
    <?php if($logoSrc): ?><img src="<?= esc($logoSrc) ?>" alt="">
    <?php else: ?><span class="hdr-logo-init"><?= esc(strtoupper(substr($schoolName,0,1))) ?></span>
    <?php endif ?>
  </div>
  <div class="hdr-mid">
    <div class="hdr-badge">✦ Official Admission Letter</div>
    <div class="hdr-school"><?= esc($schoolName) ?></div>
    <div class="hdr-sub">
      <?php if($schoolAddr): ?><?= esc($schoolAddr) ?><?php if($schoolPhone||$schoolEmail): ?> <span>·</span> <?php endif ?><?php endif ?>
      <?php if($schoolPhone): ?>📞 <?= esc($schoolPhone) ?><?php endif ?>
      <?php if($schoolEmail): ?> <span>·</span> ✉ <?= esc($schoolEmail) ?><?php endif ?>
    </div>
  </div>
  <div class="hdr-right">
    <div class="hdrl">Issued</div>
    <div class="hdrv"><?= esc($today) ?></div>
    <div class="hdrl" style="margin-top:.5em;">Ref No.</div>
    <div class="hdrv">WL-<?= esc($padId) ?>-<?= date('Y') ?></div>
  </div>
</div>

<div class="gr"></div>

<!-- ══════ BANNER ══════ -->
<div class="banner ban-wings">
  <div class="ban-eye">✦ Welcome to Our School Family ✦</div>
  <div class="ban-title">Admission Confirmation &amp; <em>Welcome Letter</em></div>
  <div class="ban-sub">We are honoured to welcome <?= esc($studentName) ?> to <?= esc($schoolName) ?></div>
</div>

<!-- ══════ BODY ══════ -->
<div class="body">

  <!-- Student hero card -->
  <div class="stu">
    <div class="stu-pic">
      <?php if($studentPic): ?><img src="<?= esc($studentPic) ?>" alt="">
      <?php else: ?><div class="stu-pic-init"><?= esc($initials) ?></div>
      <?php endif ?>
    </div>
    <div class="stu-inf">
      <div class="stu-tag">✦ New Admission — <?= date('Y') ?></div>
      <div class="stu-name"><?= esc($studentName) ?></div>
      <div class="stu-cls"><?= esc($className) ?>&nbsp;&nbsp;·&nbsp;&nbsp;<?= esc($sessionName) ?><?= $shiftName ? '&nbsp;&nbsp;·&nbsp;&nbsp;'.esc($shiftName) : '' ?></div>
      <div class="stu-meta">
        <div><div class="sm-lbl">Reg. No.</div><div class="sm-val"><?= esc($regNum) ?></div></div>
        <div><div class="sm-lbl">Roll No.</div><div class="sm-val"><?= esc($rollNum ?: '—') ?></div></div>
        <div><div class="sm-lbl">Adm. Date</div><div class="sm-val"><?= esc($admDate) ?></div></div>
        <div><div class="sm-lbl">Date of Birth</div><div class="sm-val"><?= esc($dob) ?></div></div>
      </div>
    </div>
    <div class="stu-badge">
      <div class="sb-num">#<?= esc($padId) ?></div>
      <div class="sb-lbl">Student ID</div>
    </div>
  </div>

  <!-- Two col: Admission details + School info -->
  <div class="two">
    <div class="ib">
      <div class="ibh"><div class="ibh-ic"><i class="fas fa-file-alt"></i></div><div class="ibh-t">Admission Details</div></div>
      <div class="ibb">
        <div class="ir"><span class="il">Registration</span><span class="iv"><?= esc($regNum) ?></span></div>
        <div class="ir"><span class="il">Class &amp; Section</span><span class="iv"><?= esc($className) ?></span></div>
        <?php if($rollNum): ?><div class="ir"><span class="il">Roll Number</span><span class="iv"><?= esc($rollNum) ?></span></div><?php endif ?>
        <div class="ir"><span class="il">Admission Date</span><span class="iv"><?= esc($admDate) ?></span></div>
        <div class="ir"><span class="il">Session</span><span class="iv"><?= esc($sessionName) ?></span></div>
        <?php if($shiftName): ?><div class="ir"><span class="il">School Timing</span><span class="iv"><?= esc($shiftName) ?></span></div><?php endif ?>
      </div>
    </div>
    <div class="ib">
      <div class="ibh"><div class="ibh-ic">🏫</div><div class="ibh-t">School Information</div></div>
      <div class="ibb">
        <div class="ir"><span class="il">School</span><span class="iv"><?= esc($schoolName) ?></span></div>
        <?php if($schoolAddr): ?><div class="ir"><span class="il">Address</span><span class="iv"><?= esc($schoolAddr) ?></span></div><?php endif ?>
        <?php if($schoolPhone): ?><div class="ir"><span class="il">Phone</span><span class="iv"><?= esc($schoolPhone) ?></span></div><?php endif ?>
        <?php if($schoolEmail): ?><div class="ir"><span class="il">Email</span><span class="iv"><?= esc($schoolEmail) ?></span></div><?php endif ?>
        <?php if($dir1Name): ?><div class="ir"><span class="il"><?= esc($dir1Title) ?></span><span class="iv"><?= esc($dir1Name) ?></span></div><?php endif ?>
        <?php if($principalName): ?><div class="ir"><span class="il"><?= esc($principalTitle) ?></span><span class="iv"><?= esc($principalName) ?></span></div><?php endif ?>
      </div>
    </div>
  </div>

  <!-- Parent strip -->
  <div class="par">
    <div class="par-inner">
      <div class="par-av">
        <?php if($fatherPic): ?><img src="<?= esc($fatherPic) ?>" alt="">
        <?php else: ?><?= esc(strtoupper(substr($fatherName,0,2))) ?><?php endif ?>
      </div>
      <div style="flex:1;min-width:0;">
        <div class="par-lbl">Father / Guardian</div>
        <div class="par-name"><?= esc($fatherName) ?></div>
        <div class="par-cont"><?= esc($fatherPhone) ?></div>
      </div>
    </div>
    <div class="par-row">
      <div class="pc"><div class="pcl">Father Contact</div><div class="pcv"><?= esc($student['fath_num'] ?? '—') ?></div></div>
      <div class="pc"><div class="pcl">WhatsApp</div><div class="pcv"><?= esc($student['whatsapp_num'] ?? '—') ?></div></div>
      <div class="pc"><div class="pcl">City</div><div class="pcv"><?= esc($cityName ?? '—') ?></div></div>
    </div>
  </div>

  <!-- Welcome message -->
  <div class="msg">
    <div class="msg-eye">✦ Message from Management ✦</div>
    <div class="msg-sal">Dear <?= esc($fatherName) ?> &amp; Dear <?= esc($studentName) ?>,</div>
    <div class="msg-body">
      <p>We warmly welcome you to our school family. Thank you for choosing <strong><?= esc($schoolName) ?></strong> for your child's educational journey. We are committed to providing quality education, character building, and a safe, nurturing environment.</p>
      <p>Our dedicated team will support <?= esc($studentName) ?> at every step — academically and personally. We look forward to working together for your child's bright future. Please always feel free to reach out to us. <em>With warm regards, <?= esc($principalName ?: ($dir1Name ?: 'The Management')) ?></em></p>
    </div>
  </div>

  <!-- Bottom row: Instructions + Signatures + QR -->
  <div class="bottom">

    <!-- Instructions -->
    <div class="instr">
      <div class="instr-ttl"><i class="fas fa-thumbtack me-1"></i>Important Instructions</div>
      <div class="instr-list">
        <div class="ii"><div class="ii-n">1</div><div class="ii-t">Keep this letter safe — it is your official admission document. Present it when required by the administration.</div></div>
        <div class="ii"><div class="ii-n">2</div><div class="ii-t">Ensure punctual attendance every day. Consistent presence is essential for academic success.</div></div>
        <div class="ii"><div class="ii-n">3</div><div class="ii-t">Uphold the school's code of conduct, dress code, and discipline. Respect for all is mandatory.</div></div>
        <div class="ii"><div class="ii-n">4</div><div class="ii-t">Fee payment must be completed by the due date. Late payments may attract a fine per school policy.</div></div>
        <div class="ii"><div class="ii-n">5</div><div class="ii-t">Attend PTMs regularly. Updates are shared via Parent Portal, WhatsApp, and official notices.</div></div>
      </div>
    </div>

    <!-- Signatures -->
    <div class="sigs">
      <?php if($dir1Name): ?>
      <div class="sig">
        <div class="sig-img-h">
          <?php if($dir1Sig): ?><img src="<?= esc($dir1Sig) ?>" class="sig-img" alt="">
          <?php else: ?><div class="sig-stamp"><?= esc(strtoupper(substr($dir1Title,0,7))) ?><br><?= esc(strtoupper(substr($schoolName,0,7))) ?></div>
          <?php endif ?>
        </div>
        <div class="sig-line"></div>
        <div class="sig-name"><?= esc($dir1Name) ?></div>
        <div class="sig-ttl"><?= esc($dir1Title) ?></div>
      </div>
      <?php endif ?>
      <?php if($principalName): ?>
      <div class="sig">
        <div class="sig-img-h">
          <?php if($principalSig): ?><img src="<?= esc($principalSig) ?>" class="sig-img" alt="">
          <?php else: ?><div class="sig-stamp"><?= esc(strtoupper(substr($principalTitle,0,7))) ?><br><?= esc(strtoupper(substr($schoolName,0,7))) ?></div>
          <?php endif ?>
        </div>
        <div class="sig-line"></div>
        <div class="sig-name"><?= esc($principalName) ?></div>
        <div class="sig-ttl"><?= esc($principalTitle) ?></div>
      </div>
      <?php else: ?>
      <div class="sig">
        <div class="sig-img-h"><div class="sig-stamp">SCHOOL<br>STAMP</div></div>
        <div class="sig-line"></div>
        <div class="sig-name">Official Stamp</div>
        <div class="sig-ttl"><?= esc($schoolName) ?></div>
      </div>
      <?php endif ?>
    </div>

    <!-- QR block -->
    <div class="qr-blk">
      <img src="<?= esc($qrUrl) ?>" class="qr-img" alt="QR" loading="lazy">
      <div class="qr-lbl">Scan to Verify</div>
      <div class="qr-ref">WL-<?= esc($padId) ?>-<?= date('Y') ?></div>
      <div style="color:#7a849a;font-size:.65em;margin-top:.15em;"><i class="fas fa-calendar-alt me-1"></i><?= esc($today) ?></div>
    </div>

  </div><!-- /bottom -->

</div><!-- /body -->

<div class="gr"></div>

<!-- ══════ FOOTER ══════ -->
<div class="ftr">
  <div class="ftr-school"><?= esc($schoolName) ?></div>
  <div class="ftr-contacts">
    <?php if($schoolAddr): ?><span>📍 <strong><?= esc($schoolAddr) ?></strong></span><?php endif ?>
    <?php if($schoolPhone): ?><span>📞 <strong><?= esc($schoolPhone) ?></strong></span><?php endif ?>
    <?php if($schoolEmail): ?><span>✉ <strong><?= esc($schoolEmail) ?></strong></span><?php endif ?>
  </div>
</div>

<div class="bar-bot"></div>

</div><!-- /letter -->
</div><!-- /a4-wrap -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/dom-to-image-more@3.4.0/dist/dom-to-image-more.min.js" crossorigin="anonymous"></script>
<script src="<?= base_url('public/assets/js/modules/students/welcome-letter.js') ?>"></script>

<!-- ── WA Share Card: config injected server-side, zero extra round-trip ── -->
<script>
window.WA_CARD_CONFIG = {
    schoolName:  <?= json_encode($schoolName) ?>,
    schoolAddr:  <?= json_encode($schoolAddr) ?>,
    logoSrc:     <?= json_encode($logoSrc) ?>,
    studentName: <?= json_encode($studentName) ?>,
    studentPic:  <?= json_encode($studentPic) ?>,
    fatherName:  <?= json_encode($fatherName) ?>,
    regNum:      <?= json_encode($regNum) ?>,
    className:   <?= json_encode($className) ?>,
    sessionName: <?= json_encode($sessionName) ?>,
    admDate:     <?= json_encode($admDate) ?>,
    initials:    <?= json_encode($initials) ?>,
    /* Priority: student WA number → father phone → school WA */
    waNumber: <?= json_encode(
        preg_replace('/[^0-9]/', '',
            (!empty($student['whatsapp_num']) ? $student['whatsapp_num'] : '')
            ?: (!empty($fatherPhone) && $fatherPhone !== '—' ? $fatherPhone : '')
            ?: $schoolWA
            ?: ''
        )
    ) ?>,
};
document.addEventListener('DOMContentLoaded', function() {
    if (window.WaShareCard) {
        window.WaShareCard.init(window.WA_CARD_CONFIG);
    }
});
</script>
<script src="<?= base_url('public/assets/js/modules/students/wa-share-card.js') ?>"></script>
</body>
</html>