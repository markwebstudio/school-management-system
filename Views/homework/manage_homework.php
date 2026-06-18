<?php
/**
 * Admin — Homework Management
 * SAVE TO: app/Views/homework/manage_homework.php
 */
echo $this->extend('layouts/main');
echo $this->section('content');
?>

<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h5 class="mb-0"><i class="ti tabler-books me-2"></i>Homework Management</h5>
        <button class="btn btn-primary btn-sm" onclick="openAddModal()">
            <i class="ti tabler-plus me-1"></i> Assign Homework
        </button>
    </div>

    <!-- Filters -->
    <div class="card-body pb-0">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label form-label-sm">Class</label>
                <select class="form-select form-select-sm" id="filterClass" onchange="loadSections(); loadHomework()">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['class_id'] ?>"><?= esc($c['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label form-label-sm">Section</label>
                <select class="form-select form-select-sm" id="filterSection" onchange="loadHomework()">
                    <option value="">All</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label form-label-sm">From</label>
                <input type="date" class="form-control form-control-sm" id="filterFrom"
                       value="<?= date('Y-m-01') ?>" onchange="loadHomework()">
            </div>
            <div class="col-md-2">
                <label class="form-label form-label-sm">To</label>
                <input type="date" class="form-control form-control-sm" id="filterTo"
                       value="<?= date('Y-m-d') ?>" onchange="loadHomework()">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-outline-secondary btn-sm w-100" onclick="loadHomework()">
                    <i class="ti tabler-search me-1"></i> Search
                </button>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle" id="hwTable">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Subject</th>
                        <th>Class / Section</th>
                        <th>Assigned</th>
                        <th>Due</th>
                        <th>Teacher</th>
                        <th class="text-center">Done / Total</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody id="hwTableBody">
                    <tr><td colspan="8" class="text-center py-4 text-muted">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── Add / Edit Homework Modal ─────────────────────────────────────────── -->
<div class="modal fade" id="hwModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="hwModalTitle">Assign Homework</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="hw_id">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label form-label-sm">Class <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm" id="hw_class_id" onchange="loadHwSections()">
                            <option value="">— Select Class —</option>
                            <?php foreach ($classes as $c): ?>
                            <option value="<?= $c['class_id'] ?>"><?= esc($c['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label form-label-sm">Section <small class="text-muted">(optional — blank = all)</small></label>
                        <select class="form-select form-select-sm" id="hw_section_id">
                            <option value="">All Sections</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label form-label-sm">Subject <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm" id="hw_subject_id">
                            <option value="">— Select Subject —</option>
                            <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['subject_id'] ?>"><?= esc($s['subj_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label form-label-sm">Assigned Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="hw_assigned_date"
                               value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label form-label-sm">Due Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="hw_due_date">
                    </div>
                    <div class="col-12">
                        <label class="form-label form-label-sm">Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="hw_title"
                               placeholder="e.g. Read Chapter 5 and answer questions 1-5">
                    </div>
                    <div class="col-12">
                        <label class="form-label form-label-sm">Description / Instructions</label>
                        <textarea class="form-control form-control-sm" id="hw_description"
                                  rows="3" placeholder="Detailed instructions (optional)"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label form-label-sm">Attachment <small class="text-muted">(PDF, DOC, DOCX, JPG, PNG — max 5 MB)</small></label>
                        <input type="file" class="form-control form-control-sm" id="hw_attachment"
                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.mp4">
                    </div>
                </div>
                <div id="hwSaveAlert" class="mt-3" style="display:none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="hwSaveBtn" onclick="saveHomework()">
                    <i class="ti tabler-device-floppy me-1"></i> Save Homework
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ── Submissions Modal ──────────────────────────────────────────────────── -->
<div class="modal fade" id="subModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="subModalTitle">Submission Tracker</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="subModalBody">
                <div class="text-center py-4 text-muted">Loading...</div>
            </div>
        </div>
    </div>
</div>

<script <?= csp_script_nonce() ?>>
const BASE_URL   = '<?= base_url() ?>';
const CSRF_NAME  = '<?= csrf_token() ?>';
const CSRF_TOKEN = '<?= csrf_hash() ?>';

// ── Filter: load sections ─────────────────────────────────────────────────

function loadSections() {
    const classId = document.getElementById('filterClass').value;
    const sel     = document.getElementById('filterSection');
    sel.innerHTML = '<option value="">All</option>';
    if (!classId) return;
    fetch(`${BASE_URL}mws-add-section/get-section?class_id=${classId}`, {
        headers:{'X-Requested-With':'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(d => {
        (d.data||d||[]).forEach(s => {
            sel.innerHTML += `<option value="${s.section_id}">${s.sec_name}</option>`;
        });
    });
}

function loadHwSections() {
    const classId = document.getElementById('hw_class_id').value;
    const sel     = document.getElementById('hw_section_id');
    sel.innerHTML = '<option value="">All Sections</option>';
    if (!classId) return;
    fetch(`${BASE_URL}mws-add-section/get-section?class_id=${classId}`, {
        headers:{'X-Requested-With':'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(d => {
        (d.data||d||[]).forEach(s => {
            sel.innerHTML += `<option value="${s.section_id}">${s.sec_name}</option>`;
        });
    });
}

// ── Load Homework List ────────────────────────────────────────────────────

function loadHomework() {
    const classId   = document.getElementById('filterClass').value;
    const sectionId = document.getElementById('filterSection').value;
    const from      = document.getElementById('filterFrom').value;
    const to        = document.getElementById('filterTo').value;

    document.getElementById('hwTableBody').innerHTML =
        '<tr><td colspan="8" class="text-center py-3 text-muted">Loading...</td></tr>';

    fetch(`${BASE_URL}mws-homework/get?class_id=${classId}&section_id=${sectionId}&from=${from}&to=${to}`, {
        headers:{'X-Requested-With':'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(data => {
        if (!data.status) return;
        if (!data.data.length) {
            document.getElementById('hwTableBody').innerHTML =
                '<tr><td colspan="8" class="text-center py-4 text-muted">No homework found for the selected filters.</td></tr>';
            return;
        }
        document.getElementById('hwTableBody').innerHTML = data.data.map(h => {
            const due     = new Date(h.due_date+'T00:00:00');
            const isPast  = due < new Date();
            const dueHtml = `<span class="${isPast?'text-danger':''}">${h.due_date}</span>`;
            const doneBar = h.total_count > 0
                ? `<div class="progress" style="height:5px;width:70px;display:inline-block;vertical-align:middle;margin-left:4px">
                     <div class="progress-bar bg-success" style="width:${Math.round((h.done_count/h.total_count)*100)}%"></div>
                   </div>`
                : '';
            return `<tr>
                <td><strong>${esc(h.title)}</strong></td>
                <td>${esc(h.subject_name||'—')}</td>
                <td>${esc(h.class_name||'')} ${h.sec_name?`(${esc(h.sec_name)})`:'— all'}</td>
                <td>${h.assigned_date}</td>
                <td>${dueHtml}</td>
                <td>${esc(h.teacher_name||'Admin')}</td>
                <td class="text-center">
                    <span class="badge bg-label-success">${h.done_count}</span> /
                    <span class="text-muted">${h.total_count}</span>
                    ${doneBar}
                </td>
                <td class="text-center">
                    <button class="btn btn-xs btn-outline-info me-1" title="Submissions"
                            onclick="viewSubmissions(${h.homework_id}, '${esc(h.title).replace(/'/g,"\\'")}')">
                        <i class="ti tabler-eye"></i>
                    </button>
                    <button class="btn btn-xs btn-outline-danger" title="Delete"
                            onclick="deleteHomework(${h.homework_id}, '${esc(h.title).replace(/'/g,"\\'")}')">
                        <i class="ti tabler-trash"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
    });
}

// ── Save ──────────────────────────────────────────────────────────────────

function openAddModal() {
    document.getElementById('hw_id').value          = '';
    document.getElementById('hw_class_id').value    = '';
    document.getElementById('hw_section_id').innerHTML = '<option value="">All Sections</option>';
    document.getElementById('hw_subject_id').value  = '';
    document.getElementById('hw_assigned_date').value = new Date().toISOString().slice(0,10);
    document.getElementById('hw_due_date').value    = '';
    document.getElementById('hw_title').value       = '';
    document.getElementById('hw_description').value = '';
    document.getElementById('hwSaveAlert').style.display = 'none';
    document.getElementById('hwModalTitle').textContent  = 'Assign Homework';
    new bootstrap.Modal(document.getElementById('hwModal')).show();
}

function saveHomework() {
    const btn = document.getElementById('hwSaveBtn');
    btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

    const fd = new FormData();
    fd.append('homework_id',   document.getElementById('hw_id').value);
    fd.append('class_id',      document.getElementById('hw_class_id').value);
    fd.append('section_id',    document.getElementById('hw_section_id').value);
    fd.append('subject_id',    document.getElementById('hw_subject_id').value);
    fd.append('assigned_date', document.getElementById('hw_assigned_date').value);
    fd.append('due_date',      document.getElementById('hw_due_date').value);
    fd.append('title',         document.getElementById('hw_title').value);
    fd.append('description',   document.getElementById('hw_description').value);
    const fileInput = document.getElementById('hw_attachment');
    if (fileInput.files[0]) fd.append('attachment', fileInput.files[0]);
    fd.append(CSRF_NAME, CSRF_TOKEN);

    fetch(`${BASE_URL}mws-homework/save`, {
        method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(data => {
        const al = document.getElementById('hwSaveAlert');
        al.style.display = 'block';
        al.className = data.status ? 'alert alert-success py-2' : 'alert alert-danger py-2';
        al.textContent = data.message;
        if (data.status) {
            setTimeout(() => {
                bootstrap.Modal.getInstance(document.getElementById('hwModal')).hide();
                loadHomework();
            }, 900);
        }
        btn.disabled = false;
        btn.innerHTML = '<i class="ti tabler-device-floppy me-1"></i> Save Homework';
    });
}

// ── Delete ────────────────────────────────────────────────────────────────

function deleteHomework(id, title) {
    if (!confirm(`Delete homework: "${title}"?\n\nAll student submission records will also be removed.`)) return;
    const fd = new FormData();
    fd.append('homework_id', id);
    fd.append(CSRF_NAME, CSRF_TOKEN);
    fetch(`${BASE_URL}mws-homework/delete`, {
        method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(data => {
        if (data.status) loadHomework();
        else alert(data.message);
    });
}

// ── Submission Tracker ────────────────────────────────────────────────────

function viewSubmissions(hwId, title) {
    document.getElementById('subModalTitle').textContent = `Submissions — ${title}`;
    document.getElementById('subModalBody').innerHTML = '<div class="text-center py-4 text-muted">Loading...</div>';
    new bootstrap.Modal(document.getElementById('subModal')).show();

    fetch(`${BASE_URL}mws-homework/submissions/${hwId}`, {
        headers:{'X-Requested-With':'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(data => {
        if (!data.status) { document.getElementById('subModalBody').innerHTML = '<p class="text-danger">Failed to load.</p>'; return; }
        const hw   = data.homework;
        const subs = hw.submissions || [];

        const statusMap = { pending:'warning', done:'success', late:'danger' };
        const rows = subs.map(s => `
            <tr>
                <td>${esc(s.student_name)}</td>
                <td class="text-muted">${esc(s.reg_num)}</td>
                <td><span class="badge bg-label-${statusMap[s.status]||'secondary'}">${s.status}</span></td>
                <td class="text-muted">${s.submitted_at ? s.submitted_at.slice(0,16) : '—'}</td>
                <td class="text-muted">${esc(s.remarks||'—')}</td>
            </tr>`).join('');

        const done  = subs.filter(s => s.status === 'done').length;
        const late  = subs.filter(s => s.status === 'late').length;
        const pend  = subs.filter(s => s.status === 'pending').length;

        document.getElementById('subModalBody').innerHTML = `
            <div class="d-flex gap-3 mb-3 flex-wrap">
                <span class="badge bg-label-success fs-6">${done} Done</span>
                <span class="badge bg-label-danger fs-6">${late} Late</span>
                <span class="badge bg-label-warning fs-6">${pend} Pending</span>
                <span class="badge bg-label-secondary fs-6">${subs.length} Total</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead class="table-light">
                        <tr><th>Student</th><th>Reg #</th><th>Status</th><th>Submitted At</th><th>Remarks</th></tr>
                    </thead>
                    <tbody>${rows || '<tr><td colspan="5" class="text-center text-muted py-3">No students found.</td></tr>'}</tbody>
                </table>
            </div>`;
    });
}

function esc(str) {
    if (!str) return '';
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(str));
    return d.innerHTML;
}

document.addEventListener('DOMContentLoaded', loadHomework);
</script>

<?php
echo $this->endSection();