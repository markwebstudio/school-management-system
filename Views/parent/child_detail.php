<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/remixicon.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/core.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/theme-default.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/demo.css') ?>">
    <style>
        body{background:#f4f5fb}
        .ptopbar{background:#696cff;color:#fff;padding:.85rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 2px 12px rgba(105,108,255,.3)}
        .ptopbar .brand{font-weight:700;font-size:1.05rem}
        .logout-btn{color:#fff;text-decoration:none;font-size:.82rem;opacity:.9}
        .logout-btn:hover{opacity:1;color:#fff}
        .pwrap{max-width:960px;margin:0 auto;padding:1.5rem 1rem 3rem}
        .profile-card{background:#fff;border-radius:.75rem;box-shadow:0 2px 12px rgba(0,0,0,.06);padding:1.5rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:1.25rem}
        .profile-avatar{width:70px;height:70px;border-radius:50%;background:#e8e8ff;display:flex;align-items:center;justify-content:center;font-size:2rem;color:#696cff;overflow:hidden;flex-shrink:0}
        .profile-avatar img{width:100%;height:100%;object-fit:cover}
        .profile-name{font-size:1.2rem;font-weight:700;margin:0}
        .profile-sub{color:#6c757d;font-size:.83rem}
        .card-pane{background:#fff;border-radius:.75rem;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:1.25rem}
        .card-pane-header{padding:1rem 1.25rem;border-bottom:1px solid #f0f0f0;font-weight:700;display:flex;align-items:center;justify-content:space-between}
        .card-pane-body{padding:1.25rem}
        .fee-row{display:flex;align-items:center;justify-content:space-between;padding:.55rem 0;border-bottom:1px solid #f9f9f9;font-size:.85rem}
        .fee-row:last-child{border-bottom:none}
        .badge-status{font-size:.72rem;padding:.22rem .55rem;border-radius:.4rem}
        .att-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(38px,1fr));gap:6px;margin-top:.5rem}
        .att-day{text-align:center;font-size:.65rem;border-radius:.3rem;padding:.3rem .1rem}
        .att-P{background:#e5f9ee;color:#28c76f}
        .att-A{background:#ffeae9;color:#ea5455}
        .att-L{background:#fff5e0;color:#ff9f43}
        .att-H{background:#e8e8ff;color:#696cff}
        .att-X{background:#f3f3f3;color:#aaa}
        .sum-stat{text-align:center;padding:.5rem}
        .sum-stat .num{font-size:1.5rem;font-weight:700}
        .spill{display:inline-flex;align-items:center;gap:.35rem;padding:.28rem .65rem;border-radius:2rem;font-size:.76rem;font-weight:600}
        .s-P{background:#e5f9ee;color:#28c76f} .s-A{background:#ffeae9;color:#ea5455}
        .s-L{background:#fff5e0;color:#ff9f43} .s-X{background:#f3f3f3;color:#aaa}
        .exam-row{padding:.6rem 0;border-bottom:1px solid #f9f9f9;font-size:.85rem}
        .exam-row:last-child{border-bottom:none}
        .month-nav{display:flex;align-items:center;gap:.5rem}
        .month-nav input{border:1px solid #ddd;border-radius:.4rem;padding:.25rem .5rem;font-size:.83rem}
        #tabContent .tab-pane{padding:0}
        .loading-overlay{text-align:center;padding:2.5rem 1rem;color:#aaa}
    </style>
</head>
<body>
<div class="ptopbar">
    <div class="brand">
        <a href="<?= base_url('parent') ?>" style="color:#fff;text-decoration:none">
            <i class="ri-arrow-left-line me-1"></i>
        </a>
        <?= esc($school['schl_name'] ?? 'School') ?>
    </div>
    <div class="d-flex align-items-center gap-3">
        <a href="<?= base_url('parent/logout') ?>" class="logout-btn"><i class="ri-logout-box-line me-1"></i>Logout</a>
    </div>
</div>

<div class="pwrap">

    <!-- Student Profile Card -->
    <div class="profile-card">
        <div class="profile-avatar">
            <?php if(!empty($student['photo'])): ?>
                <img src="<?= base_url('uploads/students/'.$student['photo']) ?>" alt="">
            <?php else: ?><i class="ri-user-smile-line"></i><?php endif; ?>
        </div>
        <div>
            <p class="profile-name"><?= esc($student['student_name']) ?></p>
            <div class="profile-sub">
                <i class="ri-book-open-line me-1"></i><?= esc($student['class_name']) ?> &mdash; <?= esc($student['sec_name']) ?>
                &nbsp;&middot;&nbsp;<i class="ri-hashtag me-1"></i><?= esc($student['reg_num']) ?>
                &nbsp;&middot;&nbsp;<i class="ri-parent-line me-1"></i><?= esc($student['father_name'] ?? '') ?>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-0" id="childTabs" role="tablist" style="background:#fff;border-radius:.75rem .75rem 0 0;padding:.5rem 1rem 0;box-shadow:0 2px 8px rgba(0,0,0,.05)">
        <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabFee">
            <i class="ri-money-dollar-circle-line me-1"></i>Fees
        </button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabAtt">
            <i class="ri-calendar-check-line me-1"></i>Attendance
        </button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabExam">
            <i class="ri-file-list-3-line me-1"></i>Exams
        </button></li>
    </ul>

    <div class="tab-content" id="tabContent" style="background:#fff;border-radius:0 0 .75rem .75rem;box-shadow:0 2px 12px rgba(0,0,0,.06);padding:1.25rem">

        <!-- FEE TAB -->
        <div class="tab-pane fade show active" id="tabFee">
            <div id="feeContent"><div class="loading-overlay"><span class="spinner-border spinner-border-sm me-2"></span>Loading fee data...</div></div>
        </div>

        <!-- ATTENDANCE TAB -->
        <div class="tab-pane fade" id="tabAtt">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <strong>Monthly Attendance</strong>
                <div class="month-nav">
                    <label class="mb-0 text-muted small me-1">Month:</label>
                    <input type="month" id="attMonth" value="<?= date('Y-m') ?>">
                    <button class="btn btn-sm btn-outline-primary" id="loadAttBtn">Load</button>
                </div>
            </div>
            <div id="attContent"><div class="loading-overlay"><span class="spinner-border spinner-border-sm me-2"></span>Loading attendance...</div></div>
        </div>

        <!-- EXAMS TAB -->
        <div class="tab-pane fade" id="tabExam">
            <div id="examContent"><div class="loading-overlay"><span class="spinner-border spinner-border-sm me-2"></span>Loading exams...</div></div>
        </div>

    </div>
</div>

<script src="<?= base_url('assets/vendor/libs/jquery/jquery.js') ?>"></script>
<script src="<?= base_url('assets/vendor/libs/bootstrap/js/bootstrap.js') ?>"></script>
<script>
const STUDENT_ID = <?= (int)$student['student_id'] ?>;
const BASE = '<?= base_url() ?>';

// ── Load Fees on first load
loadFees();

// ── Load Attendance on tab open
$('[data-bs-target="#tabAtt"]').on('shown.bs.tab', function(){ loadAttendance(); });
$('#loadAttBtn').on('click', loadAttendance);

// ── Load Exams on tab open
$('[data-bs-target="#tabExam"]').on('shown.bs.tab', function(){ loadExams(); });

function loadFees(){
    $.get(BASE+'parent/child/'+STUDENT_ID+'/fees', function(res){
        if(!res.status){ $('#feeContent').html('<div class="alert alert-danger py-2">'+res.message+'</div>'); return; }
        const challans = res.challans;
        const out = res.total_outstanding;
        let html = '';

        // Summary
        html += '<div class="row g-3 mb-3">';
        html += '<div class="col-sm-4"><div class="text-center p-2 rounded" style="background:'+(out>0?'#ffeae9':'#e5f9ee')+'">';
        html += '<div style="font-size:1.4rem;font-weight:700;color:'+(out>0?'#ea5455':'#28c76f')+'">Rs. '+numFmt(out)+'</div>';
        html += '<div class="text-muted small">Total Outstanding</div></div></div>';
        html += '<div class="col-sm-4"><div class="text-center p-2 rounded" style="background:#f3f3f3">';
        const pending = challans.filter(c=>['Pending','Overdue','Partial'].includes(c.status)).length;
        html += '<div style="font-size:1.4rem;font-weight:700;color:#6c757d">'+pending+'</div>';
        html += '<div class="text-muted small">Unpaid Challans</div></div></div>';
        html += '<div class="col-sm-4"><div class="text-center p-2 rounded" style="background:#e8e8ff">';
        html += '<div style="font-size:1.4rem;font-weight:700;color:#696cff">'+challans.length+'</div>';
        html += '<div class="text-muted small">Total Challans</div></div></div>';
        html += '</div>';

        // Table
        if(challans.length === 0){
            html += '<p class="text-muted small text-center py-3">No fee challans found.</p>';
        } else {
            html += '<div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead class="table-light"><tr>';
            html += '<th>Challan No.</th><th>Month</th><th>Due Date</th><th class="text-end">Payable</th><th class="text-end">Received</th><th class="text-end">Balance</th><th>Status</th></tr></thead><tbody>';
            challans.forEach(function(ch){
                const bal = Math.max(0, parseFloat(ch.balance));
                const sMap = {Paid:'success',Pending:'warning',Partial:'info',Overdue:'danger',Cancelled:'secondary'};
                html += '<tr>';
                html += '<td><strong style="color:#696cff">'+ch.challan_number+'</strong></td>';
                html += '<td>'+ch.month+'</td>';
                html += '<td>'+ch.due_date+'</td>';
                html += '<td class="text-end">Rs. '+numFmt(ch.net_payable)+'</td>';
                html += '<td class="text-end" style="color:#28c76f">Rs. '+numFmt(ch.received)+'</td>';
                html += '<td class="text-end" style="color:'+(bal>0?'#ea5455':'#28c76f')+'">'+( bal>0 ? 'Rs. '+numFmt(bal) : '&#10003; Paid')+'</td>';
                html += '<td><span class="badge bg-'+sMap[ch.status]+' badge-status">'+ch.status+'</span></td>';
                html += '</tr>';
            });
            html += '</tbody></table></div>';
        }
        $('#feeContent').html(html);
    }).fail(function(){ $('#feeContent').html('<div class="alert alert-danger py-2">Failed to load fee data.</div>'); });
}

function loadAttendance(){
    const month = $('#attMonth').val() || '<?= date('Y-m') ?>';
    $('#attContent').html('<div class="loading-overlay"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</div>');
    $.get(BASE+'parent/child/'+STUDENT_ID+'/attendance', {month: month}, function(res){
        if(!res.status){ $('#attContent').html('<div class="alert alert-danger py-2">'+res.message+'</div>'); return; }
        const sum = res.summary;
        const recs = res.records;

        let html = '<div class="row g-2 mb-3">';
        const stats = [
            {label:'Present', key:'Present', color:'#28c76f', bg:'#e5f9ee'},
            {label:'Absent',  key:'Absent',  color:'#ea5455', bg:'#ffeae9'},
            {label:'Late',    key:'Late',    color:'#ff9f43', bg:'#fff5e0'},
            {label:'Leave',   key:'Leave',   color:'#696cff', bg:'#e8e8ff'},
        ];
        stats.forEach(function(s){
            html += '<div class="col-6 col-sm-3"><div class="text-center p-2 rounded" style="background:'+s.bg+'">';
            html += '<div style="font-size:1.3rem;font-weight:700;color:'+s.color+'">'+(sum[s.key]||0)+'</div>';
            html += '<div class="text-muted small">'+s.label+'</div></div></div>';
        });
        html += '</div>';

        if(recs.length === 0){
            html += '<p class="text-muted small text-center py-2">No attendance records found for '+month+'.</p>';
        } else {
            html += '<div class="table-responsive"><table class="table table-sm mb-0"><thead class="table-light"><tr><th>Date</th><th>Day</th><th>Status</th><th>Remarks</th></tr></thead><tbody>';
            const days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
            const sMap = {Present:'success',Absent:'danger',Late:'warning',Leave:'primary','Half Day':'info'};
            recs.forEach(function(r){
                const d = new Date(r.att_date);
                html += '<tr><td>'+r.att_date+'</td><td class="text-muted">'+days[d.getDay()]+'</td>';
                html += '<td><span class="badge bg-'+(sMap[r.att_status]||'secondary')+'">'+r.att_status+'</span></td>';
                html += '<td class="text-muted small">'+(r.remarks||'—')+'</td></tr>';
            });
            html += '</tbody></table></div>';
        }
        $('#attContent').html(html);
    }).fail(function(){ $('#attContent').html('<div class="alert alert-danger py-2">Failed to load attendance.</div>'); });
}

function loadExams(){
    $('#examContent').html('<div class="loading-overlay"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</div>');
    $.get(BASE+'parent/child/'+STUDENT_ID+'/exams', function(res){
        if(!res.status){ $('#examContent').html('<div class="alert alert-danger py-2">'+res.message+'</div>'); return; }
        const exams = res.exams;
        if(exams.length === 0){
            $('#examContent').html('<p class="text-muted small text-center py-3">No upcoming exams scheduled.</p>');
            return;
        }
        let html = '<div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead class="table-light"><tr>';
        html += '<th>Date</th><th>Subject</th><th>Exam</th><th>Time</th><th>Total Marks</th><th>Passing</th></tr></thead><tbody>';
        exams.forEach(function(e){
            html += '<tr><td><strong>'+e.exam_date+'</strong></td><td>'+e.sub_name+'</td><td class="text-muted">'+e.exam_title+'</td>';
            html += '<td class="text-muted small">'+(e.start_time?e.start_time+'–'+e.end_time:'—')+'</td>';
            html += '<td>'+e.total_marks+'</td><td style="color:#28c76f">'+e.passing_marks+'</td></tr>';
        });
        html += '</tbody></table></div>';
        $('#examContent').html(html);
    }).fail(function(){ $('#examContent').html('<div class="alert alert-danger py-2">Failed to load exams.</div>'); });
}

function numFmt(n){ return parseFloat(n||0).toLocaleString('en-PK',{maximumFractionDigits:0}); }
</script>
</body>
</html>