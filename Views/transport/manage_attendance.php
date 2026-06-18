<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4"><h5 class="fw-bold mb-1">Transport Attendance</h5><small class="text-muted">Mark student pickup/drop attendance by route</small></div>
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Route *</label>
                    <select id="aRoute" class="form-select"><option value="">-- Select Route --</option>
                        <?php foreach($routes as $r):?><option value="<?=$r['route_id']?>"><?=esc($r['route_name'])?><?=$r['vehicle_name']?' ('.$r['vehicle_name'].')':''?></option><?php endforeach?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label fw-semibold" style="font-size:.78rem;">Date</label><input type="date" id="aDate" class="form-control" value="<?=date('Y-m-d')?>"></div>
                <div class="col-md-2"><label class="form-label fw-semibold" style="font-size:.78rem;">Type</label><select id="aType" class="form-select"><option value="Pickup">Pickup (Morning)</option><option value="Drop">Drop (Afternoon)</option></select></div>
                <div class="col-md-2"><button class="btn btn-primary" id="btnLoadAtt" disabled><i class="ti tabler-bus me-1"></i>Load Sheet</button></div>
                <div class="col-md-2"><button class="btn btn-success" id="btnSaveAtt" style="display:none;" disabled><i class="ti tabler-device-floppy me-1"></i>Save</button></div>
            </div>
        </div>
    </div>
    <div class="row g-3 mb-3" id="attSummary"></div>
    <div id="attPanel" style="display:none;">
        <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0" id="attTitle">Attendance Sheet</h6>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-label-success" id="btnAllPresent">All Present</button>
                    <button class="btn btn-sm btn-label-danger" id="btnAllAbsent">All Absent</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light"><tr><th>#</th><th>Student</th><th>Class</th><th>Stop</th><th>Present</th><th>Absent</th><th>Late</th></tr></thead>
                        <tbody id="attTbody"></tbody>
                    </table>
                </div>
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
    document.getElementById('aRoute').addEventListener('change',function(){document.getElementById('btnLoadAtt').disabled=!this.value;});
    document.getElementById('btnLoadAtt').addEventListener('click',loadAttendance);
    document.getElementById('btnSaveAtt').addEventListener('click',saveAttendance);
    document.getElementById('btnAllPresent').addEventListener('click',()=>setAll('Present'));
    document.getElementById('btnAllAbsent').addEventListener('click',()=>setAll('Absent'));
});
function setAll(status){document.querySelectorAll('.att-radio[data-status="'+status+'"]').forEach(r=>r.checked=true);updateSummary();}
function updateSummary(){
    const p=document.querySelectorAll('.att-radio[data-status="Present"]:checked').length;
    const a=document.querySelectorAll('.att-radio[data-status="Absent"]:checked').length;
    const total=document.querySelectorAll('.att-row').length;
    document.getElementById('attSummary').innerHTML=[{l:'Total',v:total,c:'#696cff'},{l:'Present',v:p,c:'#28c76f'},{l:'Absent',v:a,c:'#ea5455'}].map(x=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${x.c}15;border:1px solid ${x.c}30;"><span style="font-size:1.1rem;font-weight:700;color:${x.c};">${x.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${x.l}</span></div></div>`).join('');
}
function loadAttendance(){
    const routeId=document.getElementById('aRoute').value,date=document.getElementById('aDate').value,type=document.getElementById('aType').value;
    $.ajax({url:BASE+'mws-transport-attendance/get',data:{route_id:routeId,date:date,att_type:type},headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.students?.length){document.getElementById('attPanel').style.display='none';Swal.fire('Info','No students assigned to this route.','info');return;}
        document.getElementById('attPanel').style.display='';document.getElementById('attTitle').textContent=`${document.getElementById('aRoute').selectedOptions[0]?.text} — ${date} (${type})`;
        document.getElementById('btnSaveAtt').style.display='';document.getElementById('btnSaveAtt').disabled=false;
        document.getElementById('attTbody').innerHTML=r.students.map((s,i)=>{
            const status=s.att_status||'Present';
            return`<tr class="att-row">
                <td>${i+1}</td>
                <td><div class="fw-semibold" style="font-size:.82rem;">${s.student_name}</div><div class="text-muted" style="font-size:.7rem;">${s.reg_num}</div></td>
                <td style="font-size:.8rem;">${s.class_name||''} ${s.sec_name?'('+s.sec_name+')':''}</td>
                <td style="font-size:.78rem;color:#8892a4;">${s.stop_name||'—'}</td>
                <td><input type="radio" class="form-check-input att-radio" name="att_${s.student_id}" data-sid="${s.student_id}" data-status="Present" value="Present" ${status==='Present'?'checked':''} onchange="updateSummary()"></td>
                <td><input type="radio" class="form-check-input att-radio" name="att_${s.student_id}" data-sid="${s.student_id}" data-status="Absent"  value="Absent"  ${status==='Absent'?'checked':''}  onchange="updateSummary()"></td>
                <td><input type="radio" class="form-check-input att-radio" name="att_${s.student_id}" data-sid="${s.student_id}" data-status="Late"    value="Late"    ${status==='Late'?'checked':''}    onchange="updateSummary()"></td>
            </tr>`;
        }).join('');
        updateSummary();
    }});
}
function saveAttendance(){
    const routeId=document.getElementById('aRoute').value,date=document.getElementById('aDate').value,type=document.getElementById('aType').value;
    const records=[];
    document.querySelectorAll('.att-row').forEach(row=>{
        const checked=row.querySelector('.att-radio:checked');
        if(checked) records.push({student_id:checked.getAttribute('data-sid'),status:checked.value});
    });
    if(!records.length){Swal.fire('Error','No attendance data.','error');return;}
    const btn=document.getElementById('btnSaveAtt');btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    const data=Object.assign({route_id:routeId,date:date,att_type:type},csrf());
    records.forEach((r,i)=>{data[`records[${i}][student_id]`]=r.student_id;data[`records[${i}][status]`]=r.status;});
    $.ajax({url:BASE+'mws-transport-attendance/save',type:'POST',data,headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{btn.disabled=false;btn.innerHTML='<i class="ti tabler-device-floppy me-1"></i>Save';if(r.csrf)csrfH=r.csrf;if(r.status)Swal.fire({icon:'success',title:'Saved!',text:r.message,timer:1800,showConfirmButton:false});else Swal.fire('Error',r.message,'error');}});
}
</script>
<?= $this->endSection() ?>