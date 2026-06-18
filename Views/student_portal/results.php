<?php
/**
 * Student Portal — Results
 * SAVE TO: app/Views/student_portal/results.php
 */
$active_page = 'results';
echo view('student_portal/_layout_top', compact('student','school','title','active_page','exams'));
?>

<div class="sp-card">
    <div class="sp-card-header">
        <div class="sp-card-title"><i class="icon-base ti tabler-chart-bar me-1"></i>My Exam Results</div>
        <div style="font-size:.72rem;color:var(--muted)">Only published results are visible</div>
    </div>
    <div class="sp-card-body">
        <?php if(empty($exams)): ?>
            <div style="text-align:center;padding:40px;color:var(--muted)">
                <i class="icon-base ti tabler-chart-bar" style="font-size:3rem;display:block;margin-bottom:8px;opacity:.2"></i>
                No published results yet. Check back after your exams.
            </div>
        <?php else: ?>
            <!-- Exam selector -->
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px">
                <?php foreach($exams as $i=>$exam): ?>
                <button class="exam-btn" data-id="<?= $exam['exam_id'] ?>"
                    onclick="loadResult(<?= $exam['exam_id'] ?>, this)"
                    style="padding:6px 14px;border-radius:20px;font-size:.78rem;font-weight:600;border:1.5px solid var(--border);background:<?= $i===0?'var(--primary)':'#fff' ?>;color:<?= $i===0?'#fff':'var(--muted)' ?>;cursor:pointer;transition:all .15s">
                    <?= esc($exam['exam_title']) ?>
                    <span style="font-size:.65rem;opacity:.7;margin-left:3px"><?= date('M Y',strtotime($exam['start_date']??'now')) ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <div id="resultContent">
                <div class="sp-loading"><div class="spin"></div><div>Loading result...</div></div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if(!empty($exams)): ?>
<script {csp-script-nonce}>
function loadResult(examId, btn){
    document.querySelectorAll('.exam-btn').forEach(b=>{
        b.style.background='#fff'; b.style.color='var(--muted)'; b.style.borderColor='var(--border)';
    });
    if(btn){ btn.style.background='var(--primary)'; btn.style.color='#fff'; btn.style.borderColor='var(--primary)'; }

    document.getElementById('resultContent').innerHTML = '<div class="sp-loading"><div class="spin"></div><div>Loading...</div></div>';

    $.get(BASE_URL+'student/results/data', {exam_id: examId}, function(r){
        if(!r.status){
            document.getElementById('resultContent').innerHTML = `<div style="text-align:center;padding:30px;color:var(--muted)">${r.message}</div>`;
            return;
        }
        const res   = r.result;
        const marks = r.marks || [];
        const pct   = parseFloat(res.percentage||0).toFixed(1);
        const passed= res.result_status === 'Pass';
        const grade = res.grade || '';

        let html = `
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:20px">
            <div style="background:${passed?'#e5f9ee':'#ffeae9'};border-radius:12px;padding:16px;text-align:center">
                <div style="font-size:2.2rem;font-weight:800;color:${passed?'#28c76f':'#ea5455'}">${pct}%</div>
                <div style="font-size:.7rem;color:var(--muted);margin-top:2px">Percentage</div>
            </div>
            <div style="background:#e8e8ff;border-radius:12px;padding:16px;text-align:center">
                <div style="font-size:2.2rem;font-weight:800;color:#696cff">${grade||'—'}</div>
                <div style="font-size:.7rem;color:var(--muted);margin-top:2px">Grade</div>
            </div>
            <div style="background:#fff5e0;border-radius:12px;padding:16px;text-align:center">
                <div style="font-size:2.2rem;font-weight:800;color:#ff9f43">#${r.classRank}</div>
                <div style="font-size:.7rem;color:var(--muted);margin-top:2px">Class Rank</div>
            </div>
        </div>
        <div style="margin-bottom:16px">
            <div style="display:flex;justify-content:space-between;font-size:.72rem;color:var(--muted);margin-bottom:4px">
                <span>Overall Score: <strong style="color:var(--text)">${res.total_obtained||0} / ${res.grand_total||0}</strong></span>
                <span><strong style="color:${passed?'#28c76f':'#ea5455'}">${passed?'PASS':'FAIL'}</strong></span>
            </div>
            <div class="progress-wrap" style="height:12px"><div class="progress-bar" style="width:${Math.min(100,pct)}%;background:${passed?'linear-gradient(90deg,#28c76f,#48da89)':'linear-gradient(90deg,#ea5455,#ff6b6b)'}"></div></div>
        </div>`;

        if(marks.length){
            html += `<table class="sp-table">
                <thead><tr><th>Subject</th><th>Max Marks</th><th>Pass Marks</th><th>Obtained</th><th>%</th><th>Status</th></tr></thead>
                <tbody>`;
            marks.forEach(m => {
                const subPct = m.max_marks > 0 ? Math.round(m.obtained_marks / m.max_marks * 100) : 0;
                const subPass = !m.is_absent && m.obtained_marks >= m.pass_marks;
                html += `<tr>
                    <td><strong>${m.subject_name}</strong></td>
                    <td>${m.max_marks}</td>
                    <td style="color:var(--muted)">${m.pass_marks}</td>
                    <td style="font-weight:700;color:${subPass?'#28c76f':'#ea5455'}">${m.is_absent?'<span style="color:#aaa">Absent</span>':m.obtained_marks}</td>
                    <td style="color:var(--muted)">${m.is_absent?'—':subPct+'%'}</td>
                    <td><span class="pill ${subPass?'pill-pass':'pill-fail'}">${m.is_absent?'Absent':subPass?'Pass':'Fail'}</span></td>
                </tr>`;
            });
            html += `</tbody></table>`;
        }

        document.getElementById('resultContent').innerHTML = html;
    });
}

// Auto-load first exam
loadResult(<?= $exams[0]['exam_id'] ?>, document.querySelector('.exam-btn'));
</script>
<?php endif; ?>

<?php echo view('student_portal/_layout_bottom'); ?>