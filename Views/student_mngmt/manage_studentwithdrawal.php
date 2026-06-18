<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 16px rgba(105,108,255,.08);">
        <div class="card-datatable table-responsive">
            <table id="datatable" class="datatables-users table table-bordered table-sm">
                <thead class="border-top">
                    <tr>
                        <th></th>
                        <th>Class</th>
                        <th>Reg. #</th>
                        <th>Student Name</th>
                        <th>Father Name</th>
                        <th>Withdrawal Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <!-- WA Modal -->
    <div class="modal fade" id="waMessageModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
            <div class="modal-content" style="border-radius:18px;overflow:hidden;border:none;">
                <div id="waModalHeader" style="background:linear-gradient(135deg,#ea5455,#c23434);padding:1.1rem 1.5rem;position:relative;overflow:hidden;">
                    <div style="position:absolute;top:-40px;right:-40px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,.07);"></div>
                    <div class="d-flex align-items-center gap-3">
                        <div style="width:42px;height:42px;border-radius:11px;background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.3);display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:#fff;flex-shrink:0;">
                            <i class="ti tabler-brand-whatsapp"></i>
                        </div>
                        <div style="flex:1;">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <h6 class="text-white fw-bold mb-0" style="font-size:.92rem;">WhatsApp Message</h6>
                                <span class="badge" id="waModeChip" style="background:rgba(255,255,255,.2);color:#fff;font-size:.63rem;padding:2px 7px;border-radius:16px;">
                                    <span id="waModeChipText">Withdrawal</span>
                                </span>
                            </div>
                            <small style="color:rgba(255,255,255,.75);font-size:.7rem;">To: <strong id="waModalStudentName" class="text-white"></strong></small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                </div>
                <div class="modal-body p-0">
                    <input type="hidden" id="waStudentId">
                    <input type="hidden" id="waCurrentLink">
                    <input type="hidden" id="waCurrentMode" value="manual">
                    <div id="waLoadingState" class="text-center py-4">
                        <div class="spinner-border text-danger spinner-border-sm mb-2"></div>
                        <div class="text-muted" style="font-size:.78rem;">Loading...</div>
                    </div>
                    <div id="waMainContent" class="d-none p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">
                                <i class="ti tabler-device-mobile me-1 text-success"></i>WhatsApp Number
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f0fff4;border-color:#c3e6cb;color:#25d366;">
                                    <i class="ti tabler-brand-whatsapp"></i>
                                </span>
                                <input type="text" id="waModalPhone" class="form-control"
                                       placeholder="03001234567" style="border-color:#c3e6cb;"
                                       oninput="rebuildWaLink()">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <label class="form-label fw-semibold mb-0" style="font-size:.78rem;">
                                    <i class="ti tabler-message-2 me-1 text-success"></i>Message
                                </label>
                                <small class="text-muted" id="waCharCount" style="font-size:.7rem;">0 / 4096</small>
                            </div>
                            <textarea id="waModalMessage" class="form-control" rows="5"
                                      style="border-color:#c3e6cb;resize:vertical;font-size:.85rem;"
                                      oninput="onWaMsgInput()"></textarea>
                        </div>
                        <div id="waPanelManual" class="p-3 rounded-3" style="background:#f0fff4;border:1.5px solid #c3e6cb;">
                            <div class="fw-bold mb-2" style="font-size:.82rem;color:#155724;">
                                <i class="ti tabler-hand-click me-1"></i>Open in WhatsApp — No API needed
                            </div>
                            <a id="waOpenLink" href="#" target="_blank"
                               onclick="onManualLinkClick(event)"
                               style="display:flex;align-items:center;justify-content:center;gap:8px;padding:10px;border-radius:10px;background:linear-gradient(135deg,#25d366,#128c7e);color:#fff;text-decoration:none;font-weight:700;font-size:.88rem;">
                                <i class="ti tabler-brand-whatsapp"></i> Open in WhatsApp
                            </a>
                        </div>
                        <div id="waPanelApi" class="p-3 rounded-3 d-none" style="background:#f0f0ff;border:1.5px solid #dcdcff;">
                            <button type="button" id="waSendApiBtn" onclick="sendWhatsAppViaApi()"
                                    style="width:100%;padding:10px;border-radius:10px;background:linear-gradient(135deg,#696cff,#8a84ff);color:#fff;border:none;font-weight:700;cursor:pointer;">
                                <i class="ti tabler-send me-1"></i> Send via API
                            </button>
                        </div>
                        <div id="waPanelImage" class="d-none mt-3 p-3 rounded-3" style="background:#f5f0ff;border:1.5px solid #dcdcff;">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="ti tabler-photo text-primary" style="font-size:1rem;"></i>
                                <span class="fw-bold" style="font-size:.82rem;color:#4338ca;">Send as Image</span>
                            </div>
                            <div id="waImgPreview" style="display:none;margin-bottom:8px;">
                                <img id="waImgPreviewEl" src="" alt="" style="width:100%;border-radius:8px;">
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" id="waImgGenBtn" class="btn btn-sm btn-primary flex-1" onclick="generateWaImage(this)" style="flex:1;">
                                    <i class="ti tabler-photo me-1"></i>Generate Image
                                </button>
                                <a id="waImgDownload" href="#" download="wa-message.png" class="btn btn-sm btn-outline-primary" style="display:none;"><i class="ti tabler-download"></i></a>
                                <button type="button" id="waImgSend" class="btn btn-sm btn-success" style="display:none;"><i class="ti tabler-brand-whatsapp"></i></button>
                            </div>
                        </div>
                        <div id="waNotConfigured" class="d-none mt-3 p-2 rounded-3" style="background:#fff8f0;border:1px solid #ffd0a0;font-size:.76rem;">
                            <i class="ti tabler-alert-triangle me-1 text-warning"></i>
                            Not configured. <a href="<?= base_url('mws-whatsapp-integration') ?>" style="color:#d97706;font-weight:600;">Configure →</a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4" style="background:#f8f8ff;">
                    <small class="text-muted me-auto" style="font-size:.7rem;">
                        <i class="ti tabler-shield-check me-1 text-success"></i>Logged for school records
                    </small>
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/datatables-bs5/datatables-bootstrap5.js') ?>
    <?= script_tag('public/assets/js/shared/wa-modal.js') ?>
    <?= script_tag('public/assets/js/modules/students/mws-add-student-inquiry.js') ?>
    <?= script_tag('public/assets/js/mws-student-withdrawal.js') ?>
<?= $this->endSection() ?>