<?php
/**
 * Student Portal — Profile & Self-Service Update
 * SAVE TO: app/Views/student_portal/profile.php
 */
$active_page = 'profile';
echo view('student_portal/_layout_top', compact('student','school','title','active_page','user'));
?>

<div style="display:grid;grid-template-columns:300px 1fr;gap:20px">

    <!-- Left: Profile Card -->
    <div>
        <div class="sp-card">
            <div class="sp-card-body" style="text-align:center">
                <?php
                $initials = strtoupper(implode('', array_map(fn($w)=>$w[0], array_slice(array_filter(explode(' ', trim($student['student_name']??''))), 0, 2))));
                ?>
                <div style="width:80px;height:80px;border-radius:50%;margin:0 auto 12px;overflow:hidden;background:linear-gradient(135deg,#28c76f,#48da89);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.6rem;font-weight:800;border:3px solid #e0f5ea">
                    <?php if(!empty($student['student_pic'])): ?>
                        <img src="<?= base_url('public/uploads/students/'.$student['student_pic']) ?>" style="width:100%;height:100%;object-fit:cover" alt="">
                    <?php else: ?><?= $initials ?><?php endif; ?>
                </div>
                <div style="font-size:1rem;font-weight:800;color:var(--text)"><?= esc($student['student_name']??'') ?></div>
                <div style="font-size:.75rem;color:var(--muted);margin-bottom:8px"><?= esc($student['reg_num']??'') ?></div>
                <span style="background:#e5f9ee;color:#28c76f;font-size:.72rem;font-weight:700;padding:4px 12px;border-radius:20px;border:1px solid rgba(40,199,111,.3)">
                    <?= esc(($student['class_name']??'').' ('.(  $student['sec_name']??'').')') ?>
                </span>
            </div>
            <div style="padding:0 16px 16px">
                <?php
                $details = [
                    ['label'=>'Father Name','val'=>$student['father_name']??'—'],
                    ['label'=>'Father Contact','val'=>$student['fath_num']??'—'],
                    ['label'=>'Date of Birth','val'=>$student['date_birth']??'—'],
                    ['label'=>'Gender','val'=>($student['gender_id']??0)==1?'Male':'Female'],
                    ['label'=>'Admission Date','val'=>$student['admisn_date']??'—'],
                    ['label'=>'Roll No.','val'=>$student['roll_num']??'—'],
                ];
                foreach($details as $d): ?>
                <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:.78rem">
                    <span style="color:var(--muted)"><?= $d['label'] ?></span>
                    <span style="font-weight:600;text-align:right;max-width:60%"><?= esc($d['val']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Right: Edit Forms -->
    <div>

        <!-- Editable Contact Info -->
        <div class="sp-card">
            <div class="sp-card-header">
                <div class="sp-card-title"><i class="icon-base ti tabler-edit me-1"></i>Update Contact Info</div>
                <div style="font-size:.7rem;color:var(--muted)">You can update these fields</div>
            </div>
            <div class="sp-card-body">
                <div id="profileAlert" class="alert" style="display:none;padding:10px 14px;border-radius:8px;font-size:.82rem;margin-bottom:14px"></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;color:var(--text);margin-bottom:5px">WhatsApp Number</label>
                        <div style="position:relative">
                            <i class="icon-base ti tabler-brand-whatsapp" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#25d366"></i>
                            <input type="text" id="prof_whatsapp" class="form-control" style="padding-left:34px;width:100%;height:38px;border:1.5px solid var(--border);border-radius:8px;font-size:.85rem;outline:none;font-family:inherit"
                                   value="<?= esc($student['whatsapp_num']??'') ?>" placeholder="03001234567">
                        </div>
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;color:var(--text);margin-bottom:5px">Guardian Name</label>
                        <div style="position:relative">
                            <i class="icon-base ti tabler-users" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--muted)"></i>
                            <input type="text" id="prof_guardian_name" class="form-control" style="padding-left:34px;width:100%;height:38px;border:1.5px solid var(--border);border-radius:8px;font-size:.85rem;outline:none;font-family:inherit"
                                   value="<?= esc($student['guardian_name']??'') ?>" placeholder="Guardian name">
                        </div>
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;color:var(--text);margin-bottom:5px">Guardian Contact</label>
                        <div style="position:relative">
                            <i class="icon-base ti tabler-phone" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--muted)"></i>
                            <input type="text" id="prof_guard_num" class="form-control" style="padding-left:34px;width:100%;height:38px;border:1.5px solid var(--border);border-radius:8px;font-size:.85rem;outline:none;font-family:inherit"
                                   value="<?= esc($student['guard_num']??'') ?>" placeholder="03001234567">
                        </div>
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;color:var(--text);margin-bottom:5px">Home Address</label>
                        <div style="position:relative">
                            <i class="icon-base ti tabler-map-pin" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--muted)"></i>
                            <input type="text" id="prof_address" class="form-control" style="padding-left:34px;width:100%;height:38px;border:1.5px solid var(--border);border-radius:8px;font-size:.85rem;outline:none;font-family:inherit"
                                   value="<?= esc($student['st_address']??'') ?>" placeholder="Home address">
                        </div>
                    </div>
                </div>
                <div style="margin-top:16px">
                    <button id="saveProfileBtn" onclick="saveProfile(this)"
                        style="background:var(--primary);color:#fff;border:none;border-radius:8px;padding:9px 24px;font-size:.84rem;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px">
                        <i class="icon-base ti tabler-device-floppy"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>

        <!-- Change Password -->
        <div class="sp-card">
            <div class="sp-card-header">
                <div class="sp-card-title"><i class="icon-base ti tabler-shield-lock me-1"></i>Change Password</div>
            </div>
            <div class="sp-card-body">
                <div id="pwdAlert" class="alert" style="display:none;padding:10px 14px;border-radius:8px;font-size:.82rem;margin-bottom:14px"></div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
                    <?php
                    $pwdFields = [
                        ['id'=>'pwd_current','label'=>'Current Password','ico'=>'tabler-lock','ph'=>'Current password'],
                        ['id'=>'pwd_new',    'label'=>'New Password',     'ico'=>'tabler-lock-plus','ph'=>'Min 8 chars, 1 uppercase, 1 number'],
                        ['id'=>'pwd_confirm','label'=>'Confirm Password', 'ico'=>'tabler-lock-check','ph'=>'Repeat new password'],
                    ];
                    foreach($pwdFields as $f): ?>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;color:var(--text);margin-bottom:5px"><?= $f['label'] ?></label>
                        <div style="position:relative">
                            <i class="icon-base ti <?= $f['ico'] ?>" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--muted)"></i>
                            <input type="password" id="<?= $f['id'] ?>"
                                style="padding-left:34px;padding-right:36px;width:100%;height:38px;border:1.5px solid var(--border);border-radius:8px;font-size:.85rem;outline:none;font-family:inherit"
                                placeholder="<?= $f['ph'] ?>">
                            <button type="button" onclick="togglePwd('<?= $f['id'] ?>')"
                                style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted)">
                                <i class="icon-base ti tabler-eye" id="eye_<?= $f['id'] ?>"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <!-- Password strength bars -->
                <div style="display:flex;gap:4px;margin-top:8px">
                    <?php for($i=1;$i<=4;$i++): ?>
                    <div id="pwdBar<?= $i ?>" style="height:3px;flex:1;background:#eee;border-radius:2px;transition:background .2s"></div>
                    <?php endfor; ?>
                </div>
                <div style="margin-top:14px">
                    <button id="savePwdBtn" onclick="savePassword(this)"
                        style="background:var(--accent);color:#fff;border:none;border-radius:8px;padding:9px 24px;font-size:.84rem;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px">
                        <i class="icon-base ti tabler-shield-check"></i> Change Password
                    </button>
                </div>
            </div>
        </div>

        <!-- Read-Only Info Banner -->
        <div style="background:#f8fff9;border:1.5px solid var(--border);border-radius:10px;padding:12px 16px;font-size:.75rem;color:var(--muted)">
            <i class="icon-base ti tabler-info-circle me-1" style="color:var(--primary)"></i>
            For changes to your <strong>name, class, father details, or CNIC</strong>, please contact the school administration.
        </div>

    </div>
</div>

<script {csp-script-nonce}>
function togglePwd(id){
    const inp = document.getElementById(id);
    const ico = document.getElementById('eye_'+id);
    if(inp.type==='password'){ inp.type='text'; ico.classList.replace('tabler-eye','tabler-eye-off'); }
    else{ inp.type='password'; ico.classList.replace('tabler-eye-off','tabler-eye'); }
}

document.getElementById('pwd_new').addEventListener('input', function(){
    const v = this.value;
    const s = [/[A-Z]/.test(v),/[a-z]/.test(v),/[0-9]/.test(v),v.length>=8].filter(Boolean).length;
    const c = ['','#ea5455','#ff9f43','#f59e0b','#28c76f'];
    [1,2,3,4].forEach(i => document.getElementById('pwdBar'+i).style.background = i<=s ? c[s] : '#eee');
});

function saveProfile(btn){
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span style="width:14px;height:14px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;display:inline-block;margin-right:6px"></span>Saving...';

    $.ajax({
        url     : BASE_URL+'student/profile/update',
        type    : 'POST',
        data    : Object.assign({
            whatsapp_num  : document.getElementById('prof_whatsapp').value.trim(),
            guardian_name : document.getElementById('prof_guardian_name').value.trim(),
            guard_num     : document.getElementById('prof_guard_num').value.trim(),
            st_address    : document.getElementById('prof_address').value.trim(),
        }, getCsrf()),
        headers  : {'X-Requested-With':'XMLHttpRequest'},
        dataType : 'json',
        success  : function(r){
            btn.disabled = false; btn.innerHTML = orig;
            const al = document.getElementById('profileAlert');
            al.style.cssText = `display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:8px;font-size:.82rem;margin-bottom:14px;background:${r.status?'#e5f9ee':'#ffeae9'};border:1.5px solid ${r.status?'#a3e9bf':'#ffd0d0'};color:${r.status?'#28c76f':'#ea5455'}`;
            al.innerHTML = r.message;
            if(r.status) showToast(r.message);
        },
        error: function(){ btn.disabled=false; btn.innerHTML=orig; }
    });
}

function savePassword(btn){
    const curr = document.getElementById('pwd_current').value.trim();
    const np   = document.getElementById('pwd_new').value.trim();
    const cn   = document.getElementById('pwd_confirm').value.trim();
    const al   = document.getElementById('pwdAlert');

    function showPwdAlert(msg, ok){
        al.style.cssText = `display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:8px;font-size:.82rem;margin-bottom:14px;background:${ok?'#e5f9ee':'#ffeae9'};border:1.5px solid ${ok?'#a3e9bf':'#ffd0d0'};color:${ok?'#28c76f':'#ea5455'}`;
        al.innerHTML = msg;
    }

    if(!curr || !np || !cn){ showPwdAlert('All fields are required.'); return; }
    if(np !== cn)           { showPwdAlert('Passwords do not match.'); return; }
    if(np.length < 8)       { showPwdAlert('Password must be at least 8 characters.'); return; }

    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span style="width:14px;height:14px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;display:inline-block;margin-right:6px"></span>Saving...';

    $.ajax({
        url     : BASE_URL+'student/profile/password',
        type    : 'POST',
        data    : Object.assign({current_password:curr, new_password:np, confirm_password:cn}, getCsrf()),
        headers  : {'X-Requested-With':'XMLHttpRequest'},
        dataType : 'json',
        success  : function(r){
            btn.disabled=false; btn.innerHTML=orig;
            showPwdAlert(r.message, r.status);
            if(r.status){ document.getElementById('pwd_current').value=''; document.getElementById('pwd_new').value=''; document.getElementById('pwd_confirm').value=''; [1,2,3,4].forEach(i=>document.getElementById('pwdBar'+i).style.background='#eee'); showToast(r.message); }
        },
        error: function(){ btn.disabled=false; btn.innerHTML=orig; }
    });
}
</script>

<?php echo view('student_portal/_layout_bottom'); ?>