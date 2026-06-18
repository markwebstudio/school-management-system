<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
<style>
.history-card { border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08); }
.session-card {
    display:flex;align-items:center;gap:12px;
    padding:12px 14px;border-radius:12px;
    border:1px solid #eeeeff;margin-bottom:8px;
    background:#f8f8ff;transition:border-color .15s;
}
.session-card.current { border-color:#696cff;background:#696cff08; }
.session-card:hover   { border-color:#696cffaa; }
.device-icon {
    width:40px;height:40px;border-radius:10px;
    display:flex;align-items:center;justify-content:center;
    font-size:1.2rem;flex-shrink:0;
}
.log-row {
    display:flex;align-items:center;gap:10px;
    padding:8px 14px;border-bottom:1px solid #f4f4f8;
    font-size:.8rem;
}
.log-row:last-child { border-bottom:none; }
.log-dot { width:8px;height:8px;border-radius:50%;flex-shrink:0; }
.page-btn {
    padding:4px 10px;border-radius:6px;border:1px solid #eeeeff;
    background:#fff;color:#696cff;font-size:.78rem;cursor:pointer;
    transition:all .15s;text-decoration:none;display:inline-block;
}
.page-btn:hover,.page-btn.active { background:#696cff;color:#fff;border-color:#696cff; }
.page-btn.disabled { opacity:.4;pointer-events:none; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb -->
    <div class="d-flex align-items-center gap-2 mb-3" style="font-size:.82rem;color:#8892a4;">
        <a href="<?= base_url('mws-dashboard') ?>" style="color:#8892a4;text-decoration:none;">Dashboard</a>
        <i class="ti tabler-chevron-right"></i>
        <a href="<?= base_url('mws-my-profile') ?>" style="color:#8892a4;text-decoration:none;">My Profile</a>
        <i class="ti tabler-chevron-right"></i>
        <span class="text-primary">Login History</span>
    </div>

    <!-- ══ Active Sessions ════════════════════════════════════════════════════ -->
    <div class="card history-card mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="mb-0 fw-bold" style="font-size:.9rem;">
                    <i class="ti tabler-device-desktop me-2 text-primary"></i>
                    Active Sessions
                    <span class="badge bg-label-primary ms-2"><?= count($activeSessions) ?></span>
                </h6>
                <small class="text-muted" style="font-size:.74rem;">
                    Sessions expire after 2 hours of inactivity
                </small>
            </div>

            <?php if (empty($activeSessions)): ?>
            <div class="text-center py-4 text-muted" style="font-size:.84rem;">No active sessions found.</div>
            <?php else: ?>
            <?php foreach ($activeSessions as $sess):
                $isCurrent = ($sess['session_id'] === $currentSessionId);
                $ua        = $sess['user_agent'] ?? '';
                $isMobile  = stripos($ua, 'Mobile') !== false || stripos($ua, 'Android') !== false;
                $isTablet  = stripos($ua, 'iPad') !== false || stripos($ua, 'Tablet') !== false;
                $deviceIcon = $isMobile ? 'ti-device-mobile' : ($isTablet ? 'ti-device-tablet' : 'ti-device-desktop');
                $iconColor  = $isCurrent ? '#696cff' : '#8892a4';
                // Parse rough browser name
                preg_match('/(Chrome|Firefox|Safari|Edge|Opera)/', $ua, $bm);
                $browser = $bm[1] ?? 'Unknown Browser';
            ?>
            <div class="session-card <?= $isCurrent ? 'current' : '' ?>">
                <div class="device-icon"
                     style="background:<?= $isCurrent ? '#696cff18' : '#f0f0f8' ?>;color:<?= $iconColor ?>;">
                    <i class="ti <?= $deviceIcon ?>"></i>
                </div>
                <div style="flex:1;min-width:0;">
                    <div class="fw-semibold text-truncate" style="font-size:.84rem;">
                        <?= esc($browser) ?>
                        <?php if ($isCurrent): ?>
                        <span class="badge bg-label-success ms-1" style="font-size:.6rem;">Current</span>
                        <?php endif ?>
                    </div>
                    <div class="text-muted text-truncate" style="font-size:.72rem;">
                        IP: <?= esc($sess['ip_address']) ?> &nbsp;·&nbsp;
                        Last active: <?= date('d M Y, H:i', strtotime($sess['last_activity'])) ?>
                    </div>
                </div>
                <?php if (! $isCurrent): ?>
                <button class="btn btn-sm btn-label-danger" style="font-size:.72rem;padding:3px 10px;"
                        onclick="revokeSession('<?= esc($sess['session_id']) ?>', this)">
                    <i class="ti tabler-logout me-1"></i>Revoke
                </button>
                <?php else: ?>
                <span style="font-size:.72rem;color:#696cff;">
                    <i class="ti tabler-circle-check me-1"></i>This Device
                </span>
                <?php endif ?>
            </div>
            <?php endforeach ?>
            <?php endif ?>
        </div>
    </div>

    <!-- ══ Login History Log ══════════════════════════════════════════════════ -->
    <div class="card history-card">
        <div class="card-body p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="mb-0 fw-bold" style="font-size:.9rem;">
                    <i class="ti tabler-history me-2 text-warning"></i>
                    Login History
                    <span class="badge bg-label-warning ms-2"><?= number_format($total) ?> records</span>
                </h6>
            </div>

            <?php if (empty($logs)): ?>
            <div class="text-center py-5 text-muted" style="font-size:.84rem;">
                <i class="ti tabler-history" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:8px;"></i>
                No login history found.
            </div>
            <?php else: ?>

            <!-- Log table -->
            <div style="border:1px solid #f0f0f8;border-radius:10px;overflow:hidden;">
                <div style="display:grid;grid-template-columns:auto 1fr 140px 80px;
                            gap:0;background:#f8f8ff;padding:8px 14px;
                            font-size:.72rem;font-weight:600;color:#8892a4;text-transform:uppercase;letter-spacing:.06em;">
                    <div style="width:24px;"></div>
                    <div>Device / IP Address</div>
                    <div>Date & Time</div>
                    <div>Result</div>
                </div>

                <?php foreach ($logs as $log):
                    $success = (bool) $log['success'];
                    $dotColor = $success ? '#28c76f' : '#ea5455';
                    $ua = $log['user_agent'] ?? '';
                    preg_match('/(Chrome|Firefox|Safari|Edge|Opera|Mobile)/', $ua, $bm);
                    $browser = $bm[1] ?? 'Unknown';
                ?>
                <div class="log-row">
                    <div class="log-dot" style="background:<?= $dotColor ?>;"></div>
                    <div style="min-width:0;">
                        <div class="fw-semibold text-truncate">
                            <?= esc($browser) ?> &nbsp;·&nbsp;
                            <span class="text-muted"><?= esc($log['ip_address']) ?></span>
                        </div>
                        <div class="text-muted text-truncate" style="font-size:.68rem;">
                            <?= esc(substr($ua, 0, 80)) ?><?= strlen($ua) > 80 ? '…' : '' ?>
                        </div>
                    </div>
                    <div style="white-space:nowrap;color:#5e5873;font-size:.78rem;">
                        <?= date('d M Y', strtotime($log['attempted_at'])) ?><br>
                        <span class="text-muted"><?= date('H:i:s', strtotime($log['attempted_at'])) ?></span>
                    </div>
                    <div>
                        <span style="font-size:.68rem;padding:2px 7px;border-radius:10px;font-weight:600;
                                     background:<?= $success ? '#28c76f18' : '#ea545518' ?>;
                                     color:<?= $success ? '#28c76f' : '#ea5455' ?>;">
                            <?= $success ? '✓ Success' : '✗ Failed' ?>
                        </span>
                    </div>
                </div>
                <?php endforeach ?>
            </div>

            <!-- Pagination -->
            <?php if ($total > $perPage):
                $totalPages = ceil($total / $perPage);
            ?>
            <div class="d-flex align-items-center justify-content-between mt-3">
                <div style="font-size:.78rem;color:#8892a4;">
                    Showing <?= (($page - 1) * $perPage) + 1 ?>–<?= min($page * $perPage, $total) ?> of <?= $total ?> records
                </div>
                <div class="d-flex gap-1">
                    <a href="?page=<?= max(1, $page - 1) ?>"
                       class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">‹ Prev</a>

                    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <a href="?page=<?= $p ?>"
                       class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                    <?php endfor ?>

                    <a href="?page=<?= min($totalPages, $page + 1) ?>"
                       class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">Next ›</a>
                </div>
            </div>
            <?php endif ?>

            <?php endif ?>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script>
const BASE = '<?= base_url() ?>';

function revokeSession(sessionId, btn) {
    Swal.fire({
        title: 'Revoke Session?',
        text: 'This will sign out that device immediately.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ea5455',
        confirmButtonText: 'Yes, Revoke',
    }).then(result => {
        if (!result.isConfirmed) return;

        btn.disabled = true;
        btn.innerHTML = '<i class="ti tabler-loader-2"></i>';

        $.ajax({
            url: BASE + 'mws-my-profile/revoke-session',
            type: 'POST',
            data: { session_id: sessionId },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
            },
            success: r => {
                if (r.status) {
                    btn.closest('.session-card').style.opacity = '.4';
                    btn.innerHTML = '✓ Revoked';
                    Swal.fire({ icon:'success', title:'Revoked!', timer: 1200, showConfirmButton: false });
                } else {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="ti tabler-logout me-1"></i>Revoke';
                    Swal.fire('Error', r.message, 'error');
                }
            }
        });
    });
}
</script>
<?= $this->endSection() ?>