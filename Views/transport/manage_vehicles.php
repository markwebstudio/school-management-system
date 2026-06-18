<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
.vc{border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);}
.vcard{border-radius:12px;border:1.5px solid #eeeeff;padding:14px;transition:box-shadow .15s;position:relative;}
.vcard:hover{box-shadow:0 4px 20px rgba(105,108,255,.12);}
.vcard.active-v{border-color:#28c76f40;background:#f0fff8;}
.vcard.maintenance-v{border-color:#ff9f4340;background:#fffbf0;}
.vcard.inactive-v{border-color:#ea545540;background:#fff8f8;}
.v-badge{font-size:.68rem;padding:2px 8px;border-radius:10px;font-weight:700;}
.warn-dot{width:8px;height:8px;border-radius:50%;display:inline-block;margin-right:3px;}
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div><h5 class="fw-bold mb-1">Transport Vehicles</h5><small class="text-muted">Manage school buses, vans and drivers</small></div>
        <button class="btn btn-primary" id="btnAddVehicle"><i class="ti tabler-plus me-1"></i>Add Vehicle</button>
    </div>
    <div class="row g-3 mb-4" id="vSummary"></div>
    <div class="row g-3" id="vehicleCards">
        <div class="col-12 text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</div>
    </div>
</div>

<div class="modal fade" id="vehicleModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="vmTitle">Add Vehicle</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="vm_id">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Vehicle Name *</label><input type="text" id="vm_name" class="form-control" placeholder="e.g. Bus No. 1, Blue Van"></div>
                    <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Type</label><select id="vm_type" class="form-select"><option>Bus</option><option>Van</option><option>Mini Bus</option><option>Coaster</option><option>Other</option></select></div>
                    <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Status</label><select id="vm_status" class="form-select"><option>Active</option><option>Inactive</option><option>Maintenance</option></select></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Registration No. *</label><input type="text" id="vm_reg" class="form-control" placeholder="e.g. LHR-2345"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Capacity (students)</label><input type="number" id="vm_cap" class="form-control" value="30" min="1"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Fuel Type</label><select id="vm_fuel" class="form-select"><option>Diesel</option><option>Petrol</option><option>CNG</option><option>Electric</option></select></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Driver Name</label><input type="text" id="vm_driver" class="form-control" placeholder="Driver full name"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Driver Phone</label><input type="text" id="vm_dphone" class="form-control" placeholder="0300-0000000"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Model Year</label><input type="number" id="vm_year" class="form-control" placeholder="2020"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Helper Name</label><input type="text" id="vm_helper" class="form-control" placeholder="Helper name"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Insurance Expiry</label><input type="date" id="vm_ins" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Fitness Expiry</label><input type="date" id="vm_fit" class="form-control"></div>
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">GPS Tracker URL</label><input type="text" id="vm_gps" class="form-control" placeholder="https://track.example.com/bus1"></div>
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Notes</label><textarea id="vm_notes" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveVehicle"><i class="ti tabler-device-floppy me-1"></i>Save</button>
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
const sColors={Active:'#28c76f',Inactive:'#ea5455',Maintenance:'#ff9f43'};
document.addEventListener('DOMContentLoaded',function(){
    loadVehicles();
    document.getElementById('btnAddVehicle').addEventListener('click',()=>openModal(null));
    document.getElementById('btnSaveVehicle').addEventListener('click',saveVehicle);
    document.addEventListener('click',function(e){
        if(e.target.closest('.btn-edit-v')) openModal(JSON.parse(e.target.closest('.btn-edit-v').getAttribute('data-v')));
        if(e.target.closest('.btn-del-v')){
            const id=e.target.closest('.btn-del-v').getAttribute('data-id');
            Swal.fire({title:'Delete Vehicle?',icon:'warning',showCancelButton:true,confirmButtonColor:'#ea5455'})
                .then(r=>{if(!r.isConfirmed)return;$.ajax({url:BASE+'mws-transport-vehicles/delete',type:'POST',data:Object.assign({vehicle_id:id},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status)loadVehicles();else Swal.fire('Error',r.message,'error');}});});
        }
    });
});
function loadVehicles(){
    $.ajax({url:BASE+'mws-transport-vehicles/get',headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        document.getElementById('vSummary').innerHTML=[
            {l:'Total Vehicles',v:r.count,c:'#696cff'},{l:'Active',v:r.active,c:'#28c76f'},
            {l:'Inactive',v:r.data?.filter(x=>x.status!=='Active').length||0,c:'#ea5455'}
        ].map(p=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;"><span style="font-size:1.1rem;font-weight:700;color:${p.c};">${p.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${p.l}</span></div></div>`).join('');
        if(!r.data?.length){document.getElementById('vehicleCards').innerHTML='<div class="col-12 text-center py-5 text-muted"><i class="ti tabler-bus-off" style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>No vehicles added yet.</div>';return;}
        document.getElementById('vehicleCards').innerHTML=r.data.map(v=>{
            const c=sColors[v.status]||'#696cff';const cls=v.status==='Active'?'active-v':v.status==='Maintenance'?'maintenance-v':'inactive-v';
            const insWarn=v.insurance_warning?'<span class="warn-dot" style="background:#ff9f43;"></span>':'';
            const fitWarn=v.fitness_warning?'<span class="warn-dot" style="background:#ff9f43;"></span>':'';
            const insExp=v.insurance_expired?'<span class="warn-dot" style="background:#ea5455;"></span>':'';
            const fitExp=v.fitness_expired?'<span class="warn-dot" style="background:#ea5455;"></span>':'';
            return`<div class="col-md-6 col-xl-4">
            <div class="vcard ${cls}">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div>
                        <h6 class="fw-bold mb-1" style="font-size:.9rem;">${v.vehicle_name}</h6>
                        <span class="v-badge" style="background:${c}18;color:${c};">${v.status}</span>
                        <span class="v-badge ms-1" style="background:#696cff18;color:#696cff;">${v.vehicle_type}</span>
                    </div>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-icon btn-text-primary rounded-pill btn-edit-v" data-v='${JSON.stringify(v).replace(/'/g,"&#39;")}' title="Edit"><i class="ti tabler-edit"></i></button>
                        <button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-del-v" data-id="${v.vehicle_id}" title="Delete"><i class="ti tabler-trash"></i></button>
                    </div>
                </div>
                <div style="font-size:.78rem;color:#5e5873;line-height:1.9;">
                    <div>?? Reg: <strong>${v.reg_number}</strong> &nbsp; ?? Cap: <strong>${v.capacity}</strong></div>
                    ${v.driver_name?`<div>????? ${v.driver_name} ${v.driver_phone?'· '+v.driver_phone:''}</div>`:''}
                    <div><i class="fas fa-route me-1"></i>Routes: <strong style="color:#696cff;">${v.active_routes}</strong> &nbsp; <i class="fas fa-user-graduate me-1"></i>Students: <strong style="color:#28c76f;">${v.assigned_students}</strong></div>
                    ${v.insurance_exp?`<div>${insExp}${insWarn}Insurance: ${v.insurance_exp}</div>`:''}
                    ${v.fitness_exp?`<div>${fitExp}${fitWarn}Fitness: ${v.fitness_exp}</div>`:''}
                    ${v.tracker_url?`<div><a href="${v.tracker_url}" target="_blank" class="text-primary" style="font-size:.72rem;">?? Track Live</a></div>`:''}
                </div>
            </div></div>`;
        }).join('');
    }});
}
function openModal(v){
    document.getElementById('vmTitle').textContent=v?'Edit Vehicle':'Add Vehicle';
    document.getElementById('vm_id').value=v?.vehicle_id||'';
    document.getElementById('vm_name').value=v?.vehicle_name||'';
    document.getElementById('vm_type').value=v?.vehicle_type||'Bus';
    document.getElementById('vm_status').value=v?.status||'Active';
    document.getElementById('vm_reg').value=v?.reg_number||'';
    document.getElementById('vm_cap').value=v?.capacity||30;
    document.getElementById('vm_fuel').value=v?.fuel_type||'Diesel';
    document.getElementById('vm_driver').value=v?.driver_name||'';
    document.getElementById('vm_dphone').value=v?.driver_phone||'';
    document.getElementById('vm_year').value=v?.model_year||'';
    document.getElementById('vm_helper').value=v?.helper_name||'';
    document.getElementById('vm_ins').value=v?.insurance_exp||'';
    document.getElementById('vm_fit').value=v?.fitness_exp||'';
    document.getElementById('vm_gps').value=v?.tracker_url||'';
    document.getElementById('vm_notes').value=v?.notes||'';
    new bootstrap.Modal(document.getElementById('vehicleModal')).show();
}
function saveVehicle(){
    const name=document.getElementById('vm_name').value.trim(),reg=document.getElementById('vm_reg').value.trim();
    if(!name){Swal.fire('Error','Vehicle name required.','error');return;}
    if(!reg){Swal.fire('Error','Registration number required.','error');return;}
    const btn=document.getElementById('btnSaveVehicle');btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    $.ajax({url:BASE+'mws-transport-vehicles/save',type:'POST',data:Object.assign({vehicle_id:document.getElementById('vm_id').value,vehicle_name:name,vehicle_type:document.getElementById('vm_type').value,status:document.getElementById('vm_status').value,reg_number:reg,capacity:document.getElementById('vm_cap').value,fuel_type:document.getElementById('vm_fuel').value,driver_name:document.getElementById('vm_driver').value,driver_phone:document.getElementById('vm_dphone').value,model_year:document.getElementById('vm_year').value,helper_name:document.getElementById('vm_helper').value,insurance_exp:document.getElementById('vm_ins').value,fitness_exp:document.getElementById('vm_fit').value,tracker_url:document.getElementById('vm_gps').value,notes:document.getElementById('vm_notes').value},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},
        success:r=>{btn.disabled=false;btn.innerHTML='<i class="ti tabler-device-floppy me-1"></i>Save';if(r.csrf)csrfH=r.csrf;if(r.status){bootstrap.Modal.getInstance(document.getElementById('vehicleModal'))?.hide();Swal.fire({icon:'success',timer:1200,showConfirmButton:false});loadVehicles();}else Swal.fire('Error',r.message,'error');}});
}
</script>
<?= $this->endSection() ?>