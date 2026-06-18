<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header"><h5 class="fw-bold mb-0">Report Cards</h5><small class="text-muted">Print individual or batch report cards</small></div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Exam <span class="text-danger">*</span></label>
                    <select id="rcExam" class="form-select">
                        <option value="">-- Select Exam --</option>
                        <?php foreach ($exams as $e): ?>
                        <option value="<?= $e['exam_id'] ?>"><?= esc($e['exam_name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Class</label>
                    <select id="rcClass" class="form-select">
                        <option value="">-- Class --</option>
                        <?php
                        $grouped = [];
                        foreach ($ActiveClasses as $rr) $grouped[$rr['class_id']]['name'] = $rr['class_name'];
                        foreach ($grouped as $cId => $cc): ?>
                        <option value="<?= $cId ?>"><?= esc($cc['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Section</label>
                    <select id="rcSection" class="form-select" disabled><option value="">-- Section --</option></select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <a id="btnPrintClass" href="#" target="_blank" class="btn btn-primary flex-fill">
                        <i class="ti tabler-printer me-1"></i>Print All Cards
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body text-center py-5 text-muted">
            <i class="ti tabler-id" style="font-size:3rem;opacity:.2;display:block;margin-bottom:10px;"></i>
            Select Exam + Class + Section, then click <strong>Print All Cards</strong> to print report cards for the entire class.<br>
            <small class="mt-2 d-block">Or go to <a href="<?= base_url('mws-view-results') ?>">View Results</a> to print individual student cards.</small>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('footerscripts') ?>
<script <?= csp_script_nonce() ?>>
const secs={};
<?php foreach ($ActiveClasses as $rr): ?>
if(!secs[<?= $rr['class_id'] ?>])secs[<?= $rr['class_id'] ?>]=[];
secs[<?= $rr['class_id'] ?>].push({id:<?= $rr['section_id'] ?>,name:'<?= esc($rr['sec_name']) ?>'});
<?php endforeach ?>
document.addEventListener('DOMContentLoaded',function(){
    document.getElementById('rcClass').addEventListener('change',function(){
        const s=document.getElementById('rcSection');
        s.innerHTML='<option value="">-- Section --</option>';
        if(!this.value){s.disabled=true;return;}
        (secs[this.value]||[]).forEach(x=>s.insertAdjacentHTML('beforeend',`<option value="${x.id}">${x.name}</option>`));
        s.disabled=false;updateLink();
    });
    ['rcExam','rcSection'].forEach(id=>document.getElementById(id).addEventListener('change',updateLink));
});
function updateLink(){
    const ei=document.getElementById('rcExam').value,ci=document.getElementById('rcClass').value,si=document.getElementById('rcSection').value;
    const btn=document.getElementById('btnPrintClass');
    if(ei&&ci&&si){
        btn.href=`${BASE_URL}mws-report-cards/class/${ei}/${ci}/${si}`;
    } else {
        btn.href='#';
    }
}
</script>
<?= $this->endSection() ?>