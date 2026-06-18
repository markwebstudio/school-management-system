<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.css') ?>">
<style>
.badge-module { font-size:.68rem;padding:3px 8px;border-radius:20px;font-weight:600; }
.badge-Auth       { background:#696cff18;color:#696cff; }
.badge-Fee        { background:#28c76f18;color:#28c76f; }
.badge-Student    { background:#00cfe818;color:#00cfe8; }
.badge-HR         { background:#ff9f4318;color:#ff9f43; }
.badge-Exam       { background:#7367f018;color:#7367f0; }
.badge-Accounts   { background:#ea545518;color:#ea5455; }
.badge-Settings   { background:#8892a418;color:#8892a4; }
.badge-WhatsApp   { background:#25d36618;color:#25d366; }
.diff-tbl td,
.diff-tbl th { font-size:.75rem;padding:4px 8px; }
.diff-old { background:#ea545514;color:#ea5455; }
.diff-new { background:#28c76f14;color:#28c76f; }
.filter-row { display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:1rem; }
.filter-row .form-label { font-size:.75rem;margin-bottom:3px; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="ti tabler-shield-check me-2 text-primary"></i>Audit Log</h4>
            <small class="text-muted">Complete record of all user actions in this system</small>
        </div>
        <button class="btn btn-sm btn-label-danger" onclick="confirmPurge()">
            <i class="ti tabler-trash me-1"></i>Purge Old Logs
        </button>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body py-3">
            <div class="filter-row">
                <div>
                    <label class="form-label">Module</label>
                    <select class="form-select form-select-sm" id="fModule" onchange="loadLogs()" style="min-width:130px;">
                        <option value="">All Modules</option>
                        <option value="Auth">Auth</option>
                        <option value="Student">Student</option>
                        <option value="Fee">Fee</option>
                        <option value="HR">HR</option>
                        <option value="Exam">Exam</option>
                        <option value="Accounts">Accounts</option>
                        <option value="Settings">Settings</option>
                        <option value="WhatsApp">WhatsApp</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">From</label>
                    <input type="date" class="form-control form-control-sm" id="fFrom" onchange="loadLogs()">
                </div>
                <div>
                    <label class="form-label">To</label>
                    <input type="date" class="form-control form-control-sm" id="fTo" onchange="loadLogs()">
                </div>
                <div style="flex:1;min-width:180px;">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control form-control-sm" id="fSearch"
                           placeholder="Username, action, reference..."
                           oninput="clearTimeout(searchTimer);searchTimer=setTimeout(loadLogs,400)">
                </div>
                <div>
                    <label class="form-label">&nbsp;</label>
                    <button class="btn btn-sm btn-primary d-block" onclick="loadLogs()">
                        <i class="ti tabler-search me-1"></i>Search
                    </button>
                </div>
                <div>
                    <label class="form-label">&nbsp;</label>
                    <button class="btn btn-sm btn-label-secondary d-block" onclick="resetFilters()">
                        <i class="ti tabler-x me-1"></i>Reset
                    </button>
                </div>
            </div>

            <!-- Summary chips -->
            <div id="summaryChips" class="d-flex gap-2 flex-wrap" style="font-size:.75rem;"></div>
        </div>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold">Log Entries</h6>
            <span class="badge bg-label-primary" id="totalCount">—</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0" style="font-size:.8rem;">
                <thead class="table-light">
                    <tr>
                        <th style="width:40px;">#</th>
                        <th style="width:140px;">Date / Time</th>
                        <th style="width:90px;">Module</th>
                        <th style="width:150px;">Action</th>
                        <th>User</th>
                        <th>Reference</th>
                        <th>Description</th>
                        <th style="width:110px;">IP Address</th>
                        <th style="width:50px;"></th>
                    </tr>
                </thead>
                <tbody id="logTbody">
                    <tr><td colspan="9" class="text-center py-4 text-muted">
                        <span class="spinner-border spinner-border-sm me-2"></span>Loading...
                    </td></tr>
                </tbody>
            </table>
        </div>
        <!-- Load more -->
        <div class="card-footer text-center" id="loadMoreRow" style="display:none;">
            <button class="btn btn-sm btn-label-primary" onclick="loadMore()">
                <i class="ti tabler-arrow-down me-1"></i>Load More
            </button>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="ti tabler-zoom-in me-2"></i>Log Detail</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailBody">
                <div class="text-center py-3"><span class="spinner-border spinner-border-sm"></span></div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script>
const BASE = '<?= base_url() ?>/';
let offset = 0, searchTimer, allLoaded = false, currentTotal = 0;

document.addEventListener('DOMContentLoaded', () => {
    // Default date range: last 7 days
    const today = new Date();
    const week  = new Date(today); week.setDate(week.getDate() - 7);
    document.getElementById('fTo').value   = today.toISOString().slice(0,10);
    document.getElementById('fFrom').value = week.toISOString().slice(0,10);
    loadLogs();
});

function loadLogs() {
    offset = 0; allLoaded = false;
    document.getElementById('logTbody').innerHTML =
        '<tr><td colspan="9" class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>';
    fetchLogs(true);
}

function loadMore() {
    offset += 100;
    fetchLogs(false);
}

function fetchLogs(replace) {
    const params = new URLSearchParams({
        module:    document.getElementById('fModule').value,
        date_from: document.getElementById('fFrom').value,
        date_to:   document.getElementById('fTo').value,
        search:    document.getElementById('fSearch').value,
        limit:     100,
        offset:    offset,
    });

    fetch(BASE + 'mws-audit-log/get?' + params, {
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(r => {
        if (! r.status) return;
        currentTotal = r.total;
        document.getElementById('totalCount').textContent = r.total.toLocaleString() + ' records';

        const tbody = document.getElementById('logTbody');
        if (replace) tbody.innerHTML = '';

        if (! r.data.length && replace) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No log entries found.</td></tr>';
            document.getElementById('loadMoreRow').style.display = 'none';
            return;
        }

        const moduleColors = {
            Auth:'#696cff',Fee:'#28c76f',Student:'#00cfe8',HR:'#ff9f43',
            Exam:'#7367f0',Accounts:'#ea5455',Settings:'#8892a4',WhatsApp:'#25d366'
        };

        r.data.forEach(l => {
            const color = moduleColors[l.module] || '#8892a4';
            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="text-muted">${l.sn}</td>
                <td style="font-size:.72rem;white-space:nowrap;">${l.date_time}</td>
                <td><span class="badge-module badge-${l.module}">${l.module}</span></td>
                <td><code style="font-size:.7rem;color:${color};">${l.action}</code></td>
                <td>${l.user}</td>
                <td><span style="font-size:.72rem;font-family:monospace;">${l.record_ref}</span></td>
                <td style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
                    title="${escHtml(l.description)}">${l.description}</td>
                <td style="font-size:.7rem;font-family:monospace;">${l.ip}</td>
                <td>
                    <button class="btn btn-xs btn-icon btn-label-secondary"
                            onclick="showDetail(${l.id})" title="View detail">
                        <i class="ti tabler-eye" style="font-size:.8rem;"></i>
                    </button>
                </td>`;
            tbody.appendChild(row);
        });

        const loaded = offset + r.data.length;
        allLoaded    = loaded >= r.total;
        document.getElementById('loadMoreRow').style.display = allLoaded ? 'none' : '';
    });
}

function showDetail(logId) {
    document.getElementById('detailBody').innerHTML =
        '<div class="text-center py-3"><span class="spinner-border spinner-border-sm"></span></div>';
    new bootstrap.Modal(document.getElementById('detailModal')).show();

    fetch(BASE + `mws-audit-log/detail/${logId}`, {
        headers: {'X-Requested-With':'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(r => {
        if (! r.status) { document.getElementById('detailBody').innerHTML = '<p class="text-danger">Not found.</p>'; return; }
        const l = r.log;
        let diffHtml = '';
        if (l.old_decoded || l.new_decoded) {
            const keys = [...new Set([
                ...Object.keys(l.old_decoded || {}),
                ...Object.keys(l.new_decoded || {})
            ])];
            diffHtml = `<h6 class="fw-bold mt-3 mb-2" style="font-size:.8rem;">Changes</h6>
            <table class="table table-bordered diff-tbl mb-0">
                <thead><tr><th>Field</th><th class="diff-old">Before</th><th class="diff-new">After</th></tr></thead>
                <tbody>` +
                keys.map(k => {
                    const oldVal = l.old_decoded?.[k] ?? '—';
                    const newVal = l.new_decoded?.[k] ?? '—';
                    const changed = String(oldVal) !== String(newVal);
                    return `<tr ${changed ? 'style="font-weight:500;"' : ''}>
                        <td><code style="font-size:.7rem;">${escHtml(k)}</code></td>
                        <td class="${changed ? 'diff-old' : ''}">${escHtml(String(oldVal))}</td>
                        <td class="${changed ? 'diff-new' : ''}">${escHtml(String(newVal))}</td>
                    </tr>`;
                }).join('') + '</tbody></table>';
        }
        document.getElementById('detailBody').innerHTML = `
            <div class="row g-3" style="font-size:.82rem;">
                <div class="col-6"><strong>Log ID:</strong> #${l.log_id}</div>
                <div class="col-6"><strong>Date:</strong> ${l.created_at}</div>
                <div class="col-6"><strong>Module:</strong> ${l.module}</div>
                <div class="col-6"><strong>Action:</strong> <code>${l.action}</code></div>
                <div class="col-6"><strong>User:</strong> ${l.username ?? '—'} (${l.role ?? '—'})</div>
                <div class="col-6"><strong>IP Address:</strong> ${l.ip_address ?? '—'}</div>
                <div class="col-6"><strong>Record Ref:</strong> ${l.record_ref ?? '—'}</div>
                <div class="col-6"><strong>Record ID:</strong> ${l.record_id ?? '—'}</div>
                ${l.description ? `<div class="col-12"><strong>Description:</strong> ${escHtml(l.description)}</div>` : ''}
                ${l.user_agent ? `<div class="col-12" style="font-size:.7rem;color:#8892a4;"><strong>Browser:</strong> ${escHtml(l.user_agent)}</div>` : ''}
            </div>
            ${diffHtml}`;
    });
}

function confirmPurge() {
    Swal.fire({
        icon:'warning', title:'Purge Old Logs',
        html:`<p style="font-size:.85rem;">Delete audit logs older than how many days?</p>
              <input type="number" id="purgeDays" value="90" min="30" class="form-control" style="max-width:120px;margin:0 auto;">`,
        showCancelButton: true,
        confirmButtonText: 'Purge',
        confirmButtonColor: '#ea5455',
        cancelButtonColor: '#a8adb5',
        preConfirm: () => parseInt(document.getElementById('purgeDays').value),
    }).then(r => {
        if (! r.isConfirmed) return;
        const fd = new FormData();
        fd.append('days', r.value);
        fetch(BASE + 'mws-audit-log/purge', {
            method:'POST',
            headers:{'X-Requested-With':'XMLHttpRequest'},
            body: fd
        }).then(r => r.json()).then(r => {
            Swal.fire({ icon: r.status ? 'success':'error', title: r.message, timer:2000, showConfirmButton:false });
            if (r.status) loadLogs();
        });
    });
}

function resetFilters() {
    document.getElementById('fModule').value  = '';
    document.getElementById('fSearch').value  = '';
    document.getElementById('fFrom').value    = '';
    document.getElementById('fTo').value      = '';
    loadLogs();
}

function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
</script>
<?= $this->endSection() ?>