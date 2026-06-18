<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header">
            <h5 class="fw-bold mb-0">View Exam Results</h5>
            <small class="text-muted">Calculate and view results. If empty, click Calculate first.</small>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Exam <span class="text-danger">*</span></label>
                    <select id="rExam" class="form-select">
                        <option value="">-- Select Exam --</option>
                        <?php foreach ($exams as $e): ?>
                        <option value="<?= $e['exam_id'] ?>"><?= esc($e['exam_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Class</label>
                    <select id="rClass" class="form-select">
                        <option value="">-- Class --</option>
                        <?php
                        $grouped = [];
                        foreach ($ActiveClasses as $rr) $grouped[$rr['class_id']]['name'] = $rr['class_name'];
                        foreach ($grouped as $cId => $cc): ?>
                        <option value="<?= $cId ?>"><?= esc($cc['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Section</label>
                    <select id="rSection" class="form-select" disabled>
                        <option value="">-- Section --</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill" id="btnLoad" disabled>
                        <i class="ti tabler-search me-1"></i>Load
                    </button>
                    <button class="btn btn-warning" id="btnCalc" disabled title="Calculate">
                        <i class="ti tabler-calculator"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-3 mb-4" id="summary"></div>
    <div id="tableCard" class="card" style="display:none;border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h6 class="fw-bold mb-0" id="tableTitle">Results</h6>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-success" id="btnPublish"><i class="ti tabler-send me-1"></i>Publish</button>
                <a id="btnPrint" href="#" target="_blank" class="btn btn-sm btn-label-primary"><i class="ti tabler-printer me-1"></i>Print Report Cards</a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th>Pos.</th><th>Roll</th><th>Student</th><th>Obtained</th><th>Total</th><th>%</th><th>Grade</th><th>Status</th><th>Card</th></tr>
                    </thead>
                    <tbody id="tbody"></tbody>
                </table>
            </div>
        </div>
    </div>
    <div id="emptyMsg" class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body text-center py-5 text-muted">
            <i class="ti tabler-chart-bar" style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>
            Select exam and class, then click Load. Use Calculate if results are empty.
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
<script <?= csp_script_nonce() ?>>
const BASE=BASE_URL,csrfN=CSRF_NAME;
let csrfH=typeof CSRF_HASH!=='undefined'?CSRF_HASH:CSRF_TOKEN;
function csrf(){const d={};d[csrfN]=csrfH;return d;}
const secs={};
<?php foreach ($ActiveClasses as $rr): ?>
if(!secs[<?= $rr['class_id'] ?>])secs[<?= $rr['class_id'] ?>]=[];
secs[<?= $rr['class_id'] ?>].push({id:<?= $rr['section_id'] ?>,name:'<?= esc($rr['sec_name']) ?>'});
<?php endforeach ?>
document.addEventListener('DOMContentLoaded',function(){
    document.getElementById('rClass').addEventListener('change',function(){
        const s=document.getElementById('rSection');
        s.innerHTML='<option value="">-- Section --</option>';
        if(!this.value){s.disabled=true;return;}
        (secs[this.value]||[]).forEach(x=>s.insertAdjacentHTML('beforeend',`<option value="${x.id}">${x.name}</option>`));
        s.disabled=false;chk();
    });
    ['rExam','rSection'].forEach(id=>document.getElementById(id).addEventListener('change',chk));
    document.getElementById('btnLoad').addEventListener('click',load);
    document.getElementById('btnCalc').addEventListener('click',calc);
    document.getElementById('btnPublish').addEventListener('click',publish);
});
function chk(){
    const ok=document.getElementById('rExam').value&&document.getElementById('rClass').value&&document.getElementById('rSection').value;
    document.getElementById('btnLoad').disabled=!ok;
    document.getElementById('btnCalc').disabled=!ok;
}
function load(){
    const ei=document.getElementById('rExam').value,
          ci=document.getElementById('rClass').value,
          si=document.getElementById('rSection').value,
          en=document.getElementById('rExam').selectedOptions[0]?.text,
          cn=document.getElementById('rClass').selectedOptions[0]?.text,
          sn=document.getElementById('rSection').selectedOptions[0]?.text;
    document.getElementById('btnPrint').href=`${BASE}mws-report-cards/class/${ei}/${ci}/${si}`;
    $.ajax({url:BASE+'mws-view-results/get',data:{exam_id:ei,class_id:ci,section_id:si},headers:{'X-Requested-With':'XMLHttpRequest'},
        success:r=>{
            if(!r.status||!r.results?.length){
                document.getElementById('tableCard').style.display='none';
                document.getElementById('emptyMsg').style.display='';
                document.getElementById('summary').innerHTML='<div class="col-12"><div class="alert alert-warning">No results found. Click Calculate first.</div></div>';
                return;
            }
            document.getElementById('tableCard').style.display='';
            document.getElementById('emptyMsg').style.display='none';
            document.getElementById('tableTitle').textContent=`${en} — ${cn} (${sn})`;
            const total=r.results.length,
                  passed=r.results.filter(x=>x.status==='Pass').length,
                  failed=r.results.filter(x=>x.status==='Fail').length,
                  top=Math.max(...r.results.map(x=>parseFloat(x.percentage||0)));
            document.getElementById('summary').innerHTML=[
                {l:'Total',v:total,c:'#696cff'},{l:'Passed',v:passed,c:'#28c76f'},
                {l:'Failed',v:failed,c:'#ea5455'},{l:'Top',v:top+'%',c:'#ff9f43'}
            ].map(p=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;"><span style="font-size:1.1rem;font-weight:700;color:${p.c};">${p.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${p.l}</span></div></div>`).join('');
            document.getElementById('tbody').innerHTML=r.results.map(res=>{
                const isPassed = res.status==='Pass';
                const pct = parseFloat(res.percentage||0);
                const gradeBadge = pct>=80?'success':pct>=50?'warning':'danger';
                return `
                <tr style="${isPassed?'border-left:3px solid #28c76f':'border-left:3px solid #ea5455'}">
                    <td class="fw-bold text-primary">${res.position?'#'+res.position:'–'}</td>
                    <td>${res.roll_num||'–'}</td>
                    <td class="fw-semibold">${res.student_name}</td>
                    <td class="fw-bold text-primary">${res.total_obtained||0}</td>
                    <td>${res.total_marks||0}</td>
                    <td class="fw-bold">${pct}%</td>
                    <td><span class="badge bg-label-${gradeBadge}">${res.grade||'–'}</span></td>
                    <td style="font-size:.72rem;font-weight:700;color:${isPassed?'#28c76f':'#ea5455'};">${res.status||'–'}</td>
                    <td><a href="${BASE}mws-report-cards/print/${ei}/${res.student_id}" target="_blank" class="btn btn-sm btn-icon btn-text-primary rounded-pill"><i class="ti tabler-file-text"></i></a></td>
                </tr>`;
            }).join('');
        }
    });
}
function calc(){
    const ei=document.getElementById('rExam').value,ci=document.getElementById('rClass').value,si=document.getElementById('rSection').value;
    Swal.fire({title:'Calculate Results?',text:'Process marks and calculate positions.',icon:'question',showCancelButton:true,confirmButtonColor:'#ff9f43',confirmButtonText:'Calculate',showLoaderOnConfirm:true,
        preConfirm:()=>$.ajax({url:BASE+'mws-view-results/calculate',type:'POST',data:Object.assign({exam_id:ei,class_id:ci,section_id:si},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r).catch(()=>Swal.showValidationMessage('Error')),
        allowOutsideClick:()=>!Swal.isLoading()
    }).then(result=>{if(result.isConfirmed&&result.value?.status){Swal.fire({icon:'success',title:'Done!',text:result.value.message,timer:2000,showConfirmButton:false});load();}});
}
function publish(){
    const ei=document.getElementById('rExam').value,ci=document.getElementById('rClass').value,si=document.getElementById('rSection').value;
    Swal.fire({title:'Publish Results?',icon:'question',showCancelButton:true,confirmButtonColor:'#28c76f'})
        .then(r=>{if(!r.isConfirmed)return;$.ajax({url:BASE+'mws-view-results/publish',type:'POST',data:Object.assign({exam_id:ei,class_id:ci,section_id:si},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.status)Swal.fire({icon:'success',timer:1500,showConfirmButton:false});else Swal.fire('Error',r.message,'error');}});});
}
</script>
<?= $this->endSection() ?>