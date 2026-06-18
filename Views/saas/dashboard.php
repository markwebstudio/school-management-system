<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/apex-charts/apex-charts.css') ?>">
<style {csp-style-nonce}>
.saas-card  { border-radius:14px; border:none; box-shadow:0 2px 18px rgba(105,108,255,.08); }
.kpi        { padding:18px 20px; display:flex; align-items:center; gap:14px; background:#fff;
              border-radius:14px; box-shadow:0 2px 18px rgba(105,108,255,.08); }
.kpi-icon   { width:48px; height:48px; border-radius:12px; display:flex; align-items:center;
              justify-content:center; font-size:1.3rem; flex-shrink:0; }
.kpi-val    { font-size:1.5rem; font-weight:800; line-height:1; }
.kpi-lbl    { font-size:.72rem; color:#8892a4; margin-top:2px; }
.warn-row   { background:#fff8f0; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h5 class="fw-bold mb-1">
                <i class="ti tabler-building me-2 text-primary"></i>SaaS Dashboard
            </h5>
            <small class="text-muted">Developer-only — multi-tenant management portal</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('mws-saas-tenants') ?>"
               class="btn btn-primary btn-sm">
                <i class="ti tabler-plus me-1"></i>New Tenant
            </a>
            <a href="<?= base_url('mws-saas-subscriptions') ?>"
               class="btn btn-label-success btn-sm">
                <i class="ti tabler-receipt me-1"></i>Subscriptions
            </a>
        </div>
    </div>

    <!-- -- KPI Cards --------------------------------------------------- -->
    <div class="row g-3 mb-4">
        <?php foreach ([
            ['id' => 'kpi_tenants',  'label' => 'Total Tenants',         'color' => '#696cff', 'icon' => 'tabler-building'],
            ['id' => 'kpi_active',   'label' => 'Active Tenants',         'color' => '#28c76f', 'icon' => 'tabler-check'],
            ['id' => 'kpi_subs',     'label' => 'Active Subscriptions',   'color' => '#00cfe8', 'icon' => 'tabler-credit-card'],
            ['id' => 'kpi_expiring', 'label' => 'Expiring (30d)',          'color' => '#ff9f43', 'icon' => 'tabler-clock'],
            ['id' => 'kpi_monthly',  'label' => 'Revenue This Month',      'color' => '#28c76f', 'icon' => 'tabler-cash'],
            ['id' => 'kpi_annual',   'label' => 'Revenue This Year',       'color' => '#696cff', 'icon' => 'tabler-chart-bar'],
        ] as $k): ?>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="kpi">
                <div class="kpi-icon" style="background:<?= $k['color'] ?>15;">
                    <i class="ti <?= $k['icon'] ?>" style="color:<?= $k['color'] ?>;"></i>
                </div>
                <div>
                    <div class="kpi-val" id="<?= $k['id'] ?>" style="color:<?= $k['color'] ?>;">—</div>
                    <div class="kpi-lbl"><?= $k['label'] ?></div>
                </div>
            </div>
        </div>
        <?php endforeach ?>
    </div>

    <!-- -- Charts ------------------------------------------------------ -->
    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card saas-card">
                <div class="card-header">
                    <h6 class="fw-bold mb-0">Monthly Revenue Trend</h6>
                </div>
                <div class="card-body">
                    <div id="revChart" style="height:250px;"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card saas-card h-100">
                <div class="card-header">
                    <h6 class="fw-bold mb-0">Plan Distribution</h6>
                </div>
                <div class="card-body d-flex align-items-center">
                    <div id="planChart" style="height:220px;width:100%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- -- Expiring + Recent ------------------------------------------- -->
    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card saas-card">
                <div class="card-header">
                    <h6 class="fw-bold mb-0" style="color:#ff9f43;">
                        <i class="ti tabler-alert-triangle me-1"></i>
                        Expiring Subscriptions (30 days)
                    </h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tenant</th>
                                    <th>Plan</th>
                                    <th>Expires</th>
                                    <th>Days Left</th>
                                </tr>
                            </thead>
                            <tbody id="expiringTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card saas-card">
                <div class="card-header">
                    <h6 class="fw-bold mb-0">Recent Tenants</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tenant</th>
                                    <th>Plan</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="recentTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <script src="<?= base_url('public/assets/libs/apex-charts/apexcharts.js') ?>"></script>
    <?= script_tag('public/assets/js/modules/saas/saas-dashboard.js') ?>
<?= $this->endSection() ?>