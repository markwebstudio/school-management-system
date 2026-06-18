<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div><h5 class="fw-bold mb-1">Manage Tenants</h5><small class="text-muted">Onboard and manage all school clients</small></div>
        <button class="btn btn-primary" id="btnAddTenant"><i class="ti tabler-plus me-1"></i>New Tenant</button>
    </div>
    <!-- Filters -->
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5"><label class="form-label fw-semibold" style="font-size:.78rem;">Search</label>
                    <input type="text" id="searchQ" class="form-control" placeholder="Tenant name, school, email, code...">
                </div>
                <div class="col-md-2"><label class="form-label fw-semibold" style="font-size:.78rem;">Status</label>
                    <select id="filterStatus" class="form-select"><option value="">All</option><option value="1">Active</option><option value="0">Inactive</option></select>
                </div>
                <div class="col-md-2"><button class="btn btn-primary" id="btnSearch"><i class="ti tabler-search me-1"></i>Search</button></div>
            </div>
        </div>
    </div>
    <!-- Summary -->
    <div class="row g-3 mb-3" id="tenantSummary"></div>
    <!-- Table -->
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th>#</th><th>Tenant</th><th>School</th><th>Owner</th><th>Plan</th><th>Sub Expires</th><th>Students</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody id="tenantsTbody"><tr><td colspan="9" class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- Tenant Modal -->
<div class="modal fade" id="tenantModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#2e2b4a,#696cff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="tmTitle">New Tenant</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="tm_id">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Tenant Name * <small class="text-muted">(internal)</small></label><input type="text" id="tm_name" class="form-control" placeholder="e.g. Gulshan Academy Lahore"></div>
                    <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Tenant Code *</label><input type="text" id="tm_code" class="form-control" placeholder="gulshan-acad" style="text-transform:lowercase;"></div>
                    <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Status</label><select id="tm_active" class="form-select"><option value="1">Active</option><option value="0">Inactive</option></select></div>
                    <div class="col-md-6"><label class="form-label fw-semibold" style="font-size:.78rem;">School Name</label><input type="text" id="tm_school" class="form-control" placeholder="Official school name"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Owner Name</label><input type="text" id="tm_owner" class="form-control" placeholder="Principal or Owner name"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Owner Email</label><input type="email" id="tm_email" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Owner Phone</label><input type="text" id="tm_phone" class="form-control" placeholder="03XX-XXXXXXX"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold" style="font-size:.78rem;">City</label><input type="text" id="tm_city" class="form-control" placeholder="Lahore"></div>
                    <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Subdomain</label><input type="text" id="tm_subdomain" class="form-control" placeholder="gulshan"></div>
                    <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Max Students</label><input type="number" id="tm_max_s" class="form-control" value="500"></div>
                    <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Max Staff</label><input type="number" id="tm_max_st" class="form-control" value="50"></div>
                    <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Max Users</label><input type="number" id="tm_max_u" class="form-control" value="10"></div>
                    <div class="col-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="tm_trial"><label class="form-check-label" for="tm_trial" style="font-size:.78rem;">Trial Account</label></div></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Trial Ends</label><input type="date" id="tm_trial_end" class="form-control"></div>
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Notes</label><textarea id="tm_notes" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveTenant"><i class="ti tabler-device-floppy me-1"></i>Save Tenant</button>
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
    loadTenants();
    document.getElementById('btnAddTenant').addEventListener('click',()=>openModal(null));
    document.getElementById('btnSearch').addEventListener('click',loadTenants);
    document.getElementById('searchQ').addEventListener('keyup',function(e){if(e.key==='Enter')loadTenants();});
    document.getElementById('btnSaveTenant').addEventListener('click',saveTenant);
    document.addEventListener('click',function(e){
        if(e.target.closest('.btn-edit-t')) openModal(JSON.parse(e.target.closest('.btn-edit-t').getAttribute('data-t')));
        if(e.target.closest('.btn-toggle-t')){const id=e.target.closest('.btn-toggle-t').getAttribute('data-id');toggleStatus(id);}
        if(e.target.closest('.btn-loginas-t')){const id=e.target.closest('.btn-loginas-t').getAttribute('data-id');loginAs(id);}
    });
});
function loadTenants(){
    const q=document.getElementById('searchQ').value;const st=document.getElementById('filterStatus').value;
    $.ajax({url:BASE+'mws-saas-tenants/get?q='+encodeURIComponent(q)+'&status='+st,headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        document.getElementById('tenantSummary').innerHTML=[
            {l:'Total',v:r.count,c:'#696cff'},{l:'Active',v:r.data?.filter(t=>t.is_active==1).length||0,c:'#28c76f'}
        ].map(p=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;"><span style="font-size:1rem;font-weight:700;color:${p.c};">${p.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${p.l}</span></div></div>`).join('');
        if(!r.data?.length){document.getElementById('tenantsTbody').innerHTML='<tr><td colspan="9" class="text-center py-4 text-muted">No tenants found.</td></tr>';return;}
        document.getElementById('tenantsTbody').innerHTML=r.data.map((t,i)=>{
            const sc=t.is_active==1?'#28c76f':'#ea5455';
            const subLeft=parseInt(t.sub_days_left);const subColor=subLeft<0?'#ea5455':subLeft<30?'#ff9f43':'#28c76f';
            return`<tr>
                <td>${i+1}</td>
                <td><div class="fw-semibold" style="font-size:.84rem;">${t.tenant_name}</div><div class="text-muted" style="font-size:.7rem;">Code: ${t.tenant_code}</div></td>
                <td style="font-size:.82rem;">${t.school_name||'—'}</td>
                <td style="font-size:.78rem;">${t.owner_name||'—'}<br><span class="text-muted" style="font-size:.7rem;">${t.owner_phone||''}</span></td>
                <td>${t.plan_name?`<span style="font-size:.72rem;padding:2px 8px;border-radius:10px;background:${t.plan_color||'#696cff'}18;color:${t.plan_color||'#696cff'};font-weight:700;">${t.plan_name}</span>`:'<span class="text-muted" style="font-size:.76rem;">No Plan</span>'}</td>
                <td>${t.sub_end?`<span style="font-size:.76rem;color:${subColor};font-weight:600;">${t.sub_end} (${subLeft}d)</span>`:'<span class="text-muted">—</span>'}</td>
                <td style="font-size:.78rem;">${t.student_count||0}</td>
                <td><span style="font-size:.7rem;padding:2px 8px;border-radius:10px;background:${sc}18;color:${sc};font-weight:700;">${t.is_active==1?'Active':'Inactive'}</span></td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        <a href="${BASE}mws-saas-tenants/view/${t.tenant_id}" class="btn btn-sm btn-icon btn-text-info rounded-pill" title="View"><i class="ti tabler-eye"></i></a>
                        <button class="btn btn-sm btn-icon btn-text-primary rounded-pill btn-edit-t" data-t='${JSON.stringify(t).replace(/'/g,"&#39;")}' title="Edit"><i class="ti tabler-edit"></i></button>
                        <a href="${BASE}mws-saas-modules/${t.tenant_id}" class="btn btn-sm btn-icon btn-text-success rounded-pill" title="Module Control"><i class="ti tabler-puzzle"></i></a>
                        <button class="btn btn-sm btn-icon btn-text-warning rounded-pill btn-loginas-t" data-id="${t.tenant_id}" title="Login As"><i class="ti tabler-login-2"></i></button>
                        <button class="btn btn-sm btn-icon btn-text-${t.is_active==1?'danger':'success'} rounded-pill btn-toggle-t" data-id="${t.tenant_id}" title="${t.is_active==1?'Deactivate':'Activate'}"><i class="ti tabler-power"></i></button>
                    </div>
                </td>
            </tr>`;
        }).join('');
    }});
}
function openModal(t){
    document.getElementById('tmTitle').textContent=t?'Edit Tenant':'New Tenant';
    document.getElementById('tm_id').value=t?.tenant_id||'';document.getElementById('tm_name').value=t?.tenant_name||'';
    document.getElementById('tm_code').value=t?.tenant_code||'';document.getElementById('tm_active').value=t?.is_active??1;
    document.getElementById('tm_school').value=t?.school_name||'';document.getElementById('tm_owner').value=t?.owner_name||'';
    document.getElementById('tm_email').value=t?.owner_email||'';document.getElementById('tm_phone').value=t?.owner_phone||'';
    document.getElementById('tm_city').value=t?.city||'';document.getElementById('tm_subdomain').value=t?.subdomain||'';
    document.getElementById('tm_max_s').value=t?.max_students||500;document.getElementById('tm_max_st').value=t?.max_staff||50;
    document.getElementById('tm_max_u').value=t?.max_users||10;document.getElementById('tm_trial').checked=t?.is_trial==1;
    document.getElementById('tm_trial_end').value=t?.trial_ends_at||'';document.getElementById('tm_notes').value=t?.notes||'';
    new bootstrap.Modal(document.getElementById('tenantModal')).show();
}
function saveTenant(){
    const name=document.getElementById('tm_name').value.trim(),code=document.getElementById('tm_code').value.trim();
    if(!name){Swal.fire('Error','Tenant name required.','error');return;}
    if(!code){Swal.fire('Error','Tenant code required.','error');return;}
    const btn=document.getElementById('btnSaveTenant');btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    $.ajax({url:BASE+'mws-saas-tenants/save',type:'POST',data:Object.assign({tenant_id:document.getElementById('tm_id').value,tenant_name:name,tenant_code:code,is_active:document.getElementById('tm_active').value,school_name:document.getElementById('tm_school').value,owner_name:document.getElementById('tm_owner').value,owner_email:document.getElementById('tm_email').value,owner_phone:document.getElementById('tm_phone').value,city:document.getElementById('tm_city').value,subdomain:document.getElementById('tm_subdomain').value,max_students:document.getElementById('tm_max_s').value,max_staff:document.getElementById('tm_max_st').value,max_users:document.getElementById('tm_max_u').value,is_trial:document.getElementById('tm_trial').checked?1:0,trial_ends_at:document.getElementById('tm_trial_end').value,notes:document.getElementById('tm_notes').value},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},
        success:r=>{btn.disabled=false;btn.innerHTML='<i class="ti tabler-device-floppy me-1"></i>Save Tenant';if(r.csrf)csrfH=r.csrf;if(r.status){bootstrap.Modal.getInstance(document.getElementById('tenantModal'))?.hide();Swal.fire({icon:'success',timer:1200,showConfirmButton:false});loadTenants();}else Swal.fire('Error',r.message,'error');}
    });
}
function toggleStatus(id){
    Swal.fire({title:'Toggle Status?',icon:'question',showCancelButton:true}).then(r=>{if(!r.isConfirmed)return;$.ajax({url:BASE+'mws-saas-tenants/toggle-status',type:'POST',data:Object.assign({tenant_id:id},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status)loadTenants();else Swal.fire('Error',r.message,'error');});});
}
function loginAs(id){
    Swal.fire({title:'Login as Tenant?',text:'You will be redirected to this tenant\'s dashboard.',icon:'warning',showCancelButton:true,confirmButtonColor:'#ff9f43'}).then(r=>{if(!r.isConfirmed)return;$.ajax({url:BASE+'mws-saas-tenants/login-as/'+id,type:'POST',data:csrf(),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status)window.location.href=r.redirect;else Swal.fire('Error',r.message,'error');});});
}
</script>
<?= $this->endSection() ?>