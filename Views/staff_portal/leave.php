<?php
/**
 * Staff Portal — Leave
 * SAVE TO: app/Views/staff_portal/leave.php
 */
$active_page = 'leave';
echo view('staff_portal/_layout_top', compact('staff', 'school', 'title', 'active_page'));
?>

<!-- Leave Summary Stats -->
<div class="stat-grid" style="grid-template-columns:repeat(4,1fr)">
    <?php
    $leaveCountMap = ['Pending'=>0,'Approved'=>0,'Rejected'=>0,'Cancelled'=>0];
    if (!empty($summary)) foreach ($summary as $s) {
        if (isset($leaveCountMap[$s['status']])) $leaveCountMap[$s['status']] = (int)$s['count'];
    }
    $colors = ['Pending'=>'#ff9f43','Approved'=>'#28c76f','Rejected'=>'#ea5455','Cancelled'=>'#8892a4'];
    $bgs    = ['Pending'=>'#fff5e0','Approved'=>'#e5f9ee','Rejected'=>'#ffeae9','Cancelled'=>'#f0f0f0'];
    $icons  = ['Pending'=>'tabler:clock','Approved'=>'tabler:check','Rejected'=>'tabler:x','Cancelled'=>'tabler:ban'];
    foreach ($leaveCountMap as $status => $count): ?>
    <div class="stat-card">
        <div class="stat-icon" style="background:<?= $bgs[$status] ?>">
            <iconify-icon icon="<?= $icons[$status] ?>" width="22" style="color:<?= $colors[$status] ?>"></iconify-icon>
        </div>
        <div>
            <div class="stat-val" style="color:<?= $colors[$status] ?>"><?= $count ?></div>
            <div class="stat-lbl"><?= $status ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:1fr 380px;gap:16px;align-items:start">

    <!-- Leave History -->
    <div class="sp-card">
        <div class="sp-card-header">
            <div class="sp-card-title"><iconify-icon icon="tabler:list" width="15"></iconify-icon>&nbsp;Leave History (<?= date('Y') ?>)</div>
            <button class="btn-secondary" style="font-size:.75rem;padding:6px 12px" onclick="loadLeaves()">
                <iconify-icon icon="tabler:refresh" width="13"></iconify-icon> Refresh
            </button>
        </div>
        <div class="sp-card-body" style="padding:0">
            <div id="leaveList">
                <div class="sp-loading"><div class="spin"></div><div>Loading...</div></div>
            </div>
        </div>
    </div>

    <!-- Apply Leave Form -->
    <div class="sp-card" style="position:sticky;top:72px">
        <div class="sp-card-header">
            <div class="sp-card-title"><iconify-icon icon="tabler:plus" width="15"></iconify-icon>&nbsp;Apply for Leave</div>
        </div>
        <div class="sp-card-body">
            <div id="applyAlert" style="display:none;margin-bottom:14px;padding:10px 14px;border-radius:9px;font-size:.82rem;font-weight:500"></div>

            <div class="sp-form-group">
                <label>Leave Type</label>
                <select id="leaveTypeId">
                    <option value="">— Select —</option>
                    <?php foreach ($leaveTypes as $lt): ?>
                    <option value="<?= $lt['leave_type_id'] ?>"><?= esc($lt['type_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <div class="sp-form-group">
                    <label>From Date</label>
                    <input type="date" id="fromDate" min="<?= date('Y-m-d') ?>">
                </div>
                <div class="sp-form-group">
                    <label>To Date</label>
                    <input type="date" id="toDate" min="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div id="daysCount" style="font-size:.78rem;color:var(--primary);font-weight:600;margin:-8px 0 12px;display:none">
                <iconify-icon icon="tabler:info-circle" width="13"></iconify-icon>
                <span id="daysText"></span>
            </div>
            <div class="sp-form-group">
                <label>Reason</label>
                <textarea id="reason" rows="3" placeholder="Brief reason for leave..."></textarea>
            </div>
            <button class="btn-primary" style="width:100%" id="applyBtn" onclick="applyLeave()">
                <iconify-icon icon="tabler:send" width="15"></iconify-icon> Submit Application
            </button>
        </div>
    </div>

</div>

<script <?= csp_script_nonce() ?>>
function loadLeaves() {
    document.getElementById('leaveList').innerHTML =
        '<div class="sp-loading"><div class="spin"></div><div>Loading...</div></div>';
    fetch(`${BASE_URL}staff/leave/data`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.status) return;
        renderLeaves(data.leaves);
    });
}

function renderLeaves(leaves) {
    if (!leaves.length) {
        document.getElementById('leaveList').innerHTML =
            '<div style="padding:24px;text-align:center;color:var(--muted);font-size:.84rem">No leave applications found.</div>';
        return;
    }
    const badgeMap = { Pending:'badge-pending', Approved:'badge-approved', Rejected:'badge-rejected', Cancelled:'badge-late' };
    let html = `<div style="overflow-x:auto"><table class="sp-table">
        <thead><tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th><th>Reason</th><th></th></tr></thead>
        <tbody>`;
    leaves.forEach(l => {
        const from = new Date(l.from_date+'T00:00:00').toLocaleDateString('en-PK',{day:'2-digit',month:'short'});
        const to   = new Date(l.to_date+'T00:00:00').toLocaleDateString('en-PK',{day:'2-digit',month:'short',year:'numeric'});
        const cancelBtn = l.status === 'Pending'
            ? `<button class="btn-danger-sm" onclick="cancelLeave(${l.leave_id})">Cancel</button>`
            : '';
        html += `<tr>
            <td style="font-weight:600">${l.type_name||'—'}</td>
            <td>${from}</td>
            <td>${to}</td>
            <td style="text-align:center;font-weight:700">${l.total_days}</td>
            <td><span class="${badgeMap[l.status]||'badge-pending'}">${l.status}</span></td>
            <td style="color:var(--muted);max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${l.reason||'—'}</td>
            <td>${cancelBtn}</td>
        </tr>`;
    });
    html += '</tbody></table></div>';
    document.getElementById('leaveList').innerHTML = html;
}

function cancelLeave(leaveId) {
    if (!confirm('Cancel this leave application?')) return;
    const fd = new FormData();
    fd.append(CSRF_NAME, CSRF_TOKEN);
    fetch(`${BASE_URL}staff/leave/cancel/${leaveId}`, {
        method: 'POST', body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        showToast(data.message, data.status ? 'success' : 'error');
        if (data.status) loadLeaves();
    });
}

function applyLeave() {
    const leaveTypeId = document.getElementById('leaveTypeId').value;
    const fromDate    = document.getElementById('fromDate').value;
    const toDate      = document.getElementById('toDate').value;
    const reason      = document.getElementById('reason').value.trim();
    const alertEl     = document.getElementById('applyAlert');

    function showErr(msg) {
        alertEl.style.display = 'block';
        alertEl.style.background = '#ffeae9';
        alertEl.style.color = '#ea5455';
        alertEl.style.border = '1px solid #ffd0d0';
        alertEl.textContent = msg;
    }
    function showSuccess(msg) {
        alertEl.style.display = 'block';
        alertEl.style.background = '#e5f9ee';
        alertEl.style.color = '#28c76f';
        alertEl.style.border = '1px solid #a3e9bf';
        alertEl.textContent = msg;
    }
    alertEl.style.display = 'none';

    if (!leaveTypeId) return showErr('Please select a leave type.');
    if (!fromDate || !toDate) return showErr('Please select both dates.');
    if (fromDate > toDate) return showErr('"From" date cannot be after "To" date.');
    if (!reason) return showErr('Please provide a reason.');

    const btn = document.getElementById('applyBtn');
    btn.disabled = true; btn.textContent = 'Submitting…';

    const fd = new FormData();
    fd.append('leave_type_id', leaveTypeId);
    fd.append('from_date',     fromDate);
    fd.append('to_date',       toDate);
    fd.append('reason',        reason);
    fd.append(CSRF_NAME,       CSRF_TOKEN);

    fetch(`${BASE_URL}staff/leave/apply`, {
        method: 'POST', body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status) {
            showSuccess(data.message);
            document.getElementById('leaveTypeId').value = '';
            document.getElementById('fromDate').value    = '';
            document.getElementById('toDate').value      = '';
            document.getElementById('reason').value      = '';
            document.getElementById('daysCount').style.display = 'none';
            loadLeaves();
        } else {
            showErr(data.message);
        }
        btn.disabled = false;
        btn.innerHTML = '<iconify-icon icon="tabler:send" width="15"></iconify-icon> Submit Application';
    });
}

// Days counter
['fromDate','toDate'].forEach(id => {
    document.getElementById(id).addEventListener('change', () => {
        const f = document.getElementById('fromDate').value;
        const t = document.getElementById('toDate').value;
        if (f && t && f <= t) {
            const days = Math.round((new Date(t) - new Date(f)) / 86400000) + 1;
            document.getElementById('daysText').textContent = `${days} day(s) selected`;
            document.getElementById('daysCount').style.display = 'block';
        } else {
            document.getElementById('daysCount').style.display = 'none';
        }
    });
});

document.addEventListener('DOMContentLoaded', loadLeaves);
</script>

<?php echo view('staff_portal/_layout_bottom'); ?>