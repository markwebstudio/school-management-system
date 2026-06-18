<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="misc-wrapper" style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:60vh;text-align:center;">

        <div style="width:80px;height:80px;border-radius:20px;
                    background:linear-gradient(135deg,#ea5455,#ff7b7b);
                    display:flex;align-items:center;justify-content:center;
                    font-size:2rem;color:#fff;margin-bottom:1.5rem;
                    box-shadow:0 8px 24px rgba(234,84,85,.3);">
            <i class="ti tabler-shield-x"></i>
        </div>

        <h2 class="mb-2 fw-bold" style="font-size:1.4rem;">Access Denied</h2>
        <p class="text-muted mb-4" style="max-width:400px;font-size:.9rem;">
            <?= esc(session()->getFlashdata('rbac_error') ?? 'You do not have permission to access this section.') ?>
        </p>

        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <a href="<?= base_url('mws-dashboard') ?>" class="btn btn-primary">
                <i class="ti tabler-home me-1"></i> Go to Dashboard
            </a>
            <a href="javascript:history.back()" class="btn btn-outline-secondary">
                <i class="ti tabler-arrow-left me-1"></i> Go Back
            </a>
        </div>

        <div class="mt-4 p-3 rounded" style="background:#fff8f8;border:1px solid #ffd0d0;max-width:380px;">
            <p class="mb-1" style="font-size:.78rem;color:#c23434;font-weight:600;">
                <i class="ti tabler-info-circle me-1"></i> Why am I seeing this?
            </p>
            <p class="mb-0 text-muted" style="font-size:.75rem;">
                Your account role (<strong><?= esc(session()->get('role') ?? 'unknown') ?></strong>) does not
                have access to this module. If you need access, please contact your system administrator.
            </p>
        </div>

    </div>
</div>

<?= $this->endSection() ?>