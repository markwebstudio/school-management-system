<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div><h5 class="fw-bold mb-1">Routes & Stops</h5><small class="text-muted">Define bus routes and pickup/drop stops</small></div>
        <button class="btn btn-primary" id="btnAddRoute"><i class="ti tabler-plus me-1"></i>Add Route</button>
    </div>
    <div class="row g-4">
        <!-- Routes Table -->
        <div class="col-xl-7">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Routes</h6></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light"><tr><th>Route</th><th>Vehicle</th><th>Fee</th><th>Stops</th><th>Students</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody id="routesTbody"><tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- Stops Panel -->
        <div class="col-xl-5">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);" id="stopsCard">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0" id="stopsTitle">Stops</h6>
                    <button class="btn btn-sm btn-success" id="btnAddStop" style="display:none;"><i class="ti tabler-plus me-1"></i>Add Stop</button>
                </div>
                <div class="card-body p-0" id="stopsBody">
                    <div class="text-center py-5 text-muted" style="font-size:.82rem;">Click a route to view its stops.</div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Route Modal -->
<div class="modal fade" id="routeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:520px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="rmTitle">Add Route</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="rm_id">
                <div class="row g-3">
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Route Name *</label><input type="text" id="rm_name" class="form-control" placeholder="e.g. Route 1 - Gulshan Area"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Route Code</label><input type="text" id="rm_code" class="form-control" placeholder="R-01"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Vehicle</label>
                        <select id="rm_vehicle" class="form-select"><option value="">-- No Vehicle --</option>
                            <?php foreach($vehicles as $v):?><option value="<?=$v['vehicle_id']?>"><?=esc($v['vehicle_name'])?> (<?=esc($v['reg_number'])?>)</option><?php endforeach?>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">From Area</label><input type="text" id="rm_from" class="form-control" placeholder="e.g. Gulshan Iqbal"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Monthly Fee (Rs.)</label><input type="number" id="rm_fee" class="form-control" value="0"></div>
                    <div class="col-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Departure</label><input type="time" id="rm_dep" class="form-control"></div>
                    <div class="col-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Arrival</label><input type="time" id="rm_arr" class="form-control"></div>
                    <div class="col-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Return Time</label><input type="time" id="rm_ret" class="form-control"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Distance (km)</label><input type="number" id="rm_dist" class="form-control" step="0.1"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Status</label><select id="rm_active" class="form-select"><option value="1">Active</option><option value="0">Inactive</option></select></div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveRoute"><i class="ti tabler-device-floppy me-1"></i>Save Route</button>
            </div>
        </div>
    </div>
</div>
<!-- Stop Modal -->
<div class="modal fade" id="stopModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#28c76f,#1a9e55);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="smTitle">Add Stop</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="sm_stop_id"><input type="hidden" id="sm_route_id">
                <div class="row g-3">
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Stop Name *</label><input type="text" id="sm_name" class="form-control" placeholder="e.g. Al-Hamra Stop, Main Market"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Order #</label><input type="number" id="sm_order" class="form-control" value="1" min="1"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Monthly Fee Override</label><input type="number" id="sm_fee" class="form-control" placeholder="Optional"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Pickup Time</label><input type="time" id="sm_pickup" class="form-control"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Drop Time</label><input type="time" id="sm_drop" class="form-control"></div>
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Landmark</label><input type="text" id="sm_landmark" class="form-control" placeholder="Near mosque, next to school"></div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-success btn-sm px-4" id="btnSaveStop"><i class="ti tabler-device-floppy me-1"></i>Save Stop</button>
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
let activeRouteId=0;
document.addEventListener('DOMContentLoaded',function(){
    loadRoutes();
    document.getElementById('btnAddRoute').addEventListener('click',()=>openRouteModal(null));
    document.getElementById('btnSaveRoute').addEventListener('click',saveRoute);
    document.getElementById('btnAddStop').addEventListener('click',()=>openStopModal(null));
    document.getElementById('btnSaveStop').addEventListener('click',saveStop);
    document.addEventListener('click',function(e){
        if(e.target.closest('.btn-edit-r')) openRouteModal(JSON.parse(e.target.closest('.btn-edit-r').getAttribute('data-r')));
        if(e.target.closest('.btn-del-r')){const id=e.target.closest('.btn-del-r').getAttribute('data-id');Swal.fire({title:'Delete Route?',icon:'warning',showCancelButton:true,confirmButtonColor:'#ea5455'}).then(r=>{if(!r.isConfirmed)return;$.ajax({url:BASE+'mws-transport-routes/delete',type:'POST',data:Object.assign({route_id:id},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status)loadRoutes();else Swal.fire('Error',r.message,'error');}});});}
        if(e.target.closest('.btn-view-stops')){const id=parseInt(e.target.closest('.btn-view-stops').getAttribute('data-id'));const name=e.target.closest('.btn-view-stops').getAttribute('data-name');loadStops(id,name);}
        if(e.target.closest('.btn-edit-s')) openStopModal(JSON.parse(e.target.closest('.btn-edit-s').getAttribute('data-s')));
        if(e.target.closest('.btn-del-s')){const id=e.target.closest('.btn-del-s').getAttribute('data-id');$.ajax({url:BASE+'mws-transport-routes/delete-stop',type:'POST',data:Object.assign({stop_id:id},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status)loadStops(activeRouteId);}});}
    });
});
function loadRoutes(){
    $.ajax({url:BASE+'mws-transport-routes/get',headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.data?.length){document.getElementById('routesTbody').innerHTML='<tr><td colspan="7" class="text-center py-4 text-muted">No routes added yet.</td></tr>';return;}
        document.getElementById('routesTbody').innerHTML=r.data.map(rt=>`<tr>
            <td><div class="fw-semibold" style="font-size:.84rem;">${rt.route_name}</div>${rt.route_code?`<span class="badge bg-label-info" style="font-size:.66rem;">${rt.route_code}</span>`:''}</td>
            <td style="font-size:.78rem;">${rt.vehicle_name||'<span class="text-muted">None</span>'}</td>
            <td class="fw-bold text-primary">Rs.${parseFloat(rt.monthly_fee).toLocaleString()}</td>
            <td><span class="badge bg-label-secondary">${rt.total_stops}</span></td>
            <td><span class="badge bg-label-success">${rt.total_students}</span></td>
            <td><span class="badge bg-label-${rt.is_active==1?'success':'secondary'}">${rt.is_active==1?'Active':'Inactive'}</span></td>
            <td>
                <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-icon btn-text-info rounded-pill btn-view-stops" data-id="${rt.route_id}" data-name="${rt.route_name}" title="View Stops"><i class="ti tabler-map-pin"></i></button>
                    <button class="btn btn-sm btn-icon btn-text-primary rounded-pill btn-edit-r" data-r='${JSON.stringify(rt).replace(/'/g,"&#39;")}' title="Edit"><i class="ti tabler-edit"></i></button>
                    <button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-del-r" data-id="${rt.route_id}" title="Delete"><i class="ti tabler-trash"></i></button>
                </div>
            </td>
        </tr>`).join('');
    }});
}
function loadStops(routeId,name){
    activeRouteId=routeId;
    document.getElementById('stopsTitle').textContent=(name||'Route')+' — Stops';
    document.getElementById('btnAddStop').style.display='';
    document.getElementById('sm_route_id').value=routeId;
    $.ajax({url:BASE+'mws-transport-routes/stops/'+routeId,headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.stops?.length){document.getElementById('stopsBody').innerHTML='<div class="text-center py-4 text-muted" style="font-size:.82rem;">No stops yet. Click Add Stop.</div>';return;}
        document.getElementById('stopsBody').innerHTML='<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead class="table-light"><tr><th>#</th><th>Stop Name</th><th>Pickup</th><th>Drop</th><th>Fee</th><th></th></tr></thead><tbody>'+
        r.stops.map(s=>`<tr><td>${s.stop_order}</td><td><div class="fw-semibold" style="font-size:.82rem;">${s.stop_name}</div>${s.landmark?`<div class="text-muted" style="font-size:.7rem;">${s.landmark}</div>`:''}</td><td style="font-size:.78rem;">${s.pickup_time?s.pickup_time.substring(0,5):'—'}</td><td style="font-size:.78rem;">${s.drop_time?s.drop_time.substring(0,5):'—'}</td><td style="font-size:.78rem;">${s.monthly_fee?'Rs.'+parseFloat(s.monthly_fee).toLocaleString():'—'}</td><td><div class="d-flex gap-1"><button class="btn btn-sm btn-icon btn-text-primary rounded-pill btn-edit-s" data-s='${JSON.stringify(s).replace(/'/g,"&#39;")}'><i class="ti tabler-edit"></i></button><button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-del-s" data-id="${s.stop_id}"><i class="ti tabler-trash"></i></button></div></td></tr>`).join('')+'</tbody></table></div>';
    }});
}
function openRouteModal(r){
    document.getElementById('rmTitle').textContent=r?'Edit Route':'Add Route';
    document.getElementById('rm_id').value=r?.route_id||'';document.getElementById('rm_name').value=r?.route_name||'';
    document.getElementById('rm_code').value=r?.route_code||'';document.getElementById('rm_vehicle').value=r?.vehicle_id||'';
    document.getElementById('rm_from').value=r?.from_area||'';document.getElementById('rm_fee').value=r?.monthly_fee||0;
    document.getElementById('rm_dep').value=r?.departure_time?.substring(0,5)||'';document.getElementById('rm_arr').value=r?.arrival_time?.substring(0,5)||'';
    document.getElementById('rm_ret').value=r?.return_time?.substring(0,5)||'';document.getElementById('rm_dist').value=r?.total_distance||'';
    document.getElementById('rm_active').value=r?.is_active??1;
    new bootstrap.Modal(document.getElementById('routeModal')).show();
}
function saveRoute(){
    const name=document.getElementById('rm_name').value.trim();if(!name){Swal.fire('Error','Route name required.','error');return;}
    const btn=document.getElementById('btnSaveRoute');btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    $.ajax({url:BASE+'mws-transport-routes/save',type:'POST',data:Object.assign({route_id:document.getElementById('rm_id').value,route_name:name,route_code:document.getElementById('rm_code').value,vehicle_id:document.getElementById('rm_vehicle').value,from_area:document.getElementById('rm_from').value,monthly_fee:document.getElementById('rm_fee').value,departure_time:document.getElementById('rm_dep').value,arrival_time:document.getElementById('rm_arr').value,return_time:document.getElementById('rm_ret').value,total_distance:document.getElementById('rm_dist').value,is_active:document.getElementById('rm_active').value},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},
        success:r=>{btn.disabled=false;btn.innerHTML='<i class="ti tabler-device-floppy me-1"></i>Save Route';if(r.csrf)csrfH=r.csrf;if(r.status){bootstrap.Modal.getInstance(document.getElementById('routeModal'))?.hide();loadRoutes();}else Swal.fire('Error',r.message,'error');}});
}
function openStopModal(s){
    document.getElementById('smTitle').textContent=s?'Edit Stop':'Add Stop';
    document.getElementById('sm_stop_id').value=s?.stop_id||'';document.getElementById('sm_name').value=s?.stop_name||'';
    document.getElementById('sm_order').value=s?.stop_order||1;document.getElementById('sm_fee').value=s?.monthly_fee||'';
    document.getElementById('sm_pickup').value=s?.pickup_time?.substring(0,5)||'';document.getElementById('sm_drop').value=s?.drop_time?.substring(0,5)||'';
    document.getElementById('sm_landmark').value=s?.landmark||'';
    new bootstrap.Modal(document.getElementById('stopModal')).show();
}
function saveStop(){
    const name=document.getElementById('sm_name').value.trim();if(!name){Swal.fire('Error','Stop name required.','error');return;}
    $.ajax({url:BASE+'mws-transport-routes/save-stop',type:'POST',data:Object.assign({stop_id:document.getElementById('sm_stop_id').value,route_id:document.getElementById('sm_route_id').value,stop_name:name,stop_order:document.getElementById('sm_order').value,monthly_fee:document.getElementById('sm_fee').value,pickup_time:document.getElementById('sm_pickup').value,drop_time:document.getElementById('sm_drop').value,landmark:document.getElementById('sm_landmark').value},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},
        success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status){bootstrap.Modal.getInstance(document.getElementById('stopModal'))?.hide();loadStops(activeRouteId);}else Swal.fire('Error',r.message,'error');}});
}
</script>
<?= $this->endSection() ?>