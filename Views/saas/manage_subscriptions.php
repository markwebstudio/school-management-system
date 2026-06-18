<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div><h5 class="fw-bold mb-1">Subscriptions</h5><small class="text-muted">Manage tenant billing and plan assignments</small></div>
        <button class="btn btn-primary" id="btnNewSub"><i class="ti tabler-plus me-1"></i>New Subscription</button>
    </div>
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3"><label class="form-label fw-semibold" style="font-size:.78rem;">Status</label>
                    <select id="fStatus" class="form-select"><option value="">All</option><option value="Active">Active</option><option value="Expired">Expired</option><option value="Cancelled">Cancelled</option></select>
                </div>
                <div class="col-md-2"><button class="btn btn-primary" id="btnLoad"><i class="ti tabler-search me-1"></i>Load</button></div>
            </div>
        </div>
    </div>
    <div class="row g-3 mb-4" id="subSummary"></div>
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Tenant</th><th>Plan</th><th>Billing</th><th>Amount</th><th>Start</th><th>End</th><th>Days Left</th><th>Status</th><th>Invoice</th><th>Actions</th></tr></thead>
                    <tbody id="subsTbody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- New Subscription Modal -->
<div class="modal fade" id="subModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:520px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#28c76f,#1a9e55);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0">New Subscription</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Tenant *</label>
                        <select id="sm_tenant" class="form-select"><option value="">-- Select Tenant --</option>
                            <?php foreach($tenants as $t):?><option value="<?=$t['tenant_id']?>"><?=esc($t['tenant_name'])?><?=$t['school_name']?' — '.$t['school_name']:''?></option><?php endforeach?>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Plan *</label>
                        <select id="sm_plan" class="form-select" onchange="updatePrice()"><option value="">-- Plan --</option>
                            <?php foreach($plans as $p):?><option value="<?=$p['plan_id']?>" data-monthly="<?=$p['monthly_price']?>" data-annual="<?=$p['annual_price']?>"><?=esc($p['plan_name'])?></option><?php endforeach?>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Billing Cycle</label>
                        <select id="sm_cycle" class="form-select" onchange="updatePrice()"><option value="Monthly">Monthly</option><option value="Annual">Annual</option><option value="One-Time">One-Time</option></select>
                    </div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Start Date</label><input type="date" id="sm_start" class="form-control" value="<?=date('Y-m-d')?>"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">End Date</label><input type="date" id="sm_end" class="form-control"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Amount (Rs.) *</label><input type="number" id="sm_amount" class="form-control" value="0"></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Payment Method</label>
                        <select id="sm_method" class="form-select"><option>Cash</option><option>Bank Transfer</option><option>Online</option><option>Cheque</option><option>Free</option></select>
                    </div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Payment Ref</label><input type="text" id="sm_ref" class="form-control" placeholder="Transaction / Cheque no."></div>
                    <div class="col-6"><label class="form-label fw-semibold" style="font-size:.78rem;">Status</label>
                        <select id="sm_status" class="form-select"><option>Active</option><option>Pending</option></select>
                    </div>
                    <div class="col-12"><label class="form-label fw-semibold" style="font-size:.78rem;">Notes</label><textarea id="sm_notes" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-success btn-sm px-4" id="btnSaveSub"><i class="ti tabler-device-floppy me-1"></i>Save</button>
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
    load();
    document.getElementById('btnLoad').addEventListener('click',load);
    document.getElementById('btnNewSub').addEventListener('click',()=>new bootstrap.Modal(document.getElementById('subModal')).show());
    document.getElementById('btnSaveSub').addEventListener('click',saveSub);
    document.addEventListener('click',function(e){
        if(e.target.closest('.btn-cancel-sub')){const id=e.target.closest('.btn-cancel-sub').getAttribute('data-id');cancelSub(id);}
    });
});
function updatePrice(){
    const sel=document.getElementById('sm_plan').selectedOptions[0];const cycle=document.getElementById('sm_cycle').value;
    if(!sel||!sel.value)return;
    const price=cycle==='Annual'?sel.getAttribute('data-annual'):sel.getAttribute('data-monthly');
    document.getElementById('sm_amount').value=price||0;
    // Auto-set end date
    const start=document.getElementById('sm_start').value||new Date().toISOString().split('T')[0];
    const d=new Date(start);cycle==='Annual'?d.setFullYear(d.getFullYear()+1):d.setMonth(d.getMonth()+1);
    document.getElementById('sm_end').value=d.toISOString().split('T')[0];
}
function load(){
    $.ajax({url:BASE+'mws-saas-subscriptions/get?status='+document.getElementById('fStatus').value,headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        document.getElementById('subSummary').innerHTML=[
            {l:'Total',v:r.count,c:'#696cff'},{l:'Active',v:r.active,c:'#28c76f'},
            {l:'Total Revenue',v:'Rs.'+(Math.round(r.total_revenue||0)).toLocaleString(),c:'#ff9f43'}
        ].map(p=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;"><span style="font-size:1rem;font-weight:700;color:${p.c};">${p.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${p.l}</span></div></div>`).join('');
        const sc={Active:'#28c76f',Expired:'#ea5455',Cancelled:'#8892a4',Pending:'#ff9f43'};
        document.getElementById('subsTbody').innerHTML=r.data?.length?r.data.map((s,i)=>{
            const c=sc[s.status]||'#696cff';const dl=parseInt(s.days_left);const dlC=dl<0?'#ea5455':dl<30?'#ff9f43':'#28c76f';
            return`<tr><td>${i+1}</td><td><div class="fw-semibold" style="font-size:.82rem;">${s.tenant_name}</div><div class="text-muted" style="font-size:.7rem;">${s.school_name||''}</div></td><td><span style="font-size:.72rem;padding:2px 8px;border-radius:10px;background:${s.plan_color||'#696cff'}18;color:${s.plan_color||'#696cff'};font-weight:700;">${s.plan_name}</span></td><td style="font-size:.78rem;">${s.billing_cycle}</td><td class="fw-bold text-success">Rs.${parseFloat(s.amount_paid||0).toLocaleString()}</td><td style="font-size:.78rem;">${s.start_date}</td><td style="font-size:.78rem;">${s.end_date}</td><td><span style="font-size:.72rem;font-weight:700;color:${dlC};">${dl>=0?dl+'d':'Expired'}</span></td><td><span style="font-size:.7rem;padding:2px 8px;border-radius:10px;background:${c}18;color:${c};font-weight:700;">${s.status}</span></td><td style="font-size:.72rem;color:#8892a4;">${s.invoice_num||'—'}</td><td>${s.status==='Active'?`<button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-cancel-sub" data-id="${s.sub_id}" title="Cancel"><i class="ti tabler-x"></i></button>`:'—'}</td></tr>`;
        }).join(''):'<tr><td colspan="11" class="text-center py-4 text-muted">No subscriptions found.</td></tr>';
    }});
}
function saveSub(){
    if(!document.getElementById('sm_tenant').value){Swal.fire('Error','Select a tenant.','error');return;}
    if(!document.getElementById('sm_plan').value){Swal.fire('Error','Select a plan.','error');return;}
    const btn=document.getElementById('btnSaveSub');btn.disabled=true;btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    $.ajax({url:BASE+'mws-saas-subscriptions/save',type:'POST',data:Object.assign({tenant_id:document.getElementById('sm_tenant').value,plan_id:document.getElementById('sm_plan').value,billing_cycle:document.getElementById('sm_cycle').value,amount_paid:document.getElementById('sm_amount').value,start_date:document.getElementById('sm_start').value,end_date:document.getElementById('sm_end').value,payment_method:document.getElementById('sm_method').value,payment_ref:document.getElementById('sm_ref').value,status:document.getElementById('sm_status').value,notes:document.getElementById('sm_notes').value},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},
        success:r=>{btn.disabled=false;btn.innerHTML='<i class="ti tabler-device-floppy me-1"></i>Save';if(r.csrf)csrfH=r.csrf;if(r.status){bootstrap.Modal.getInstance(document.getElementById('subModal'))?.hide();Swal.fire({icon:'success',title:'Saved!',text:r.message,timer:2000,showConfirmButton:false});load();}else Swal.fire('Error',r.message,'error');}});
}
function cancelSub(id){
    Swal.fire({title:'Cancel Subscription?',icon:'warning',showCancelButton:true,confirmButtonColor:'#ea5455'}).then(r=>{if(!r.isConfirmed)return;$.ajax({url:BASE+'mws-saas-subscriptions/cancel',type:'POST',data:Object.assign({sub_id:id},csrf()),headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{if(r.csrf)csrfH=r.csrf;if(r.status)load();else Swal.fire('Error',r.message,'error');}});});
}
</script>
<?= $this->endSection() ?>