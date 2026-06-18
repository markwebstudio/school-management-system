<?php
/**
 * Staff Portal — Attendance
 * SAVE TO: app/Views/staff_portal/attendance.php
 */
$active_page = 'attendance';
echo view('staff_portal/_layout_top', compact('staff', 'school', 'title', 'active_page'));
?>

<!-- Summary Cards -->
<div class="stat-grid" id="attSummary">
    <div class="sp-loading" style="grid-column:span 4"><div class="spin"></div><div>Loading...</div></div>
</div>

<!-- Calendar -->
<div class="sp-card">
    <div class="sp-card-header">
        <div class="sp-card-title"><iconify-icon icon="tabler:calendar" width="15"></iconify-icon>&nbsp;Monthly Calendar</div>
        <div style="display:flex;align-items:center;gap:8px">
            <button onclick="changeMonth(-1)" style="background:none;border:none;cursor:pointer;color:var(--muted);font-size:1rem">
                <iconify-icon icon="tabler:chevron-left" width="16"></iconify-icon>
            </button>
            <span id="monthLabel" style="font-size:.82rem;font-weight:700;min-width:110px;text-align:center"></span>
            <button onclick="changeMonth(1)" style="background:none;border:none;cursor:pointer;color:var(--muted);font-size:1rem">
                <iconify-icon icon="tabler:chevron-right" width="16"></iconify-icon>
            </button>
        </div>
    </div>
    <div class="sp-card-body">
        <!-- Legend -->
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px">
            <?php foreach (['Present'=>['#28c76f','#e5f9ee'],'Absent'=>['#ea5455','#ffeae9'],'Late'=>['#ff9f43','#fff5e0'],'Leave'=>['#696cff','#e8e8ff']] as $lbl=>[$c,$bg]): ?>
            <span style="display:inline-flex;align-items:center;gap:5px;font-size:.72rem;font-weight:600;color:<?= $c ?>">
                <span style="width:11px;height:11px;border-radius:3px;background:<?= $bg ?>;border:1px solid <?= $c ?>30;display:inline-block"></span>
                <?= $lbl ?>
            </span>
            <?php endforeach; ?>
        </div>
        <div class="att-calendar" id="attCalendar">
            <div class="sp-loading" style="grid-column:span 7"><div class="spin"></div></div>
        </div>
    </div>
</div>

<!-- Records Table -->
<div class="sp-card">
    <div class="sp-card-header">
        <div class="sp-card-title"><iconify-icon icon="tabler:list" width="15"></iconify-icon>&nbsp;Records</div>
        <span id="attMonthTotal" style="font-size:.78rem;color:var(--muted);font-weight:600"></span>
    </div>
    <div class="sp-card-body" style="padding:0">
        <div style="overflow-x:auto">
            <table class="sp-table">
                <thead><tr><th>Date</th><th>Day</th><th>Status</th><th>Check In</th><th>Check Out</th><th>Remarks</th></tr></thead>
                <tbody id="attTableBody">
                    <tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted)">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script <?= csp_script_nonce() ?>>
const DAYS_SHORT = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
const MONTHS     = ['January','February','March','April','May','June','July','August','September','October','November','December'];

let currentYear  = <?= date('Y') ?>;
let currentMonth = <?= date('n') ?>;

function changeMonth(dir) {
    currentMonth += dir;
    if (currentMonth > 12) { currentMonth = 1; currentYear++; }
    if (currentMonth < 1)  { currentMonth = 12; currentYear--; }
    loadAttendance();
}

function loadAttendance() {
    const m      = String(currentMonth).padStart(2, '0');
    const month  = `${currentYear}-${m}`;
    document.getElementById('monthLabel').textContent = `${MONTHS[currentMonth-1]} ${currentYear}`;

    fetch(`${BASE_URL}staff/attendance/data?month=${month}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.status) return;
        renderSummary(data.summary);
        renderCalendar(data.attendance, currentYear, currentMonth);
        renderTable(data.attendance);
    });
}

function renderSummary(s) {
    const colors = {Present:'#28c76f',Absent:'#ea5455',Late:'#ff9f43',Leave:'#696cff'};
    const bgs    = {Present:'#e5f9ee',Absent:'#ffeae9',Late:'#fff5e0',Leave:'#e8e8ff'};
    const icons  = {Present:'tabler:check',Absent:'tabler:x',Late:'tabler:clock',Leave:'tabler:beach'};
    let html = '';
    ['Present','Absent','Late','Leave'].forEach(k => {
        html += `<div class="stat-card">
            <div class="stat-icon" style="background:${bgs[k]}">
                <iconify-icon icon="${icons[k]}" width="22" style="color:${colors[k]}"></iconify-icon>
            </div>
            <div>
                <div class="stat-val" style="color:${colors[k]}">${s[k]||0}</div>
                <div class="stat-lbl">${k}</div>
            </div>
        </div>`;
    });
    document.getElementById('attSummary').innerHTML = html;
}

function renderCalendar(records, year, month) {
    const map  = {};
    records.forEach(r => { map[r.att_date] = r; });

    const today    = new Date().toISOString().slice(0,10);
    const firstDay = new Date(year, month - 1, 1).getDay(); // 0=Sun
    const daysInM  = new Date(year, month, 0).getDate();

    let html = DAYS_SHORT.map(d => `<div class="att-cal-hdr">${d}</div>`).join('');

    for (let i = 0; i < firstDay; i++) html += `<div class="att-day-cell aE"></div>`;

    const statusMap = { Present:'aP', Absent:'aA', Late:'aL', Leave:'aV' };

    for (let d = 1; d <= daysInM; d++) {
        const mm      = String(month).padStart(2,'0');
        const dd      = String(d).padStart(2,'0');
        const dateStr = `${year}-${mm}-${dd}`;
        const rec     = map[dateStr];
        const cls     = rec ? (statusMap[rec.att_status] || 'aH') : 'aE';
        const isToday = dateStr === today ? ' today-cell' : '';
        const tip     = rec ? `title="${rec.att_status}"` : '';
        html += `<div class="att-day-cell ${cls}${isToday}" ${tip}>${d}</div>`;
    }

    document.getElementById('attCalendar').innerHTML = html;
}

function renderTable(records) {
    document.getElementById('attMonthTotal').textContent = `${records.length} record(s)`;
    if (!records.length) {
        document.getElementById('attTableBody').innerHTML =
            '<tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted)">No records for this month.</td></tr>';
        return;
    }
    const badgeMap = { Present:'badge-present', Absent:'badge-absent', Late:'badge-late', Leave:'badge-leave' };
    document.getElementById('attTableBody').innerHTML = records.map(r => {
        const d   = new Date(r.att_date + 'T00:00:00');
        const day = DAYS_SHORT[d.getDay()];
        const dt  = d.toLocaleDateString('en-PK',{day:'2-digit',month:'short',year:'numeric'});
        return `<tr>
            <td style="font-weight:600">${dt}</td>
            <td style="color:var(--muted)">${day}</td>
            <td><span class="${badgeMap[r.att_status]||'badge-late'}">${r.att_status}</span></td>
            <td style="color:var(--muted)">${r.check_in||'—'}</td>
            <td style="color:var(--muted)">${r.check_out||'—'}</td>
            <td style="color:var(--muted)">${r.remarks||'—'}</td>
        </tr>`;
    }).join('');
}

document.addEventListener('DOMContentLoaded', loadAttendance);
</script>

<?php echo view('staff_portal/_layout_bottom'); ?>