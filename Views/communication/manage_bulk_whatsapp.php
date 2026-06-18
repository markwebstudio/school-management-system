<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style {csp-style-nonce}>
.wa-card         { border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08); }
.recipient-pill  { display:inline-flex;align-items:center;gap:4px;font-size:.72rem;padding:2px 10px;border-radius:20px;background:#25d36618;color:#128c7e;border:1px solid #25d36630;margin:2px; }
.placeholder-tag { display:inline-block;font-size:.7rem;padding:1px 8px;border-radius:8px;background:#696cff18;color:#696cff;cursor:pointer;margin:1px; }
.campaign-row    { font-size:.8rem; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <?php if (empty($waSettings['wa_is_active'])): ?>
    <div class="alert alert-warning mb-4" style="border-radius:12px;">
        <i class="ti tabler-alert-triangle me-2"></i>
        <strong>WhatsApp API not configured.</strong>
        Messages will be logged but NOT automatically sent.
        <a href="<?= base_url('mws-whatsapp-integration') ?>" class="alert-link ms-2">Configure WhatsApp ?</a>
    </div>
    <?php endif ?>

    <div class="row g-4">

        <!-- -- LEFT: Compose & Send -------------------------------- -->
        <div class="col-xl-7">
            <div class="card wa-card">
                <div class="card-header">
                    <h5 class="fw-bold mb-0">
                        <i class="ti tabler-brand-whatsapp me-2" style="color:#25d366;"></i>
                        Compose Bulk Message
                    </h5>
                    <small class="text-muted">Send WhatsApp message to multiple recipients at once</small>
                </div>
                <div class="card-body">

                    <!-- Campaign Name -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Campaign Name</label>
                        <input type="text" id="campaignName" class="form-control"
                               value="Campaign <?= date('d M Y') ?>"
                               placeholder="e.g. Eid Holiday Notice">
                    </div>

                    <!-- Target Audience -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Send To <span class="text-danger">*</span>
                        </label>
                        <!--
                            PHASE 2: onchange="onTargetChange()" removed.
                            JS wires this via addEventListener in BulkWhatsapp.init().
                        -->
                        <select id="targetType" class="form-select">
                            <option value="All Students">All Active Students (parent WhatsApp)</option>
                            <option value="Class">Specific Class</option>
                            <option value="Fee Defaulters">Fee Defaulters Only</option>
                            <option value="Staff">All Active Staff</option>
                        </select>
                    </div>

                    <!-- Class selector — shown only when "Class" selected -->
                    <div id="classRow" style="display:none;" class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Select Classes</label>
                        <select id="classIds" class="form-select" multiple style="height:100px;">
                            <?php
                            $grouped = [];
                            foreach ($ActiveClasses as $r) {
                                $grouped[$r['class_id']] = $r['class_name'];
                            }
                            foreach ($grouped as $cId => $cn): ?>
                            <option value="<?= $cId ?>"><?= esc($cn) ?></option>
                            <?php endforeach ?>
                        </select>
                        <small class="text-muted" style="font-size:.7rem;">Hold Ctrl/Cmd to select multiple</small>
                    </div>

                    <!-- Preview Recipients -->
                    <div class="mb-3">
                        <button class="btn btn-sm btn-label-primary" id="btnPreview" type="button">
                            <i class="ti tabler-users me-1"></i>Preview Recipients
                        </button>
                        <span id="recipientCount" class="ms-2 text-muted" style="font-size:.78rem;"></span>
                    </div>
                    <div id="recipientPreview" style="display:none;background:#f8f8ff;border:1px solid #eeeeff;max-height:120px;overflow-y:auto;" class="mb-3 p-3 rounded">
                        <div id="recipientList"></div>
                    </div>

                    <!-- Message Composer -->
                    <div class="mb-2">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Message</label>
                        <div class="mb-2">
                            <small class="text-muted" style="font-size:.7rem;">Click to insert placeholder:</small><br>
                            <span class="placeholder-tag" data-ph="{student_name}">{student_name}</span>
                            <span class="placeholder-tag" data-ph="{father_name}">{father_name}</span>
                            <span class="placeholder-tag" data-ph="{name}">{name}</span>
                        </div>
                        <textarea id="messageBody" class="form-control" rows="7"
                                  placeholder="Type your message here...

Available placeholders:
{student_name} - Student's name
{father_name}  - Father's name
{name}         - Either name (auto-detected)"></textarea>
                        <div class="d-flex justify-content-between mt-1">
                            <small class="text-muted" style="font-size:.7rem;">
                                <span id="charCount">0</span> characters
                            </small>
                            <small class="text-muted" style="font-size:.7rem;" id="waStatusLabel">
                                <?php
                                $isApi = !empty($waSettings['wa_is_active'])
                                    && ($waSettings['wa_mode'] ?? 'manual') === 'api';
                                ?>
                                <i class="ti <?= $isApi ? 'tabler-circle-check text-success' : 'tabler-circle text-warning' ?> me-1"></i>
                                <?= $isApi ? 'API Mode — will auto-send' : 'Manual Mode — will log only' ?>
                            </small>
                        </div>
                    </div>

                    <button class="btn btn-success w-100 mt-2" id="btnSendBulk">
                        <i class="ti tabler-send me-1"></i>Send to All Recipients
                    </button>

                </div>
            </div>
        </div>

        <!-- -- RIGHT: Campaign History + Quick Templates ----------- -->
        <div class="col-xl-5">
            <div class="card wa-card">
                <div class="card-header">
                    <h6 class="fw-bold mb-0">Campaign History</h6>
                    <small class="text-muted">Recent bulk message campaigns</small>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($campaigns)): ?>
                    <div class="text-center py-5 text-muted" style="font-size:.82rem;">
                        <i class="ti tabler-history" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:8px;"></i>
                        No campaigns sent yet.
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 campaign-row">
                            <thead class="table-light">
                                <tr>
                                    <th>Campaign</th>
                                    <th>Target</th>
                                    <th>Sent</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($campaigns as $c):
                                    $sc = match ($c['status']) {
                                        'Sent'    => '#28c76f',
                                        'Failed'  => '#ea5455',
                                        'Sending' => '#ff9f43',
                                        default   => '#696cff',
                                    };
                                ?>
                                <tr>
                                    <td class="fw-semibold" style="max-width:120px;"
                                        title="<?= esc($c['campaign_name']) ?>">
                                        <?= esc(mb_strimwidth($c['campaign_name'], 0, 18, '...')) ?>
                                    </td>
                                    <td style="font-size:.74rem;color:#8892a4;">
                                        <?= esc($c['target_type']) ?>
                                    </td>
                                    <td>
                                        <span style="color:#28c76f;font-weight:700;"><?= $c['total_sent'] ?></span>
                                        <?php if ($c['total_failed'] > 0): ?>
                                        / <span style="color:#ea5455;"><?= $c['total_failed'] ?></span>
                                        <?php endif ?>
                                    </td>
                                    <td style="font-size:.72rem;color:#aaa;">
                                        <?= date('d M', strtotime($c['created_at'])) ?>
                                    </td>
                                    <td>
                                        <span style="font-size:.68rem;padding:1px 6px;border-radius:8px;
                                                     background:<?= $sc ?>18;color:<?= $sc ?>;font-weight:700;">
                                            <?= esc($c['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif ?>
                </div>
            </div>

            <!-- Quick Templates -->
            <div class="card wa-card mt-3">
                <div class="card-header">
                    <h6 class="fw-bold mb-0">Quick Templates</h6>
                </div>
                <div class="card-body p-3">
                    <?php
                    $templates = [
                        ['label' => 'Holiday Notice',  'msg' => "Dear Parent,\n\n{school_name} will remain closed on [DATE] due to [REASON].\n\nClasses will resume on [DATE].\n\nRegards,\nManagement"],
                        ['label' => 'Event Reminder',  'msg' => "Dear Parent,\n\nThis is a reminder that [EVENT NAME] will be held on [DATE] at [TIME].\n\nAll students must be present.\n\nRegards,\nManagement"],
                        ['label' => 'Result Ready',    'msg' => "Dear Parent,\n\nThe exam results of {student_name} are ready. Please visit school to collect the report card.\n\nRegards,\nManagement"],
                        ['label' => 'Meeting Notice',  'msg' => "Dear {father_name},\n\nYou are requested to visit school on [DATE] for a parent-teacher meeting.\n\nTime: [TIME]\n\nRegards,\nManagement"],
                    ];
                    foreach ($templates as $t): ?>
                    <button class="btn btn-sm btn-label-secondary w-100 mb-2 text-start tpl-btn"
                            data-msg="<?= htmlspecialchars($t['msg'], ENT_QUOTES) ?>">
                        <i class="ti tabler-template me-1"></i><?= esc($t['label']) ?>
                    </button>
                    <?php endforeach ?>
                </div>
            </div>

        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/communication/bulk-whatsapp.js') ?>
<?= $this->endSection() ?>