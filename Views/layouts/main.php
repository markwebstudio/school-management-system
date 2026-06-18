<?php
/**
 * main.php — Main Layout
 *
 * PHASE 2 UPDATED:
 *   student-actions.js → public/assets/js/modules/students/student-actions.js  ✅ (already correct)
 *   wa-modal.js        → NOT loaded globally (only on student pages that need it)
 *   Cache-busting uses filemtime() instead of time() — only changes when file changes
 */

use App\Models\MainPagesModel;
use App\Models\SubPagesModel;
use App\Models\InnerSubPagesModel;

$this->mainPagesModel    = new MainPagesModel();
$pages                   = $this->mainPagesModel->getPages();
$this->mainSubPagesModel = new SubPagesModel();
$this->innerPagesModel   = new InnerSubPagesModel();

$v = function(string $path): string {
    $full = FCPATH . $path;
    return '?v=' . (file_exists($full) ? filemtime($full) : '1');
};
?>
<!doctype html>
<html
    lang="en"
    class="layout-navbar-fixed layout-menu-fixed layout-compact"
    dir="ltr"
    data-skin="default"
    data-bs-theme="light"
    data-assets-path="<?= base_url('public/assets') ?>/"
    data-template="vertical-menu-template">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <title><?= esc($title ?? 'School Management System') ?></title>
    <link rel="icon" type="image/x-icon" href="<?= base_url('public/assets/img/favicon/favicon.ico') ?>" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"
          integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw=="
          crossorigin="anonymous" referrerpolicy="no-referrer" />
    <?= link_tag('public/assets/fonts/iconify-icons.css') ?>
    <?= script_tag('public/assets/libs/@algolia/autocomplete-js.js') ?>
    <?= link_tag('public/assets/libs/node-waves/node-waves.css') ?>
    <?= link_tag('public/assets/libs/pickr/pickr-themes.css') ?>
    <?= link_tag('public/assets/css/core.css') ?>
    <?= link_tag('public/assets/css/demo.css') ?>
    <?= link_tag('public/assets/libs/perfect-scrollbar/perfect-scrollbar.css') ?>
    <?= $this->renderSection('stylesheets') ?>
    <?= script_tag('public/assets/js/helpers.js') ?>
    <?= script_tag('public/assets/js/config.js') ?>
    <script <?= csp_script_nonce() ?>>
        const BASE_URL     = "<?= base_url() ?>";
        const CSRF_TOKEN   = "<?= csrf_hash() ?>";
        const CSRF_NAME    = "<?= csrf_token() ?>";
        const CURRENT_ROLE = "<?= esc(session()->get('role') ?? '') ?>";
        const TENANT_ID    = <?= (int)(session()->get('tenant_id') ?? 1) ?>;
    </script>
</head>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?= $this->include('layouts/sidebar') ?>
            <div class="layout-page">
                <?= $this->include('layouts/header') ?>
                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        <?= $this->include('partials/license_banner') ?>
                        <?= $this->renderSection('content') ?>
                    </div>
                    <?= $this->include('layouts/footer') ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>

    <!-- ── Core vendor JS ────────────────────────────────────────────────── -->
    <?= script_tag('public/assets/libs/jquery/jquery.js') ?>
    <?= script_tag('public/assets/libs/popper/popper.js') ?>
    <?= script_tag('public/assets/js/bootstrap.js') ?>
    <?= script_tag('public/assets/libs/node-waves/node-waves.js') ?>
    <?= script_tag('public/assets/libs/pickr/pickr.js') ?>
    <?= script_tag('public/assets/libs/perfect-scrollbar/perfect-scrollbar.js') ?>
    <?= script_tag('public/assets/libs/hammer/hammer.js') ?>
    <?= script_tag('public/assets/libs/i18n/i18n.js') ?>
    <?= script_tag('public/assets/js/menu.js') ?>
    <?= script_tag('public/assets/js/main.js') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>

    <!-- ── Student actions — global (edit/withdraw modal on every page) ─── -->
    <!-- NEW PATH: modules/students/student-actions.js -->
    <?= script_tag('public/assets/js/modules/students/student-actions.js' . $v('public/assets/js/modules/students/student-actions.js')) ?>

    <!-- ── EduERP core utilities ─────────────────────────────────────────── -->
    <?= script_tag('public/assets/js/core/mws-ajax.js') ?>
    <?= script_tag('public/assets/js/core/mws-datatable.js') ?>

    <!-- ── Page-specific scripts (injected by child views) ───────────────── -->
    <?= $this->renderSection('footerscripts') ?>

</body>
</html>