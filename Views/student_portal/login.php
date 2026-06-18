<?php
/**
 * Student Portal Login
 * SAVE TO: app/Views/student_portal/login.php
 */
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($title ?? 'Student Portal') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('public/assets/vendor/fonts/iconify-icons.css') ?>">
<style {csp-style-nonce}>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--primary:#28c76f;--primary-dark:#1da55e;--accent:#696cff;--bg:#f0faf5;--card:#fff;--text:#2e2b4a;--muted:#8892a4;--border:#d8f5e8;--shadow:0 8px 32px rgba(40,199,111,.12)}
body{background:var(--bg);font-family:'Public Sans',-apple-system,sans-serif;min-height:100vh;display:flex;flex-direction:column}
.auth-bg{position:fixed;inset:0;z-index:0;background:linear-gradient(135deg,#f0faf5 0%,#e8f8ef 100%)}
.auth-bg::before{content:'';position:absolute;top:-120px;right:-80px;width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(40,199,111,.1) 0%,transparent 70%)}
.auth-bg::after{content:'';position:absolute;bottom:-100px;left:-60px;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(105,108,255,.07) 0%,transparent 70%)}
.auth-wrap{position:relative;z-index:1;flex:1;display:flex;align-items:center;justify-content:center;padding:24px}
.auth-card{width:100%;max-width:440px;background:var(--card);border-radius:20px;box-shadow:var(--shadow);border:1px solid rgba(40,199,111,.1);overflow:hidden}
.auth-header{background:linear-gradient(135deg,var(--primary),#48da89);padding:28px 36px 24px;position:relative;overflow:hidden}
.auth-header::before{content:'';position:absolute;top:-60px;right:-60px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,.08)}
.school-logo-box{width:60px;height:60px;border-radius:14px;background:rgba(255,255,255,.2);border:2px solid rgba(255,255,255,.3);display:flex;align-items:center;justify-content:center;margin-bottom:14px;overflow:hidden}
.school-logo-box img{width:100%;height:100%;object-fit:contain}
.portal-badge{display:inline-block;background:rgba(255,255,255,.22);color:#fff;font-size:.65rem;font-weight:700;padding:.2rem .65rem;border-radius:2rem;letter-spacing:.08em;text-transform:uppercase;margin-bottom:6px;border:1px solid rgba(255,255,255,.3)}
.auth-title{color:#fff;font-size:1.3rem;font-weight:800;margin-bottom:3px}
.auth-sub{color:rgba(255,255,255,.8);font-size:.8rem}
.auth-body{padding:28px 36px}
.form-group{margin-bottom:16px}
.form-label{display:block;font-size:.77rem;font-weight:700;color:var(--text);margin-bottom:5px;letter-spacing:.02em}
.input-wrap{position:relative}
.input-icon{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:1rem;pointer-events:none}
.form-control{width:100%;padding:10px 12px 10px 38px;background:#f5fff9;border:1.5px solid var(--border);border-radius:10px;font-size:.88rem;color:var(--text);transition:border-color .18s,box-shadow .18s;outline:none;font-family:inherit}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(40,199,111,.12)}
.toggle-pwd{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);font-size:.9rem;padding:0}
.toggle-pwd:hover{color:var(--primary)}
.btn-login{width:100%;padding:12px;border:none;border-radius:10px;background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;font-size:.9rem;font-weight:700;cursor:pointer;letter-spacing:.03em;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:8px;font-family:inherit}
.btn-login:hover:not(:disabled){transform:translateY(-1px);box-shadow:0 6px 20px rgba(40,199,111,.35)}
.btn-login:disabled{opacity:.7;cursor:not-allowed}
.spinner{width:16px;height:16px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;display:none}
@keyframes spin{to{transform:rotate(360deg)}}
.alert{padding:10px 14px;border-radius:10px;font-size:.82rem;margin-bottom:16px;display:none}
.alert.show{display:flex;align-items:center;gap:8px}
.alert-error{background:#fff5f5;border:1.5px solid #ffd0d0;color:#721c24}
.auth-footer{text-align:center;padding:14px 36px 20px;font-size:.76rem;color:var(--muted);border-top:1px solid var(--border)}
.auth-footer a{color:var(--accent);text-decoration:none;font-weight:600}
.auth-footer a:hover{text-decoration:underline}
.particle{position:fixed;border-radius:50%;background:rgba(40,199,111,.05);animation:floatUp linear infinite;pointer-events:none;z-index:0}
@keyframes floatUp{from{transform:translateY(110vh) rotate(0deg)}to{transform:translateY(-10vh) rotate(360deg)}}
</style>
</head>
<body>
<div class="auth-bg"></div>
<div class="particle" style="width:40px;height:40px;left:8%;animation-duration:18s;animation-delay:0s;"></div>
<div class="particle" style="width:28px;height:28px;left:30%;animation-duration:23s;animation-delay:3s;"></div>
<div class="particle" style="width:50px;height:50px;left:65%;animation-duration:15s;animation-delay:2s;"></div>
<div class="particle" style="width:20px;height:20px;left:85%;animation-duration:26s;animation-delay:8s;"></div>

<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-header">
            <div class="school-logo-box">
                <?php if(!empty($school['schl_logo'])): ?>
                    <img src="<?= base_url('public/uploads/'.$school['schl_logo']) ?>" alt="Logo">
                <?php else: ?>
                    <span style="font-size:2rem;">🎓</span>
                <?php endif; ?>
            </div>
            <div class="portal-badge">Student Portal</div>
            <div class="auth-title"><?= esc($school['schl_name'] ?? 'School') ?></div>
            <div class="auth-sub">Sign in to access your academic dashboard</div>
        </div>

        <div class="auth-body">
            <?php if(session()->getFlashdata('error')): ?>
            <div class="alert alert-error show">
                <i class="icon-base ti tabler-alert-circle"></i>
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
            <?php endif; ?>
            <div class="alert" id="loginAlert"></div>

            <div class="form-group">
                <label class="form-label">Username / Roll Number</label>
                <div class="input-wrap">
                    <i class="input-icon icon-base ti tabler-user"></i>
                    <input type="text" id="identifier" class="form-control"
                           placeholder="Enter your username or roll number"
                           autocomplete="username">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-wrap">
                    <i class="input-icon icon-base ti tabler-lock"></i>
                    <input type="password" id="password" class="form-control"
                           placeholder="Enter your password"
                           autocomplete="current-password">
                    <button type="button" class="toggle-pwd" id="togglePwd">
                        <i class="icon-base ti tabler-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="button" class="btn-login" id="loginBtn" onclick="doLogin()">
                <div class="spinner" id="loginSpinner"></div>
                <i class="icon-base ti tabler-login" id="loginIcon"></i>
                <span id="loginText">Sign In</span>
            </button>
        </div>

        <div class="auth-footer">
            Are you a staff member? <a href="<?= base_url('mws-secure-access-portal') ?>">Staff Login &rarr;</a>
            &nbsp;&nbsp;|&nbsp;&nbsp;
            Parent? <a href="<?= base_url('parent/login') ?>">Parent Login &rarr;</a>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/libs/jquery/jquery.js') ?>"></script>
<script {csp-script-nonce}>
const BASE_URL = "<?= base_url() ?>";
const CSRF_NAME = "<?= csrf_token() ?>";
const CSRF_HASH = "<?= csrf_hash() ?>";

document.getElementById('togglePwd').addEventListener('click', function(){
    const pw = document.getElementById('password');
    const ico = document.getElementById('eyeIcon');
    if(pw.type==='password'){pw.type='text';ico.classList.replace('tabler-eye','tabler-eye-off');}
    else{pw.type='password';ico.classList.replace('tabler-eye-off','tabler-eye');}
});

document.addEventListener('keydown', e => { if(e.key==='Enter') doLogin(); });

function showAlert(msg, type){
    const el = document.getElementById('loginAlert');
    el.className = 'alert alert-'+type+' show';
    el.innerHTML = '<i class="icon-base ti tabler-alert-circle"></i> '+msg;
}

function doLogin(){
    const identifier = document.getElementById('identifier').value.trim();
    const password   = document.getElementById('password').value.trim();
    document.getElementById('loginAlert').className = 'alert';
    if(!identifier || !password){ showAlert('Please enter your username and password.','error'); return; }

    document.getElementById('loginBtn').disabled = true;
    document.getElementById('loginSpinner').style.display = 'block';
    document.getElementById('loginIcon').style.display = 'none';
    document.getElementById('loginText').textContent = 'Signing in...';

    $.ajax({
        url: BASE_URL+'student/login', method:'POST',
        data: {identifier, password, [CSRF_NAME]: CSRF_HASH},
        dataType:'json',
        success: r => {
            if(r.status){ document.getElementById('loginText').textContent='Redirecting...'; window.location.href=r.redirect; }
            else{ showAlert(r.message,'error'); resetBtn(); }
        },
        error: () => { showAlert('Server error. Please try again.','error'); resetBtn(); }
    });
}

function resetBtn(){
    document.getElementById('loginBtn').disabled = false;
    document.getElementById('loginSpinner').style.display = 'none';
    document.getElementById('loginIcon').style.display = '';
    document.getElementById('loginText').textContent = 'Sign In';
}
</script>
</body>
</html>