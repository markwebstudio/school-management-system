<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/apex-charts/apex-charts.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div><h5 class="fw-bold mb-1">Exam Reports</h5><small class="text-muted">Results, pass/fail rates, subject averages, top performers</small></div>
        <div class="d-flex gap-2 align-items-end">
            <div>
                <label class="form-label fw-semibold mb-1" style="font-size:.76rem;">Exam</label>
                <select id="selExam" class="form-select form-select-sm">
                    <option value="">-- Select Exam --</option>
                    <?php foreach($exams as $e):?><option value="<?=$e['exam_id']?>"><?=esc($e['exam_name'])?></option><?php endforeach?>
                </select>
            </div>
            <button class="btn btn-primary btn-sm" id="btnLoad" disabled><i class="ti tabler-search me-1"></i>Load</button>
        </div>
    </div>
    <!-- KPI -->
    <div class="row g-3 mb-4" id="examKPI"></div>
    <!-- Charts -->
    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Class-wise Pass / Fail</h6></div>
                <div class="card-body"><div id="passfailChart" style="height:280px;"></div></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Grade Distribution</h6></div>
                <div class="card-body"><div id="gradeChart" style="height:280px;"></div></div>
            </div>
        </div>
    </div>
    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Subject-wise Average %</h6></div>
                <div class="card-body"><div id="subjectChart" style="height:260px;"></div></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">🏆 Top 10 Students</h6></div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height:280px;overflow-y:auto;">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light" style="position:sticky;top:0;"><tr><th>Pos</th><th>Student</th><th>Class</th><th>%</th><th>Grade</th></tr></thead>
                            <tbody id="topTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Class Detail Table -->
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header"><h6 class="fw-bold mb-0">Class-wise Result Summary</h6></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>Class</th><th>Section</th><th>Total</th><th>Passed</th><th>Failed</th><th>Pass Rate</th><th>Avg %</th><th>Top %</th></tr></thead>
                    <tbody id="classTbody"><tr><td colspan="8" class="text-center py-5 text-muted"><i class="ti tabler-chart-bar" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:8px;"></i>Select an exam and click Load.</td></tr></tbody>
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
document.addEventListener('DOMContentLoaded',function(){
    document.getElementById('selExam').addEventListener('change',function(){document.getElementById('btnLoad').disabled=!this.value;});
    document.getElementById('btnLoad').addEventListener('click',load);
});
function load(){
    const examId=document.getElementById('selExam').value;if(!examId)return;
    $.ajax({url:BASE+'mws-reports-exams/data?exam_id='+examId,headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.status){Swal.fire('Error',r.message,'error');return;}
        const cs=r.class_summary||[];
        const totalStudents=cs.reduce((a,c)=>a+parseInt(c.total||0),0);
        const totalPassed=cs.reduce((a,c)=>a+parseInt(c.passed||0),0);
        const avgPct=cs.length?Math.round(cs.reduce((a,c)=>a+parseFloat(c.avg_pct||0),0)/cs.length):0;
        const passRate=totalStudents>0?Math.round(totalPassed/totalStudents*100):0;
        document.getElementById('examKPI').innerHTML=[
            {l:'Total Students',v:totalStudents,c:'#696cff'},{l:'Passed',v:totalPassed,c:'#28c76f'},
            {l:'Failed',v:totalStudents-totalPassed,c:'#ea5455'},{l:'Pass Rate',v:passRate+'%',c:'#ff9f43'},{l:'Avg Score',v:avgPct+'%',c:'#00cfe8'}
        ].map(p=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;"><span style="font-size:1rem;font-weight:700;color:${p.c};">${p.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${p.l}</span></div></div>`).join('');
        bc('passfailChart',{chart:{type:'bar',height:280,toolbar:{show:false}},series:[{name:'Passed',data:cs.map(c=>parseInt(c.passed||0))},{name:'Failed',data:cs.map(c=>parseInt(c.failed||0))}],xaxis:{categories:cs.map(c=>c.class_name+(c.sec_name?' ('+c.sec_name+')':'')),labels:{style:{fontSize:'10px'}}},colors:['#28c76f','#ea5455'],plotOptions:{bar:{borderRadius:3,columnWidth:'55%',grouped:true}},grid:{borderColor:'#f0f0f8'},legend:{position:'top'}});
        const gd=r.grades||[];bc('gradeChart',{chart:{type:'pie',height:280},series:gd.map(g=>parseInt(g.count)),labels:gd.map(g=>g.grade),colors:['#28c76f','#696cff','#00cfe8','#ff9f43','#ea5455','#8892a4'],legend:{position:'bottom'}});
        const sa=r.subject_avg||[];bc('subjectChart',{chart:{type:'bar',height:260,toolbar:{show:false}},series:[{name:'Avg %',data:sa.map(s=>parseFloat(s.avg_pct||0))}],xaxis:{categories:sa.map(s=>s.subject_name),labels:{style:{fontSize:'10px'}}},yaxis:{max:100,labels:{formatter:v=>v+'%'}},colors:['#696cff'],plotOptions:{bar:{borderRadius:4,columnWidth:'50%',horizontal:true}},grid:{borderColor:'#f0f0f8'}});
        const ts=r.top_students||[];document.getElementById('topTbody').innerHTML=ts.map((s,i)=>`<tr><td class="fw-bold" style="color:#ff9f43;">${s.position?'#'+s.position:i+1}</td><td><div class="fw-semibold" style="font-size:.82rem;">${s.student_name}</div><div class="text-muted" style="font-size:.7rem;">${s.reg_num}</div></td><td style="font-size:.78rem;">${s.class_name||''}${s.sec_name?' ('+s.sec_name+')':''}</td><td class="fw-bold text-primary">${s.percentage}%</td><td><span class="badge bg-label-success" style="font-size:.68rem;">${s.grade||'—'}</span></td></tr>`).join('');
        document.getElementById('classTbody').innerHTML=cs.map(c=>{const pr=c.total>0?Math.round(c.passed/c.total*100):0;return`<tr><td class="fw-semibold">${c.class_name}</td><td>${c.sec_name||'—'}</td><td>${c.total}</td><td style="color:#28c76f;font-weight:700;">${c.passed}</td><td style="color:#ea5455;">${c.failed}</td><td><div style="background:#f0f0f0;border-radius:8px;height:8px;overflow:hidden;"><div style="background:${pr>=80?'#28c76f':pr>=50?'#ff9f43':'#ea5455'};width:${pr}%;height:100%;"></div></div><span style="font-size:.7rem;">${pr}%</span></td><td class="fw-bold text-primary">${c.avg_pct}%</td><td>${c.top_pct}%</td></tr>`;}).join('');
    }});
}
</script>
<?= $this->endSection() ?>