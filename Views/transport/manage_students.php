<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div><h5 class="fw-bold mb-1">Student Transport</h5><small class="text-muted">Assign students to transport routes</small></div>
        <button class="btn btn-primary" id="btnAssign"><i class="ti tabler-plus me-1"></i>Assign Student</button>
    </div>
    <!-- Filters -->
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Route</label>
                    <select id="fRoute" class="form-select"><option value="">All Routes</option>
                        <?php foreach($routes as $r):?><option value="<?=$r['route_id']?>"><?=esc($r['route_name'])?></option><?php endforeach?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Class</label>
                    <select id="fClass" class="form-select"><option value="">All Classes</option>
                        <?php $g=[];foreach($ActiveClasses as $r)$g[$r['class_id']]=$r['class_name'];foreach($g as $id=>$n):?><option value="<?=$id?>"><?=esc($n)?></option><?php endforeach?>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-primary" id="btnLoad"><i class="ti tabler-search me-1"></i>Load</button></div>
            </div>
        </div>
    </div>
    <div class="row g-3 mb-3" id="stSummary"></div>
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Student</th><th>Class</th><th>Route</th><th>Stop</th><th>Type</th><th>Fee/Mo</th><th>Actions</th></tr></thead>
                    <tbody id="stTbody"><tr><td colspan="8" class="text-center py-4 text-muted">Select filters and click Load.</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- Assign Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="amTitle">Assign Student to Transport</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="am_id">
                <div class="row g-3">
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Student Name / Reg No. *</label><input type="text" id="am_student_search" class="form-control" placeholder="Type name to search..."><input type="hidden" id="am_student_id"><div id="am_student_results" style="display:none;position:absolute;z-index:999;background:#fff;border:1px solid #eeeeff;border-radius:8px;max-height:160px;overflow-y:auto;width:calc(100% - 3rem);"></div></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Route *</label>
                        <select id="am_route" class="form-select" onchange="loadStopsForRoute()"><option value="">-- Route --</option>

                            <?php foreach($routes as $r):?><option value="<?=$r['route_id']?>" data-fee="<?=$r['monthly_fee']?>"><?=esc($r['route_name'])?></option><?php endforeach?>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Stop</label><select id="am_stop" class="form-select" disabled><option value="">-- Select Route First --</option></select></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Transport Type</label><select id="am_type" class="form-select"><option value="Both">Both (Pickup &amp; Drop)</option><option value="Pickup Only">Pickup Only</option><option value="Drop Only">Drop Only</option></select></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Monthly Fee (Rs.)</label><input type="number" id="am_fee" class="form-control" value="0"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Start Date</label><input type="date" id="am_start" class="form-control" value="<?=date('Y-m-d')?>"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Seat No.</label><input type="text" id="am_seat" class="form-control" placeholder="e.g. 12"></div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveAssign"><i class="ti tabler-device-floppy me-1"></i>Assign</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
<script <?= csp_script_nonce() ?>>
const BASE=BASE_URL,csrfN=CSRF_NAME;let csrfH=typeof CSRF_HASH!=='undefined'?CSRF_HASH:CSRF_TOKEN;
function csrf(){const d={};d[csrfN]=csrfH;return d;}
document.addEventListener('DOMContentLoaded',function(){
    loadStudentTransport();
    document.getElementById('btnLoad').addEventListener('click',loadStudentTransport);
    document.getElementById('btnAssign').addEventListener('click',()=>{
        document.getElementById('amTitle').textContent='Assign Student to Transport';
        document.getElementById('am_id').value='';document.getElementById('am_student_id').value='';
        document.getElementById('am_student_search').value='';document.getElementById('am_route').value='';
        document.getElementById('am_stop').innerHTML='<option value="">-- Select Route First --</option>';document.getElementById('am_stop').disabled=true;
        document.getElementById('am_type').value='Both';document.getElementById('am_fee').value='0';
        document.getElementById('am_start').value='<?=date('Y-m-d')?>';document.getElementById('am_seat').value='';
        new bootstrap.Modal(document.getElementById('assignModal')).show();
    });
    document.getElementById('btnSaveAssign').addEventListener('click',saveAssign);
    // Student search
    let sTimer;
    document.getElementById('am_student_search').addEventListener('input',function(){
        clearTimeout(sTimer);const q=this.value.trim();if(q.length<2){document.getElementById('am_student_results').style.display='none';return;}
        sTimer=setTimeout(()=>{
            $.ajax({url:BASE+'mws-current-student/search-students?q='+encodeURIComponent(q),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
                const res=document.getElementById('am_student_results');
                if(!r.data?.length){res.style.display='none';return;}
                res.innerHTML=r.data.map(s=>`<div class="p-2" style="cursor:pointer;border-bottom:1px solid #f0f0f0;font-size:.8rem;" onclick="selectStudent(${s.student_id},'${s.student_name} (${s.reg_num})')">${s.student_name} <span style="color:#8892a4;">${s.reg_num}</span> — ${s.class_name}</div>`).join('');
                res.style.display='block';
            }});
        },350);
    });
    document.addEventListener('click',function(e){
        if(!e.target.closest('#am_student_results')&&!e.target.closest('#am_student_search')) document.getElementById('am_student_results').style.display='none';
        if(e.target.closest('.btn-del-st')){const id=e.target.closest('.btn-del-st').getAttribute('data-id');Swal.fire({title:'Remove from Transport?',icon:'question',showCancelButton:true,confirmButtonColor:'#ea5455'}).then(r=>{if(!r.isConfirmed)return;$.ajax({url:BASE+'mws-student-transport/delete',type:'POST',data:Object.assign({st_id:id},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status)loadStudentTransport();else Swal.fire('Error',r.message,'error');}});});}
    });
});
function selectStudent(id,name){document.getElementById('am_student_id').value=id;document.getElementById('am_student_search').value=name;document.getElementById('am_student_results').style.display='none';}
function loadStopsForRoute(){
    const sel=document.getElementById('am_route');const routeId=sel.value;const fee=sel.selectedOptions[0]?.getAttribute('data-fee')||0;
    document.getElementById('am_fee').value=fee;
    if(!routeId){document.getElementById('am_stop').innerHTML='<option value="">-- Select Route First --</option>';document.getElementById('am_stop').disabled=true;return;}
    $.ajax({url:BASE+'mws-transport-routes/stops/'+routeId,headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        const s=document.getElementById('am_stop');s.innerHTML='<option value="">-- No Specific Stop --</option>';
        (r.stops||[]).forEach(st=>s.insertAdjacentHTML('beforeend',`<option value="${st.stop_id}" data-fee="${st.monthly_fee||''}">${st.stop_order}. ${st.stop_name}${st.pickup_time?' ('+st.pickup_time.substring(0,5)+')':''}</option>`));
        s.disabled=false;
        s.onchange=function(){const sf=this.selectedOptions[0]?.getAttribute('data-fee');if(sf) document.getElementById('am_fee').value=sf;};
    }});
}
function loadStudentTransport(){
    $.ajax({url:BASE+'mws-student-transport/get',data:{route_id:document.getElementById('fRoute').value,class_id:document.getElementById('fClass').value},headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        document.getElementById('stSummary').innerHTML=[
            {l:'Total Assigned',v:r.count,c:'#696cff'},
            {l:'Monthly Revenue',v:'Rs.'+(r.data?.reduce((a,s)=>a+parseFloat(s.monthly_fee||0),0)||0).toLocaleString(),c:'#28c76f'}
        ].map(p=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;"><span style="font-size:1rem;font-weight:700;color:${p.c};">${p.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${p.l}</span></div></div>`).join('');
        if(!r.data?.length){document.getElementById('stTbody').innerHTML='<tr><td colspan="8" class="text-center py-4 text-muted">No students assigned to transport.</td></tr>';return;}
        document.getElementById('stTbody').innerHTML=r.data.map((s,i)=>`<tr>
            <td>${i+1}</td>
            <td><div class="fw-semibold" style="font-size:.82rem;">${s.student_name}</div><div class="text-muted" style="font-size:.7rem;">${s.reg_num}</div></td>
            <td style="font-size:.8rem;">${s.class_name||''} ${s.sec_name?'('+s.sec_name+')':''}</td>
            <td style="font-size:.8rem;">${s.route_name||'—'}</td>
            <td style="font-size:.78rem;color:#8892a4;">${s.stop_name||'—'}</td>
            <td><span class="badge bg-label-info" style="font-size:.68rem;">${s.transport_type}</span></td>
            <td class="fw-bold text-primary">Rs.${parseFloat(s.monthly_fee||0).toLocaleString()}</td>
            <td><button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-del-st" data-id="${s.st_id}" title="Remove"><i class="ti tabler-trash"></i></button></td>
        </tr>`).join('');
    }});
}
function saveAssign(){
    const studentId=document.getElementById('am_student_id').value,routeId=document.getElementById('am_route').value;
    if(!studentId){Swal.fire('Error','Please search and select a student.','error');return;}
    if(!routeId){Swal.fire('Error','Select a route.','error');return;}
    const btn=document.getElementById('btnSaveAssign');btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    $.ajax({url:BASE+'mws-student-transport/save',type:'POST',data:Object.assign({st_id:document.getElementById('am_id').value,student_id:studentId,route_id:routeId,stop_id:document.getElementById('am_stop').value,transport_type:document.getElementById('am_type').value,monthly_fee:document.getElementById('am_fee').value,start_date:document.getElementById('am_start').value,seat_num:document.getElementById('am_seat').value},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},
        success:r=>{btn.disabled=false;btn.innerHTML='<i class="ti tabler-device-floppy me-1"></i>Assign';if(r.csrf)csrfH=r.csrf;if(r.status){bootstrap.Modal.getInstance(document.getElementById('assignModal'))?.hide();Swal.fire({icon:'success',timer:1200,showConfirmButton:false});loadStudentTransport();}else Swal.fire('Error',r.message,'error');}});
}
</script>
<?= $this->endSection() ?>