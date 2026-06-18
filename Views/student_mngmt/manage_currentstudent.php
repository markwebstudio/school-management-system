<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/bs-stepper/bs-stepper.css') ?>
    <?= link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
<style {csp-style-nonce}>
/* ── Modal: Image preview boxes ──────────────────────────────────── */
.img-preview-box{height:68px;display:flex;align-items:center;justify-content:center;border:1.5px dashed #d0d0e8;border-radius:8px;background:#f8f8fc;overflow:hidden;}
.img-preview-box img{max-height:56px;max-width:100%;object-fit:contain;cursor:pointer;}
.section-heading{font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#a5a5b8;padding-bottom:.4rem;border-bottom:1px solid #f0f0f8;margin:.75rem 0 .75rem;}
.content>.section-heading:first-child,.content>p.section-heading:first-child{margin-top:0;}
#wizard-create-app .bs-stepper-content .content{padding-top:0!important;}
#wizard-create-app .bs-stepper-content{padding-top:0!important;}
#feeTableWrapper table{border-collapse:separate;border-spacing:0;border-radius:10px;overflow:hidden;border:1px solid #e0e0f0;}
#feeTableWrapper thead th{font-size:.72rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;padding:12px 14px;border:none;white-space:nowrap;}
#feeTableWrapper tbody tr.fee-row{transition:background .15s;}
#feeTableWrapper tbody tr.fee-row:hover{background:#f8f8ff;}
#feeTableWrapper tbody td{padding:10px 12px;vertical-align:middle;border-color:#f0f0f8;font-size:.85rem;}
.fee-display-cell{display:inline-flex;align-items:center;gap:4px;background:#f8f8fc;border:1px solid #e8e8f8;border-radius:7px;padding:6px 10px;min-width:110px;}
.fee-display-cell.actual-cell{background:#f0f0ff;border-color:#d0d0ff;}
.fee-currency{font-size:.72rem;font-weight:700;color:#a5a5b8;flex-shrink:0;}
.fee-amount-display{font-size:.9rem;font-weight:600;color:#696cff;letter-spacing:.01em;}
.standard-display{color:#2e2e3a;}
.fee-input-wrap{display:inline-flex;align-items:center;border:1.5px solid #e0e0f0;border-radius:7px;overflow:hidden;min-width:110px;transition:border-color .15s;}
.fee-input-wrap:focus-within{border-color:#696cff;box-shadow:0 0 0 3px rgba(105,108,255,.1);}
.fee-prefix,.fee-suffix{background:#f5f5ff;color:#696cff;font-size:.72rem;font-weight:700;padding:0 8px;height:36px;display:flex;align-items:center;flex-shrink:0;border-right:1px solid #e0e0f0;}
.fee-suffix{border-right:none;border-left:1px solid #e0e0f0;}
.fee-input{border:none;outline:none;width:70px;height:36px;padding:0 8px;font-size:.85rem;background:#fff;}
.fee-input:read-only{background:#f8f8fc;color:#8d8d9f;cursor:default;}
.pct-wrap .fee-input{width:55px;}
.fee-select{border:1.5px solid #e0e0f0;border-radius:7px;height:36px;padding:0 8px;font-size:.82rem;color:#555;background:#fff;min-width:130px;transition:border-color .15s;}
.fee-select:focus{border-color:#696cff;box-shadow:0 0 0 3px rgba(105,108,255,.1);outline:none;}
#feeTableWrapper tfoot td{padding:12px 14px;font-size:.85rem;border-top:2px solid #e0e0f0;}
#feeTableWrapper tfoot .total-label{font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#a5a5b8;}
.fee-summary-card{border-radius:10px;padding:1rem 1.25rem;text-align:center;}
.fee-summary-card .fee-summary-label{font-size:.68rem;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:#a5a5b8;display:block;margin-bottom:4px;}
.fee-summary-card .fee-summary-value{font-size:1.2rem;font-weight:800;letter-spacing:-.01em;}
.step.step-completed .bs-stepper-circle{background:#28c76f!important;border-color:#28c76f!important;}
.step-inline-error{animation:fadeInDown .2s ease;}
@keyframes fadeInDown{from{opacity:0;transform:translateY(-6px);}to{opacity:1;transform:translateY(0);}}
/* ── WhatsApp modal styles (merged) ───────────────────────────── */
.wa-mode-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.68rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;}
.wa-mode-manual,.wa-mode-api{background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.3);color:#fff;}
.wa-action-panel{border-radius:12px;padding:14px;border:1.5px solid;}
.wa-panel-manual{background:#f0fff4;border-color:#c3e6cb;}
.wa-panel-api{background:#f0f0ff;border-color:#dcdcff;}
.wa-open-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border-radius:10px;font-size:.88rem;font-weight:700;border:none;cursor:pointer;text-decoration:none;transition:all .18s;width:100%;justify-content:center;}
.wa-open-btn:hover{transform:translateY(-1px);box-shadow:0 4px 16px rgba(37,211,102,.3);text-decoration:none;}
.wa-open-btn-green{background:linear-gradient(135deg,#25d366,#128c7e);color:#fff;}
.wa-send-api-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border-radius:10px;font-size:.88rem;font-weight:700;border:none;cursor:pointer;transition:all .18s;width:100%;justify-content:center;background:linear-gradient(135deg,#696cff,#8a84ff);color:#fff;}
.wa-send-api-btn:hover{transform:translateY(-1px);box-shadow:0 4px 16px rgba(105,108,255,.3);}
/* ── Dropdown caret fix (merged) ──────────────────────────────── */
.dropdown-toggle-custom::after{display:none!important;}
.dropdown-toggle-custom{vertical-align:middle;min-width:32px;height:28px;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
        <div class="card-datatable table-responsive">
            <table id="datatable" class="datatables-users table table-bordered table-sm">
                <thead class="border-top">
                    <tr>
                        <th></th>
                        <th>Class</th>
                        <th>Reg. #</th>
                        <th>Student Name</th>
                        <th>Father Name</th>
                        <th>Father Contact</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- WhatsApp Message Modal -->
<div class="modal fade" id="waMessageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <div class="modal-content" style="border-radius:18px;overflow:hidden;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div id="waModalHeader" style="background:linear-gradient(135deg,#25d366,#128c7e);padding:1.2rem 1.5rem;position:relative;overflow:hidden;">
                <div style="position:absolute;top:-40px;right:-40px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.08);pointer-events:none;"></div>
                <div style="position:absolute;bottom:-30px;left:20%;width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.05);pointer-events:none;"></div>
                <div class="d-flex align-items-center gap-3">
                    <div style="width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.3);display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:#fff;flex-shrink:0;">
                        <i class="ti tabler-brand-whatsapp"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h6 class="text-white fw-bold mb-0" style="font-size:.95rem;">WhatsApp Message</h6>
                            <span class="wa-mode-badge wa-mode-manual" id="waModeChip">
                                <i class="ti tabler-hand-click" style="font-size:.75rem;"></i>
                                <span id="waModeChipText">Manual</span>
                            </span>
                        </div>
                        <small style="color:rgba(255,255,255,.75);font-size:.72rem;">
                            To: <strong id="waModalStudentName" class="text-white"></strong>
                        </small>
                    </div>
                    <button type="button" class="btn-close btn-close-white flex-shrink-0" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-0">
                <input type="hidden" id="waStudentId">
                <input type="hidden" id="waCurrentLink">
                <input type="hidden" id="waCurrentMode" value="manual">
                <div id="waLoadingState" class="text-center py-4">
                    <div class="spinner-border text-success spinner-border-sm mb-2"></div>
                    <div class="text-muted" style="font-size:.78rem;">Loading student data...</div>
                </div>
                <div id="waMainContent" class="d-none p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            <i class="ti tabler-device-mobile me-1 text-success"></i>WhatsApp Number
                        </label>
                        <div class="input-group">
                            <span class="input-group-text" style="background:#f0fff4;border-color:#c3e6cb;color:#25d366;font-size:.85rem;">
                                <i class="ti tabler-brand-whatsapp"></i>
                            </span>
                            <input type="text" id="waModalPhone" class="form-control"
                                   placeholder="03001234567"
                                   style="border-color:#c3e6cb;font-size:.88rem;"
                                   oninput="rebuildWaLink()">
                        </div>
                        <div class="d-flex align-items-center gap-1 mt-1">
                            <i class="ti tabler-info-circle text-muted" style="font-size:.75rem;"></i>
                            <small class="text-muted" style="font-size:.7rem;">Auto-filled from student's WhatsApp No. or Father's Contact. You can edit it.</small>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label fw-semibold mb-0" style="font-size:.78rem;">
                                <i class="ti tabler-message-2 me-1 text-success"></i>Message
                            </label>
                            <small class="text-muted" style="font-size:.7rem;" id="waCharCount">0 / 4096</small>
                        </div>
                        <textarea id="waModalMessage" class="form-control" rows="5"
                                  placeholder="Type your message..."
                                  style="border-color:#c3e6cb;resize:vertical;font-size:.85rem;line-height:1.5;"
                                  oninput="onWaMsgInput()"></textarea>
                        <small class="text-muted" style="font-size:.7rem;">Placeholders like {student_name} are already replaced with real data.</small>
                    </div>
                    <div id="waPanelManual" class="wa-action-panel wa-panel-manual">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="ti tabler-hand-click text-success" style="font-size:1rem;"></i>
                            <span class="fw-bold" style="font-size:.82rem;color:#155724;">Open in WhatsApp — No API needed</span>
                        </div>
                        <p class="text-muted mb-3" style="font-size:.74rem;line-height:1.5;">
                            Click the button below. WhatsApp opens on your device with the number and message already filled in. Just press <strong>Send</strong> in WhatsApp.
                        </p>
                        <a id="waOpenLink" href="#" target="_blank" class="wa-open-btn wa-open-btn-green mb-2" onclick="onManualLinkClick(event)">
                            <i class="ti tabler-brand-whatsapp" style="font-size:1.1rem;"></i>
                            Open in WhatsApp
                        </a>
                        <div class="text-center mt-2">
                            <small class="text-muted" style="font-size:.7rem;">
                                <i class="ti tabler-lock" style="font-size:.7rem;"></i>
                                Your number is never shared with this system. The link opens WhatsApp directly.
                            </small>
                        </div>
                    </div>
                    <div id="waPanelApi" class="wa-action-panel wa-panel-api d-none">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="ti tabler-plug-connected text-primary" style="font-size:1rem;"></i>
                            <span class="fw-bold" style="font-size:.82rem;color:#333;">Send via API — automatic delivery</span>
                        </div>
                        <p class="text-muted mb-3" style="font-size:.74rem;line-height:1.5;">
                            Message will be sent automatically through your configured WhatsApp API without opening WhatsApp manually.
                        </p>
                        <button type="button" id="waSendApiBtn" class="wa-send-api-btn" onclick="sendWhatsAppViaApi()">
                            <i class="ti tabler-send" style="font-size:1.1rem;"></i>
                            Send via API
                        </button>
                    </div>
                    <div id="waPanelImage" class="d-none mt-3 p-3 rounded-3" style="background:#f5f0ff;border:1.5px solid #dcdcff;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="ti tabler-photo text-primary" style="font-size:1rem;"></i>
                            <span class="fw-bold" style="font-size:.82rem;color:#4338ca;">Send as Image</span>
                            <span class="badge bg-label-primary ms-auto" style="font-size:.62rem;">Professional Card</span>
                        </div>
                        <p class="text-muted mb-2" style="font-size:.74rem;">Generate a beautiful branded image card with your school logo. Download and share via WhatsApp.</p>
                        <div id="waImgPreview" style="display:none;margin-bottom:8px;">
                            <img id="waImgPreviewEl" src="" alt="" style="width:100%;border-radius:8px;border:1px solid #dcdcff;">
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="button" id="waImgGenBtn" class="btn btn-sm btn-primary flex-1" onclick="generateWaImage(this)" style="flex:1;">
                                <i class="ti tabler-photo me-1"></i>Generate Image
                            </button>
                            <a id="waImgDownload" href="#" download="wa-message.png" class="btn btn-sm btn-outline-primary" style="display:none;">
                                <i class="ti tabler-download"></i>
                            </a>
                            <button type="button" id="waImgSend" class="btn btn-sm btn-success" style="display:none;" onclick="void(0)">
                                <i class="ti tabler-brand-whatsapp"></i>
                            </button>
                        </div>
                    </div>
                    <div id="waNotConfigured" class="d-none mt-3 p-3 rounded-3" style="background:#fff8f0;border:1.5px solid #ffd0a0;">
                        <div class="d-flex align-items-start gap-2">
                            <i class="ti tabler-settings text-warning" style="font-size:1rem;margin-top:1px;flex-shrink:0;"></i>
                            <div>
                                <div class="fw-semibold" style="font-size:.82rem;color:#92400e;">WhatsApp not configured</div>
                                <div class="text-muted" style="font-size:.74rem;">Even without configuration, you can use Manual mode above to send messages for free.</div>
                                <a href="<?= base_url('mws-whatsapp-integration') ?>" class="fw-bold" style="font-size:.74rem;color:#d97706;">
                                    Configure WhatsApp integration →
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4 gap-2" style="background:#f8f8ff;">
                <small class="text-muted me-auto" style="font-size:.7rem;">
                    <i class="ti tabler-shield-check me-1 text-success"></i>
                    Messages are logged for school records
                </small>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<?= view('student_mngmt/student_edit_modal', [
    'CityNames'       => $CityNames,
    'ActiveClasses'   => $ActiveClasses,
    'RegistrationNum' => '',
    'FamilyCode'      => '',
]) ?>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script {csp-script-nonce}>window.ON_VIEW_PAGE = false;</script>
    <?= script_tag('public/assets/libs/moment/moment.js') ?>
    <?= script_tag('public/assets/libs/datatables-bs5/datatables-bootstrap5.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/popular.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/bootstrap5.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/auto-focus.js') ?>
    <?= script_tag('public/assets/libs/bs-stepper/bs-stepper.js') ?>
    <?= script_tag('public/assets/libs/bootstrap-select/bootstrap-select.js') ?>
    <?= script_tag('public/assets/libs/cleave-zen/cleave-zen.js') ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
    <?= script_tag('public/assets/js/helpers/image-cropper.js') ?>
    <?= script_tag('public/assets/js/shared/wa-modal.js') ?>
    <?= script_tag('public/assets/js/modules/students/student-actions.js') ?>
    <?= script_tag('public/assets/js/modules/students/mws-add-student-inquiry.js') ?>
    <?= script_tag('public/assets/js/modules/students/mws-current-students.js') ?>
<?= $this->endSection() ?>