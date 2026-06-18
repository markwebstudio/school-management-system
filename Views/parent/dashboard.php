<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/remixicon.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/core.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/theme-default.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/demo.css') ?>">
    <style>
        body{background:#f4f5fb}
        .ptopbar{background:#696cff;color:#fff;padding:.85rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 2px 12px rgba(105,108,255,.3)}
        .ptopbar .brand{font-weight:700;font-size:1.05rem}
        .ptopbar .brand span{opacity:.7;font-weight:400;font-size:.82rem}
        .logout-btn{color:#fff;text-decoration:none;font-size:.82rem;opacity:.9}
        .logout-btn:hover{opacity:1;color:#fff}
        .pwrap{max-width:960px;margin:0 auto;padding:1.5rem 1rem 3rem}
        .welcome{background:linear-gradient(135deg,#696cff,#9155fd);border-radius:.75rem;color:#fff;padding:1.25rem 1.5rem;margin-bottom:1.5rem}
        .welcome h5{font-weight:700;margin:0}
        .welcome small{opacity:.8}
        .child-card{background:#fff;border-radius:.75rem;box-shadow:0 2px 12px rgba(0,0,0,.06);padding:1.25rem;margin-bottom:1.25rem;border-left:4px solid #696cff;transition:box-shadow .2s}
        .child-card:hover{box-shadow:0 4px 20px rgba(105,108,255,.15)}
        .cavatar{width:52px;height:52px;border-radius:50%;background:#e8e8ff;display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:#696cff;overflow:hidden;flex-shrink:0}
        .cavatar img{width:100%;height:100%;object-fit:cover}
        .child-name{font-weight:700;font-size:1.05rem;margin:0}
        .child-meta{color:#6c757d;font-size:.82rem}
        .spill{display:inline-flex;align-items:center;gap:.35rem;padding:.28rem .65rem;border-radius:2rem;font-size:.76rem;font-weight:600}
        .s-due{background:#ffeae9;color:#ea5455}
        .s-ok{background:#e5f9ee;color:#28c76f}
        .s-present{background:#e5f9ee;color:#28c76f}
        .s-absent{background:#ffeae9;color:#ea5455}
        .s-late{background:#fff5e0;color:#ff9f43}
        .s-na{background:#f3f3f3;color:#aaa}
        .no-child{text-align:center;padding:3rem 1rem;color:#6c757d}
        .no-child i{font-size:3rem;color:#ccc;display:block;margin-bottom:.75rem}
        .section-label{font-size:.75rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#a1a1b5;margin-bottom:.75rem}
    </style>
</head>
<body>
<div class="ptopbar">
    <div class="brand">
        <?php if(!empty($school['schl_logo'])): ?>
            <img src="<?= base_url('uploads/'.$school['schl_logo']) ?>" style="height:26px;border-radius:4px;margin-right:.4rem" alt="">
        <?php endif; ?>
        <?= esc($school['schl_name'] ?? 'School') ?>
        <br><span>Parent Portal</span>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span style="font-size:.82rem;opacity:.8"><i class="ri-user-line me-1"></i><?= esc($parentName) ?></span>
        <a href="<?= base_url('parent/logout') ?>" class="logout-btn"><i class="ri-logout-box-line me-1"></i>Logout</a>
    </div>
</div>

<div class="pwrap">
    <div class="welcome">
        <h5>Assalam-o-Alaikum, <?= esc(explode(' ', $parentName)[0]) ?>! &#128075;</h5>
        <small>
            <?php if($activeSession): ?>Academic Session: <strong><?= esc($activeSession['acadsess_name']) ?></strong> &nbsp;&middot;&nbsp;<?php endif; ?>
            <?= date('l, d M Y') ?>
        </small>
    </div>

    <?php if(session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 mb-3"><i class="ri-error-warning-line me-1"></i><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?php if(empty($children)): ?>
        <div class="no-child">

            <i class="ri-user-search-line"></i>
            <h5>No Children Linked</h5>
            <p class="small">Please contact the school administration to link your children to your account.</p>
        </div>
    <?php else: ?>
        <div class="section-label">Your Children (<?= count($children) ?>)</div>

        <?php foreach($children as $ch):
            $out    = (float)$ch['outstanding'];
            $att    = $ch['today_att'] ?? null;
            $aCls   = match($att){ 'Present'=>'s-present','Absent'=>'s-absent','Late'=>'s-late',default=>'s-na' };
            $aIco   = match($att){ 'Present'=>'ri-checkbox-circle-line','Absent'=>'ri-close-circle-line','Late'=>'ri-time-line',default=>'ri-question-line' };
        ?>
        <div class="child-card">
            <div class="d-flex align-items-center gap-3">
                <div class="cavatar">
                    <?php if(!empty($ch['photo'])): ?>
                        <img src="<?= base_url('uploads/students/'.$ch['photo']) ?>" alt="">
                    <?php else: ?>
                        <i class="ri-user-smile-line"></i>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                    <p class="child-name"><?= esc($ch['student_name']) ?></p>
                    <div class="child-meta">
                        <i class="ri-book-open-line me-1"></i><?= esc($ch['class_name']) ?> &mdash; <?= esc($ch['sec_name']) ?>
                        &nbsp;&middot;&nbsp;<i class="ri-hashtag me-1"></i><?= esc($ch['reg_num']) ?>
                    </div>
                    <div class="mt-1 d-flex flex-wrap gap-2">
                        <span class="spill <?= $out > 0 ? 's-due' : 's-ok' ?>">
                            <i class="<?= $out > 0 ? 'ri-money-dollar-circle-line' : 'ri-checkbox-circle-line' ?>"></i>
                            <?= $out > 0 ? 'Rs. '.number_format($out,0).' Due' : 'Fee Clear' ?>
                        </span>
                        <span class="spill <?= $aCls ?>">
                            <i class="<?= $aIco ?>"></i>
                            <?= $att ? esc($att).' Today' : 'Attendance N/A' ?>
                        </span>
                    </div>
                </div>
                <div class="flex-shrink-0">
                    <a href="<?= base_url('parent/child/'.$ch['student_id']) ?>" class="btn btn-outline-primary btn-sm">
                        <i class="ri-eye-line me-1"></i>Details
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script src="<?= base_url('assets/vendor/libs/jquery/jquery.js') ?>"></script>
</body>
</html>