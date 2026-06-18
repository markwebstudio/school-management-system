<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/apex-charts/apex-charts.css') ?>">
<style>
.kpi-card{border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);padding:18px 20px;display:flex;align-items:center;gap:16px;background:#fff;}
.kpi-icon{width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0;}
.kpi-val{font-size:1.5rem;font-weight:800;line-height:1;}
.kpi-lbl{font-size:.72rem;color:#8892a4;margin-top:3px;}
.rpt-card{border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);}
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div><h5 class="fw-bold mb-1">Reports & Analytics</h5><small class="text-muted">Live overview — all modules</small></div>
        <button class="btn btn-label-primary btn-sm" id="btnRefresh"><i class="ti tabler-refresh me-1"></i>Refresh</button>
    </div>
    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <?php foreach([
            ['id'=>'kpi_students','label'=>'Active Students','color'=>'#696cff','icon'=>'tabler-users'],
            ['id'=>'kpi_collected','label'=>'Fee Collected','color'=>'#28c76f','icon'=>'tabler-cash'],
            ['id'=>'kpi_pending','label'=>'Pending Challans','color'=>'#ff9f43','icon'=>'tabler-clock'],
            ['id'=>'kpi_staff','label'=>'Active Staff','color'=>'#00cfe8','icon'=>'tabler-briefcase'],
            ['id'=>'kpi_present','label'=>'Staff Present Today','color'=>'#28c76f','icon'=>'tabler-user-check'],
            ['id'=>'kpi_new','label'=>'New Today','color'=>'#ea5455','icon'=>'tabler-user-plus'],
        ] as $k): ?>
        <div class="col-xl-2 col-md-4 col-6">
            <div class="kpi-card">
                <div class="kpi-icon" style="background:<?=$k['color']?>15;"><i class="ti <?=$k['icon']?>" style="color:<?=$k['color']?>;font-size:1.3rem;"></i></div>
                <div><div class="kpi-val" id="<?=$k['id']?>" style="color:<?=$k['color']?>;">—</div><div class="kpi-lbl"><?=$k['label']?></div></div>
            </div>
        </div>
        <?php endforeach ?>
    </div>
    <!-- Charts Row 1 -->
    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card rpt-card">
                <div class="card-header"><h6 class="fw-bold mb-0">Fee Collection — Last 12 Months</h6></div>
                <div class="card-body"><div id="feeChart" style="height:260px;"></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card rpt-card h-100">
                <div class="card-header"><h6 class="fw-bold mb-0">Student Gender</h6></div>
                <div class="card-body d-flex align-items-center"><div id="genderChart" style="height:220px;width:100%;"></div></div>
            </div>
        </div>
    </div>
    <!-- Charts Row 2 -->
    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card rpt-card">
                <div class="card-header"><h6 class="fw-bold mb-0">Class-wise Enrollment</h6></div>
                <div class="card-body"><div id="classChart" style="height:260px;"></div></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card rpt-card">
                <div class="card-header"><h6 class="fw-bold mb-0">Staff Attendance Today</h6></div>
                <div class="card-body d-flex align-items-center"><div id="staffAttChart" style="height:220px;width:100%;"></div></div>
            </div>
        </div>
    </div>
    <!-- Recent Fees -->
    <div class="card rpt-card">
        <div class="card-header"><h6 class="fw-bold mb-0">Recent Fee Payments</h6></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>Student</th><th>Class</th><th>Amount</th><th>Mode</th><th>Date</th></tr></thead>
                    <tbody id="recentFeesTbody"><tr><td colspan="5" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('footerscripts') ?>
<script src="<?= base_url('public/assets/libs/apex-charts/apexcharts.js') ?>"></script>
<script <?= csp_script_nonce() ?>>
const BASE=BASE_URL;
let charts={};
document.addEventListener('DOMContentLoaded',function(){
    load();
    document.getElementById('btnRefresh').addEventListener('click',load);
});
function load(){
    $.ajax({url:BASE+'mws-reports-dashboard/data',headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.status)return;
        const s=r.students,f=r.fees,st=r.staff,ta=r.today_att;
        document.getElementById('kpi_students').textContent=s?.active?.toLocaleString()||'0';
        document.getElementById('kpi_collected').textContent='Rs.'+Math.round(f?.total_collected||0).toLocaleString();
        document.getElementById('kpi_pending').textContent=(f?.pending||0)+' challans';
        document.getElementById('kpi_staff').textContent=st?.active||'0';
        document.getElementById('kpi_present').textContent=ta?.present||'0';
        document.getElementById('kpi_new').textContent=s?.today_new||'0';
        // Fee chart
        const mf=r.monthly_fees||[];const labs=[...new Set(mf.map(m=>m.month_label))];
        const coll=labs.map(l=>mf.filter(m=>m.month_label===l).reduce((a,b)=>a+parseFloat(b.collected||0),0));
        buildChart('feeChart',{chart:{type:'area',height:260,toolbar:{show:false}},series:[{name:'Collected',data:coll}],xaxis:{categories:labs,labels:{style:{fontSize:'11px'}}},yaxis:{labels:{formatter:v=>'Rs.'+Math.round(v/1000)+'k'}},colors:['#28c76f'],fill:{type:'gradient',gradient:{opacityFrom:.45,opacityTo:.05}},stroke:{curve:'smooth',width:2},tooltip:{y:{formatter:v=>'Rs.'+Math.round(v).toLocaleString()}},grid:{borderColor:'#f0f0f8'}});
        // Gender
        const cd=r.class_distrib||[];const boys=cd.reduce((a,c)=>a+parseInt(c.boys||0),0),girls=cd.reduce((a,c)=>a+parseInt(c.girls||0),0);
        buildChart('genderChart',{chart:{type:'donut',height:220},series:[boys,girls],labels:['Boys','Girls'],colors:['#696cff','#ff9f43'],legend:{position:'bottom'},plotOptions:{pie:{donut:{size:'65%'}}}});
        // Class
        buildChart('classChart',{chart:{type:'bar',height:260,toolbar:{show:false},stacked:true},series:[{name:'Boys',data:cd.map(c=>parseInt(c.boys||0))},{name:'Girls',data:cd.map(c=>parseInt(c.girls||0))}],xaxis:{categories:cd.map(c=>c.class_name),labels:{style:{fontSize:'11px'}}},colors:['#696cff','#ff9f43'],plotOptions:{bar:{borderRadius:4,columnWidth:'55%'}},grid:{borderColor:'#f0f0f8'},legend:{position:'top'}});
        // Staff att
        const pC=parseInt(ta?.present||0),aC=parseInt(ta?.absent||0),uC=Math.max(0,parseInt(st?.active||0)-pC-aC);
        buildChart('staffAttChart',{chart:{type:'donut',height:220},series:[pC,aC,uC],labels:['Present','Absent','Not Marked'],colors:['#28c76f','#ea5455','#8892a4'],legend:{position:'bottom'},plotOptions:{pie:{donut:{size:'65%'}}}});
        // Recent fees table
        const rf=r.recent_fees||[];
        document.getElementById('recentFeesTbody').innerHTML=rf.length?rf.map(p=>`<tr><td><div class="fw-semibold" style="font-size:.82rem;">${p.student_name}</div><div class="text-muted" style="font-size:.7rem;">${p.reg_num}</div></td><td style="font-size:.8rem;">${p.class_name||'—'}</td><td class="fw-bold text-success">Rs.${parseFloat(p.amount_paid||0).toLocaleString()}</td><td><span class="badge bg-label-info" style="font-size:.68rem;">${p.payment_mode||'—'}</span></td><td style="font-size:.78rem;color:#8892a4;">${p.paid_date||'—'}</td></tr>`).join(''):'<tr><td colspan="5" class="text-center text-muted py-3">No recent payments.</td></tr>';
    }});
}
function buildChart(id,opts){if(charts[id]){charts[id].destroy();}charts[id]=new ApexCharts(document.getElementById(id),opts);charts[id].render();}
</script>
<?= $this->endSection() ?>