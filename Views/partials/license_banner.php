<?php
// app/Views/partials/license_banner.php
// Inserted right after <body> in layouts/main.php

$lic = license_status();
if (! ($lic['expired'] ?? 0) && ! ($lic['warning'] ?? 0)) return;

// Warning banner: hide if user already dismissed in last 24h (server-side session)
if (($lic['warning'] ?? 0) && ! ($lic['expired'] ?? 0)) {
    $dismissedUntil = session()->get('_lic_banner_dismissed_until');
    if ($dismissedUntil && $dismissedUntil > time()) return; // still dismissed
}
// Expired banner: NEVER auto-hide — always show on every page load
?>
<style>
#lic-banner {
    position:  fixed;
    top:       0;
    left:      0;
    right:     0;
    z-index:   99999;
    font-family: inherit;
}
/* Push everything below banner down */
body.has-lic-banner                         { padding-top: 58px !important; }
body.has-lic-banner .layout-navbar          { top: 58px !important; }
body.has-lic-banner #layout-menu            { top: 58px !important; height: calc(100% - 58px) !important; }
body.has-lic-banner .layout-page           { padding-top: 0 !important; }
</style>
<style>
@keyframes urgentPulse {
    0%,100% { opacity:1; transform:scale(1); }
    50%      { opacity:.7; transform:scale(1.05); }
}
</style>

<?php if (($lic['expired'] ?? 0)):  ?>

<!-- -- EXPIRED — always visible, no dismiss option ------------------------ -->
<div id="lic-banner">
    <div style="background:linear-gradient(135deg,#ea5455,#c23434);
                display:flex;align-items:center;justify-content:space-between;
                padding:0 20px;height:58px;gap:12px;
                box-shadow:0 4px 20px rgba(234,84,85,.5);">

        <div style="display:flex;align-items:center;gap:10px;flex:1;min-width:0;">
            <span style="flex-shrink:0;animation:lockPulse 1.5s infinite;"><i class="fas fa-lock" style="font-size:1.3rem;"></i></span>
            <div>
                <div style="color:#fff;font-weight:800;font-size:.9rem;">
                    License Expired — <?= date('d M Y', strtotime(($lic['expiry'] ?? ''))) ?>
                </div>
                <div style="color:rgba(255,255,255,.8);font-size:.74rem;margin-top:1px;">
                    System access is restricted.
                    <?= ! empty(($lic['client'] ?? '') ?? '') ? ' Client: <strong>' . esc(($lic['client'] ?? '')) . '</strong>' : '' ?>
                    Contact your software engineer to renew.
                </div>
            </div>
        </div>

        <?php if (is_developer()): ?>
        <!-- Only developer can see the renew link -->
        <a href="<?= base_url('mws-developer-mode?tab=app') ?>"
           style="background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.45);
                  color:#fff;padding:6px 16px;border-radius:8px;
                  font-size:.8rem;font-weight:700;text-decoration:none;
                  white-space:nowrap;flex-shrink:0;">
            <i class="fas fa-key me-1"></i>Update License
        </a>
        <?php endif ?>

    </div>
    <!-- Animated running stripe -->
    <div style="height:3px;background:rgba(0,0,0,.2);overflow:hidden;">
        <div style="height:100%;width:35%;background:rgba(255,255,255,.5);
                    animation:runStripe 1.8s linear infinite;"></div>
    </div>
</div>

<style>
@keyframes lockPulse  { 0%,100%{transform:scale(1);}   50%{transform:scale(1.25);} }
@keyframes runStripe  { from{margin-left:-35%;} to{margin-left:100%;}              }
</style>

<?php else: ?>

<!-- -- WARNING — dismissible for 24h via server session ------------------- -->
<?php
$days  = ($lic['days_left'] ?? 0);
$bg    = $days <= 1 ? 'linear-gradient(135deg,#ea5455,#c23434)'
       : ($days <= 3 ? 'linear-gradient(135deg,#ff9f43,#e17b0a)'
                     : 'linear-gradient(135deg,#f59e0b,#d97706)');
$emoji = $days <= 1 ? 'critical' : ($days <= 3 ? 'danger' : 'warning');
$msg   = $days === 0 ? 'License expires <strong>TODAY</strong> — ' . date('d M Y', strtotime(($lic['expiry'] ?? ''))) . '. Renew immediately.'
       : ($days === 1 ? 'License expires <strong>tomorrow</strong> (' . date('d M Y', strtotime(($lic['expiry'] ?? ''))) . '). Renew now.'
                      : 'License expires in <strong>' . $days . ' days</strong> on ' . date('d M Y', strtotime(($lic['expiry'] ?? ''))) . '.');
?>
<div id="lic-banner">
    <div style="background:<?= $bg ?>;
                display:flex;align-items:center;justify-content:space-between;
                padding:0 20px;height:58px;gap:12px;
                box-shadow:0 3px 14px rgba(245,158,11,.3);">

        <div style="display:flex;align-items:center;gap:10px;flex:1;min-width:0;">
            <?php
$iconClass = $emoji === 'critical' ? 'fas fa-exclamation-circle text-danger' : ($emoji === 'danger' ? 'fas fa-exclamation-circle text-danger' : 'fas fa-exclamation-triangle text-warning');
?>
<span style="flex-shrink:0;"><i class="<?= $iconClass ?>" style="font-size:1.1rem;"></i></span>
            <span style="color:#fff;font-size:.84rem;"><?= $msg ?></span>
        </div>

        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
            <a href="<?= base_url('mws-developer-mode?tab=app') ?>"
               style="background:rgba(255,255,255,.25);border:1.5px solid rgba(255,255,255,.5);
                      color:#fff;padding:5px 14px;border-radius:8px;
                      font-size:.78rem;font-weight:700;text-decoration:none;">
                <i class="fas fa-key me-1"></i>Renew License <i class="fas fa-arrow-right ms-1"></i>
            </a>
            <?php if ($days > 1): ?>
            <!-- Only show dismiss button when > 1 day left — 1 day = fixed banner -->
            <button id="licDismissBtn"
                    onclick="dismissLicBanner()"
                    style="background:rgba(0,0,0,.18);border:1px solid rgba(255,255,255,.3);
                           color:#fff;width:30px;height:30px;border-radius:7px;
                           cursor:pointer;font-size:.9rem;line-height:1;
                           display:flex;align-items:center;justify-content:center;"
                    title="Dismiss for 24 hours">
                <i class="fas fa-times"></i>
            </button>
            <?php else: ?>
            <!-- 1 day left: no dismiss, show urgent pulse -->
            <span style="background:rgba(255,255,255,.2);padding:4px 10px;border-radius:7px;
                         font-size:.72rem;font-weight:700;color:#fff;
                         animation:urgentPulse 1.2s infinite;">
                ? URGENT
            </span>
            <?php endif ?>
        </div>

    </div>
</div>

<script>
function dismissLicBanner() {
    // Tell server to mark banner dismissed for 24h in session
    fetch('<?= base_url('mws-dismiss-license-banner') ?>', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' }
    }).then(() => {
        const b = document.getElementById('lic-banner');
        if (b) {
            b.style.transition = 'transform .25s ease, opacity .25s ease';
            b.style.transform  = 'translateY(-100%)';
            b.style.opacity    = '0';
            setTimeout(() => {
                b.remove();
                document.body.classList.remove('has-lic-banner');
            }, 260);
        }
    });
}
</script>

<?php endif ?>

<script>
// Add body class so layout shifts below banner
document.addEventListener('DOMContentLoaded', function () {
    if (document.getElementById('lic-banner')) {
        document.body.classList.add('has-lic-banner');
    }
});
</script>