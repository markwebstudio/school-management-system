<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
<style>
/* -- Leave Module Styles ------------------------------------------- */
:root {
    --lv-radius: 14px;
    --lv-shadow: 0 2px 18px rgba(105,108,255,.09);
}
/* ── Stat Strip (Professional horizontal KPI row) ──────────────────── */
.lv-stat-strip {
    display: flex;
    align-items: stretch;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 1px 12px rgba(105,108,255,.07);
    overflow: hidden;
}
.lv-stat-item {
    flex: 1 1 0;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    min-width: 0;
    border-right: 1px solid #f0f0ff;
    transition: background .15s;
}
.lv-stat-item:last-child { border-right: none; }
.lv-stat-item:hover { background: #fafafe; }
.lv-stat-accent {
    width: 3px;
    height: 32px;
    border-radius: 3px;
    flex-shrink: 0;
}
.lv-stat-content { min-width: 0; }
.lv-stat-value {
    font-size: 1.25rem;
    font-weight: 700;
    line-height: 1.2;
    color: #2d2d4a;
}
.lv-stat-label {
    font-size: .7rem;
    color: #9090a8;
    font-weight: 500;
    white-space: nowrap;
    letter-spacing: .02em;
}
@media (max-width: 991px) {
    .lv-stat-item { flex: 1 1 auto; min-width: 100px; }
}
@media (max-width: 767px) {
    .lv-stat-strip { flex-wrap: wrap; }
    .lv-stat-item { flex: 1 1 45%; border-right: none; border-bottom: 1px solid #f0f0ff; }
    .lv-stat-item:nth-child(odd) { border-right: 1px solid #f0f0ff; }
    .lv-stat-item:last-child, .lv-stat-item:nth-last-child(2) { border-bottom: none; }
}

.lv-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 11px; border-radius: 20px; font-size: .72rem; font-weight: 700; border: 1.5px solid; }
.lv-Pending   { color: #ff9f43; background: #fff8f0; border-color: #ffd9a8; }
.lv-Approved  { color: #28c76f; background: #f0fff4; border-color: #c3e6cb; }
.lv-Rejected  { color: #ea5455; background: #fff5f5; border-color: #ffd0d0; }
.lv-Cancelled { color: #8892a4; background: #f8f8f8; border-color: #e0e0e0; }
.card-header-lv { background: linear-gradient(135deg, #696cff 0%, #9b99ff 100%); border-radius: var(--lv-radius) var(--lv-radius) 0 0; padding: 13px 20px; }
#leaveTable td { vertical-align: middle; font-size: .83rem; }
@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-1">
                <i class="ti tabler-calendar-off me-2 text-primary"></i>Leave Management
            </h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-0">
                    <li class="breadcrumb-item"><a href="<?= base_url('mws-dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item">HR Management</li>
                    <li class="breadcrumb-item active">Leave Management</li>
                </ol>
            </nav>
        </div>
        <button class="btn btn-primary btn-sm px-3" onclick="openLeaveModal()">
            <i class="ti tabler-plus me-1"></i>Apply Leave
        </button>
    </div>

    <!-- ── Stat Cards Row ───────────────────────────────────────────────── -->
    <div class="row g-3 mb-4" id="leaveStatsRow"></div>

    <!-- ── Leave Table Card ─────────────────────────────────────────────── -->
    <div class="card">
        <div class="card-header-lv d-flex align-items-center justify-content-between">
            <h6 class="text-white fw-bold mb-0">
                <i class="ti tabler-calendar-stats me-2"></i>Leave Applications
            </h6>
            <div class="d-flex gap-2">
                <select id="filterLvStatus" class="form-select form-select-sm"
                        style="width:140px;background:rgba(255,255,255,.95);border:1.5px solid rgba(255,255,255,.5);color:#4a4a6a;font-size:.74rem;font-weight:500;"
                        onchange="filterLeaveTable(this.value)">
                    <option value="">All Status</option>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
                <button class="btn btn-sm btn-light fw-semibold"
                        style="font-size:.78rem;border-radius:8px;"
                        onclick="openLeaveModal()">
                    <i class="ti tabler-plus me-1"></i>Apply
                </button>
            </div>
        </div>
        <div class="table-responsive p-0">
            <table id="leaveTable" class="table table-bordered table-sm mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Staff Member</th>
                        <th>Department</th>
                        <th>Leave Type</th>
                        <th>From Date</th>
                        <th>To Date</th>
                        <th class="text-center">Days</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody id="leaveTableBody">
                    <tr><td colspan="9" class="text-center text-muted py-4">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- ── Apply / Edit Leave Modal ─────────────────────────────────────────── -->
<div class="modal fade" id="leaveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 py-3 px-4" style="background: linear-gradient(135deg, #696cff 0%, #9b99ff 100%);">
                <div class="d-flex align-items-center gap-2">
                    <i class="ti tabler-calendar-off text-white"></i>
                    <h6 class="text-white fw-bold mb-0" id="leaveModalTitle">Apply Leave</h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="lm_leave_id">
                <div id="leaveAlert"></div>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Staff Member <span class="text-danger">*</span>
                        </label>
                        <select id="lm_staff_id" class="form-select form-select-sm">
                            <option value="">— Select Staff Member —</option>
                            <?php foreach (($staff ?? []) as $s): ?>
                            <option value="<?= (int) $s['staff_id'] ?>">
                                <?= esc($s['full_name']) ?> (<?= esc($s['emp_num'] ?? '') ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-7">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Leave Type <span class="text-danger">*</span>
                        </label>
                        <select id="lm_leave_type_id" class="form-select form-select-sm">
                            <option value="">— Select Leave Type —</option>
                            <?php foreach (($leaveTypes ?? []) as $lt): ?>
                            <option value="<?= (int) $lt['leave_type_id'] ?>">
                                <?= esc($lt['leave_name']) ?> (<?= (int) ($lt['max_days'] ?? 0) ?> days max)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Status</label>
                        <select id="lm_status" class="form-select form-select-sm">
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="Rejected">Rejected</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            From Date <span class="text-danger">*</span>
                        </label>
                        <input type="date" id="lm_from_date" class="form-control form-control-sm" onchange="calcLeaveDays()">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            To Date <span class="text-danger">*</span>
                        </label>
                        <input type="date" id="lm_to_date" class="form-control form-control-sm" onchange="calcLeaveDays()">
                    </div>

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3" style="background:#f6f6ff;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="ti tabler-calendar-stats text-primary"></i>
                                <span class="fw-semibold">Duration</span>
                            </div>
                            <span class="fw-bold text-primary">
                                <span id="lm_days">0</span> <span>days</span>
                            </span>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            <i class="ti tabler-notes me-1 text-muted"></i>Reason
                        </label>
                        <textarea id="lm_reason" class="form-control form-control-sm" rows="2" placeholder="Reason for leave application..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 gap-2">
                <button type="button" class="btn btn-light btn-sm px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4" onclick="saveLeave(this)">
                    <i class="ti tabler-device-floppy me-1"></i>Save Leave
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════════════ -->
<!--  APPROVAL / DECLINE MODAL — Professional Interactive Popup             -->
<!-- ═══════════════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="approvalModal" tabindex="-1" aria-labelledby="approvalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0 rounded-4">
            <!-- Dynamic Header -->
            <div class="modal-header border-0 py-3 px-4" id="approvalModalHeader">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;" id="approvalHeaderIcon">
                        <i class="ti" id="approvalHeaderIconEl"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0" id="approvalModalTitle">Approve Leave Request</h6>
                        <small class="text-muted" id="approvalModalSubtitle" style="font-size:.75rem;"></small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Body -->
            <div class="modal-body px-4 py-4">
                <!-- Hidden inputs for context -->
                <input type="hidden" id="apv_leave_id">
                <input type="hidden" id="apv_action">

                <!-- Confirmation Warning -->
                <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4" id="apvWarningBox" style="border:1.5px solid;">
                    <i class="ti mt-1" id="apvWarningIcon" style="font-size:1.4rem;"></i>
                    <div>
                        <div class="fw-semibold mb-1" id="apvWarningTitle" style="font-size:.85rem;"></div>
                        <div class="text-muted" id="apvWarningText" style="font-size:.78rem;"></div>
                    </div>
                </div>

                <!-- Leave Details Summary Card -->
                <div class="card border mb-4" style="border-radius:12px;background:#fafafe;">
                    <div class="card-body p-3">
                        <div class="row g-2" style="font-size:.78rem;">
                            <div class="col-sm-6">
                                <span class="text-muted">Staff Member:</span>
                                <span class="fw-semibold" id="apvStaffName">—</span>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted">Department:</span>
                                <span class="fw-semibold" id="apvDeptName">—</span>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted">Leave Type:</span>
                                <span class="fw-semibold" id="apvLeaveType">—</span>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted">Duration:</span>
                                <span class="fw-semibold" id="apvDuration">—</span>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted">Dates:</span>
                                <span class="fw-semibold" id="apvDates">—</span>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted">Paid / Unpaid:</span>
                                <span id="apvPaidBadge">—</span>
                            </div>
                        </div>
                        <div class="mt-2 pt-2 border-top" style="font-size:.78rem;">
                            <span class="text-muted">Reason:</span>
                            <span id="apvReason" class="fst-italic">—</span>
                        </div>
                    </div>
                </div>

                <!-- Permission Level / Scope Selector -->
                <div class="mb-4">
                    <label class="form-label fw-semibold mb-2" style="font-size:.8rem;">
                        <i class="ti tabler-shield-lock me-1"></i>Grant Permission Level / Scope
                    </label>
                    <div class="d-flex flex-wrap gap-2" id="apvPermissionGroup">
                        <input type="radio" class="btn-check" name="apv_permission" id="apv_perm_standard" value="standard" autocomplete="off" checked>
                        <label class="btn btn-outline-secondary btn-sm rounded-pill px-3" for="apv_perm_standard" style="font-size:.75rem;">
                            <i class="ti tabler-check me-1"></i>Standard
                        </label>

                        <input type="radio" class="btn-check" name="apv_permission" id="apv_perm_override" value="override" autocomplete="off">
                        <label class="btn btn-outline-warning btn-sm rounded-pill px-3" for="apv_perm_override" style="font-size:.75rem;">
                            <i class="ti tabler-shield-check me-1"></i>Override (Skip Balance Check)
                        </label>

                        <input type="radio" class="btn-check" name="apv_permission" id="apv_perm_emergency" value="emergency" autocomplete="off">
                        <label class="btn btn-outline-info btn-sm rounded-pill px-3" for="apv_perm_emergency" style="font-size:.75rem;">
                            <i class="ti tabler-alert-triangle me-1"></i>Emergency / Exceptional
                        </label>
                    </div>
                </div>

                <!-- Additional Override Access Checkboxes -->
                <div class="mb-4 p-3 rounded-3" id="apvOverrideChecks" style="background:#f8f9fb;display:none;">
                    <label class="form-label fw-semibold mb-2" style="font-size:.78rem;">
                        <i class="ti tabler-settings me-1"></i>Override Access Options
                    </label>
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="apv_chk_balance" value="1">
                        <label class="form-check-label" for="apv_chk_balance" style="font-size:.75rem;">Bypass leave balance check</label>
                    </div>
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="apv_chk_notice" value="1">
                        <label class="form-check-label" for="apv_chk_notice" style="font-size:.75rem;">Waive notice period requirement</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="apv_chk_consecutive" value="1">
                        <label class="form-check-label" for="apv_chk_consecutive" style="font-size:.75rem;">Override consecutive day limit</label>
                    </div>
                </div>

                <!-- Remarks / Comments Textarea -->
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:.8rem;" id="apvRemarksLabel">
                        <i class="ti tabler-message me-1"></i>Remarks / Comments
                        <span class="text-danger" id="apvRemarksRequired" style="display:none;">*</span>
                    </label>
                    <textarea id="apv_remarks" class="form-control" rows="3"
                              placeholder="Enter your remarks or justification..."
                              style="font-size:.8rem;resize:vertical;border-radius:10px;"></textarea>
                    <div class="invalid-feedback" id="apvRemarksFeedback" style="display:none;font-size:.72rem;">
                        Remarks are required when declining a leave request.
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                <button type="button" class="btn btn-light px-4 rounded-pill" data-bs-dismiss="modal" style="font-size:.8rem;">
                    <i class="ti tabler-x me-1"></i>Cancel
                </button>
                <button type="button" class="btn px-4 rounded-pill fw-semibold" id="apvConfirmBtn"
                        onclick="submitApprovalAction(this)" style="font-size:.8rem;">
                    <i class="ti me-1" id="apvConfirmIcon"></i>
                    <span id="apvConfirmText">Confirm</span>
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script>
/* -- JS globals (BASE_URL & CSRF_NAME come from main layout) --------------- */
var CSRF_HASH = '<?= csrf_hash() ?>';

let leaveModalInstance = null;
let allLeaveRecords = [];  // cache for client-side filtering

/* ── Build stat strip (professional horizontal KPI row) ────────────────── */
function renderStatCards(counts) {
    const items = [
        { label: 'Total',    value: counts.total || 0,       color: '#696cff' },
        { label: 'Pending',  value: counts['Pending'] || 0,  color: '#ff9f43' },
        { label: 'Approved', value: counts['Approved'] || 0, color: '#28c76f' },
        { label: 'Rejected', value: counts['Rejected'] || 0, color: '#ea5455' },
        { label: 'Cancelled',value: counts['Cancelled'] || 0,color: '#8892a4' },
    ];
    let html = '<div class="col-12"><div class="lv-stat-strip">';
    items.forEach(item => {
        html += `
        <div class="lv-stat-item">
            <div class="lv-stat-accent" style="background:${item.color};"></div>
            <div class="lv-stat-content">
                <div class="lv-stat-value">${item.value}</div>
                <div class="lv-stat-label">${item.label}</div>
            </div>
        </div>`;
    });
    html += '</div></div>';
    document.getElementById('leaveStatsRow').innerHTML = html;
}

/* ── Build table rows from records ─────────────────────────────────────── */
function renderTableRows(leaves) {
    const tbody = document.getElementById('leaveTableBody');
    if (!leaves || leaves.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No leave applications found.</td></tr>';
        return;
    }
    let html = '';
    leaves.forEach((lv, idx) => {
        const st = lv.status || 'Pending';
        const rowJson = JSON.stringify({
            leave_id: lv.leave_id || 0,
            staff_id: lv.staff_id || '',
            leave_type_id: lv.leave_type_id || '',
            from_date: lv.from_date || '',
            to_date: lv.to_date || '',
            reason: lv.reason || '',
            status: st,
        }).replace(/"/g, '"');

        html += `<tr data-status="${st}">
            <td class="text-muted fw-semibold">${idx + 1}</td>
            <td>
                <div class="fw-semibold">${escHtml(lv.full_name || '—')}</div>
                <small class="text-muted" style="font-size:.71rem;">${escHtml(lv.emp_num || '')}</small>
            </td>
            <td>${escHtml(lv.dept_name || '—')}</td>
            <td>
                <div>${escHtml(lv.leave_name || '—')}</div>
                ${lv.is_paid !== undefined ? `<span class="badge bg-label-${lv.is_paid ? 'success' : 'secondary'}">${lv.is_paid ? 'Paid' : 'Unpaid'}</span>` : ''}
            </td>
            <td>${escHtml(lv.from_date ? formatDate(lv.from_date) : '—')}</td>
            <td>${escHtml(lv.to_date ? formatDate(lv.to_date) : '—')}</td>
            <td class="text-center"><span class="fw-bold">${parseInt(lv.total_days) || 0}</span></td>
            <td><span class="lv-badge lv-${st}">${st}</span></td>
            <td>
                <div class="d-flex align-items-center justify-content-center gap-1">
                    ${st === 'Pending' ? `
                    <button class="btn btn-sm btn-icon btn-text-success rounded-pill" onclick="openApprovalModal(${lv.leave_id}, 'Approved')" title="Approve">
                        <i class="ti tabler-check"></i>
                    </button>
                    <button class="btn btn-sm btn-icon btn-text-danger rounded-pill" onclick="openApprovalModal(${lv.leave_id}, 'Rejected')" title="Decline">
                        <i class="ti tabler-x"></i>
                    </button>` : ''}
                    <button class="btn btn-sm btn-icon btn-text-primary rounded-pill" onclick="openLeaveModalFromData(${lv.leave_id})" title="Edit">
                        <i class="ti tabler-edit"></i>
                    </button>
                </div>
            </td>
        </tr>`;
    });
    tbody.innerHTML = html;

    // Re-apply current filter
    const filterSelect = document.getElementById('filterLvStatus');
    if (filterSelect && filterSelect.value) {
        filterLeaveTable(filterSelect.value);
    }
}

/* ── Helpers ───────────────────────────────────────────────────────────── */
function escHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

/* ── AJAX: Load / refresh all leave data ────────────────────────────────── */
function loadLeaveData() {
    fetch(BASE_URL + 'mws-hr-get-leaves?_=' + Date.now(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        cache: 'no-store'
    })
    .then(function(r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
    })
    .then(function(res) {
        if (res.csrf) CSRF_HASH = res.csrf;
        if (res.status) {
            allLeaveRecords = res.leaves || [];
            renderStatCards(res.counts);
            renderTableRows(allLeaveRecords);
        }
    })
    .catch(function(err) {
        console.error('[loadLeaveData] failed:', err);
    });
}

/* ── Initial load on page ready ─────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', loadLeaveData);

function getLeaveModal() {
    if (!leaveModalInstance) {
        leaveModalInstance = new bootstrap.Modal(document.getElementById('leaveModal'));
    }
    return leaveModalInstance;
}

/* Open modal for new application or edit (from row data) */
function openLeaveModalFromData(leaveId) {
    const record = allLeaveRecords.find(l => l.leave_id == leaveId);
    if (record) {
        openLeaveModal({
            leave_id: record.leave_id || 0,
            staff_id: record.staff_id || '',
            leave_type_id: record.leave_type_id || '',
            from_date: record.from_date || '',
            to_date: record.to_date || '',
            reason: record.reason || '',
            status: record.status || 'Pending',
        });
    }
}

function openLeaveModal(record) {
    document.getElementById('leaveAlert').innerHTML = '';
    if (record && typeof record === 'object') {
        document.getElementById('leaveModalTitle').textContent = 'Edit Leave';
        document.getElementById('lm_leave_id').value      = record.leave_id      || '';
        document.getElementById('lm_staff_id').value      = record.staff_id      || '';
        document.getElementById('lm_leave_type_id').value = record.leave_type_id || '';
        document.getElementById('lm_status').value        = record.status        || 'Pending';
        document.getElementById('lm_from_date').value     = record.from_date     || '';
        document.getElementById('lm_to_date').value       = record.to_date       || '';
        document.getElementById('lm_reason').value        = record.reason        || '';
    } else {
        document.getElementById('leaveModalTitle').textContent = 'Apply Leave';
        document.getElementById('lm_leave_id').value      = '';
        document.getElementById('lm_staff_id').value      = '';
        document.getElementById('lm_leave_type_id').value = '';
        document.getElementById('lm_status').value        = 'Pending';
        document.getElementById('lm_from_date').value     = '';
        document.getElementById('lm_to_date').value       = '';
        document.getElementById('lm_reason').value        = '';
    }
    calcLeaveDays();
    getLeaveModal().show();
}

/* Calculate inclusive day count between from/to dates */
function calcLeaveDays() {
    const from = document.getElementById('lm_from_date').value;
    const to   = document.getElementById('lm_to_date').value;
    let days = 0;
    if (from && to) {
        const d1 = new Date(from), d2 = new Date(to);
        if (d2 >= d1) {
            days = Math.floor((d2 - d1) / 86400000) + 1;
        }
    }
    document.getElementById('lm_days').textContent = days;
}

function showLeaveAlert(type, msg) {
    document.getElementById('leaveAlert').innerHTML =
        '<div class="alert alert-' + type + ' py-2 px-3 mb-3" style="font-size:.8rem;">' + msg + '</div>';
}

/* ── Save Leave (AJAX — no page reload) ─────────────────────────────────── */
function saveLeave(btn) {
    const staffId  = document.getElementById('lm_staff_id').value;
    const fromDate = document.getElementById('lm_from_date').value;
    const toDate   = document.getElementById('lm_to_date').value;

    if (!staffId)  { showLeaveAlert('warning', 'Please select a staff member.'); return; }
    if (!fromDate) { showLeaveAlert('warning', 'Please select a from date.');    return; }
    if (!toDate)   { showLeaveAlert('warning', 'Please select a to date.');      return; }
    if (toDate < fromDate) { showLeaveAlert('warning', 'To date cannot be before from date.'); return; }

    const fd = new FormData();
    fd.append('leave_id',      document.getElementById('lm_leave_id').value);
    fd.append('staff_id',      staffId);
    fd.append('leave_type_id', document.getElementById('lm_leave_type_id').value);
    fd.append('from_date',     fromDate);
    fd.append('to_date',       toDate);
    fd.append('status',        document.getElementById('lm_status').value);
    fd.append('reason',        document.getElementById('lm_reason').value);
    fd.append(CSRF_NAME,       CSRF_HASH);

    btn.disabled = true;
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

    fetch(BASE_URL + 'mws-hr-save-leave', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        if (res.csrf) CSRF_HASH = res.csrf;
        if (res.status) {
            getLeaveModal().hide();
            // Refresh table + stats via AJAX instead of page reload
            loadLeaveData();
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 1800, showConfirmButton: false });
            }
        } else {
            showLeaveAlert('danger', res.message || 'Failed to save leave.');
        }
    })
    .catch(() => showLeaveAlert('danger', 'Network error. Please try again.'))
    .finally(() => { btn.disabled = false; btn.innerHTML = original; });
}

/* ═════════════════════════════════════════════════════════════════════════ */
/*  APPROVAL MODAL — Professional Interactive Popup Logic                   */
/* ═════════════════════════════════════════════════════════════════════════ */

function getApprovalModal() {
    // Always get the existing instance or create new — avoids stale reference bug
    return bootstrap.Modal.getOrCreateInstance(document.getElementById('approvalModal'));
}

/**
 * openApprovalModal — Opens the professional approval/decline modal.
 *
 * @param {number} leaveId  The leave primary key ID.
 * @param {string} action   'Approved' or 'Rejected' — determines the modal theme.
 */
function openApprovalModal(leaveId, action) {
    // ── Find the leave record from cached data ──────────────────────────────
    const record = allLeaveRecords.find(l => l.leave_id == leaveId);
    if (!record) {
        if (typeof Swal !== 'undefined') {
            Swal.fire('Error', 'Leave record not found in cache.', 'error');
        }
        return;
    }

    const isApproval = (action === 'Approved');

    // ── Set hidden context values ───────────────────────────────────────────
    document.getElementById('apv_leave_id').value = leaveId;
    document.getElementById('apv_action').value   = action;

    // ── Reset form state (important on re-open) ─────────────────────────────
    resetApprovalModalState();

    // ── Dynamic Header ──────────────────────────────────────────────────────
    document.getElementById('approvalModalTitle').textContent =
        isApproval ? 'Approve Leave Request' : 'Decline Leave Request';

    document.getElementById('approvalModalSubtitle').innerHTML =
        'Leave ID: <span class="badge bg-label-secondary">#' + leaveId + '</span> &nbsp;|&nbsp; '
        + escHtml(record.full_name || 'Unknown Staff');

    const headerDiv = document.getElementById('approvalModalHeader');
    const headerIcon = document.getElementById('approvalHeaderIcon');
    const headerIconEl = document.getElementById('approvalHeaderIconEl');

    if (isApproval) {
        headerDiv.style.background = 'linear-gradient(135deg, #28c76f 0%, #48da8b 100%)';
        headerDiv.style.color = '#fff';
        headerIcon.style.background = 'rgba(255,255,255,.2)';
        headerIcon.style.color = '#fff';
        headerIconEl.className = 'ti tabler-circle-check';
        document.getElementById('approvalModalSubtitle').style.color = 'rgba(255,255,255,.8)';
    } else {
        headerDiv.style.background = 'linear-gradient(135deg, #ea5455 0%, #ff6b6b 100%)';
        headerDiv.style.color = '#fff';
        headerIcon.style.background = 'rgba(255,255,255,.2)';
        headerIcon.style.color = '#fff';
        headerIconEl.className = 'ti tabler-ban';
        document.getElementById('approvalModalSubtitle').style.color = 'rgba(255,255,255,.8)';
    }

    // ── Warning Box ─────────────────────────────────────────────────────────
    const warnBox = document.getElementById('apvWarningBox');
    const warnIcon = document.getElementById('apvWarningIcon');
    const warnTitle = document.getElementById('apvWarningTitle');
    const warnText = document.getElementById('apvWarningText');

    if (isApproval) {
        warnBox.style.background = '#f0fff4';
        warnBox.style.borderColor = '#c3e6cb';
        warnIcon.className = 'ti tabler-info-circle';
        warnIcon.style.color = '#28c76f';
        warnTitle.textContent = 'You are about to approve this leave request';
        warnTitle.style.color = '#1a7a3a';
        warnText.innerHTML = 'This action will confirm the leave and update the staff member\'s attendance records accordingly. Please verify the details below before proceeding.';
    } else {
        warnBox.style.background = '#fff5f5';
        warnBox.style.borderColor = '#ffd0d0';
        warnIcon.className = 'ti tabler-alert-triangle';
        warnIcon.style.color = '#ea5455';
        warnTitle.textContent = 'You are about to decline this leave request';
        warnTitle.style.color = '#b71c1c';
        warnText.innerHTML = 'This action cannot be undone. The staff member will be notified of the rejection. <strong>Providing a reason is mandatory.</strong>';
    }

    // ── Leave Details Summary ───────────────────────────────────────────────
    document.getElementById('apvStaffName').textContent = (record.full_name || '—') + ' (' + (record.emp_num || 'N/A') + ')';
    document.getElementById('apvDeptName').textContent  = record.dept_name || '—';
    document.getElementById('apvLeaveType').textContent  = record.leave_name || '—';
    document.getElementById('apvDuration').textContent   = (record.total_days || 0) + ' day(s)';
    document.getElementById('apvDates').textContent      = formatDate(record.from_date) + ' → ' + formatDate(record.to_date);
    document.getElementById('apvReason').textContent     = record.reason || 'No reason provided';

    // Paid/Unpaid badge
    const paidBadge = document.getElementById('apvPaidBadge');
    if (record.is_paid !== undefined) {
        paidBadge.innerHTML = record.is_paid
            ? '<span class="badge bg-label-success">Paid</span>'
            : '<span class="badge bg-label-secondary">Unpaid</span>';
    } else {
        paidBadge.textContent = '—';
    }

    // ── Permission Level: Listen for changes to show/hide override checks ──
    const radioGroup = document.querySelectorAll('input[name="apv_permission"]');
    radioGroup.forEach(radio => {
        radio.onchange = function () {
            const overrideDiv = document.getElementById('apvOverrideChecks');
            overrideDiv.style.display = (this.value === 'override' || this.value === 'emergency') ? 'block' : 'none';
        };
    });

    // ── Remarks label: required indicator for decline ───────────────────────
    const remarksRequired = document.getElementById('apvRemarksRequired');
    const remarksFeedback = document.getElementById('apvRemarksFeedback');
    if (!isApproval) {
        remarksRequired.style.display = 'inline';
        remarksFeedback.style.display = 'block';
        document.getElementById('apv_remarks').setAttribute('required', 'required');
        document.getElementById('apv_remarks').classList.add('is-invalid');
    } else {
        remarksRequired.style.display = 'none';
        remarksFeedback.style.display = 'none';
        document.getElementById('apv_remarks').removeAttribute('required');
        document.getElementById('apv_remarks').classList.remove('is-invalid');
    }

    // ── Confirm Button Styling ──────────────────────────────────────────────
    const confirmBtn = document.getElementById('apvConfirmBtn');
    const confirmIcon = document.getElementById('apvConfirmIcon');
    const confirmText = document.getElementById('apvConfirmText');

    if (isApproval) {
        confirmBtn.className = 'btn btn-success px-4 rounded-pill fw-semibold';
        confirmBtn.style.fontSize = '.8rem';
        confirmIcon.className = 'ti tabler-check me-1';
        confirmText.textContent = 'Confirm Approval';
    } else {
        confirmBtn.className = 'btn btn-danger px-4 rounded-pill fw-semibold';
        confirmBtn.style.fontSize = '.8rem';
        confirmIcon.className = 'ti tabler-ban me-1';
        confirmText.textContent = 'Confirm Decline';
    }

    // ── Show the modal ──────────────────────────────────────────────────────
    getApprovalModal().show();
}

/**
 * resetApprovalModalState — Clears all form fields and validation states.
 * Called automatically when the modal is opened, plus on modal hidden event.
 */
function resetApprovalModalState() {
    // Clear remarks
    document.getElementById('apv_remarks').value = '';
    document.getElementById('apv_remarks').classList.remove('is-invalid');

    // Reset permission radios to default
    document.getElementById('apv_perm_standard').checked = true;
    document.getElementById('apvOverrideChecks').style.display = 'none';

    // Clear override checkboxes
    document.getElementById('apv_chk_balance').checked = false;
    document.getElementById('apv_chk_notice').checked = false;
    document.getElementById('apv_chk_consecutive').checked = false;

    // Reset remarks feedback
    document.getElementById('apvRemarksRequired').style.display = 'none';
    document.getElementById('apvRemarksFeedback').style.display = 'none';
    document.getElementById('apv_remarks').removeAttribute('required');
}

/**
 * submitApprovalAction — Validates the form inside the approval modal,
 * posts the structured JSON payload via fetch, and handles the full
 * loading → success/error → UI refresh lifecycle.
 *
 * @param {HTMLButtonElement} btn  The confirm button DOM element.
 */
function submitApprovalAction(btn) {
    const leaveId   = document.getElementById('apv_leave_id').value;
    const action    = document.getElementById('apv_action').value;
    const remarks   = document.getElementById('apv_remarks').value.trim();
    const isApproval = (action === 'Approved');

    // ── Validation ────────────────────────────────────────────────────────
    // Remarks are mandatory for decline
    if (!isApproval && !remarks) {
        document.getElementById('apv_remarks').classList.add('is-invalid');
        document.getElementById('apvRemarksFeedback').style.display = 'block';
        // Focus the textarea
        document.getElementById('apv_remarks').focus();
        return;
    }

    // Clear any previous validation styling
    document.getElementById('apv_remarks').classList.remove('is-invalid');

    // ── Gather permission data ─────────────────────────────────────────────
    const permRadio = document.querySelector('input[name="apv_permission"]:checked');
    const permissionLevel = permRadio ? permRadio.value : 'standard';

    const overrideOptions = {
        bypass_balance:     document.getElementById('apv_chk_balance').checked ? 1 : 0,
        waive_notice:       document.getElementById('apv_chk_notice').checked ? 1 : 0,
        override_consecutive: document.getElementById('apv_chk_consecutive').checked ? 1 : 0,
    };

    // ── Build FormData payload ──────────────────────────────────────────────
    const fd = new FormData();
    fd.append('leave_id',        leaveId);
    fd.append('action',          action);
    fd.append('note',            remarks);
    fd.append('permission_level', permissionLevel);
    fd.append('override_options', JSON.stringify(overrideOptions));
    fd.append(CSRF_NAME,         CSRF_HASH);

    // ── Button loading state ───────────────────────────────────────────────
    const originalHTML = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="ti tabler-loader-2 me-1" style="animation:spin .8s linear infinite;"></i>Processing...';

    // ── AJAX call ───────────────────────────────────────────────────────────
    fetch(BASE_URL + 'mws-hr-approve-leave', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        // Update CSRF token
        if (res.csrf) CSRF_HASH = res.csrf;

        if (res.status) {
            // ── Success path ────────────────────────────────────────────────
            getApprovalModal().hide();
            // Refresh stats + table via AJAX (same proven pattern as saveLeave)
            loadLeaveData();

            // Show success toast / notification
            if (typeof Swal !== 'undefined') {
                const icon = isApproval ? 'success' : 'warning';
                const title = isApproval ? 'Approved!' : 'Declined';
                Swal.fire({
                    icon: icon,
                    title: title,
                    text: res.message || 'Leave ' + (isApproval ? 'approved' : 'declined') + ' successfully.',
                    timer: 2000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end',
                    customClass: {
                        popup: 'rounded-4',
                    }
                });
            }
        } else {
            // ── Server error path ───────────────────────────────────────────
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Action Failed',
                    text: res.message || 'An error occurred while processing the request.',
                    confirmButtonText: 'OK',
                    customClass: {
                        popup: 'rounded-4',
                        confirmButton: 'rounded-3 px-4',
                    }
                });
            } else {
                alert(res.message || 'Action failed.');
            }
        }
    })
    .catch(() => {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Network Error',
                text: 'Unable to reach the server. Please check your connection and try again.',
                confirmButtonText: 'OK',
                customClass: {
                    popup: 'rounded-4',
                    confirmButton: 'rounded-3 px-4',
                }
            });
        } else {
            alert('Network error. Please try again.');
        }
    })
    .finally(() => {
        // ── Restore button state ────────────────────────────────────────────
        btn.disabled = false;
        btn.innerHTML = originalHTML;
    });
}

// ── Reset modal state when hidden (Bootstrap 5 hidden.bs.modal event) ──────
document.addEventListener('DOMContentLoaded', function () {
    const approvalModalEl = document.getElementById('approvalModal');
    if (approvalModalEl) {
        approvalModalEl.addEventListener('hidden.bs.modal', function () {
            resetApprovalModalState();
        });
    }
});

// ── Realtime validation: clear invalid state when user types ──────────────
document.addEventListener('DOMContentLoaded', function () {
    const remarksEl = document.getElementById('apv_remarks');
    if (remarksEl) {
        remarksEl.addEventListener('input', function () {
            if (this.value.trim() !== '') {
                this.classList.remove('is-invalid');
                document.getElementById('apvRemarksFeedback').style.display = 'none';
            }
        });
    }
});

/* Client-side status filter on the table */
function filterLeaveTable(status) {
    document.querySelectorAll('#leaveTable tbody tr').forEach(tr => {
        if (!tr.dataset.status) return;
        tr.style.display = (!status || tr.dataset.status === status) ? '' : 'none';
    });
}
</script>
<?= $this->endSection() ?>