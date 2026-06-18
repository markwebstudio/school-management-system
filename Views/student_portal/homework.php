<?php
/**
 * Student Portal — Homework
 * SAVE TO: app/Views/student_portal/homework.php
 */
$active_page = 'homework';
echo view('student_portal/_layout_top', compact('student', 'school', 'title', 'active_page'));
?>

<!-- Summary pills — loaded by JS -->
<div id="hwSummary" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:18px"></div>

<!-- Homework List -->
<div class="sp-card">
    <div class="sp-card-header">
        <div class="sp-card-title">
            <i class="icon-base ti tabler-books me-1"></i>My Homework
        </div>
        <button class="btn-sm-outline" onclick="loadHomework()">
            <i class="icon-base ti tabler-refresh"></i> Refresh
        </button>
    </div>
    <div id="hwList">
        <div class="sp-loading"><div class="spin"></div><div>Loading homework...</div></div>
    </div>
</div>

<style <?= csp_style_nonce() ?>>
.hw-card{padding:16px 18px;border-bottom:1px solid #f0f0ff;display:flex;gap:14px;align-items:flex-start}
.hw-card:last-child{border-bottom:none}
.hw-status-bar{width:4px;border-radius:4px;flex-shrink:0;align-self:stretch;min-height:50px}
.hw-status-bar.pending{background:#ff9f43}
.hw-status-bar.done{background:#28c76f}
.hw-status-bar.late{background:#ea5455}
.hw-title{font-size:.9rem;font-weight:700;color:#2e2b4a;margin-bottom:3px}
.hw-meta{font-size:.73rem;color:#8892a4;margin-bottom:6px}
.hw-desc{font-size:.8rem;color:#555;margin-bottom:8px}
.hw-badge-pending{background:#fff5e0;color:#ff9f43;font-size:.68rem;font-weight:700;padding:2px 9px;border-radius:20px;border:1px solid rgba(255,159,67,.2)}
.hw-badge-done{background:#e5f9ee;color:#28c76f;font-size:.68rem;font-weight:700;padding:2px 9px;border-radius:20px;border:1px solid rgba(40,199,111,.2)}
.hw-badge-late{background:#ffeae9;color:#ea5455;font-size:.68rem;font-weight:700;padding:2px 9px;border-radius:20px;border:1px solid rgba(234,84,85,.2)}
.hw-overdue{font-size:.68rem;color:#ea5455;font-weight:600}
.btn-mark-done{background:#e5f9ee;color:#28c76f;border:1.5px solid rgba(40,199,111,.3);border-radius:8px;padding:5px 14px;font-size:.75rem;font-weight:700;cursor:pointer;transition:background .15s}
.btn-mark-done:hover{background:#c5f0e4}
.btn-undo{background:#f5f5f5;color:#888;border:1.5px solid #e0e0e0;border-radius:8px;padding:5px 12px;font-size:.72rem;font-weight:600;cursor:pointer}
.btn-sm-outline{background:none;border:1.5px solid #e0e0e0;border-radius:8px;padding:5px 12px;font-size:.75rem;font-weight:600;cursor:pointer;color:#8892a4;display:flex;align-items:center;gap:4px}
.sum-pill{display:inline-flex;align-items:center;gap:7px;background:#fff;border-radius:10px;padding:9px 15px;border:1px solid #eeeeff;box-shadow:0 2px 8px rgba(105,108,255,.06);font-size:.82rem;font-weight:700}
</style>

<script <?= csp_script_nonce() ?>>
function loadHomework() {
    document.getElementById('hwList').innerHTML =
        '<div class="sp-loading"><div class="spin"></div><div>Loading...</div></div>';

    fetch(`${BASE_URL}student/homework/data`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.status) return;
        renderSummary(data.homework);
        renderList(data.homework);
    });
}

function renderSummary(list) {
    const counts = { pending: 0, done: 0, late: 0 };
    list.forEach(h => {
        const s = h.submission_status || 'pending';
        if (counts[s] !== undefined) counts[s]++;
    });

    document.getElementById('hwSummary').innerHTML = `
        <div class="sum-pill"><span style="color:#ff9f43;font-size:1.1rem">?</span> <span style="color:#ff9f43">${counts.pending}</span>&nbsp;Pending</div>
        <div class="sum-pill"><span style="color:#28c76f;font-size:1.1rem">?</span> <span style="color:#28c76f">${counts.done}</span>&nbsp;Done</div>
        <div class="sum-pill"><span style="color:#ea5455;font-size:1.1rem">?</span> <span style="color:#ea5455">${counts.late}</span>&nbsp;Late</div>
        <div class="sum-pill" style="color:#8892a4">Total: ${list.length}</div>
    `;
}

function renderList(list) {
    if (!list.length) {
        document.getElementById('hwList').innerHTML =
            '<div style="padding:30px;text-align:center;color:#8892a4">No homework assigned yet. ??</div>';
        return;
    }

    const today = new Date().toISOString().slice(0, 10);

    document.getElementById('hwList').innerHTML = list.map(h => {
        const s      = h.submission_status || 'pending';
        const isOver = today > h.due_date;
        const due    = new Date(h.due_date + 'T00:00:00').toLocaleDateString('en-PK',
                          { day: '2-digit', month: 'short', year: 'numeric' });
        const assigned = new Date(h.assigned_date + 'T00:00:00').toLocaleDateString('en-PK',
                          { day: '2-digit', month: 'short' });

        const badgeHtml = s === 'done'
            ? '<span class="hw-badge-done">? Done</span>'
            : s === 'late'
            ? '<span class="hw-badge-late"><i class="fas fa-exclamation-triangle me-1"></i>Late Submission</span>'
            : isOver
            ? '<span class="hw-badge-late">Overdue</span>'
            : '<span class="hw-badge-pending">Pending</span>';

        const actionBtn = s === 'pending' || (s === 'pending' && isOver)
            ? `<button class="btn-mark-done" onclick="markDone(${h.homework_id}, ${h.submission_id||0}, this)">
                   ? Mark as Done
               </button>`
            : s === 'done'
            ? `<button class="btn-undo" onclick="undoMark(${h.submission_id||0}, ${h.homework_id}, this)">? Undo</button>`
            : '';

        const attachHtml = h.attachment
            ? `<a href="${BASE_URL}uploads/homework/${h.attachment}" target="_blank"
                  style="font-size:.73rem;color:#696cff;text-decoration:none;display:inline-flex;align-items:center;gap:3px">
                  <i class="icon-base ti tabler-paperclip" style="font-size:.75rem"></i> Attachment
               </a>`
            : '';

        return `<div class="hw-card" id="hwcard-${h.homework_id}">
            <div class="hw-status-bar ${s}"></div>
            <div style="flex:1;min-width:0">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap">
                    <div>
                        <div class="hw-title">${escHtml(h.title)}</div>
                        <div class="hw-meta">
                            ${escHtml(h.subject_name||'—')} &nbsp;·&nbsp;
                            Assigned: ${assigned} &nbsp;·&nbsp;
                            Due: <span style="${isOver && s==='pending'?'color:#ea5455;font-weight:700':''}">
                                ${due}${isOver && s==='pending' ? ' <i class="fas fa-exclamation-triangle"></i>' : ''}
                            </span>
                            ${h.teacher_name ? ` &nbsp;·&nbsp; ${escHtml(h.teacher_name)}` : ''}
                        </div>
                        ${h.description ? `<div class="hw-desc">${escHtml(h.description)}</div>` : ''}
                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                            ${badgeHtml} ${attachHtml}
                        </div>
                    </div>
                    <div style="flex-shrink:0">${actionBtn}</div>
                </div>
            </div>
        </div>`;
    }).join('');
}

function markDone(homeworkId, submissionId, btn) {
    btn.disabled = true; btn.textContent = '...';
    const fd = new FormData();
    fd.append('homework_id',   homeworkId);
    fd.append('submission_id', submissionId);
    fd.append('action',        'done');
    fd.append(CSRF_NAME,       CSRF_TOKEN);

    fetch(`${BASE_URL}student/homework/mark`, {
        method: 'POST', body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status) {
            showToast(data.message);
            loadHomework();
        } else {
            showToast(data.message, 'error');
            btn.disabled = false;
            btn.textContent = '? Mark as Done';
        }
    });
}

function undoMark(submissionId, homeworkId, btn) {
    if (!confirm('Mark this homework as pending again?')) return;
    btn.disabled = true;
    const fd = new FormData();
    fd.append('homework_id',   homeworkId);
    fd.append('submission_id', submissionId);
    fd.append('action',        'undo');
    fd.append(CSRF_NAME,       CSRF_TOKEN);

    fetch(`${BASE_URL}student/homework/mark`, {
        method: 'POST', body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        showToast(data.message, data.status ? 'success' : 'error');
        if (data.status) loadHomework();
        else { btn.disabled = false; }
    });
}

function escHtml(str) {
    if (!str) return '';
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function showToast(msg, type = 'success') {
    const t = document.createElement('div');
    t.style.cssText = `position:fixed;bottom:20px;right:20px;z-index:9999;padding:12px 18px;
        border-radius:10px;font-size:.83rem;font-weight:600;max-width:300px;
        box-shadow:0 4px 20px rgba(0,0,0,.12);
        background:${type==='success'?'#e5f9ee':'#ffeae9'};
        color:${type==='success'?'#28c76f':'#ea5455'};
        border:1.5px solid ${type==='success'?'#a3e9bf':'#ffd0d0'}`;
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity='0';t.style.transition='opacity .4s';setTimeout(()=>t.remove(),400); }, 3200);
}

document.addEventListener('DOMContentLoaded', loadHomework);
</script>

<?php echo view('student_portal/_layout_bottom'); ?>