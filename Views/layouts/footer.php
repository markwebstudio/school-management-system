<?php
$_fs = layout_get_footer_settings();

$_devName    = ! empty($_fs['company_name'])   ? $_fs['company_name']   : 'Software Developer';
$_devUrl     = ! empty($_fs['website_url'])    ? $_fs['website_url']    : '#';
$_schoolName = ! empty($_fs['school_name'])    ? $_fs['school_name']    : 'School Management System';
$_copyYear   = ! empty($_fs['copyright_year']) ? $_fs['copyright_year'] : date('Y');
$_copyText   = ! empty($_fs['copyright_text']) ? $_fs['copyright_text'] : 'All rights reserved.';
$_showPowBy  = (int)($_fs['show_powered_by'] ?? 1);
$_hasContact = ! empty($_fs['contact_email']) || ! empty($_fs['whatsapp_num']);

$_footBg = layout_get_developer_setting('footer_bg', '');
$_fpColor = layout_get_developer_setting('pagebar_bg', '#696cff');
?>

<footer class="content-footer footer bg-footer-theme"
        <?php if ($_footBg): ?>
        style="background-color:<?= esc($_footBg) ?> !important;"
        <?php endif ?>>
  <div class="container-xxl">
    <div class="footer-container d-flex align-items-center justify-content-between py-3 flex-md-row flex-column gap-2">

      <!-- Left: School branding + copyright -->
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span style="display:inline-flex;align-items:center;gap:7px;
                     background:<?= $_fpColor ?>14;border:1.5px solid <?= $_fpColor ?>28;
                     border-radius:22px;padding:3px 13px 3px 5px;">
          <span style="width:26px;height:26px;border-radius:50%;background:linear-gradient(135deg,<?= $_fpColor ?>,<?= $_fpColor ?>dd);
                       display:inline-flex;align-items:center;justify-content:center;
                       font-size:.65rem;color:#fff;font-weight:800;flex-shrink:0;">
              &#127981;
          </span>
          <span style="font-size:.76rem;font-weight:700;color:<?= $_fpColor ?>;">
              <?= esc($_schoolName) ?>
          </span>
        </span>
        <span class="text-body d-none d-sm-inline" style="font-size:.76rem;opacity:.8;">
            &copy; <?= esc($_copyYear) ?> <?= esc($_copyText) ?>
        </span>
      </div>

      <!-- Center: made with heart -->
      <?php if ($_showPowBy): ?>
      <div class="text-body d-flex align-items-center gap-1" style="font-size:.78rem;opacity:.85;">
          Made with
          <svg width="13" height="13" viewBox="0 0 24 24" fill="#ea5455">
              <path d="M12 21.593c-5.63-5.539-11-10.297-11-14.402C1 3.379 4.068 1 7.5 1c1.978 0 3.926 1.21 4.5 3.079C12.574 2.21 14.522 1 16.5 1 19.932 1 23 3.379 23 7.191c0 4.105-5.37 8.863-11 14.402z"/>
          </svg>
          by
          <?php if ($_hasContact): ?>
              <a href="#" style="color:<?= $_fpColor ?>;font-weight:700;text-decoration:none;"
                 onclick="event.preventDefault();openDevContact();">
                  <?= esc($_devName) ?>
              </a>
          <?php else: ?>
              <a href="<?= esc($_devUrl) ?>" target="_blank"
                 style="color:<?= $_fpColor ?>;font-weight:700;text-decoration:none;">
                  <?= esc($_devName) ?>
              </a>
          <?php endif ?>
      </div>
      <?php endif ?>

      <!-- Right: copyright mobile -->
      <div class="d-flex align-items-center gap-3">
          <span class="text-body d-sm-none" style="font-size:.7rem;opacity:.7;">
              &copy; <?= esc($_copyYear) ?>
          </span>
      </div>

    </div>
  </div>
</footer>

<?php if ($_hasContact && $_showPowBy): ?>
<div id="devContactModal" onclick="if(event.target===this)this.style.display='none'"
     style="display:none;position:fixed;inset:0;z-index:99999;
            background:rgba(10,10,25,.6);backdrop-filter:blur(10px);
            align-items:center;justify-content:center;">
  <div style="background:#fff;border-radius:24px;max-width:400px;width:92%;
              overflow:hidden;box-shadow:0 32px 80px rgba(0,0,0,.28);
              animation:dcPop .3s cubic-bezier(.34,1.56,.64,1);">

    <div style="background:linear-gradient(135deg,<?= $_fpColor ?>,<?= $_fpColor ?>99);
                padding:24px 24px 20px;position:relative;overflow:hidden;">
      <div style="position:absolute;top:-35px;right:-35px;width:120px;height:120px;
                  border-radius:50%;background:rgba(255,255,255,.1);pointer-events:none;"></div>
      <div style="position:relative;display:flex;align-items:center;gap:12px;">
        <div style="width:48px;height:48px;border-radius:13px;
                    background:rgba(255,255,255,.22);border:2px solid rgba(255,255,255,.38);
                    display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;">
            💻
        </div>
        <div>
          <h5 style="color:#fff;font-weight:800;margin:0 0 2px;font-size:.95rem;">
              <?= esc($_devName) ?>
          </h5>
          <?php if (! empty($_fs['company_tagline'])): ?>
          <p style="color:rgba(255,255,255,.75);font-size:.74rem;margin:0;">
              <?= esc($_fs['company_tagline']) ?>
          </p>
          <?php endif ?>
        </div>
      </div>
    </div>

    <div style="padding:18px 24px 12px;">
      <?php if (! empty($_fs['footer_text'])): ?>
      <p style="color:#4b5563;font-size:.84rem;margin-bottom:16px;line-height:1.6;
                padding:10px 14px;background:#f8f8ff;border-radius:9px;
                border-left:3px solid <?= $_fpColor ?>;">
          <?= esc($_fs['footer_text']) ?>
      </p>
      <?php endif ?>

      <div style="display:flex;flex-direction:column;gap:9px;">

        <?php if (! empty($_fs['whatsapp_num'])): ?>
        <?php $waNum = preg_replace('/\D/', '', $_fs['whatsapp_num']); ?>
        <a href="https://wa.me/<?= $waNum ?>?text=<?= urlencode('Hi ' . $_devName . ', I need technical support for ' . $_schoolName . '.') ?>"
           target="_blank"
           style="display:flex;align-items:center;gap:12px;padding:12px 14px;
                  background:linear-gradient(135deg,#f0fff8,#e4fef0);
                  border:1.5px solid #b8e6c9;border-radius:12px;text-decoration:none;
                  transition:all .18s;"
           onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 5px 16px rgba(37,211,102,.2)'"
           onmouseout="this.style.transform='';this.style.boxShadow=''">
          <div style="width:40px;height:40px;border-radius:10px;background:#25d366;flex-shrink:0;
                      display:flex;align-items:center;justify-content:center;
                      box-shadow:0 3px 10px rgba(37,211,102,.38);">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="#fff">
              <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884"/>
            </svg>
          </div>
          <div style="flex:1;">
            <div style="color:#155724;font-weight:800;font-size:.84rem;">WhatsApp</div>
            <div style="color:#27ae60;font-size:.74rem;"><?= esc($_fs['whatsapp_num']) ?></div>
          </div>
          <span style="background:#c8f0d8;color:#155724;font-size:.66rem;font-weight:700;
                       padding:2px 9px;border-radius:12px;flex-shrink:0;">Chat Now</span>
        </a>
        <?php endif ?>

        <?php if (! empty($_fs['contact_email'])): ?>
        <a href="mailto:<?= esc($_fs['contact_email']) ?>?subject=<?= urlencode('Support - ' . $_schoolName) ?>"
           style="display:flex;align-items:center;gap:12px;padding:12px 14px;
                  background:linear-gradient(135deg,#f0f0ff,#eaeaff);
                  border:1.5px solid #d4d4ff;border-radius:12px;text-decoration:none;
                  transition:all .18s;"
           onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 5px 16px <?= $_fpColor ?>2a'"
           onmouseout="this.style.transform='';this.style.boxShadow=''">
          <div style="width:40px;height:40px;border-radius:10px;background:<?= $_fpColor ?>;flex-shrink:0;
                      display:flex;align-items:center;justify-content:center;
                      box-shadow:0 3px 10px <?= $_fpColor ?>44;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2">
              <rect x="2" y="4" width="20" height="16" rx="3"/>
              <path d="M2 7l10 7 10-7"/>
            </svg>
          </div>
          <div style="flex:1;">
            <div style="color:#2d2b8c;font-weight:800;font-size:.84rem;">Email</div>
            <div style="color:<?= $_fpColor ?>;font-size:.74rem;"><?= esc($_fs['contact_email']) ?></div>
          </div>
          <span style="background:#e0e0ff;color:<?= $_fpColor ?>;font-size:.66rem;font-weight:700;
                       padding:2px 9px;border-radius:12px;flex-shrink:0;">Send Mail</span>
        </a>
        <?php endif ?>

      </div>
    </div>

    <div style="padding:12px 24px 18px;display:flex;align-items:center;justify-content:space-between;
                border-top:1px solid #f0f0f8;margin-top:12px;">
      <span style="font-size:.68rem;color:#bbb;">
          &copy; <?= esc($_copyYear) ?> <?= esc($_devName) ?>
      </span>
      <button onclick="document.getElementById('devContactModal').style.display='none'"
              style="background:#f4f5fb;border:none;padding:7px 20px;border-radius:9px;
                     cursor:pointer;font-size:.8rem;font-weight:700;color:#6b7280;"
              onmouseover="this.style.background='#eaebff'"
              onmouseout="this.style.background='#f4f5fb'">
          Close
      </button>
    </div>

  </div>
</div>
<style>
@keyframes dcPop {
  from { transform:scale(.88) translateY(10px); opacity:0; }
  to   { transform:scale(1)   translateY(0);    opacity:1; }
}
</style>
<script>
function openDevContact() {
    document.getElementById('devContactModal').style.display = 'flex';
}
</script>
<?php endif ?>