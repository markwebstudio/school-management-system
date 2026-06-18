<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div><h5 class="fw-bold mb-1">Plans & Pricing</h5><small class="text-muted">Manage SaaS subscription plans</small></div>
        <button class="btn btn-primary" id="btnAddPlan"><i class="ti tabler-plus me-1"></i>Add Plan</button>
    </div>
    <div class="row g-4" id="planCards"><div class="col-12 text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</div></div>
</div>
<div class="modal fade" id="planModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="pmTitle">Add Plan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="pm_id">
                <div class="row g-3">
                    <div class="col-8"><label class="form-label fw-semibold" style="font-size:.78rem;">Plan Name *</label><input type="text" id="pm_name" class="form-control" placeholder="e.g. Premium"></div>
                    <div class="col-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Color</label><input type="color" id="pm_color" class="form-control form-control-color" value="#696cff"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Monthly Price (Rs.)</label><input type="number" id="pm_monthly" class="form-control" value="0"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Annual Price (Rs.)</label><input type="number" id="pm_annual" class="form-control" value="0"></div>
                    <div class="col-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Max Students (0=∞)</label><input type="number" id="pm_students" class="form-control" value="500"></div>
                    <div class="col-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Max Staff (0=∞)</label><input type="number" id="pm_staff" class="form-control" value="50"></div>
                    <div class="col-4"><label class="form-label fw-semibold" style="font-size:.78rem;">Max Users (0=∞)</label><input type="number" id="pm_users" class="form-control" value="10"></div>
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Features (one per line)</label><textarea id="pm_features" class="form-control" rows="5" placeholder="Students Management&#10;Fee Management&#10;HR & Payroll"></textarea></div>
                    <div class="col-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="pm_popular"><label class="form-check-label" style="font-size:.78rem;">Mark as Popular</label></div></div>
                    <div class="col-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="pm_active" checked><label class="form-check-label" style="font-size:.78rem;">Active</label></div></div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSavePlan"><i class="ti tabler-device-floppy me-1"></i>Save Plan</button>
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
    loadPlans();
    document.getElementById('btnAddPlan').addEventListener('click',()=>openPlanModal(null));
    document.getElementById('btnSavePlan').addEventListener('click',savePlan);
    document.addEventListener('click',function(e){
        if(e.target.closest('.btn-edit-p')) openPlanModal(JSON.parse(e.target.closest('.btn-edit-p').getAttribute('data-p')));
        if(e.target.closest('.btn-del-p')){const id=e.target.closest('.btn-del-p').getAttribute('data-id');Swal.fire({title:'Delete Plan?',icon:'warning',showCancelButton:true,confirmButtonColor:'#ea5455'}).then(r=>{if(!r.isConfirmed)return;$.ajax({url:BASE+'mws-saas-plans/delete',type:'POST',data:Object.assign({plan_id:id},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status)loadPlans();else Swal.fire('Error',r.message,'error');}});});}
    });
});
function loadPlans(){
    $.ajax({url:BASE+'mws-saas-plans/get',headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.data?.length){document.getElementById('planCards').innerHTML='<div class="col-12 text-center py-5 text-muted">No plans yet.</div>';return;}
        document.getElementById('planCards').innerHTML=r.data.map(p=>{
            const feats=JSON.parse(p.features||'[]');
            return`<div class="col-xl-3 col-md-6">
            <div class="card h-100" style="border-radius:14px;border:2px solid ${p.color||'#696cff'};${p.is_popular?'box-shadow:0 4px 20px '+p.color+'40':''} ">
                ${p.is_popular?`<div style="position:absolute;top:-1px;right:20px;background:${p.color};color:#fff;font-size:.66rem;font-weight:700;padding:2px 12px;border-radius:0 0 8px 8px;">POPULAR</div>`:''}
                <div class="card-body p-4 text-center">
                    <h5 class="fw-bold mb-1" style="color:${p.color};">${p.plan_name}</h5>
                    <div style="font-size:1.4rem;font-weight:800;color:${p.color};">Rs.${parseFloat(p.monthly_price||0).toLocaleString()}<span style="font-size:.76rem;color:#8892a4;">/mo</span></div>
                    <div style="font-size:.76rem;color:#8892a4;margin-bottom:10px;">Rs.${parseFloat(p.annual_price||0).toLocaleString()} /yr</div>
                    <div class="text-start mb-3">
                        ${feats.map(f=>`<div style="font-size:.76rem;padding:2px 0;"><i class="ti tabler-check me-1" style="color:${p.color};"></i>${f}</div>`).join('')}
                    </div>
                    <div class="d-flex justify-content-center gap-3 text-muted" style="font-size:.72rem;">
                        <span>👥 ${p.max_students||'∞'}</span><span>👨‍🏫 ${p.max_staff||'∞'}</span><span>🔑 ${p.max_users||'∞'}</span>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top-0 pb-3 px-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge bg-label-${p.is_active?'success':'secondary'}" style="font-size:.68rem;">${p.is_active?'Active':'Inactive'}</span>
                        <span class="badge bg-label-info" style="font-size:.68rem;">${p.active_count} tenants</span>
                        <div class="d-flex gap-1">
                            <button class="btn btn-sm btn-icon btn-text-primary rounded-pill btn-edit-p" data-p='${JSON.stringify(p).replace(/'/g,"&#39;")}' title="Edit"><i class="ti tabler-edit"></i></button>
                            <button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-del-p" data-id="${p.plan_id}" title="Delete"><i class="ti tabler-trash"></i></button>
                        </div>
                    </div>
                </div>
            </div></div>`;
        }).join('');
    }});
}
function openPlanModal(p){
    document.getElementById('pmTitle').textContent=p?'Edit Plan':'Add Plan';
    document.getElementById('pm_id').value=p?.plan_id||'';document.getElementById('pm_name').value=p?.plan_name||'';
    document.getElementById('pm_color').value=p?.color||'#696cff';document.getElementById('pm_monthly').value=p?.monthly_price||0;
    document.getElementById('pm_annual').value=p?.annual_price||0;document.getElementById('pm_students').value=p?.max_students||500;
    document.getElementById('pm_staff').value=p?.max_staff||50;document.getElementById('pm_users').value=p?.max_users||10;
    document.getElementById('pm_popular').checked=p?.is_popular==1;document.getElementById('pm_active').checked=!p||p?.is_active==1;
    const feats=JSON.parse(p?.features||'[]');document.getElementById('pm_features').value=feats.join('\n');
    new bootstrap.Modal(document.getElementById('planModal')).show();
}
function savePlan(){
    const name=document.getElementById('pm_name').value.trim();if(!name){Swal.fire('Error','Plan name required.','error');return;}
    const btn=document.getElementById('btnSavePlan');btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    $.ajax({url:BASE+'mws-saas-plans/save',type:'POST',data:Object.assign({plan_id:document.getElementById('pm_id').value,plan_name:name,color:document.getElementById('pm_color').value,monthly_price:document.getElementById('pm_monthly').value,annual_price:document.getElementById('pm_annual').value,max_students:document.getElementById('pm_students').value,max_staff:document.getElementById('pm_staff').value,max_users:document.getElementById('pm_users').value,features_text:document.getElementById('pm_features').value,is_popular:document.getElementById('pm_popular').checked?1:0,is_active:document.getElementById('pm_active').checked?1:0},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},
        success:r=>{btn.disabled=false;btn.innerHTML='<i class="ti tabler-device-floppy me-1"></i>Save Plan';if(r.csrf)csrfH=r.csrf;if(r.status){bootstrap.Modal.getInstance(document.getElementById('planModal'))?.hide();loadPlans();}else Swal.fire('Error',r.message,'error');}});
}
</script>
<?= $this->endSection() ?>