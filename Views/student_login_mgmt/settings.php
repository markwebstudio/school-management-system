<?php
/**
 * Student Authentication Settings
 * SAVE TO: app/Views/student_login_mgmt/settings.php
 */
echo $this->extend('layouts/main');
echo $this->section('content');
$s = $settings;
?>
<div class="container-xxl flex-grow-1 container-p-y">

<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">Student Authentication Settings</h4>
        <small class="text-muted">Configure how student portal accounts are created and managed</small>
    </div>
    <a href="<?= base_url('mws-student-login-mgmt') ?>" class="btn btn-label-secondary btn-sm">
        <i class="ti tabler-arrow-left me-1"></i>Back to Management
    </a>
</div>

<div id="settingsAlert" class="alert d-none py-2 mb-3"></div>

<div class="row g-3">

    <!-- Username Format -->
    <div class="col-md-6">
        <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(105,108,255,.08)">
            <div class="card-header" style="background:#f8f8ff;border-radius:12px 12px 0 0">
                <h6 class="mb-0 fw-bold" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.06em;color:#696cff">
                    <i class="ti tabler-at me-1"></i>Username Format
                </h6>
            </div>
            <div class="card-body">
                <?php
                $ufmt = $s['student_username_format'] ?? 'std_id';
                $opts = [
                    'std_id'  => ['STD-Format', 'STD0001, STD0002, STD0003…', 'tabler-hash'],
                    'reg_num' => ['Reg Number', 'Use admission/registration number', 'tabler-id'],
                    'auto'    => ['Auto Number', 'Auto-incrementing STD####', 'tabler-sort-ascending-numbers'],
                ];
                foreach($opts as $val=>[$lbl,$desc,$ico]):
                ?>
                <label class="d-flex align-items-center gap-3 p-3 rounded-3 mb-2 cursor-pointer"
                       style="border:1.5px solid <?= $ufmt===$val?'#696cff':'#eeeeff' ?>;background:<?= $ufmt===$val?'#f0f0ff':'#fff' ?>;transition:all .15s">
                    <input type="radio" name="student_username_format" value="<?= $val ?>"
                           <?= $ufmt===$val?'checked':'' ?> class="setting-radio"
                           style="accent-color:#696cff">
                    <i class="ti <?= $ico ?>" style="font-size:1.2rem;color:#696cff;flex-shrink:0"></i>
                    <div>
                        <div style="font-weight:700;font-size:.84rem"><?= $lbl ?></div>
                        <div style="font-size:.72rem;color:#8892a4"><?= $desc ?></div>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Password Format -->
    <div class="col-md-6">
        <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(105,108,255,.08)">
            <div class="card-header" style="background:#f8f8ff;border-radius:12px 12px 0 0">
                <h6 class="mb-0 fw-bold" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.06em;color:#696cff">
                    <i class="ti tabler-lock me-1"></i>Password Format
                </h6>
            </div>
            <div class="card-body">
                <?php
                $pfmt = $s['student_password_format'] ?? 'random';
                $popts = [
                    'random'  => ['Secure Random', 'Auto-generated 10-char secure password', 'tabler-dice-5'],
                    'dob'     => ['Date of Birth', 'Format: DDMMYYYY (e.g. 15082015)', 'tabler-cake'],
                    'reg_num' => ['Reg Number', 'Uses admission/registration number', 'tabler-id'],
                    'custom'  => ['Custom Pattern', 'Define your own pattern below', 'tabler-edit'],
                ];
                foreach($popts as $val=>[$lbl,$desc,$ico]):
                ?>
                <label class="d-flex align-items-center gap-3 p-3 rounded-3 mb-2 cursor-pointer"
                       style="border:1.5px solid <?= $pfmt===$val?'#696cff':'#eeeeff' ?>;background:<?= $pfmt===$val?'#f0f0ff':'#fff' ?>;transition:all .15s">
                    <input type="radio" name="student_password_format" value="<?= $val ?>"
                           <?= $pfmt===$val?'checked':'' ?> class="setting-radio"
                           style="accent-color:#696cff">
                    <i class="ti <?= $ico ?>" style="font-size:1.2rem;color:#696cff;flex-shrink:0"></i>
                    <div>
                        <div style="font-weight:700;font-size:.84rem"><?= $lbl ?></div>
                        <div style="font-size:.72rem;color:#8892a4"><?= $desc ?></div>
                    </div>
                </label>
                <?php endforeach; ?>

                <!-- Custom pattern input -->
                <div id="customPatternRow" style="<?= $pfmt==='custom'?'':'display:none' ?>;margin-top:8px">
                    <label class="form-label fw-semibold" style="font-size:.75rem">Custom Pattern
                        <small class="text-muted fw-normal">Variables: {student_id} {reg_num} {dob}</small>
                    </label>
                    <input type="text" name="student_password_custom" class="form-control form-control-sm"
                           placeholder="e.g. SCH{student_id}@2025"
                           value="<?= esc($s['student_password_custom'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Automation Settings -->
    <div class="col-md-6">
        <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(105,108,255,.08)">
            <div class="card-header" style="background:#f8f8ff;border-radius:12px 12px 0 0">
                <h6 class="mb-0 fw-bold" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.06em;color:#696cff">
                    <i class="ti tabler-bolt me-1"></i>Automation
                </h6>
            </div>
            <div class="card-body">
                <?php
                $toggles = [
                    'student_auto_create'   => ['Auto-Create Account on Admission', 'Automatically create a login account when a new student is added', $s['student_auto_create']??'1'],
                    'student_auto_activate' => ['Auto-Activate on Creation', 'Account will be active immediately after creation', $s['student_auto_activate']??'1'],
                ];
                foreach($toggles as $key=>[$lbl,$desc,$val]):
                ?>
                <div class="d-flex align-items-center justify-content-between p-3 rounded-3 mb-2"
                     style="border:1.5px solid #eeeeff;background:#fff">
                    <div>
                        <div style="font-weight:700;font-size:.84rem"><?= $lbl ?></div>
                        <div style="font-size:.72rem;color:#8892a4"><?= $desc ?></div>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input setting-toggle" type="checkbox" name="<?= $key ?>"
                               value="1" <?= $val==='1'?'checked':'' ?>
                               style="width:2.2rem;height:1.1rem;cursor:pointer">
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Password Expiry -->
    <div class="col-md-6">
        <div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(105,108,255,.08)">
            <div class="card-header" style="background:#f8f8ff;border-radius:12px 12px 0 0">
                <h6 class="mb-0 fw-bold" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.06em;color:#696cff">
                    <i class="ti tabler-calendar-time me-1"></i>Password Expiry
                </h6>
            </div>
            <div class="card-body">
                <?php
                $exp  = $s['student_password_expiry'] ?? 'never';
                $exps = ['30'=>'30 Days', '60'=>'60 Days', '90'=>'90 Days', 'never'=>'Never Expires'];
                foreach($exps as $val=>$lbl):
                ?>
                <label class="d-flex align-items-center gap-3 p-3 rounded-3 mb-2 cursor-pointer"
                       style="border:1.5px solid <?= $exp===$val?'#696cff':'#eeeeff' ?>;background:<?= $exp===$val?'#f0f0ff':'#fff' ?>;transition:all .15s">
                    <input type="radio" name="student_password_expiry" value="<?= $val ?>"
                           <?= $exp===$val?'checked':'' ?> class="setting-radio"
                           style="accent-color:#696cff">
                    <div style="font-weight:700;font-size:.84rem"><?= $lbl ?></div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div><!-- /row -->

<div class="mt-3">
    <button class="btn btn-primary px-5" onclick="saveSettings(this)">
        <i class="ti tabler-device-floppy me-1"></i>Save Settings
    </button>
</div>

</div><!-- /container -->

<?= $this->endSection() ?>
<?= $this->section('footerscripts') ?>
<script {csp-script-nonce}>
// Highlight radio labels on change
document.querySelectorAll('.setting-radio').forEach(r => {
    r.addEventListener('change', function(){
        const name = this.name;
        document.querySelectorAll(`input[name="${name}"]`).forEach(el => {
            const lbl = el.closest('label');
            if(lbl){
                lbl.style.borderColor = el.checked ? '#696cff' : '#eeeeff';
                lbl.style.background  = el.checked ? '#f0f0ff' : '#fff';
            }
        });
        // Show/hide custom pattern
        if(name === 'student_password_format'){
            document.getElementById('customPatternRow').style.display = this.value==='custom' ? '' : 'none';
        }
    });
});

function saveSettings(btn){
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

    const data = Object.assign({}, getCsrf());

    // Radios
    document.querySelectorAll('.setting-radio:checked').forEach(r => {
        data[r.name] = r.value;
    });

    // Toggles
    document.querySelectorAll('.setting-toggle').forEach(t => {
        data[t.name] = t.checked ? '1' : '0';
    });

    // Custom pattern
    const cp = document.querySelector('[name="student_password_custom"]');
    if(cp) data['student_password_custom'] = cp.value;

    $.ajax({
        url: BASE_URL+'mws-student-login-mgmt/save-settings', type:'POST',
        data, headers:{'X-Requested-With':'XMLHttpRequest'}, dataType:'json',
        success: r => {
            btn.disabled=false; btn.innerHTML=orig;
            const al = document.getElementById('settingsAlert');
            al.className = 'alert py-2 mb-3 '+(r.status?'alert-success':'alert-danger');
            al.textContent = r.message;
        },
        error: () => { btn.disabled=false; btn.innerHTML=orig; }
    });
}
</script>
<?= $this->endSection() ?>