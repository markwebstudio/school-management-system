<?php
/**
 * Student Portal — Shared Layout Bottom
 * SAVE TO: app/Views/student_portal/_layout_bottom.php
 */
?>
<!-- ↓↓ CONTENT ENDS ABOVE ↓↓ -->
    </div><!-- /sp-content -->
</div><!-- /sp-main -->
</div><!-- /sp-layout -->

<!-- Mobile overlay -->
<div id="sidebarOverlay" onclick="toggleSidebar()"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:199;"></div>

<script src="<?= base_url('public/assets/libs/jquery/jquery.js') ?>"></script>
<script {csp-script-nonce}>
const BASE_URL  = "<?= base_url() ?>";
const CSRF_NAME = "<?= csrf_token() ?>";
const CSRF_TOKEN= "<?= csrf_hash() ?>";

function toggleSidebar(){
    const s = document.getElementById('sidebar');
    const o = document.getElementById('sidebarOverlay');
    s.classList.toggle('open');
    o.style.display = s.classList.contains('open') ? 'block' : 'none';
}

function getCsrf(){ return {[CSRF_NAME]: CSRF_TOKEN}; }

// Generic alert toast
function showToast(msg, type='success'){
    const t = document.createElement('div');
    t.style.cssText = `position:fixed;bottom:20px;right:20px;z-index:9999;padding:12px 18px;border-radius:10px;font-size:.83rem;font-weight:600;max-width:320px;box-shadow:0 4px 20px rgba(0,0,0,.15);display:flex;align-items:center;gap:8px;`;
    t.style.background = type==='success' ? '#e5f9ee' : '#ffeae9';
    t.style.color      = type==='success' ? '#28c76f' : '#ea5455';
    t.style.border     = `1.5px solid ${type==='success'?'#a3e9bf':'#ffd0d0'}`;
    t.innerHTML = `<i style="font-size:1rem" class="icon-base ti ${type==='success'?'tabler-circle-check':'tabler-alert-circle'}"></i>${msg}`;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity='0'; t.style.transition='opacity .4s'; setTimeout(()=>t.remove(),400); }, 3000);
}
</script>