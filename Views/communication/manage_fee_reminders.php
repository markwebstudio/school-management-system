<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <?php if (empty($waSettings['wa_is_active'])): ?>
    <div class="alert alert-warning mb-4" style="border-radius:12px;">
        <i class="ti tabler-alert-triangle me-2"></i>
        <strong>WhatsApp not configured.</strong> Reminders will be logged only.
        <a href="<?= base_url('mws-whatsapp-integration') ?>" class="alert-link ms-2">Configure →</a>
    </div>
    <?php endif ?>

    <?php
    /*
     * PHASE 2 — class/section map moved from inline <script> PHP loop to data attribute.
     *
     * BEFORE (inline — forced a <script> block with PHP inside):
     *   const secs = {};
     *   <?php foreach ($ActiveClasses as $r): ?>
     *   secs[...].push({id:...,name:'...'});
     *   <?php endforeach ?>
     *
     * AFTER — pure JSON in a data attribute, JS reads it cleanly:
     *   <div id="reminderPageData" data-sections='{"1":[...]}'></div>
     *
     * Also carries wa_is_active flag so JS can adjust behaviour without
     * an extra AJAX call.
     */
    $sectionsMap = [];
    foreach ($ActiveClasses as $r) {
        $sectionsMap[$r['class_id']][] = [
            'id'   => (int) $r['section_id'],
            'name' => $r['sec_name'],
        ];
    }
    ?>
    <div id="reminderPageData"
         data-sections='<?= json_encode($sectionsMap, JSON_HEX_APOS | JSON_HEX_QUOT) ?>'
         data-wa-active="<?= empty($waSettings['wa_is_active']) ? '0' : '1' ?>"></div>

    <div class="row g-4">

        <!-- ── Left: Filters + Defaulters ──────────────────────────────── -->
        <div class="col-xl-7">

            <div class="card mb-4" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header">
                    <h5 class="fw-bold mb-0">
                        <i class="ti tabler-bell-ringing me-2 text-warning"></i>Fee Defaulters
                    </h5>
                    <small class="text-muted">Find students with pending/overdue fee challans</small>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">Month</label>
                            <input type="month" id="fMonth" class="form-control"
                                   value="<?= $currentMonth ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">Class</label>
                            <select id="fClass" class="form-select">
                                <option value="">All Classes</option>
                                <?php
                                $grouped = [];
                                foreach ($ActiveClasses as $r) {
                                    $grouped[$r['class_id']] = $r['class_name'];
                                }
                                foreach ($grouped as $id => $name): ?>
                                <option value="<?= $id ?>"><?= esc($name) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">Section</label>
                            <select id="fSection" class="form-select" disabled>
                                <option value="">All</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-primary w-100" id="btnLoadDef">
                                <i class="ti tabler-search me-1"></i>Load
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary pills -->
            <div class="row g-3 mb-3" id="defSummary"></div>

            <!-- Defaulters table -->
            <div class="card"
                 id="defTableCard"
                 style="display:none;border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0">Fee Defaulters</h6>
                    <div class="d-flex gap-2 align-items-center">
                        <!--
                            PHASE 2: No onclick/onchange here.
                            JS wires the checkboxes via event delegation on #defTbody.
                        -->
                        <input type="checkbox" id="checkAllDef">
                        <label for="checkAllDef" style="font-size:.76rem;margin:0;">Select All</label>
                        <span id="selectedDefCount"
                              class="badge bg-label-warning ms-2"
                              style="display:none;font-size:.72rem;"></span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th><input type="checkbox" id="bulkCheckAll"></th>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Challan</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>WhatsApp</th>
                                </tr>
                            </thead>
                            <tbody id="defTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <!-- ── Right: Message Composer ──────────────────────────────────── -->
        <div class="col-xl-5">
            <div class="card"
                 style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);
                        position:sticky;top:76px;">
                <div class="card-header">
                    <h6 class="fw-bold mb-0">Reminder Message</h6>
                    <small class="text-muted">Compose message for selected defaulters</small>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <small class="text-muted" style="font-size:.7rem;">
                            Click to insert placeholder:
                        </small><br>
                        <?php foreach ([
                            '{student_name}', '{father_name}', '{challan_number}',
                            '{month}', '{amount}', '{due_date}', '{school_name}',
                        ] as $ph): ?>
                        <span class="ph-tag"
                              data-ph="<?= $ph ?>"
                              style="display:inline-block;font-size:.68rem;padding:1px 8px;
                                     border-radius:8px;background:#ff9f4318;color:#ff9f43;
                                     cursor:pointer;margin:1px;"><?= $ph ?></span>
                        <?php endforeach ?>
                    </div>
                    <textarea id="reminderMsg" class="form-control mb-3" rows="10"
                              placeholder="Type reminder message..."><?= esc(
                        $waSettings['tpl_fee']
                            ?? "Dear {father_name},\n\nThis is a reminder that the fee challan {challan_number} for {student_name} of amount Rs. {amount} for the month of {month} is pending.\n\nDue Date: {due_date}\n\nPlease pay as soon as possible to avoid late fine.\n\nRegards,\n{school_name}"
                    ) ?></textarea>
                    <button class="btn btn-success w-100" id="btnSendReminders" disabled>
                        <i class="ti tabler-send me-1"></i>Send Reminders to Selected
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/communication/fee-reminders.js') ?>
<?= $this->endSection() ?>