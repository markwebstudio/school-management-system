<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= esc($schoolName ?? 'School Management System') ?> — Sign In</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"
      integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw=="
      crossorigin="anonymous" referrerpolicy="no-referrer">
<?= link_tag('public/assets/fonts/iconify-icons.css') ?>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
    --primary:#6366f1; --primary-dark:#4f46e5; --primary-light:#818cf8;
    --success:#10b981; --danger:#ef4444; --warning:#f59e0b;
    --bg:#f1f5f9; --card:#fff;
    --text:#1e293b; --muted:#64748b; --soft:#94a3b8;
    --border:#e2e8f0; --input-bg:#f8fafc;
    --shadow:0 1px 3px rgba(0,0,0,.06),0 4px 24px rgba(99,102,241,.08);
}
body{background:var(--bg);font-family:'Inter','Public Sans',-apple-system,sans-serif;
     min-height:100vh;display:flex;flex-direction:column;color:var(--text);}
.auth-bg{position:fixed;inset:0;z-index:0;background:
    radial-gradient(ellipse 80% 60% at 50% -20%,rgba(99,102,241,.06) 0%,transparent 50%),
    radial-gradient(ellipse 60% 50% at 80% 80%,rgba(16,185,129,.05) 0%,transparent 50%),
    linear-gradient(180deg,#f8fafc 0%,#f1f5f9 100%);}
.auth-wrap{position:relative;z-index:1;flex:1;display:flex;align-items:center;justify-content:center;padding:24px;}
.auth-card{width:100%;max-width:420px;background:var(--card);border-radius:16px;box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden;}
.auth-header{padding:32px 32px 0;text-align:center;}
.auth-logo-wrap{width:72px;height:72px;border-radius:16px;background:var(--input-bg);border:2px solid var(--border);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;overflow:hidden;}
.auth-logo-wrap img{width:100%;height:100%;object-fit:contain;}
.auth-logo-icon{font-size:2rem;color:var(--primary);}
.auth-title{font-size:1.25rem;font-weight:700;margin-bottom:2px;color:var(--text);}
.auth-sub{font-size:.8rem;color:var(--muted);margin-bottom:6px;}
.auth-school{font-size:.75rem;color:var(--primary);font-weight:600;}
.auth-body{padding:24px 32px 28px;}
.form-group{margin-bottom:16px;}
.form-label{display:block;font-size:.76rem;font-weight:600;color:var(--text);margin-bottom:5px;letter-spacing:.01em;}
.input-wrap{position:relative;}
.input-icon{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--soft);font-size:1rem;pointer-events:none;transition:color .18s;}
.input-wrap:focus-within .input-icon{color:var(--primary);}
.form-control{width:100%;padding:11px 12px 11px 40px;background:var(--input-bg);border:1.5px solid var(--border);border-radius:10px;font-size:.86rem;color:var(--text);transition:border-color .18s,box-shadow .18s;outline:none;}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(99,102,241,.1);}
.form-control.error{border-color:var(--danger);}
.toggle-pwd{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--soft);font-size:.85rem;padding:4px;line-height:1;}
.toggle-pwd:hover{color:var(--muted);}
.auth-meta{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;}
.check-wrap{display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.78rem;color:var(--muted);}
.check-wrap input{accent-color:var(--primary);width:15px;height:15px;}
.forgot{font-size:.76rem;color:var(--primary);text-decoration:none;font-weight:600;cursor:pointer;}
.forgot:hover{text-decoration:underline;color:var(--primary-dark);}
.btn-login{width:100%;padding:12px;border:none;border-radius:10px;background:var(--primary);color:#fff;font-size:.88rem;font-weight:600;cursor:pointer;letter-spacing:.02em;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:8px;}
.btn-login:hover{background:var(--primary-dark);transform:translateY(-1px);box-shadow:0 6px 20px rgba(99,102,241,.3);}
.btn-login:disabled{opacity:.65;transform:none;cursor:not-allowed;box-shadow:none;}
.alert{padding:10px 14px;border-radius:10px;font-size:.8rem;margin-bottom:14px;display:flex;align-items:center;gap:8px;animation:fadeIn .2s;}
.alert-error{background:#fef2f2;border:1.5px solid #fecaca;color:#991b1b;}
.alert-success{background:#f0fdf4;border:1.5px solid #bbf7d0;color:#166534;}
@keyframes fadeIn{from{opacity:0;transform:translateY(-4px);}to{opacity:1;transform:translateY(0);}}
.auth-footer{text-align:center;padding:14px;font-size:.72rem;color:var(--soft);border-top:1px solid var(--border);background:var(--input-bg);}
.particle{position:fixed;border-radius:50%;background:rgba(99,102,241,.04);animation:float linear infinite;pointer-events:none;z-index:0;}
@keyframes float{from{transform:translateY(110vh) rotate(0deg);}to{transform:translateY(-10vh) rotate(360deg);}}
@keyframes popIn{from{transform:scale(.85);opacity:0;}to{transform:scale(1);opacity:1;}}

/* Popup / Modal Overlay */
.pwd-popup-overlay{display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.5);backdrop-filter:blur(4px);align-items:center;justify-content:center;}
.pwd-popup-overlay.active{display:flex;}
.pwd-popup{background:#fff;border-radius:16px;max-width:420px;width:90%;box-shadow:0 24px 64px rgba(0,0,0,.18);animation:popIn .25s cubic-bezier(.34,1.56,.64,1);overflow:hidden;}
.pwd-popup-header{background:linear-gradient(135deg,var(--primary),var(--primary-light));padding:24px 24px 20px;text-align:center;position:relative;}
.pwd-popup-header h3{color:#fff;font-size:1.05rem;font-weight:700;margin:0 0 4px;}
.pwd-popup-header p{color:rgba(255,255,255,.78);font-size:.76rem;margin:0;}
.pwd-popup-body{padding:24px;}
.pwd-popup-footer{padding:0 24px 20px;display:flex;gap:10px;}
.pwd-popup-close{position:absolute;top:12px;right:14px;background:rgba(255,255,255,.15);border:none;color:rgba(255,255,255,.9);width:28px;height:28px;border-radius:8px;cursor:pointer;font-size:.9rem;display:flex;align-items:center;justify-content:center;}
.pwd-popup-close:hover{background:rgba(255,255,255,.25);}

/* Step indicator */
.pwd-steps{display:flex;align-items:center;justify-content:center;gap:8px;margin-bottom:20px;}
.pwd-step{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:700;border:2px solid var(--border);color:var(--soft);background:#fff;transition:all .25s;}
.pwd-step.active{border-color:var(--primary);background:var(--primary);color:#fff;}
.pwd-step.done{border-color:var(--success);background:var(--success);color:#fff;}
.pwd-step-connector{width:28px;height:2px;background:var(--border);transition:background .25s;}
.pwd-step-connector.done{background:var(--success);}

/* Step panels */
.pwd-step-panel{display:none;}
.pwd-step-panel.active{display:block;}

/* OTP input */
.otp-group{display:flex;gap:8px;justify-content:center;margin-bottom:14px;}
.otp-input{width:46px;height:52px;text-align:center;font-size:1.2rem;font-weight:700;border:2px solid var(--border);border-radius:10px;background:var(--input-bg);color:var(--text);outline:none;transition:border-color .15s;}
.otp-input:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(99,102,241,.1);}

.btn-primary{flex:1;padding:11px;border:none;border-radius:10px;background:var(--primary);color:#fff;font-size:.84rem;font-weight:600;cursor:pointer;transition:all .2s;text-align:center;}
.btn-primary:hover{background:var(--primary-dark);}
.btn-primary:disabled{opacity:.6;cursor:not-allowed;}
.btn-outline{flex:1;padding:11px;border:1.5px solid var(--border);border-radius:10px;background:#fff;color:var(--text);font-size:.84rem;font-weight:600;cursor:pointer;transition:all .2s;text-align:center;}
.btn-outline:hover{background:var(--input-bg);}
.btn-link-resend{display:block;text-align:center;font-size:.76rem;color:var(--primary);text-decoration:none;font-weight:600;margin-top:12px;cursor:pointer;background:none;border:none;width:100%;padding:0;}
.btn-link-resend:hover{text-decoration:underline;}
.btn-link-resend:disabled{color:var(--soft);cursor:not-allowed;text-decoration:none;}
.resend-timer{font-size:.74rem;color:var(--soft);text-align:center;margin-top:8px;}

.alert-inner{font-size:.76rem;margin-top:10px;}
</style>
</head>
<body>

<div class="auth-bg"></div>
<div class="particle" style="width:40px;height:40px;left:10%;animation-duration:18s;animation-delay:0s;"></div>
<div class="particle" style="width:25px;height:25px;left:30%;animation-duration:22s;animation-delay:4s;"></div>
<div class="particle" style="width:55px;height:55px;left:60%;animation-duration:16s;animation-delay:2s;"></div>
<div class="particle" style="width:20px;height:20px;left:80%;animation-duration:25s;animation-delay:7s;"></div>

<div class="auth-wrap">
<div class="auth-card">

    <div class="auth-header">
        <div class="auth-logo-wrap">
            <?php if (!empty($schoolLogo) && $schoolLogo !== base_url('public/uploads/compulsory/default.png')): ?>
                <img src="<?= esc($schoolLogo) ?>" alt="School Logo">
            <?php else: ?>
                <i class="ti tabler-school auth-logo-icon"></i>
            <?php endif ?>
        </div>
        <div class="auth-title">Welcome Back</div>
        <div class="auth-sub">Sign in to your account</div>
        <div class="auth-school"><?= esc($schoolName ?? 'School Management System') ?></div>
    </div>

    <div class="auth-body">

        <div id="loginMsg" style="display:none;"></div>

        <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-error" id="flashAlert">
            <i class="ti tabler-alert-triangle"></i>
            <span><?= esc(session()->getFlashdata('error')) ?></span>
        </div>
        <?php endif ?>

        <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success">
            <i class="ti tabler-circle-check"></i>
            <span><?= esc(session()->getFlashdata('success')) ?></span>
        </div>
        <?php endif ?>

        <form method="POST"
              action="<?= base_url('mws-secure-access-portal/login') ?>"
              id="loginForm">
            <?= csrf_field() ?>

            <div id="loginData"
                 data-redirect="<?= base_url('mws-dashboard') ?>"
                 data-dev-whatsapp="<?= htmlspecialchars($devContact['whatsapp'] ?? '923001234567', ENT_QUOTES) ?>"
                 data-dev-email="<?= htmlspecialchars($devContact['email']    ?? '',             ENT_QUOTES) ?>"
                 data-dev-name="<?= htmlspecialchars($devContact['name']     ?? 'Software Engineer', ENT_QUOTES) ?>"
                 data-forgot-url="<?= base_url('mws-forgot-password') ?>"
                 data-resend-url="<?= base_url('mws-send-reset-otp') ?>"
                 data-verify-url="<?= base_url('mws-verify-reset') ?>"
                 style="display:none;"></div>

            <!-- Username / Email -->
            <div class="form-group">
                <label class="form-label">Username or Email</label>
                <div class="input-wrap">
                    <i class="input-icon ti tabler-user"></i>
                    <input type="text" name="identifier" class="form-control"
                           placeholder="Enter username or email"
                           value="<?= esc(old('identifier')) ?>"
                           autocomplete="username" required autofocus>
                </div>
            </div>

            <!-- Password -->
            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-wrap">
                    <i class="input-icon ti tabler-lock"></i>
                    <input type="password" name="password" id="loginPwd"
                           class="form-control" placeholder="Enter your password"
                           autocomplete="current-password" required>
                    <button type="button" class="toggle-pwd" id="togglePwdBtn"
                            aria-label="Toggle password visibility">
                        <i class="ti tabler-eye" id="togglePwdIcon"></i>
                    </button>
                </div>
            </div>

            <!-- Remember + Forgot -->
            <div class="auth-meta">
                <label class="check-wrap">
                    <input type="checkbox" name="remember" value="1">
                    Remember me for 7 days
                </label>
                <a class="forgot" id="forgotPwdLink">Forgot password?</a>
            </div>

            <button type="submit" class="btn-login" id="loginBtn">
                <span id="loginBtnText">
                    <i class="ti tabler-login"></i>Sign In
                </span>
                <span id="loginSpinner" style="display:none;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                         stroke="#fff" stroke-width="2">
                        <circle cx="12" cy="12" r="10"
                                stroke-dasharray="32" stroke-dashoffset="32">
                            <animate attributeName="stroke-dashoffset"
                                     from="32" to="0" dur=".8s"
                                     repeatCount="indefinite"/>
                        </circle>
                    </svg>
                    Signing in...
                </span>
            </button>
        </form>
    </div>

    <div class="auth-footer">
        Secure access &middot; All activity is logged &middot; <?= date('Y') ?>
    </div>

</div>
</div>

<!-- ====== FORGOT PASSWORD POPUP ====== -->
<div class="pwd-popup-overlay" id="forgotPwdPopup">
<div class="pwd-popup">

    <div class="pwd-popup-header">
        <button type="button" class="pwd-popup-close" id="fpCloseBtn">
            <i class="ti tabler-x"></i>
        </button>
        <h3 id="fpTitle">Reset Password</h3>
        <p id="fpSubtitle">Enter your email to receive a verification code</p>
    </div>

    <div class="pwd-popup-body">
        <!-- Step Indicator -->
        <div class="pwd-steps">
            <div class="pwd-step active" id="fpStep1">1</div>
            <div class="pwd-step-connector" id="fpConnector"></div>
            <div class="pwd-step" id="fpStep2">2</div>
        </div>

        <!-- Step 1: Enter username/email -->
        <div class="pwd-step-panel active" id="fpPanel1">
            <input type="hidden" id="fpCsrfName" value="<?= esc(csrf_token()) ?>">
            <input type="hidden" id="fpCsrfValue" value="<?= esc(csrf_hash()) ?>">
            <div class="form-group">
                <label class="form-label">Username or Email</label>
                <div class="input-wrap">
                    <i class="input-icon ti tabler-mail"></i>
                    <input type="text" id="fpIdentifier" class="form-control" placeholder="Enter your username or email" autocomplete="off">
                </div>
            </div>
            <div id="fpStep1Msg" class="alert-inner"></div>
        </div>

        <!-- Step 2: OTP + new password -->
        <div class="pwd-step-panel" id="fpPanel2">
            <p style="font-size:.78rem;color:var(--muted);text-align:center;margin-bottom:12px;">
                Code sent to <strong id="fpMaskedEmail">—</strong>
            </p>
            <!-- OTP input -->
            <div class="otp-group" id="otpGroup">
                <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]" data-otp="0">
                <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]" data-otp="1">
                <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]" data-otp="2">
                <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]" data-otp="3">
                <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]" data-otp="4">
                <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]" data-otp="5">
            </div>
            <div class="form-group">
                <label class="form-label">New Password</label>
                <div class="input-wrap">
                    <i class="input-icon ti tabler-lock"></i>
                    <input type="password" id="fpNewPwd" class="form-control" placeholder="Enter new password">
                    <button type="button" class="toggle-pwd" onclick="if(document.getElementById('fpNewPwd').type==='password'){document.getElementById('fpNewPwd').type='text'}else{document.getElementById('fpNewPwd').type='password'}">
                        <i class="ti tabler-eye"></i>
                    </button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Confirm Password</label>
                <div class="input-wrap">
                    <i class="input-icon ti tabler-lock"></i>
                    <input type="password" id="fpConfirmPwd" class="form-control" placeholder="Confirm new password">
                </div>
            </div>
            <div id="fpStep2Msg" class="alert-inner"></div>
            <button type="button" class="btn-link-resend" id="fpResendBtn">Resend Code</button>
            <div class="resend-timer" id="fpResendTimer"></div>
        </div>
    </div>

    <div class="pwd-popup-footer" id="fpFooter1">
        <button type="button" class="btn-outline" id="fpCancel1Btn">Cancel</button>
        <button type="button" class="btn-primary" id="fpSendOtpBtn">Send Code</button>
    </div>
    <div class="pwd-popup-footer" id="fpFooter2" style="display:none;">
        <button type="button" class="btn-outline" id="fpBackBtn">Back</button>
        <button type="button" class="btn-primary" id="fpResetBtn">Reset Password</button>
    </div>

</div>
</div>

<!-- License Expired Popup -->
<div id="licExpiredPopup"
     style="display:none;position:fixed;inset:0;z-index:9999;
            background:rgba(0,0,0,.55);backdrop-filter:blur(6px);
            align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:22px;max-width:420px;width:90%;
                overflow:hidden;box-shadow:0 24px 64px rgba(0,0,0,.25);
                animation:popIn .3s cubic-bezier(.34,1.56,.64,1);">
        <div style="background:linear-gradient(135deg,#ef4444,#dc2626);
                    padding:28px 28px 22px;text-align:center;position:relative;">
            <div style="width:64px;height:64px;border-radius:50%;
                        background:rgba(255,255,255,.2);border:2px solid rgba(255,255,255,.3);
                        display:flex;align-items:center;justify-content:center;
                        font-size:1.8rem;margin:0 auto 12px;">
                <i class="ti tabler-lock" style="color:#fff;"></i>
            </div>
            <h3 style="color:#fff;font-size:1.1rem;font-weight:800;margin:0 0 4px;">
                License Expired
            </h3>
            <p style="color:rgba(255,255,255,.8);font-size:.78rem;margin:0;"
               id="licExpDate"></p>
        </div>
        <div style="padding:24px 28px;">
            <p style="color:#4b5563;font-size:.88rem;text-align:center;margin-bottom:20px;line-height:1.6;">
                Your software license has expired. Please contact your software engineer to renew access.
            </p>
            <div id="licDevContacts"
                 style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;"></div>
            <div style="background:#f8f8ff;border-radius:12px;padding:12px 16px;
                        font-size:.76rem;color:#8892a4;text-align:center;">
                <span id="licClientName"></span>
            </div>
        </div>
        <div style="padding:0 28px 20px;text-align:center;">
            <button id="licCloseBtn"
                    style="background:#f4f5fb;border:none;padding:9px 28px;border-radius:10px;
                           font-size:.84rem;font-weight:600;color:#4b5563;cursor:pointer;">
                Close
            </button>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/login.js') ?>"></script>
</body>
</html>