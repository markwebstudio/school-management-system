<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<style>
.ds-table{width:100%;border-collapse:collapse;}
.ds-table th{background:#2e2b4a;color:#fff;padding:9px 10px;font-size:.78rem;text-align:left;}
.ds-table td{padding:8px 10px;border:1px solid #eeeeff;font-size:.8rem;vertical-align:middle;}
.ds-table tr:nth-child(even){background:#fafbff;}
.class-badge{display:inline-block;padding:2px 10px;border-radius:10px;font-size:.7rem;font-weight:700;background:#696cff15;color:#696cff;border:1px solid #696cff25;}
.date-chip{font-weight:700;color:#2e2b4a;font-size:.82rem;}
.time-chip{color:#8892a4;font-size:.72rem;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Filter Card -->
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header d-flex align-items-center justify-content-between">
            <div>
                <h5 class="fw-bold mb-0">Exam Datesheet</h5>
                <small class="text-muted">View and print the complete exam schedule by class</small>
            </div>
            <div id="btnPrintWrap" style="display:none;">
                <a id="btnPrint" href="#" target="_blank" class="btn btn-outline-secondary btn-sm me-2">
                    <i class="ti tabler-printer me-1"></i>Print Datesheet
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Select Exam <span class="text-danger">*</span></label>
                    <select id="dsExam" class="form-select">
                        <option value="">-- Select Exam --</option>
                        <?php foreach ($exams as $e): ?>
                        <option value="<?= $e['exam_id'] ?>"><?= esc($e['exam_name']) ?> (<?= esc($e['exam_type']) ?>)</option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary" id="btnLoad" disabled>
                        <i class="ti tabler-layout-grid me-1"></i>View Datesheet
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Datesheet Panel -->
    <div id="dsPanel" style="display:none;">
        <!-- Summary pills -->
        <div class="row g-3 mb-4" id="dsSummary"></div>

        <!-- Per-class datesheet cards -->
        <div id="dsCards"></div>
    </div>

    <!-- Empty state -->
    <div id="dsEmpty" class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body text-center py-5 text-muted">
            <i class="ti tabler-calendar-event" style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>
            Select an exam and click View Datesheet.
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function () {

    const sel = document.getElementById('dsExam');
    sel.addEventListener('change', function () {
        document.getElementById('btnLoad').disabled = !this.value;
        document.getElementById('btnPrintWrap').style.display = 'none';
    });

    document.getElementById('btnLoad').addEventListener('click', loadDatesheet);
});

function loadDatesheet() {
    const examId   = document.getElementById('dsExam').value;
    const examName = document.getElementById('dsExam').selectedOptions[0]?.text;
    if (!examId) return;

    const btn = document.getElementById('btnLoad');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Loading...';

    fetch(BASE_URL + 'mws-datesheet/get?exam_id=' + examId, {

        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(r => {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti tabler-layout-grid me-1"></i>View Datesheet';

        if (!r.status) { alert(r.message || 'Failed to load.'); return; }

        document.getElementById('dsEmpty').style.display  = 'none';
        document.getElementById('dsPanel').style.display  = '';
        document.getElementById('btnPrintWrap').style.display = '';
        document.getElementById('btnPrint').href = BASE_URL + 'mws-datesheet/print/' + examId;

        const subjects = r.subjects || [];

        // Summary
        const classes = [...new Set(subjects.map(s => s.class_name))].filter(Boolean);
        const dates   = [...new Set(subjects.map(s => s.exam_date))].filter(Boolean);
        document.getElementById('dsSummary').innerHTML = [
            { l:'Total Papers', v: subjects.length, c:'#696cff' },
            { l:'Classes',      v: classes.length,  c:'#28c76f' },
            { l:'Exam Days',    v: dates.length,     c:'#ff9f43' },
        ].map(p => `
            <div class="col-auto">
                <div style="padding:8px 18px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;">
                    <span style="font-size:1.1rem;font-weight:700;color:${p.c};">${p.v}</span>
                    <span style="font-size:.76rem;color:#8892a4;margin-left:5px;">${p.l}</span>
                </div>
            </div>`).join('');

        if (!subjects.length) {
            document.getElementById('dsCards').innerHTML = `
                <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="ti tabler-calendar-off" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:8px;"></i>
                        No subjects scheduled yet. Go to Subject Schedule to add exam dates.
                    </div>
                </div>`;
            return;
        }

        // Group by class
        const byClass = {};
        subjects.forEach(s => {
            const k = s.class_name || 'Unknown';
            if (!byClass[k]) byClass[k] = [];
            byClass[k].push(s);
        });

        // Sort each class's subjects by date
        Object.values(byClass).forEach(arr =>
            arr.sort((a, b) => new Date(a.exam_date) - new Date(b.exam_date))
        );

        let html = '';
        Object.entries(byClass).forEach(([cls, rows]) => {
            html += `
            <div class="card mb-3" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header d-flex align-items-center gap-2"
                     style="background:linear-gradient(135deg,#2e2b4a,#3d3870);border-radius:14px 14px 0 0;padding:10px 18px;">
                    <i class="ti tabler-school" style="color:#696cff;font-size:1.1rem;"></i>
                    <h6 class="fw-bold mb-0 text-white">${cls}</h6>
                    <span class="badge ms-auto" style="background:#696cff25;color:#a0a3ff;font-size:.7rem;">${rows.length} paper${rows.length>1?'s':''}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                    <table class="ds-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Subject</th>
                                <th>Time</th>
                                <th>Total Marks</th>
                                <th>Pass Marks</th>
                            </tr>
                        </thead>
                        <tbody>`;
            rows.forEach((s, i) => {
                const d    = new Date(s.exam_date);
                const day  = d.toLocaleDateString('en-PK', { weekday:'long' });
                const date = d.toLocaleDateString('en-PK', { day:'2-digit', month:'short', year:'numeric' });
                const time = s.start_time
                    ? s.start_time.substring(0,5) + ' – ' + (s.end_time||'').substring(0,5)
                    : '—';
                html += `
                            <tr>
                                <td style="font-weight:700;color:#696cff;">${i+1}</td>
                                <td><span class="date-chip">${date}</span></td>
                                <td style="color:#28c76f;font-weight:600;font-size:.78rem;">${day}</td>
                                <td><strong>${s.subject_name || '—'}</strong></td>
                                <td><span class="time-chip">${time}</span></td>
                                <td style="font-weight:700;">${s.total_marks}</td>
                                <td style="color:#ff9f43;font-weight:600;">${s.passing_marks}</td>
                            </tr>`;
            });
            html += `</tbody></table></div></div></div>`;
        });

        document.getElementById('dsCards').innerHTML = html;
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti tabler-layout-grid me-1"></i>View Datesheet';
        alert('Server error. Please try again.');
    });
}
</script>
<?= $this->endSection() ?>