<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Breadcrumb info card -->
    <div class="card mb-4" style="border-radius:14px;border:none;border-left:4px solid #696cff;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div>
                    <h5 class="fw-bold mb-0"><?= esc($exam['exam_name']) ?></h5>
                    <small class="text-muted">
                        <?= esc($exam['exam_type']) ?> &nbsp;·&nbsp;
                        <?= date('d M Y', strtotime($exam['start_date'])) ?> — <?= date('d M Y', strtotime($exam['end_date'])) ?> &nbsp;·&nbsp;
                        Total: <?= $exam['total_marks'] ?> | Pass: <?= $exam['passing_marks'] ?>
                    </small>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= base_url('mws-exam-schedule') ?>" class="btn btn-label-secondary btn-sm">
                        <i class="ti tabler-arrow-left me-1"></i>Back to Exams
                    </a>
                    <button class="btn btn-primary btn-sm" id="btnAddExSub">
                        <i class="ti tabler-plus me-1"></i>Add Subject
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Subject Schedule Table -->
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header">
            <h6 class="fw-bold mb-0">Subject Date Schedule</h6>
            <small class="text-muted">Define which subject is on which date for each class</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Class</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Total</th>
                            <th>Theory</th>
                            <th>Practical</th>
                            <th>Pass</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="exSubTbody">
                        <?php if (empty($existingSubjects)): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                <i class="ti tabler-calendar-event" style="font-size:2rem;opacity:.2;display:block;margin-bottom:8px;"></i>
                                No subjects scheduled yet. Click "Add Subject" to begin.
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($existingSubjects as $i => $s): ?>
                        <tr id="exsub-<?= $s['exsub_id'] ?>">
                            <td><?= $i+1 ?></td>
                            <td class="fw-semibold"><?= esc($s['class_name']) ?></td>
                            <td class="fw-semibold text-primary"><?= esc($s['subject_name']) ?></td>
                            <td><?= date('d M Y', strtotime($s['exam_date'])) ?></td>
                            <td style="font-size:.78rem;color:#8892a4;">
                                <?= $s['start_time'] ? substr($s['start_time'],0,5).' – '.substr($s['end_time'],0,5) : '—' ?>
                            </td>
                            <td><?= $s['total_marks'] ?></td>
                            <td><?= $s['theory_marks'] ?></td>
                            <td><?= $s['practical_marks'] ?></td>
                            <td><?= $s['passing_marks'] ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-icon btn-text-primary rounded-pill btn-edit-exsub"
                                            data-row='<?= htmlspecialchars(json_encode($s), ENT_QUOTES) ?>'
                                            title="Edit">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-del-exsub"
                                            data-id="<?= $s['exsub_id'] ?>"
                                            title="Delete">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach ?>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Subject Modal -->
<div class="modal fade" id="exSubModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:520px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0"
                 style="background:linear-gradient(135deg,#696cff,#8a84ff);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="exSubModalTitle">Add Subject to Schedule</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="es_exsub_id">
                <input type="hidden" id="es_exam_id" value="<?= $exam['exam_id'] ?>">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Class <span class="text-danger">*</span></label>
                        <select id="es_class" class="form-select">
                            <option value="">-- Select Class --</option>
                            <?php
                            $grouped = [];
                            foreach ($ActiveClasses as $r) $grouped[$r['class_id']]['name'] = $r['class_name'];
                            foreach ($grouped as $cId => $c): ?>
                            <option value="<?= $cId ?>"><?= esc($c['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Subject <span class="text-danger">*</span></label>
                        <select id="es_subject" class="form-select">
                            <option value="">-- Select Subject --</option>
                            <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['subject_id'] ?>"><?= esc($s['subj_name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Exam Date <span class="text-danger">*</span></label>
                        <input type="date" id="es_date" class="form-control">
                    </div>
                    <div class="col-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Start Time</label>
                        <input type="time" id="es_start" class="form-control">
                    </div>
                    <div class="col-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">End Time</label>
                        <input type="time" id="es_end" class="form-control">
                    </div>
                    <div class="col-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Total Marks</label>
                        <input type="number" id="es_total" class="form-control" value="<?= $exam['total_marks'] ?>">
                    </div>
                    <div class="col-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Theory</label>
                        <input type="number" id="es_theory" class="form-control" value="75">
                    </div>
                    <div class="col-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Practical</label>
                        <input type="number" id="es_practical" class="form-control" value="25">
                    </div>
                    <div class="col-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Passing Marks</label>
                        <input type="number" id="es_passing" class="form-control" value="<?= $exam['passing_marks'] ?>">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm px-4" id="btnSaveExSub">
                    <i class="ti tabler-device-floppy me-1"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
window._PAGE = { TOTAL_MARKS: <?= (int)$exam['total_marks'] ?>, PASSING_MARKS: <?= (int)$exam['passing_marks'] ?> };
</script>
    <?= script_tag('public/assets/js/modules/exams/manage-exam-subjects.js') ?>
<?= $this->endSection() ?>