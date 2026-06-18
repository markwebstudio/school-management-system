<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= esc($title ?? 'Staff Portal') ?></title>
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/fonts/iconify-icons.css') ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
    --primary:#20c997; --primary-dark:#12a880;
    --success:#28c76f; --danger:#ea5455;
    --bg:#f0faf6; --card:#fff;
    --text:#1e3a30; --muted:#6b8c7c;
    --border:#d4ede5; --input-bg:#f5fbf9;
    --shadow:0 8px 32px rgba(32,201,151,.14);
}
body{background:var(--bg);font-family:'Public Sans',-apple-system,sans-serif;
     min-height:100vh;display:flex;flex-direction:column;}

.auth-bg{position:fixed;inset:0;z-index:0;
    background:linear-gradient(135deg,#f0faf6 0%,#e6f7f0 100%);}
.auth-bg::before{content:'';position:absolute;top:-120px;right:-80px;
    width:500px;height:500px;border-radius:50%;
    background:radial-gradient(circle,rgba(32,201,151,.12) 0%,transparent 70%);}
.auth-bg::after{content:'';position:absolute;bottom:-100px;left:-60px;
    width:400px;height:400px;border-radius:50%;
    background:radial-gradient(circle,rgba(40,199,111,.08) 0%,transparent 70%);}

.auth-wrap{position:relative;z-index:1;flex:1;display:flex;align-items:center;
    justify-content:center;padding:24px;}
.auth-card{background:var(--card);border-radius:20px;padding:40px 36px;
    width:100%;max-width:420px;box-shadow:var(--shadow);}

.portal-badge{display:inline-flex;align-items:center;gap:6px;
    background:rgba(32,201,151,.1);color:var(--primary-dark);
    border-radius:20px;padding:4px 12px;font-size:.72rem;font-weight:600;
    letter-spacing:.06em;text-transform:uppercase;margin-bottom:16px;}

.school-logo{width:60px;height:60px;border-radius:14px;object-fit:cover;
    margin-bottom:12px;box-shadow:0 4px 12px rgba(0,0,0,.08);}

.school-name{font-size:1rem;font-weight:700;color:var(--text);margin-bottom:4px;}
.card-title{font-size:1.5rem;font-weight:800;color:var(--text);margin-bottom:4px;}
.card-sub{color:var(--muted);font-size:.85rem;margin-bottom:28px;}

label{display:block;font-size:.8rem;font-weight:600;color:var(--text);
    margin-bottom:6px;letter-spacing:.01em;}
.input-wrap{position:relative;margin-bottom:18px;}
.input-wrap input{width:100%;padding:11px 42px 11px 14px;
    border:1.5px solid var(--border);border-radius:10px;
    background:var(--input-bg);font-size:.9rem;color:var(--text);
    transition:border .2s,box-shadow .2s;outline:none;}
.input-wrap input:focus{border-color:var(--primary);
    box-shadow:0 0 0 3px rgba(32,201,151,.15);}
.input-wrap .icon{position:absolute;right:12px;top:50%;transform:translateY(-50%);
    color:var(--muted);font-size:1.05rem;cursor:pointer;user-select:none;}

.btn-login{width:100%;padding:13px;background:var(--primary);color:#fff;
    border:none;border-radius:10px;font-size:.95rem;font-weight:700;
    cursor:pointer;transition:background .2s,transform .1s;letter-spacing:.02em;}
.btn-login:hover{background:var(--primary-dark);}
.btn-login:active{transform:scale(.98);}
.btn-login:disabled{background:#a8d8cb;cursor:not-allowed;}

.alert{padding:11px 14px;border-radius:10px;font-size:.84rem;
    font-weight:500;margin-bottom:20px;display:none;}
.alert.show{display:block;}
.alert-danger{background:#fef2f2;color:#dc2626;border:1px solid #fecaca;}
.alert-info{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;}

.footer-text{text-align:center;color:var(--muted);font-size:.75rem;margin-top:24px;}
</style>
</head>
<body>
<div class="auth-bg"></div>

<div class="auth-wrap">
  <div class="auth-card">

    <?php if (!empty($school['schl_logo'])): ?>
    <img src="<?= base_url('public/uploads/school/' . esc($school['schl_logo'])) ?>"
         alt="Logo" class="school-logo">
    <?php endif ?>

    <div class="portal-badge">
      <iconify-icon icon="tabler:users-group" width="14"></iconify-icon>
      Staff Portal
    </div>

    <div class="school-name"><?= esc($school['schl_name'] ?? 'School') ?></div>
    <div class="card-title">Welcome back</div>
    <div class="card-sub">Sign in to access your self-service dashboard</div>

    <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger show"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif ?>

    <div id="alertBox" class="alert alert-danger"></div>
    <div id="infoBox"  class="alert alert-info"></div>

    <div>
      <div class="input-wrap">
        <label for="identifier">Username or Email</label>
        <input type="text" id="identifier" name="identifier"
               placeholder="Enter your username or email"
               value="<?= esc(old('identifier')) ?>" autocomplete="username" required>
        <iconify-icon icon="tabler:user" class="icon"></iconify-icon>
      </div>

      <div class="input-wrap">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="Your password" autocomplete="current-password" required>
        <iconify-icon icon="tabler:eye-off" class="icon" id="togglePwd"
                      onclick="togglePassword()"></iconify-icon>
      </div>

      <button type="button" class="btn-login" id="loginBtn" onclick="doLogin()">
        Sign In
      </button>
    </div>

    <p class="footer-text">Staff access only &middot; Contact admin if you need help</p>

  </div>
</div>

<script>
const CSRF_NAME = '<?= csrf_token() ?>';
const CSRF_HASH = '<?= csrf_hash() ?>';
const BASE_URL  = '<?= base_url() ?>';

function togglePassword() {
    const p = document.getElementById('password');
    const i = document.getElementById('togglePwd');
    if (p.type === 'password') {
        p.type = 'text';
        i.setAttribute('icon', 'tabler:eye');
    } else {
        p.type = 'password';
        i.setAttribute('icon', 'tabler:eye-off');
    }
}

function showAlert(msg, type = 'danger') {
    const box = document.getElementById(type === 'info' ? 'infoBox' : 'alertBox');
    document.getElementById('alertBox').classList.remove('show');
    document.getElementById('infoBox').classList.remove('show');
    box.textContent = msg;
    box.classList.add('show');
}

async function doLogin() {
    const identifier = document.getElementById('identifier').value.trim();
    const password   = document.getElementById('password').value.trim();
    if (!identifier || !password) { showAlert('Please enter your username and password.'); return; }

    const btn = document.getElementById('loginBtn');
    btn.disabled    = true;
    btn.textContent = 'Signing in…';

    const fd = new FormData();
    fd.append('identifier',   identifier);
    fd.append('password',     password);
    fd.append(CSRF_NAME,      CSRF_HASH);

    try {
        const res  = await fetch(BASE_URL + 'staff/login', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status) {
            showAlert('Login successful! Redirecting…', 'info');
            window.location.href = data.redirect;
        } else {
            showAlert(data.message || 'Login failed. Please try again.');
            btn.disabled    = false;
            btn.textContent = 'Sign In';
        }
    } catch (e) {
        showAlert('Network error. Please try again.');
        btn.disabled    = false;
        btn.textContent = 'Sign In';
    }
}

document.addEventListener('keydown', e => {
    if (e.key === 'Enter') doLogin();
});
</script>
<script src="https://cdn.jsdelivr.net/npm/iconify-icon@2.1.0/dist/iconify-icon.min.js"></script>
</body>
</html>