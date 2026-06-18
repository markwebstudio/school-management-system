<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.css') ?>">
<style <?= csp_style_nonce() ?>>
.mod-card {
    border: 1.5px solid var(--bs-border-color);
    border-radius: 14px;
    padding: 1rem 1.1rem;
    display: flex;
    align-items: center;
    gap: 14px;
    background: var(--bs-body-bg);
    transition: border-color .2s, background .2s, box-shadow .2s;
    position: relative;
}
.mod-card.enabled  { border-color: #28c76f40; background: #28c76f06; }
.mod-card.disabled { border-color: #ea545540; background: #ea545506; opacity: .8; }
.mod-card.core     { border-color: #696cff40; }
.mod-card:hover    { box-shadow: 0 4px 18px rgba(105,108,255,.1); }
.mod-icon {
    width: 46px; height: 46px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.25rem; flex-shrink: 0;
}
.mod-name  { font-size: .88rem; font-weight: 600; }
.mod-meta  { font-size: .7rem; color: #8892a4; margin-top: 2px; }
.mod-date  { font-size: .68rem; color: #8892a4; margin-top: 3px; }
.core-lock { position: absolute; top: 8px; right: 8px; font-size: .6rem; color: #696cff; }
/* Toggle switch */
.mws-tog { position: relative; display: inline-block; width: 40px; height: 22px; flex-shrink: 0; }
.mws-tog input { opacity: 0; width: 0; height: 0; }
.mws-tog-sl { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
              background: #c4c9d4; border-radius: 22px; transition: .25s; }
.mws-tog-sl:before { content: ''; position: absolute; width: 16px; height: 16px;
                      left: 3px; bottom: 3px; background: #fff; border-radius: 50%; transition: .25s; }
.mws-tog input:checked + .mws-tog-sl { background: #28c76f; }
.mws-tog input:checked + .mws-tog-sl:before { transform: translateX(18px); }
.mws-tog input:disabled + .mws-tog-sl { opacity: .5; cursor: not-allowed; }
/* KPI chips */
.chip { display: inline-flex; align-items: center; gap: 5px; padding: 6px 14px;
        border-radius: 30px; font-size: .8rem; font-weight: 600; }
/* History row */
.hist-row { font-size: .75rem; padding: 6px 0; border-bottom: 1px solid var(--bs-border-color); }
.hist-row:last-child { border-bottom: none; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Back + Header -->
    <div class="d-flex align-items-center gap-3 mb-3 flex-wrap">
        <a href="<?= base_url('mws-saas-tenants') ?>" class="btn btn-sm btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i>Tenants
        </a>
        <div>
            <h4 class="fw-bold mb-0"><i class="ti tabler-puzzle me-2 text-primary"></i>Module Control</h4>
            <small class="text-muted">
                School: <strong><?= esc($tenant['school_name'] ?? $tenant['tenant_name']) ?></strong>
                &nbsp;·&nbsp; Tenant Code: <code><?= esc($tenant['tenant_code']) ?></code>
            </small>
        </div>
    </div>

    <!-- Info banner -->
    <div class="alert alert-primary d-flex gap-2 mb-4 py-2" style="font-size:.8rem;border-radius:10px;">
        <i class="ti tabler-info-circle fs-5 flex-shrink-0"></i>
        <span>
            <strong>Core modules</strong> (Dashboard, Students, Fees, Settings) are always enabled and cannot be disabled.
            Changes take effect <strong>immediately</strong> — no restart needed.
            Cache clears automatically on save.
        </span>
    </div>

    <!-- KPI chips -->
    <div class="d-flex gap-2 flex-wrap mb-4">
        <div class="chip" style="background:#696cff15;color:#696cff;" id="chipTotal">— Total</div>
        <div class="chip" style="background:#28c76f15;color:#28c76f;" id="chipEnabled">— Enabled</div>
        <div class="chip" style="background:#ea545515;color:#ea5455;" id="chipDisabled">— Disabled</div>
    </div>

    <!-- Action bar -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-label-success" onclick="enableAll()">
                <i class="ti tabler-checks me-1"></i>Enable All
            </button>
            <button class="btn btn-sm btn-label-danger" onclick="disableAll()">
                <i class="ti tabler-x me-1"></i>Disable All Non-Core
            </button>
            <button class="btn btn-sm btn-label-secondary" onclick="loadHistory()">
                <i class="ti tabler-history me-1"></i>History
            </button>
        </div>
        <button class="btn btn-sm btn-success" onclick="saveAll()">
            <i class="ti tabler-device-floppy me-1"></i>Save All Settings
        </button>
    </div>

    <!-- Module grid -->
    <div class="row g-3" id="moduleGrid">
        <div class="col-12 text-center py-5 text-muted">
            <span class="spinner-border spinner-border-sm me-2"></span>Loading modules...
        </div>
    </div>

    <!-- History panel -->
    <div class="card mt-4" id="historyCard" style="display:none;">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center">
            <span><i class="ti tabler-history me-2"></i>Change History</span>
            <button class="btn btn-xs btn-label-secondary btn-sm" onclick="document.getElementById('historyCard').style.display='none'">
                <i class="ti tabler-x"></i>
            </button>
        </div>
        <div class="card-body p-3" id="historyBody">
            <div class="text-center py-3"><span class="spinner-border spinner-border-sm"></span></div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script src="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.all.min.js') ?>"></script>
    <script>
window._PAGE = { TENANT_ID: <?= (int)$tenantId ?> };
</script>
    <?= script_tag('public/assets/js/modules/settings/manage-client-modules.js') ?>
<?= $this->endSection() ?>