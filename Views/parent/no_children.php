<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= esc($title) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/remixicon.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/core.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/theme-default.css') ?>">
    <style>
        body{background:#f4f5fb;min-height:100vh;display:flex;align-items:center;justify-content:center}
        .box{background:#fff;border-radius:1rem;box-shadow:0 4px 24px rgba(105,108,255,.12);padding:2.5rem;max-width:440px;text-align:center}
        .icon{font-size:3.5rem;color:#ccc;display:block;margin-bottom:1rem}
    </style>
</head>
<body>
<div class="box">
    <i class="ri-user-search-line icon"></i>
    <h5 class="fw-bold">No Children Linked</h5>
    <p class="text-muted small">Your account is not linked to any student. Please contact the school administration to link your children to your parent account.</p>
    <a href="<?= base_url('parent/logout') ?>" class="btn btn-outline-primary btn-sm mt-2">
        <i class="ri-logout-box-line me-1"></i>Logout
    </a>
</div>
</body>
</html>