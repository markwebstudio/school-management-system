<?php
/**
 * Student Portal — Attendance
 * SAVE TO: app/Views/student_portal/attendance.php
 */
$active_page = 'attendance';
echo view('student_portal/_layout_top', compact('student','school','title','active_page'));
?>

<!-- Summary Cards -->
<div class="stat-grid" id="attSummary">
    <div class="sp-loading"><div class="spin"></div><div>Loading attendance...</div></div>
</div>

<!-- Calendar Card -->
<div class="sp-card">
    <div class="sp-card-header">
        <div class="sp-card-title"><i class="icon-base ti tabler-calendar me-1"></i>Monthly Calendar</div>
        <div style="display:flex;align-items:center;gap:8px">
            <button onclick="changeMonth(-1)" style="background:none;border:none;cursor:pointer;color:var(--muted);font-size:1rem"><i class="icon-base ti tabler-chevron-left"></i></button>
            <span id="monthLabel" style="font-size:.82rem;font-weight:700;min-width:100px;text-align:center"></span>
            <button onclick="changeMonth(1)" style="background:none;border:none;cursor:pointer;color:var(--muted);font-size:1rem"><i class="icon-base ti tabler-chevron-right"></i></button>
            <input type="month" id="monthPicker" style="display:none">
        </div>
    </div>
    <div class="sp-card-body">
        <!-- Legend -->
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px">
            <?php foreach(['Present'=>['#28c76f','#e5f9ee'],'Absent'=>['#ea5455','#ffeae9'],'Late'=>['#ff9f43','#fff5e0'],'Leave'=>['#696cff','#e8e8ff']] as $lbl=>[$c,$bg]): ?>
            <span style="display:inline-flex;align-items:center;gap:4px;font-size:.72rem;font-weight:600;color:<?= $c ?>">
                <span style="width:12px;height:12px;border-radius:3px;background:<?= $bg ?>;border:1px solid <?= $c ?>30;display:inline-block"></span>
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
        <div class="sp-card-title"><i class="icon-base ti tabler-list me-1"></i>Attendance Records</div>
        <span id="attYearPct" style="font-size:.78rem;font-weight:700;color:var(--primary)"></span>
    </div>
    <div class="sp-card-body" style="padding:0">
        <div style="overflow-x:auto">
            <table class="sp-table">
                <thead>
                    <tr><th>Date</th><th>Day</th><th>Status</th><th>Remarks</th></tr>
                </thead>
                <tbody id="attTableBody">
                    <tr><td colspan="4" class="sp-loading"><div class="spin" style="margin:0 auto"></div></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script {csp-script-nonce}>
const DAYS = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
const MONTH_NAMES = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
let currentMonth = new Date().toISOString().substring(0, 7);

function changeMonth(dir){
    const [y,m] = currentMonth.split('-').map(Number);
    const d = new Date(y, m-1+dir, 1);
    currentMonth = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0');
    loadAttendance();
}

function loadAttendance(){
    document.getElementById('attCalendar').innerHTML = '<div class="sp-loading" style="grid-column:span 7"><div class="spin"></div></div>';
    document.getElementById('attTableBody').innerHTML = '<tr><td colspan="4" class="sp-loading"><div class="spin" style="margin:0 auto"></div></td></tr>';

    $.get(BASE_URL+'student/attendance/data', {month: currentMonth}, function(r){
        if(!r.status){ return; }

        const [y,m] = currentMonth.split('-').map(Number);
        document.getElementById('monthLabel').textContent = MONTH_NAMES[m-1] + ' ' + y;

        // Summary cards
        const sum = r.summary;
        const total = Object.values(sum).reduce((a,b)=>a+b,0);
        const pct = total > 0 ? Math.round((sum.Present + (sum.Late||0)) / total * 100) : 0;
        const sumData = [
            {l:'Present', v:sum.Present, c:'#28c76f', bg:'#e5f9ee'},
            {l:'Absent',  v:sum.Absent,  c:'#ea5455', bg:'#ffeae9'},
            {l:'Late',    v:sum.Late,    c:'#ff9f43', bg:'#fff5e0'},
            {l:'Leave',   v:sum['Leave'],c:'#696cff', bg:'#e8e8ff'},
        ];
        document.getElementById('attSummary').innerHTML = sumData.map(s => `
            <div class="stat-card">
                <div class="stat-icon" style="background:${s.bg};color:${s.c};font-size:1.25rem">
                    <i class="icon-base ti tabler-calendar-check"></i>
                </div>
                <div>
                    <div class="stat-val" style="color:${s.c}">${s.v}</div>
                    <div class="stat-lbl">${s.l} Days</div>
                </div>
            </div>`).join('');

        // Yearly %
        document.getElementById('attYearPct').textContent = 'Year: '+r.percentage+'% attendance';

        // Build calendar
        const daysInMonth = new Date(y, m, 0).getDate();
        const firstDay    = new Date(y, m-1, 1).getDay();
        const todayStr    = new Date().toISOString().substring(0,10);

        // Map records
        const attMap = {};
        (r.records||[]).forEach(rec => { attMap[rec.att_date] = rec.att_status; });

        const headers = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(d=>
            `<div class="att-cal-hdr">${d}</div>`).join('');

        let cells = Array(firstDay).fill('<div></div>').join('');
        for(let d=1; d<=daysInMonth; d++){
            const dateStr = y+'-'+String(m).padStart(2,'0')+'-'+String(d).padStart(2,'0');
            const st  = attMap[dateStr] || '';
            const cls = {Present:'aP',Absent:'aA',Late:'aL',Leave:'aV',Holiday:'aH'}[st] || 'aE';
            const isToday = dateStr === todayStr ? 'today-cell' : '';
            const title  = st ? ` title="${st}"` : '';
            cells += `<div class="att-day-cell ${cls} ${isToday}"${title}><span>${d}</span></div>`;
        }
        document.getElementById('attCalendar').innerHTML = headers + cells;

        // Records table
        if(!r.records.length){
            document.getElementById('attTableBody').innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px">No records for this month</td></tr>';
            return;
        }
        const pillMap = {Present:'pill-present',Absent:'pill-absent',Late:'pill-late',Leave:'pill-leave'};
        document.getElementById('attTableBody').innerHTML = r.records.map(rec => {
            const d = new Date(rec.att_date);
            return `<tr>
                <td><strong>${rec.att_date}</strong></td>
                <td style="color:var(--muted)">${DAYS[d.getDay()]}</td>
                <td><span class="pill ${pillMap[rec.att_status]||'pill-na'}">${rec.att_status}</span></td>
                <td style="color:var(--muted);font-size:.78rem">${rec.remarks||'—'}</td>
            </tr>`;
        }).join('');
    });
}

loadAttendance();
</script>

<?php echo view('student_portal/_layout_bottom'); ?>