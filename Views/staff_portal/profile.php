<?php
/**
 * Staff Portal — Profile
 * SAVE TO: app/Views/staff_portal/profile.php
 */
$active_page = 'profile';
echo view('staff_portal/_layout_top', compact('staff', 'school', 'title', 'active_page'));
?>

<div style="display:grid;grid-template-columns:340px 1fr;gap:16px;align-items:start">

    <!-- Left: Profile Card -->
    <div>
        <div class="sp-card">
            <div class="sp-card-body" style="text-align:center;padding:28px 20px">
                <?php
                $parts    = array_filter(explode(' ', trim($staff['full_name'] ?? '')));
                $initials = strtoupper(implode('', array_map(fn($w)=>$w[0], array_slice($parts,0,2))));
                ?>
                <div style="width:88px;height:88px;border-radius:50%;
                            background:linear-gradient(135deg,var(--primary),var(--primary-dark));
                            color:#fff;font-size:1.8rem;font-weight:800;
                            display:flex;align-items:center;justify-content:center;
                            margin:0 auto 14px;overflow:hidden">
                    <?php if (!empty($staff['profile_pic'])): ?>
                    <img src="<?= base_url('public/uploads/staff/'.esc($staff['profile_pic'])) ?>"
                         style="width:100%;height:100%;object-fit:cover" alt="">
                    <?php else: ?><?= $initials ?><?php endif; ?>
                </div>
                <div style="font-size:1.05rem;font-weight:800;color:var(--text)"><?= esc($staff['full_name']) ?></div>
                <div style="font-size:.78rem;color:var(--primary);font-weight:600;margin-top:3px">
                    <?= esc($staff['desig_name'] ?? '—') ?>
                </div>
                <div style="font-size:.75rem;color:var(--muted);margin-top:2px">
                    <?= esc($staff['dept_name'] ?? '') ?>
                </div>
            </div>

            <div style="border-top:1px solid var(--border)">
                <?php
                $details = [
                    'Emp #'        => $staff['emp_num']      ?? '—',
                    'CNIC'         => $staff['cnic']         ?? '—',
                    'Gender'       => $staff['gender']       ?? '—',
                    'Joining Date' => !empty($staff['joining_date']) ? date('d M Y', strtotime($staff['joining_date'])) : '—',
                    'Shift'        => $staff['shift_name']   ?? '—',
                    'Campus'       => $staff['campus_name']  ?? '—',
                    'Status'       => $staff['status']       ?? '—',
                ];
                foreach ($details as $label => $value): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;
                            padding:9px 18px;border-bottom:1px solid #f0f8f5">
                    <span style="font-size:.75rem;color:var(--muted)"><?= $label ?></span>
                    <span style="font-size:.82rem;font-weight:600;color:var(--text);text-align:right;max-width:160px">
                        <?= esc($value) ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Right: Edit Forms -->
    <div>
        <!-- Edit Contact Info -->
        <div class="sp-card" style="margin-bottom:0">
            <div class="sp-card-header">
                <div class="sp-card-title"><iconify-icon icon="tabler:edit" width="15"></iconify-icon>&nbsp;Update Contact Info</div>
            </div>
            <div class="sp-card-body">
                <div id="profileAlert" style="display:none;margin-bottom:14px;padding:10px 14px;border-radius:9px;font-size:.82rem;font-weight:500"></div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="sp-form-group">
                        <label>Phone Number</label>
                        <input type="text" id="phone" value="<?= esc($staff['phone'] ?? '') ?>" placeholder="03XX-XXXXXXX">
                    </div>
                    <div class="sp-form-group">
                        <label>WhatsApp Number</label>
                        <input type="text" id="whatsapp_num" value="<?= esc($staff['whatsapp_num'] ?? '') ?>" placeholder="03XX-XXXXXXX">
                    </div>
                </div>
                <div class="sp-form-group">
                    <label>Address</label>
                    <textarea id="address" rows="2"><?= esc($staff['address'] ?? '') ?></textarea>
                </div>
                <button class="btn-primary" id="saveProfileBtn" onclick="saveProfile()">
                    <iconify-icon icon="tabler:device-floppy" width="15"></iconify-icon> Save Changes
                </button>
            </div>
        </div>

        <!-- Change Password -->
        <div class="sp-card" style="margin-top:16px">
            <div class="sp-card-header">
                <div class="sp-card-title"><iconify-icon icon="tabler:lock" width="15"></iconify-icon>&nbsp;Change Password</div>
            </div>
            <div class="sp-card-body">
                <div id="pwdAlert" style="display:none;margin-bottom:14px;padding:10px 14px;border-radius:9px;font-size:.82rem;font-weight:500"></div>

                <div class="sp-form-group">
                    <label>Current Password</label>
                    <input type="password" id="current_password" autocomplete="current-password">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="sp-form-group">
                        <label>New Password</label>
                        <input type="password" id="new_password" autocomplete="new-password">
                    </div>
                    <div class="sp-form-group">
                        <label>Confirm New Password</label>
                        <input type="password" id="confirm_password" autocomplete="new-password">
                    </div>
                </div>
                <div style="font-size:.75rem;color:var(--muted);margin-bottom:14px">
                    Min 8 characters · At least one uppercase letter · At least one number
                </div>
                <button class="btn-primary" id="savePwdBtn" onclick="changePassword()">
                    <iconify-icon icon="tabler:lock-check" width="15"></iconify-icon> Update Password
                </button>
            </div>
        </div>

    </div>
</div>

<script <?= csp_script_nonce() ?>>
function postAjax(url, data, successCb, errorCb) {
    const fd = new FormData();
    Object.entries(data).forEach(([k,v]) => fd.append(k,v));
    fd.append(CSRF_NAME, CSRF_TOKEN);
    fetch(url, { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(r => r.json())
        .then(data => { data.status ? successCb(data) : errorCb(data); })
        .catch(() => errorCb({ message: 'Network error. Please try again.' }));
}

function setAlert(elId, msg, type) {
    const el = document.getElementById(elId);
    el.style.display   = 'block';
    el.style.background = type==='success' ? '#e5f9ee' : '#ffeae9';
    el.style.color      = type==='success' ? '#28c76f' : '#ea5455';
    el.style.border     = '1px solid ' + (type==='success' ? '#a3e9bf' : '#ffd0d0');
    el.textContent      = msg;
}

function saveProfile() {
    const btn = document.getElementById('saveProfileBtn');
    btn.disabled = true; btn.textContent = 'Saving…';
    postAjax(BASE_URL + 'staff/profile/update', {
        phone:        document.getElementById('phone').value,
        whatsapp_num: document.getElementById('whatsapp_num').value,
        address:      document.getElementById('address').value,
    },
    data => {
        setAlert('profileAlert', data.message, 'success');
        showToast(data.message);
        btn.disabled = false;
        btn.innerHTML = '<iconify-icon icon="tabler:device-floppy" width="15"></iconify-icon> Save Changes';
    },
    data => {
        setAlert('profileAlert', data.message, 'error');
        btn.disabled = false;
        btn.innerHTML = '<iconify-icon icon="tabler:device-floppy" width="15"></iconify-icon> Save Changes';
    });
}

function changePassword() {
    const btn = document.getElementById('savePwdBtn');
    btn.disabled = true; btn.textContent = 'Updating…';
    postAjax(BASE_URL + 'staff/profile/password', {
        current_password: document.getElementById('current_password').value,
        new_password:     document.getElementById('new_password').value,
        confirm_password: document.getElementById('confirm_password').value,
    },
    data => {
        setAlert('pwdAlert', data.message, 'success');
        showToast('Password changed successfully.');
        ['current_password','new_password','confirm_password'].forEach(id => {
            document.getElementById(id).value = '';
        });
        btn.disabled = false;
        btn.innerHTML = '<iconify-icon icon="tabler:lock-check" width="15"></iconify-icon> Update Password';
    },
    data => {
        setAlert('pwdAlert', data.message, 'error');
        btn.disabled = false;
        btn.innerHTML = '<iconify-icon icon="tabler:lock-check" width="15"></iconify-icon> Update Password';
    });
}
</script>

<?php echo view('staff_portal/_layout_bottom'); ?>