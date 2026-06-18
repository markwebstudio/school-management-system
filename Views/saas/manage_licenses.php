<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div><h5 class="fw-bold mb-1">License Keys</h5><small class="text-muted">Generate and manage per-tenant license keys</small></div>
        <button class="btn btn-primary" id="btnGenLic"><i class="ti tabler-key me-1"></i>Generate License</button>
    </div>
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Tenant</th><th>License Key</th><th>Type</th><th>Issued</th><th>Expires</th><th>Days Left</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody id="licTbody"><tr><td colspan="9" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- Generate License Modal -->
<div class="modal fade" id="licModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#2e2b4a,#696cff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0">Generate License Key</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Tenant *</label>
                        <select id="lm_tenant" class="form-select"><option value="">-- Select Tenant --</option>
                            <?php foreach($tenants as $t):?><option value="<?=$t['tenant_id']?>"><?=esc($t['tenant_name'])?><?=$t['school_name']?' — '.$t['school_name']:''?></option><?php endforeach?>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">License Type</label>
                        <select id="lm_type" class="form-select"><option>Trial</option><option selected>Basic</option><option>Standard</option><option>Premium</option><option>Enterprise</option><option>Lifetime</option></select>
                    </div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Expiry Date *</label><input type="date" id="lm_expiry" class="form-control"></div>
                    <div class="col-12">
                        <div class="p-3 rounded" style="background:#f8f8ff;border:1px solid #eeeeff;">
                            <div style="font-size:.76rem;font-weight:700;margin-bottom:4px;color:#696cff;"><i class="fas fa-exclamation-triangle me-1"></i>Important</div>
                            <div style="font-size:.72rem;color:#5e5873;line-height:1.7;">
                                Generating a new license will <strong>deactivate</strong> any existing license for this tenant.<br>
                                The key is in format: <code>ERP-XXXXXX-XXXXXX-XXXXXX-XXXXXX</code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveLic"><i class="ti tabler-key me-1"></i>Generate</button>
            </div>
        </div>
    </div>
</div>
<!-- Key Display Modal -->
<div class="modal fade" id="keyModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#28c76f,#1a9e55);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0"><i class="fas fa-check-circle me-1"></i>License Generated!</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="text-muted mb-3" style="font-size:.82rem;">Copy this key and send to client. It will not be shown again in plain text.</p>
                <div id="generatedKey" class="p-3 rounded mb-3" style="background:#f8f8ff;font-family:monospace;font-size:.9rem;font-weight:700;color:#2e2b4a;border:2px solid #696cff30;letter-spacing:.05em;word-break:break-all;"></div>
                <button class="btn btn-primary btn-sm" id="btnCopyKey"><i class="ti tabler-copy me-1"></i>Copy Key</button>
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
    loadLicenses();
    document.getElementById('btnGenLic').addEventListener('click',()=>new bootstrap.Modal(document.getElementById('licModal')).show());
    document.getElementById('btnSaveLic').addEventListener('click',generateLicense);
    document.getElementById('btnCopyKey').addEventListener('click',function(){
        const key=document.getElementById('generatedKey').textContent;
        navigator.clipboard.writeText(key).then(()=>Swal.fire({icon:'success',title:'Copied!',timer:1000,showConfirmButton:false}));
    });
    document.addEventListener('click',function(e){
        if(e.target.closest('.btn-revoke-lic')){const id=e.target.closest('.btn-revoke-lic').getAttribute('data-id');revoke(id);}
    });
});
function loadLicenses(){
    $.ajax({url:BASE+'mws-saas-licenses/get',headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.data?.length){document.getElementById('licTbody').innerHTML='<tr><td colspan="9" class="text-center py-4 text-muted">No licenses yet.</td></tr>';return;}
        document.getElementById('licTbody').innerHTML=r.data.map((l,i)=>{
            const dl=parseInt(l.days_left);const c=dl<0?'#ea5455':dl<30?'#ff9f43':'#28c76f';
            return`<tr>
                <td>${i+1}</td>
                <td><div class="fw-semibold" style="font-size:.82rem;">${l.tenant_name}</div><div class="text-muted" style="font-size:.7rem;">${l.school_name||''}</div></td>
                <td style="font-family:monospace;font-size:.76rem;font-weight:700;color:#2e2b4a;">${l.license_key}</td>
                <td><span class="badge bg-label-primary" style="font-size:.68rem;">${l.license_type}</span></td>
                <td style="font-size:.78rem;">${l.issued_date}</td>
                <td style="font-size:.78rem;">${l.expiry_date}</td>
                <td><span style="font-size:.72rem;font-weight:700;color:${c};">${dl>=0?dl+'d':'Expired'}</span></td>
                <td><span class="badge bg-label-${l.is_active?'success':'secondary'}" style="font-size:.68rem;">${l.is_active?'Active':'Revoked'}</span></td>
                <td>${l.is_active?`<button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-revoke-lic" data-id="${l.lic_id}" title="Revoke"><i class="ti tabler-ban"></i></button>`:'—'}</td>
            </tr>`;
        }).join('');
    }});
}
function generateLicense(){
    const tid=document.getElementById('lm_tenant').value,exp=document.getElementById('lm_expiry').value;
    if(!tid){Swal.fire('Error','Select a tenant.','error');return;}
    if(!exp){Swal.fire('Error','Expiry date required.','error');return;}
    const btn=document.getElementById('btnSaveLic');btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Generating...';
    $.ajax({url:BASE+'mws-saas-licenses/generate',type:'POST',data:Object.assign({tenant_id:tid,license_type:document.getElementById('lm_type').value,expiry_date:exp},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},
        success:r=>{btn.disabled=false;btn.innerHTML='<i class="ti tabler-key me-1"></i>Generate';if(r.csrf)csrfH=r.csrf;if(r.status){bootstrap.Modal.getInstance(document.getElementById('licModal'))?.hide();document.getElementById('generatedKey').textContent=r.key;new bootstrap.Modal(document.getElementById('keyModal')).show();loadLicenses();}else Swal.fire('Error',r.message,'error');}});
}
function revoke(id){
    Swal.fire({title:'Revoke License?',text:'This will deactivate the license immediately.',icon:'warning',showCancelButton:true,confirmButtonColor:'#ea5455'}).then(r=>{if(!r.isConfirmed)return;$.ajax({url:BASE+'mws-saas-licenses/revoke',type:'POST',data:Object.assign({lic_id:id},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status)loadLicenses();else Swal.fire('Error',r.message,'error');}});});
}
</script>
<?= $this->endSection() ?>