<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/apex-charts/apex-charts.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4"><h5 class="fw-bold mb-1">Student Reports</h5><small class="text-muted">Enrollment, admissions, demographics and trends</small></div>
    <!-- Summary Cards -->
    <div class="row g-3 mb-4" id="stuSummary"></div>
    <!-- Charts Row 1 -->
    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Class-wise Enrollment</h6></div>
                <div class="card-body"><div id="enrollChart" style="height:280px;"></div></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Age Group Distribution</h6></div>
                <div class="card-body"><div id="ageChart" style="height:280px;"></div></div>
            </div>
        </div>
    </div>
    <!-- Charts Row 2 -->
    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Monthly New Admissions</h6></div>
                <div class="card-body"><div id="admChart" style="height:220px;"></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Religion</h6></div>
                <div class="card-body"><div id="relChart" style="height:220px;"></div></div>
            </div>
        </div>
    </div>
    <!-- Enrollment Table -->
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header"><h6 class="fw-bold mb-0">Class-wise Enrollment Detail</h6></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Class</th><th>Boys</th><th>Girls</th><th>Active</th><th>Withdrawn</th><th>% Girls</th></tr></thead>
                    <tbody id="stuTbody"><tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr></tbody>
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
function buildChart(id,opts){if(charts[id])charts[id].destroy();charts[id]=new ApexCharts(document.getElementById(id),opts);charts[id].render();}
document.addEventListener('DOMContentLoaded',function(){
    $.ajax({url:BASE+'mws-reports-students/data',headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.status)return;
        const en=r.enrollment||[],ad=r.admissions||[];
        const total=en.reduce((a,c)=>a+parseInt(c.active||0),0),boys=en.reduce((a,c)=>a+parseInt(c.boys||0),0),girls=en.reduce((a,c)=>a+parseInt(c.girls||0),0);
        document.getElementById('stuSummary').innerHTML=[
            {l:'Total Active',v:total,c:'#696cff'},{l:'Boys',v:boys,c:'#696cff'},{l:'Girls',v:girls,c:'#ff9f43'},
            {l:'New This Month',v:ad.length?ad[ad.length-1]?.count||0:0,c:'#28c76f'}
        ].map(p=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;"><span style="font-size:1.1rem;font-weight:700;color:${p.c};">${p.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${p.l}</span></div></div>`).join('');
        // Enrollment bar chart
        buildChart('enrollChart',{chart:{type:'bar',height:280,toolbar:{show:false}},series:[{name:'Boys',data:en.map(c=>parseInt(c.boys||0))},{name:'Girls',data:en.map(c=>parseInt(c.girls||0))}],xaxis:{categories:en.map(c=>c.class_name),labels:{style:{fontSize:'11px'}}},colors:['#696cff','#ff9f43'],plotOptions:{bar:{borderRadius:4,columnWidth:'55%',grouped:true}},grid:{borderColor:'#f0f0f8'},legend:{position:'top'}});
        // Age donut
        const ag=r.age_distrib||[];
        buildChart('ageChart',{chart:{type:'donut',height:280},series:ag.map(a=>parseInt(a.count)),labels:ag.map(a=>a.age_group),colors:['#696cff','#28c76f','#ff9f43','#00cfe8','#ea5455','#8892a4'],legend:{position:'bottom'},plotOptions:{pie:{donut:{size:'60%'}}}});
        // Admissions area
        buildChart('admChart',{chart:{type:'area',height:220,toolbar:{show:false}},series:[{name:'Admissions',data:ad.map(a=>parseInt(a.count))}],xaxis:{categories:ad.map(a=>a.month_label),labels:{style:{fontSize:'10px'}}},colors:['#696cff'],fill:{type:'gradient',gradient:{opacityFrom:.4,opacityTo:.05}},stroke:{curve:'smooth',width:2},grid:{borderColor:'#f0f0f8'}});
        // Religion pie
        const rl=r.religion||[];
        buildChart('relChart',{chart:{type:'pie',height:220},series:rl.map(a=>parseInt(a.count)),labels:rl.map(a=>a.religion),colors:['#28c76f','#696cff','#ff9f43','#00cfe8','#ea5455'],legend:{position:'bottom'}});
        // Table
        document.getElementById('stuTbody').innerHTML=en.map((c,i)=>{const girlPct=c.active>0?Math.round(c.girls/c.active*100):0;return`<tr><td>${i+1}</td><td class="fw-semibold">${c.class_name}</td><td style="color:#696cff;font-weight:700;">${c.boys}</td><td style="color:#ff9f43;font-weight:700;">${c.girls}</td><td style="color:#28c76f;font-weight:700;">${c.active}</td><td style="color:#ea5455;">${c.withdrawn}</td><td><div style="background:#f0f0f0;border-radius:8px;height:8px;overflow:hidden;"><div style="background:#ff9f43;width:${girlPct}%;height:100%;"></div></div><span style="font-size:.7rem;">${girlPct}%</span></td></tr>`;}).join('');
    }});
});
</script>
<?= $this->endSection() ?>