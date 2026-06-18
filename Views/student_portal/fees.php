<?php
/**
 * Student Portal — Fee History
 * SAVE TO: app/Views/student_portal/fees.php
 */
$active_page = 'fees';
echo view('student_portal/_layout_top', compact('student','school','title','active_page'));
?>

<!-- Fee Summary -->
<div class="stat-grid" id="feeSummary">
    <div class="sp-loading"><div class="spin"></div><div>Loading...</div></div>
</div>

<!-- Challans Table -->
<div class="sp-card">
    <div class="sp-card-header">
        <div class="sp-card-title"><i class="icon-base ti tabler-receipt me-1"></i>Fee Challans</div>
        <span id="feeTotalBadge" style="font-size:.75rem;color:var(--muted)"></span>
    </div>
    <div class="sp-card-body" style="padding:0">
        <div style="overflow-x:auto">
            <table class="sp-table" id="feeTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Challan No.</th>
                        <th>Month</th>
                        <th>Due Date</th>
                        <th>Payable</th>
                        <th>Discount</th>
                        <th>Received</th>
                        <th>Balance</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="feeTableBody">
                    <tr><td colspan="9" class="sp-loading"><div class="spin" style="margin:0 auto"></div></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script {csp-script-nonce}>
function numFmt(n){ return parseFloat(n||0).toLocaleString('en-PK',{maximumFractionDigits:0}); }

$.get(BASE_URL+'student/fees/data', function(r){
    if(!r.status) return;

    // Summary
    const bal = r.totalBalance;
    document.getElementById('feeSummary').innerHTML = [
        {l:'Total Billed',  v:'Rs.'+numFmt(r.totalBilled),  c:r.totalBilled>0?'#696cff':'#28c76f', bg:'#e8e8ff'},
        {l:'Total Paid',    v:'Rs.'+numFmt(r.totalPaid),    c:'#28c76f',  bg:'#e5f9ee'},
        {l:'Outstanding',   v:bal>0?'Rs.'+numFmt(bal):'✓ Clear', c:bal>0?'#ea5455':'#28c76f', bg:bal>0?'#ffeae9':'#e5f9ee'},
        {l:'Total Challans',v:r.challans.length,            c:'#ff9f43',  bg:'#fff5e0'},
    ].map(s=>`
        <div class="stat-card">
            <div class="stat-icon" style="background:${s.bg};color:${s.c}">
                <i class="icon-base ti tabler-receipt" style="font-size:1.25rem"></i>
            </div>
            <div>
                <div class="stat-val" style="color:${s.c};font-size:${String(s.v).length>7?'1rem':'1.4rem'}">${s.v}</div>
                <div class="stat-lbl">${s.l}</div>
            </div>
        </div>`).join('');

    const pillMap = {Paid:'pill-paid',Pending:'pill-pending',Overdue:'pill-overdue',Partial:'pill-partial',Cancelled:'pill-na'};
    if(!r.challans.length){
        document.getElementById('feeTableBody').innerHTML = '<tr><td colspan="9" style="text-align:center;color:var(--muted);padding:20px">No fee challans found</td></tr>';
        return;
    }
    document.getElementById('feeTableBody').innerHTML = r.challans.map((c,i)=>{
        const b = Math.max(0, parseFloat(c.balance||0));
        return `<tr>
            <td style="color:var(--muted)">${i+1}</td>
            <td><strong style="color:var(--accent)">${c.challan_number}</strong></td>
            <td>${c.month}</td>
            <td style="color:var(--muted)">${c.due_date}</td>
            <td>Rs.${numFmt(c.net_payable)}</td>
            <td style="color:${c.discount_amount>0?'#ea5455':'var(--muted)'}">
                ${c.discount_amount>0?'- Rs.'+numFmt(c.discount_amount):'—'}
            </td>
            <td style="color:#28c76f;font-weight:700">Rs.${numFmt(c.received)}</td>
            <td style="color:${b>0?'#ea5455':'#28c76f'};font-weight:700">
                ${b>0?'Rs.'+numFmt(b):'✓ Paid'}
            </td>
            <td><span class="pill ${pillMap[c.status]||'pill-na'}">${c.status}</span></td>
        </tr>`;
    }).join('');
});
</script>

<?php echo view('student_portal/_layout_bottom'); ?>