<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
<div class="row justify-content-center">
<div class="col-lg-6 col-12">
<div class="card" style="border-radius:16px;border:none;box-shadow:0 4px 24px rgba(105,108,255,.1);">
    <div class="card-header" style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:16px 16px 0 0;padding:1.25rem 1.5rem;">
        <h5 class="text-white fw-bold mb-0"><i class="ti tabler-lock me-2"></i>Change Password</h5>
        <small style="color:rgba(255,255,255,.75);font-size:.78rem;">Choose a strong password to keep your account secure.</small>
    </div>
    <div class="card-body p-4">

        <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger d-flex gap-2 mb-3" style="border-radius:10px;">
            <i class="ti tabler-alert-circle"></i><?= esc(session()->getFlashdata('error')) ?>
        </div>
        <?php endif ?>

        <form method="POST" action="<?= base_url('mws-change-password/save') ?>">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.82rem;">Current Password</label>
                <div class="input-group">
                    <input type="password" name="current_password" id="curPwd" class="form-control" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('curPwd',this)">
                        <i class="ti tabler-eye"></i>
                    </button>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.82rem;">New Password</label>
                <div class="input-group">
                    <input type="password" name="new_password" id="newPwd" class="form-control"
                           oninput="checkStrength(this.value)" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('newPwd',this)">
                        <i class="ti tabler-eye"></i>
                    </button>
                </div>
                <!-- Strength meter -->
                <div class="mt-2">
                    <div class="d-flex gap-1 mb-1">
                        <div class="flex-1 rounded" id="bar1" style="height:4px;flex:1;background:#eee;transition:.2s;"></div>
                        <div class="flex-1 rounded" id="bar2" style="height:4px;flex:1;background:#eee;transition:.2s;"></div>
                        <div class="flex-1 rounded" id="bar3" style="height:4px;flex:1;background:#eee;transition:.2s;"></div>
                        <div class="flex-1 rounded" id="bar4" style="height:4px;flex:1;background:#eee;transition:.2s;"></div>
                    </div>
                    <div style="font-size:.7rem;" id="strengthLabel" class="text-muted">Enter a password</div>
                </div>
                <!-- Rules checklist -->
                <div class="mt-2 d-flex flex-wrap gap-2" style="font-size:.72rem;">
                    <span id="r8"  class="badge bg-label-secondary">8+ chars</span>
                    <span id="rUC" class="badge bg-label-secondary">Uppercase</span>
                    <span id="rLC" class="badge bg-label-secondary">Lowercase</span>
                    <span id="rN"  class="badge bg-label-secondary">Number</span>
                    <span id="rSP" class="badge bg-label-secondary">Special (!@#$)</span>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold" style="font-size:.82rem;">Confirm New Password</label>
                <div class="input-group">
                    <input type="password" name="confirm_password" id="confirmPwd" class="form-control"
                           oninput="checkMatch()" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('confirmPwd',this)">
                        <i class="ti tabler-eye"></i>
                    </button>
                </div>
                <small id="matchMsg" class="text-muted" style="font-size:.72rem;"></small>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                <i class="ti tabler-lock-check me-1"></i>Update Password
            </button>
        </form>
    </div>
</div>
</div>
</div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script>
function togglePwd(id, btn) {
    const inp = document.getElementById(id);
    const ico = btn.querySelector('i');
    if (inp.type === 'password') { inp.type = 'text'; ico.className = 'ti tabler-eye-off'; }
    else                         { inp.type = 'password'; ico.className = 'ti tabler-eye'; }
}

function checkStrength(val) {
    const rules = {
        r8:  val.length >= 8,
        rUC: /[A-Z]/.test(val),
        rLC: /[a-z]/.test(val),
        rN:  /[0-9]/.test(val),
        rSP: /[\W_]/.test(val),
    };
    let score = Object.values(rules).filter(Boolean).length;

    Object.entries(rules).forEach(([id, ok]) => {
        const el = document.getElementById(id);
        el.className = ok ? 'badge bg-label-success' : 'badge bg-label-secondary';
    });

    const colors = ['','#ea5455','#ff9f43','#f59e0b','#28c76f','#10b981'];
    const labels = ['','Weak','Fair','Good','Strong','Very Strong'];
    [1,2,3,4].forEach(i => {
        document.getElementById('bar'+i).style.background = i <= score ? colors[score] : '#eee';
    });
    const lbl = document.getElementById('strengthLabel');
    lbl.textContent = val ? labels[score] || 'Very Strong' : 'Enter a password';
    lbl.style.color  = colors[score] || '#aaa';
}

function checkMatch() {
    const a = document.getElementById('newPwd').value;
    const b = document.getElementById('confirmPwd').value;
    const m = document.getElementById('matchMsg');
    if (! b) { m.textContent=''; return; }
    m.innerHTML = a === b ? '<i class="fas fa-check-circle me-1 text-success"></i>Passwords match' : '<i class="fas fa-times-circle me-1 text-danger"></i>Passwords do not match';
    m.style.color  = a === b ? '#28c76f' : '#ea5455';
}
</script>
<?= $this->endSection() ?>