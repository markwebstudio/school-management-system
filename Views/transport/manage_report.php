<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4"><h5 class="fw-bold mb-1">Transport Report</h5><small class="text-muted">Overview of routes, vehicles and students</small></div>
    <div class="row g-3 mb-4" id="rptSummary"></div>
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header"><h6 class="fw-bold mb-0">Route-wise Summary</h6></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>Route</th><th>Vehicle</th><th>Driver</th><th>Driver Phone</th><th>Students</th><th>Monthly Revenue</th><th>Print</th></tr></thead>
                    <tbody id="rptTbody"><tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('footerscripts') ?>
<script <?= csp_script_nonce() ?>>
const BASE=BASE_URL;
document.addEventListener('DOMContentLoaded',function(){
    $.ajax({url:BASE+'mws-transport-report/summary',headers:{'X-Requested-With':'XMLHttpRequest'},success:r=>{
        if(!r.status) return;
        const s=r.summary;
        document.getElementById('rptSummary').innerHTML=[
            {l:'Active Vehicles', v:s.total_vehicles, c:'#696cff'},
            {l:'Routes',          v:s.total_routes,   c:'#28c76f'},
            {l:'Students',        v:s.total_students, c:'#00cfe8'},
            {l:'Monthly Revenue', v:'Rs.'+parseFloat(s.monthly_revenue||0).toLocaleString(), c:'#ff9f43'},
        ].map(p=>`<div class="col-auto"><div style="padding:8px 16px;border-radius:10px;background:${p.c}15;border:1px solid ${p.c}30;"><span style="font-size:1.1rem;font-weight:700;color:${p.c};">${p.v}</span><span style="font-size:.76rem;color:#8892a4;margin-left:4px;">${p.l}</span></div></div>`).join('');
        document.getElementById('rptTbody').innerHTML=r.routeStats.map(rt=>`<tr>
            <td class="fw-semibold">${rt.route_name}</td>
            <td>${rt.vehicle_name||'<span class="text-muted">—</span>'} ${rt.reg_number?'<span class="text-muted" style="font-size:.72rem;">('+rt.reg_number+')</span>':''}</td>
            <td>${rt.driver_name||'—'}</td>
            <td>${rt.driver_phone||'—'}</td>
            <td><span class="badge bg-label-success">${rt.student_count}</span></td>
            <td class="fw-bold text-primary">Rs.${parseFloat(rt.route_revenue||0).toLocaleString()}</td>
            <td><a href="${BASE}mws-transport-report/print/${rt.route_id||0}" target="_blank" class="btn btn-sm btn-icon btn-text-primary rounded-pill" title="Print Route List"><i class="ti tabler-printer"></i></a></td>
        </tr>`).join('');
    }});
});
</script>
<?= $this->endSection() ?>