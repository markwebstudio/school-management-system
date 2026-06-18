<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/apex-charts/apex-charts.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div><h5 class="fw-bold mb-1">HR Reports</h5><small class="text-muted">Staff, attendance, payroll and leave analytics</small></div>
        <div class="d-flex gap-2 align-items-center">
            <input type="month" id="hrMonth" class="form-control form-control-sm" value="<?= $currentMonth ?>">
            <button class="btn btn-primary btn-sm" id="btnLoad"><i class="ti tabler-search me-1"></i>Load</button>
        </div>
    </div>
    <div class="row g-3 mb-4" id="hrKPI"></div>
    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Staff by Department</h6></div>
                <div class="card-body"><div id="deptChart" style="height:260px;"></div></div>
            </div>
        </div>
        <div class="col-xl-3">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Gender</h6></div>
                <div class="card-body"><div id="genderChart" style="height:260px;"></div></div>
            </div>
        </div>
        <div class="col-xl-3">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Leave Types</h6></div>
                <div class="card-body"><div id="leaveChart" style="height:260px;"></div></div>
            </div>
        </div>
    </div>
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header"><h6 class="fw-bold mb-0">Monthly Attendance Summary</h6></div>
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height:320px;overflow-y:auto;">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light" style="position:sticky;top:0;"><tr><th>Employee</th><th>Dept</th><th>Present</th><th>Absent</th><th>Late</th><th>Leave</th><th>Rate</th></tr></thead>
                    <tbody id="attTbody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('footerscripts') ?>
<script src="<?= base_url('public/assets/libs/apex-charts/apexcharts.js') ?>"></script>
<script <?= csp_script_nonce() ?>>
const BASE=BASE_URL;let charts={};
function bc(id,opts){if(charts[id])charts[id].destroy();charts[id]=new ApexCharts(document.getElementById(id),opts);charts[id].render();}
document.addEventListener('DOMContentLoaded',function(){load();document.getElementById('btnLoad').addEventListener('click',load);});
function load(){
    const month=document.getElementById('hrMonth').value;
    $.ajax({url:BASE+'mws-reports-hr/data?month='+month,headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.status)return;
        const py=r.payroll||{};
        document.getElementById('hrKPI').innerHTML=[
            {l:'Total Staff',v:py.total_staff||'—',c:'#696cff'},{l:'Paid Salaries',v:py.paid||'—',c:'#28c76f'},
            {l:'Gross Payroll',v:'Rs.'+(py.total_gross?Math.round(py.total_gross).toLocaleString():'0'),c:'#ff9f43'},
            {l:'Net Payroll',v:'Rs.'+(py.total_net?Math.round(py.total_net).toLocaleString():'0'),c:'#696cff'}
        ].map(p=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;"><span style="font-size:1rem;font-weight:700;color:${p.c};">${p.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${p.l}</span></div></div>`).join('');
        const bd=r.by_dept||[];
        bc('deptChart',{chart:{type:'bar',height:260,toolbar:{show:false}},series:[{name:'Active',data:bd.map(d=>parseInt(d.active||0))}],xaxis:{categories:bd.map(d=>d.dept_name),labels:{style:{fontSize:'10px'}}},colors:['#28c76f'],plotOptions:{bar:{borderRadius:4,columnWidth:'50%',horizontal:false}},grid:{borderColor:'#f0f0f8'}});
        const bg=r.by_gender||[];bc('genderChart',{chart:{type:'donut',height:260},series:bg.map(g=>parseInt(g.count)),labels:bg.map(g=>g.gender),colors:['#696cff','#ff9f43'],legend:{position:'bottom'},plotOptions:{pie:{donut:{size:'65%'}}}});
        const ls=r.leave_stats||[];bc('leaveChart',{chart:{type:'bar',height:260,toolbar:{show:false},stacked:false},series:[{name:'Approved Days',data:ls.map(l=>parseInt(l.approved_days||0))}],xaxis:{categories:ls.map(l=>l.leave_name),labels:{style:{fontSize:'10px'}}},colors:['#00cfe8'],plotOptions:{bar:{borderRadius:4,columnWidth:'50%',horizontal:true}},grid:{borderColor:'#f0f0f8'}});
        const at=r.att_summary||[];
        document.getElementById('attTbody').innerHTML=at.map(s=>{const total=parseInt(s.present||0)+parseInt(s.absent||0)+parseInt(s.late||0)+parseInt(s.on_leave||0);const rate=total>0?Math.round(parseInt(s.present||0)/total*100):0;return`<tr><td><div class="fw-semibold" style="font-size:.82rem;">${s.full_name}</div><div class="text-muted" style="font-size:.7rem;">${s.emp_num}</div></td><td style="font-size:.78rem;">${s.dept_name||'—'}</td><td style="color:#28c76f;font-weight:700;">${s.present}</td><td style="color:#ea5455;">${s.absent}</td><td style="color:#ff9f43;">${s.late}</td><td style="color:#00cfe8;">${s.on_leave}</td><td><div style="background:#f0f0f0;border-radius:8px;height:8px;overflow:hidden;"><div style="background:${rate>=90?'#28c76f':rate>=70?'#ff9f43':'#ea5455'};width:${rate}%;height:100%;"></div></div><span style="font-size:.7rem;">${rate}%</span></td></tr>`;}).join('');
    }});
}
</script>
<?= $this->endSection() ?>