<?php /** SAVE TO: app/Views/student_portal/no_student.php */ ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title><?= esc($title) ?></title>
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/fonts/iconify-icons.css') ?>">
<style {csp-style-nonce}>
body{background:#f0faf5;font-family:'Public Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center}
.box{background:#fff;border-radius:16px;box-shadow:0 4px 24px rgba(40,199,111,.12);padding:2.5rem;max-width:440px;text-align:center}
.icon{font-size:3.5rem;color:#ccc;display:block;margin-bottom:1rem}
</style></head><body>
<div class="box">
    <i class="icon-base ti tabler-user-search icon"></i>
    <h5 style="font-weight:800">No Student Record Linked</h5>
    <p style="color:#8892a4;font-size:.85rem">Your account is not linked to any student record. Please contact the school administration.</p>
    <a href="<?= base_url('student/logout') ?>" style="display:inline-block;margin-top:12px;background:#28c76f;color:#fff;padding:8px 22px;border-radius:8px;font-weight:700;font-size:.84rem;text-decoration:none">
        <i class="icon-base ti tabler-logout me-1"></i>Logout
    </a>
</div>
</body></html>