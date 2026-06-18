<?php
/**
 * Student Login Management — Dashboard
 * SAVE TO: app/Views/student_login_mgmt/dashboard.php
 */
echo $this->extend('layouts/main');
echo $this->section('stylesheets');
?>
<?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
<?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
<?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style {csp-style-nonce}>
.slm-stat{background:#fff;border-radius:12px;padding:18px 20px;box-shadow:0 2px 12px rgba(105,108,255,.07);border:1px solid #eeeeff;display:flex;align-items:center;gap:14px}
.slm-stat-icon{width:46px;height:46px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0}
.slm-stat-val{font-size:1.6rem;font-weight:800;line-height:1}
.slm-stat-lbl{font-size:.68rem;color:#8892a4;font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-top:2px}

/* Toolbar */
.slm-toolbar{background:#fff;border-radius:12px;padding:14px 18px;box-shadow:0 2px 8px rgba(105,108,255,.06);border:1px solid #eeeeff;margin-bottom:16px;display:flex;align-items:center;flex-wrap:wrap;gap:10px}
.slm-filter-label{font-size:.74rem;font-weight:700;color:#696cff;text-transform:uppercase;letter-spacing:.06em;margin-right:4px}

/* Bulk action bar */
#bulkBar{background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:10px;padding:10px 16px;margin-bottom:12px;display:none;align-items:center;gap:12px;flex-wrap:wrap}
#bulkBar.show{display:flex}
#bulkCount{font-size:.82rem;font-weight:700;color:#fff}

/* Account status pills */
.pill-active{background:#e5f9ee;color:#28c76f;font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:20px;border:1px solid rgba(40,199,111,.25)}
.pill-inactive{background:#ffeae9;color:#ea5455;font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:20px;border:1px solid rgba(234,84,85,.2)}
.pill-none{background:#f3f3f3;color:#aaa;font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:20px}

/* Action buttons column */
.act-btn{width:28px;height:28px;border-radius:6px;border:none;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:.85rem;transition:all .15s}
.act-btn-create{background:#e8e8ff;color:#696cff} .act-btn-create:hover{background:#696cff;color:#fff}
.act-btn-reset{background:#fff5e0;color:#ff9f43}  .act-btn-reset:hover{background:#ff9f43;color:#fff}
.act-btn-on{background:#e5f9ee;color:#28c76f}     .act-btn-on:hover{background:#28c76f;color:#fff}
.act-btn-off{background:#ffeae9;color:#ea5455}    .act-btn-off:hover{background:#ea5455;color:#fff}
.act-btn-eye{background:#f3f3f3;color:#696cff}    .act-btn-eye:hover{background:#696cff;color:#fff}

/* Cred preview box */
#credBox{background:linear-gradient(135deg,#f0f0ff,#f8f8ff);border-radius:12px;padding:16px 20px;border:1.5px solid #dcdcff}
.cred-row{display:flex;align-items:center;justify-content:space-between;padding:6px 0;border-bottom:1px solid #eeeeff}
.cred-row:last-child{border-bottom:none}
.cred-key{font-size:.72rem;color:#8892a4;font-weight:700;text-transform:uppercase;letter-spacing:.05em}
.cred-val{font-family:monospace;font-size:.88rem;font-weight:700;color:#696cff}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

<!-- ── Page Header ── -->
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">Student Login Management</h4>
        <small class="text-muted">Manage student portal accounts, bulk generation & settings</small>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <button class="btn btn-outline-secondary btn-sm" onclick="window.location='<?= base_url('mws-student-login-mgmt/settings') ?>'">
            <i class="ti tabler-settings me-1"></i>Settings
        </button>
        <button class="btn btn-outline-primary btn-sm" onclick="window.location='<?= base_url('mws-student-login-mgmt/export') ?>'">
            <i class="ti tabler-download me-1"></i>Export CSV
        </button>
        <button class="btn btn-warning btn-sm" onclick="openBulkGenerateModal()">
            <i class="ti tabler-bolt me-1"></i>Bulk Generate
        </button>
    </div>
</div>

<!-- ── Stats ── -->
<div class="row g-3 mb-3">
    <?php
    $stats = [
        ['Total Students',    $total,       '#696cff','#e8e8ff','tabler-users'],
        ['With Accounts',     $withAccount, '#28c76f','#e5f9ee','tabler-user-check'],
        ['Active Accounts',   $active,      '#28c76f','#e5f9ee','tabler-user-bolt'],
        ['Inactive Accounts', $inactive,    '#ff9f43','#fff5e0','tabler-user-pause'],
        ['No Account Yet',    $noAccount,   '#ea5455','#ffeae9','tabler-user-x'],
    ];
    foreach($stats as [$lbl,$val,$clr,$bg,$ico]):
    ?>
    <div class="col-sm-6 col-lg">
        <div class="slm-stat">
            <div class="slm-stat-icon" style="background:<?= $bg ?>;color:<?= $clr ?>">
                <i class="ti <?= $ico ?>"></i>
            </div>
            <div>
                <div class="slm-stat-val" style="color:<?= $clr ?>"><?= number_format($val) ?></div>
                <div class="slm-stat-lbl"><?= $lbl ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ── Toolbar / Filters ── -->
<div class="slm-toolbar">
    <span class="slm-filter-label"><i class="ti tabler-filter me-1"></i>Filter:</span>
    <input type="text" id="searchInput" class="form-control form-control-sm" style="max-width:200px"
           placeholder="Name, Reg No, Username…" oninput="filterTable()">
    <select id="filterClass" class="form-select form-select-sm" style="max-width:160px" onchange="filterTable()">
        <option value="">All Classes</option>
        <?php foreach($classes as $cl): ?>
        <option value="<?= $cl['class_id'] ?>"><?= esc($cl['class_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select id="filterStatus" class="form-select form-select-sm" style="max-width:150px" onchange="filterTable()">
        <option value="all">All Status</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
        <option value="no_account">No Account</option>
    </select>
    <span class="text-muted ms-auto" style="font-size:.74rem" id="resultCount"></span>
</div>

<!-- ── Bulk action bar ── -->
<div id="bulkBar">
    <span id="bulkCount">0 selected</span>
    <button class="btn btn-light btn-sm" onclick="doBulkAction('activate')">
        <i class="ti tabler-player-play me-1"></i>Activate
    </button>
    <button class="btn btn-light btn-sm" onclick="doBulkAction('deactivate')">
        <i class="ti tabler-player-pause me-1"></i>Deactivate
    </button>
    <button class="btn btn-light btn-sm" onclick="doBulkAction('reset_password')">
        <i class="ti tabler-key me-1"></i>Reset Passwords
    </button>
    <button class="btn btn-light btn-sm" onclick="doBulkAction('create_accounts')">
        <i class="ti tabler-plus me-1"></i>Create Accounts
    </button>
    <button class="btn btn-light btn-sm ms-auto" onclick="clearSelection()">
        <i class="ti tabler-x me-1"></i>Clear
    </button>
</div>

<!-- ── Main Table ── -->
<div class="card" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(105,108,255,.08)">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table id="slmTable" class="table table-hover mb-0" style="font-size:.82rem">
                <thead class="table-light">
                    <tr>
                        <th style="width:36px"><input type="checkbox" id="selectAll" onchange="toggleAll(this)"></th>
                        <th>#</th>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Username</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="slmTableBody">
                    <tr><td colspan="8" class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm me-2"></div>Loading...
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── Recent Logins Card ── -->
<?php if(!empty($recentLogins)): ?>
<div class="card mt-3" style="border-radius:12px;border:none;box-shadow:0 2px 12px rgba(105,108,255,.06)">
    <div class="card-header d-flex align-items-center justify-content-between" style="background:#f8f8ff;border-radius:12px 12px 0 0">
        <h6 class="mb-0 fw-bold" style="font-size:.82rem;letter-spacing:.05em;text-transform:uppercase;color:#696cff">
            <i class="ti tabler-login me-1"></i>Recent Student Logins
        </h6>
        <span class="badge bg-label-primary" style="font-size:.68rem">Last 10</span>
    </div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0" style="font-size:.78rem">
            <thead class="table-light">
                <tr><th>Student</th><th>Username</th><th>Class</th><th>Last Login</th><th>IP</th></tr>
            </thead>
            <tbody>
                <?php foreach($recentLogins as $l): ?>
                <tr>
                    <td><strong><?= esc($l['full_name']) ?></strong> <small class="text-muted"><?= esc($l['reg_num']) ?></small></td>
                    <td><code style="color:#696cff"><?= esc($l['username']) ?></code></td>
                    <td><?= esc(($l['class_name']??'').' '.($l['sec_name']??'')) ?></td>
                    <td class="text-muted"><?= $l['last_login'] ?></td>
                    <td class="text-muted" style="font-size:.7rem"><?= esc($l['last_login_ip']??'—') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

</div><!-- /container -->

<!-- ═══ BULK GENERATE MODAL ═══════════════════════════════════════════════ -->
<div class="modal fade" id="bulkModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px">
        <div class="modal-content" style="border-radius:14px;border:none">
            <div class="modal-header border-0"
                 style="background:linear-gradient(135deg,#696cff,#9155fd);border-radius:14px 14px 0 0;padding:1rem 1.4rem">
                <h6 class="text-white fw-bold mb-0">
                    <i class="ti tabler-bolt me-1"></i>Bulk Generate Student Accounts
                </h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-info py-2 mb-3" style="font-size:.78rem">
                    <i class="ti tabler-info-circle me-1"></i>
                    Only students <strong>without</strong> an existing account will be processed.
                </div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem">Filter by Class (optional)</label>
                        <select id="bulkClass" class="form-select form-select-sm">
                            <option value="">All Classes</option>
                            <?php foreach($classes as $cl): ?>
                            <option value="<?= $cl['class_id'] ?>"><?= esc($cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div id="bulkResult" class="mt-3" style="display:none"></div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0" id="bulkModalFooter">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="bulkRunBtn" onclick="runBulkGenerate(this)">
                    <i class="ti tabler-bolt me-1"></i>Generate Accounts
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ═══ CREDENTIAL VIEW MODAL ═════════════════════════════════════════════ -->
<div class="modal fade" id="credModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
        <div class="modal-content" style="border-radius:14px;border:none">
            <div class="modal-header border-0"
                 style="background:linear-gradient(135deg,#28c76f,#1da55e);border-radius:14px 14px 0 0;padding:1rem 1.4rem">
                <h6 class="text-white fw-bold mb-0">
                    <i class="ti tabler-eye me-1"></i>Student Login Credentials
                </h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="credBox">
                    <div class="cred-row">
                        <span class="cred-key">Student Name</span>
                        <span class="cred-val" id="cred_name"></span>
                    </div>
                    <div class="cred-row">
                        <span class="cred-key">Username</span>
                        <span class="cred-val" id="cred_user"></span>
                    </div>
                    <div class="cred-row">
                        <span class="cred-key">New Password</span>
                        <span class="cred-val" id="cred_pass" style="color:#ea5455"></span>
                    </div>
                    <div class="cred-row">
                        <span class="cred-key">Portal URL</span>
                        <a id="cred_url" href="<?= base_url('student/login') ?>" target="_blank" class="cred-val" style="font-size:.78rem"><?= base_url('student/login') ?></a>
                    </div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary flex-fill" onclick="copyCredentials()">
                        <i class="ti tabler-copy me-1"></i>Copy Details
                    </button>
                    <button class="btn btn-sm btn-outline-success flex-fill" id="waShareBtn" style="display:none"
                            onclick="shareViaWhatsApp()">
                        <i class="ti tabler-brand-whatsapp me-1"></i>WhatsApp
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
<script {csp-script-nonce}>
const BASE  = BASE_URL;
let tableData = [];
let selectedIds = new Set();
let currentCreds = {};

// ── Load table data ──────────────────────────────────────────────────────────
function loadTable(){
    const search    = document.getElementById('searchInput').value.trim();
    const classId   = document.getElementById('filterClass').value;
    const status    = document.getElementById('filterStatus').value;

    $.get(BASE+'mws-student-login-mgmt/get-accounts', {search, class_id:classId, status}, function(r){
        if(!r.status) return;
        tableData = r.data;
        renderTable(tableData);
    });
}

function renderTable(data){
    const tbody = document.getElementById('slmTableBody');
    document.getElementById('resultCount').textContent = data.length + ' students';

    if(!data.length){
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No students found matching filters.</td></tr>';
        return;
    }

    tbody.innerHTML = data.map((s, i) => {
        const hasAccount = !!s.portal_user_id;
        const isActive   = hasAccount && s.acc_active == 1;
        const lastLogin  = s.last_login ? s.last_login.substring(0,16) : (hasAccount ? 'Never' : '—');
        const statusPill = hasAccount
            ? (isActive ? '<span class="pill-active">Active</span>' : '<span class="pill-inactive">Inactive</span>')
            : '<span class="pill-none">No Account</span>';

        const actBtns = hasAccount ? `
            <button class="act-btn ${isActive?'act-btn-off':'act-btn-on'}" title="${isActive?'Deactivate':'Activate'}"
                    onclick="toggleStatus(${s.user_id}, ${isActive?0:1})">
                <i class="ti ${isActive?'tabler-player-pause':'tabler-player-play'}"></i>
            </button>
            <button class="act-btn act-btn-reset" title="Reset Password"
                    onclick="resetPassword(${s.user_id}, '${s.student_name}', '${s.reg_num}')">
                <i class="ti tabler-key"></i>
            </button>
            <button class="act-btn act-btn-eye" title="View/Reset & Show Credentials"
                    onclick="resetAndShow(${s.user_id}, '${s.student_name}', '${s.reg_num}', '${s.username}')">
                <i class="ti tabler-eye"></i>
            </button>
        ` : `
            <button class="act-btn act-btn-create" title="Create Login Account"
                    onclick="createAccount(${s.student_id}, '${s.student_name}')">
                <i class="ti tabler-plus"></i>
            </button>
        `;

        const checked = selectedIds.has(s.student_id) ? 'checked' : '';

        return `<tr>
            <td><input type="checkbox" class="row-chk" value="${s.student_id}" ${checked}
                 onchange="updateSelection(this, ${s.student_id})"></td>
            <td class="text-muted">${i+1}</td>
            <td>
                <strong>${s.student_name}</strong>
                <div style="font-size:.7rem;color:#8892a4">${s.reg_num}</div>
            </td>
            <td style="font-size:.76rem">${s.class_name||'—'} ${s.sec_name?'('+s.sec_name+')':''}</td>
            <td>
                ${hasAccount ? `<code style="color:#696cff;font-size:.78rem">${s.username}</code>` : '<span class="text-muted">—</span>'}
            </td>
            <td>${statusPill}</td>
            <td style="font-size:.74rem;color:#8892a4">${lastLogin}</td>
            <td><div class="d-flex gap-1">${actBtns}</div></td>
        </tr>`;
    }).join('');
}

function filterTable(){ loadTable(); }

// ── Selection ────────────────────────────────────────────────────────────────
function toggleAll(el){
    document.querySelectorAll('.row-chk').forEach(cb => {
        cb.checked = el.checked;
        const id = parseInt(cb.value);
        el.checked ? selectedIds.add(id) : selectedIds.delete(id);
    });
    updateBulkBar();
}

function updateSelection(el, id){
    el.checked ? selectedIds.add(id) : selectedIds.delete(id);
    updateBulkBar();
}

function clearSelection(){
    selectedIds.clear();
    document.querySelectorAll('.row-chk,#selectAll').forEach(cb=>cb.checked=false);
    updateBulkBar();
}

function updateBulkBar(){
    const bar = document.getElementById('bulkBar');
    const cnt = document.getElementById('bulkCount');
    if(selectedIds.size > 0){
        bar.classList.add('show');
        cnt.textContent = selectedIds.size + ' selected';
    } else {
        bar.classList.remove('show');
    }
}

// ── Single actions ───────────────────────────────────────────────────────────
function createAccount(studentId, name){
    Swal.fire({
        title: 'Create Account',
        text: `Create a portal login account for ${name}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#696cff',
        confirmButtonText: 'Yes, Create'
    }).then(r => {
        if(!r.isConfirmed) return;
        $.ajax({
            url: BASE+'mws-student-login-mgmt/create-account', type:'POST',
            data: Object.assign({student_id: studentId}, getCsrf()),
            headers: {'X-Requested-With':'XMLHttpRequest'}, dataType:'json',
            success: function(r){
                if(r.status){
                    showCreds(name, r.username, r.plain_password);
                    loadTable();
                } else {
                    Swal.fire('Error', r.message, 'error');
                }
            }
        });
    });
}

function toggleStatus(userId, activate){
    $.ajax({
        url: BASE+'mws-student-login-mgmt/toggle-status', type:'POST',
        data: Object.assign({user_id:userId, activate}, getCsrf()),
        headers: {'X-Requested-With':'XMLHttpRequest'}, dataType:'json',
        success: r => {
            if(r.status){ showToast(r.message); loadTable(); }
            else Swal.fire('Error', r.message, 'error');
        }
    });
}

function resetPassword(userId, name, regNum){
    Swal.fire({
        title: 'Reset Password?',
        html: `Generate a new password for <strong>${name}</strong>?<br><small class="text-muted">Current password will stop working immediately.</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ff9f43',
        confirmButtonText: 'Yes, Reset'
    }).then(r => {
        if(!r.isConfirmed) return;
        doReset(userId, name, regNum);
    });
}

function resetAndShow(userId, name, regNum, username){
    doReset(userId, name, regNum, username);
}

function doReset(userId, name, regNum, usernameHint){
    $.ajax({
        url: BASE+'mws-student-login-mgmt/reset-password', type:'POST',
        data: Object.assign({user_id:userId, reg_num:regNum}, getCsrf()),
        headers: {'X-Requested-With':'XMLHttpRequest'}, dataType:'json',
        success: r => {
            if(r.status){ showCreds(name, r.username||usernameHint||'—', r.plain_password); loadTable(); }
            else Swal.fire('Error', r.message, 'error');
        }
    });
}

function showCreds(name, username, password){
    document.getElementById('cred_name').textContent = name;
    document.getElementById('cred_user').textContent = username;
    document.getElementById('cred_pass').textContent = password;
    currentCreds = {name, username, password};
    new bootstrap.Modal(document.getElementById('credModal')).show();
}

function copyCredentials(){
    const t = `Student Portal Login\n\nURL: ${BASE}student/login\nUsername: ${currentCreds.username}\nPassword: ${currentCreds.password}`;
    navigator.clipboard.writeText(t).then(() => showToast('Copied to clipboard!'));
}

function shareViaWhatsApp(){
    const text = encodeURIComponent(`*Student Portal Login*\n\nURL: ${BASE}student/login\nUsername: ${currentCreds.username}\nPassword: ${currentCreds.password}`);
    window.open('https://wa.me/?text=' + text, '_blank');
}

// ── Bulk actions ─────────────────────────────────────────────────────────────
function doBulkAction(action){
    if(!selectedIds.size){ showToast('No students selected.','warning'); return; }
    const labels = {activate:'Activate', deactivate:'Deactivate', reset_password:'Reset Passwords', create_accounts:'Create Accounts'};
    Swal.fire({
        title: labels[action],
        text: `${labels[action]} for ${selectedIds.size} selected student(s)?`,
        icon: 'question', showCancelButton: true,
        confirmButtonColor: '#696cff', confirmButtonText: 'Proceed'
    }).then(r => {
        if(!r.isConfirmed) return;
        $.ajax({
            url: BASE+'mws-student-login-mgmt/bulk-action', type:'POST',
            data: Object.assign({action, student_ids: Array.from(selectedIds)}, getCsrf()),
            headers: {'X-Requested-With':'XMLHttpRequest'}, dataType:'json',
            success: r => {
                if(r.status){ showToast(r.message); clearSelection(); loadTable(); }
                else Swal.fire('Error', r.message, 'error');
            }
        });
    });
}

// ── Bulk Generate ────────────────────────────────────────────────────────────
function openBulkGenerateModal(){
    document.getElementById('bulkResult').style.display = 'none';
    document.getElementById('bulkModalFooter').style.display = '';
    document.getElementById('bulkRunBtn').disabled = false;
    document.getElementById('bulkRunBtn').innerHTML = '<i class="ti tabler-bolt me-1"></i>Generate Accounts';
    new bootstrap.Modal(document.getElementById('bulkModal')).show();
}

function runBulkGenerate(btn){
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Generating...';
    const classId = document.getElementById('bulkClass').value;

    $.ajax({
        url: BASE+'mws-student-login-mgmt/bulk-generate', type:'POST',
        data: Object.assign({class_id:classId}, getCsrf()),
        headers: {'X-Requested-With':'XMLHttpRequest'}, dataType:'json',
        success: function(r){
            btn.disabled = false;
            btn.innerHTML = '<i class="ti tabler-bolt me-1"></i>Generate Accounts';
            if(!r.status){ Swal.fire('Error', r.message, 'error'); return; }
            const s = r.summary;
            const res = document.getElementById('bulkResult');
            res.style.display = '';
            res.innerHTML = `
                <div style="background:#e5f9ee;border-radius:8px;padding:12px 16px;font-size:.82rem">
                    <div class="fw-bold mb-2" style="color:#28c76f"><i class="ti tabler-circle-check me-1"></i>Generation Complete</div>
                    <div>Total Found: <strong>${s.total}</strong></div>
                    <div>Created: <strong style="color:#28c76f">${s.created}</strong></div>
                    <div>Failed: <strong style="color:#ea5455">${s.failed}</strong></div>
                </div>`;
            document.getElementById('bulkModalFooter').style.display = 'none';
            loadTable();
        }
    });
}

// ── Toast helper ─────────────────────────────────────────────────────────────
function showToast(msg, type='success'){
    Swal.fire({ toast:true, position:'bottom-end', icon:type, title:msg,
                showConfirmButton:false, timer:2500, timerProgressBar:true });
}

// ── Init ─────────────────────────────────────────────────────────────────────
loadTable();
</script>
<?= $this->endSection() ?>