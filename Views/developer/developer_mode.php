<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style {csp-style-nonce}>
:root { --dev-purple:#696cff; --dev-dark:#2e2b4a; }

/* Module Tree */
.module-tree { display:flex; flex-direction:column; gap:10px; }
.mod-main { border:1.5px solid #e0e0f0; border-radius:12px; overflow:hidden; transition:box-shadow .2s; }
.mod-main:hover { box-shadow:0 2px 14px rgba(105,108,255,.1); }
.mod-main-hdr { display:flex; align-items:center; gap:10px; padding:12px 16px; cursor:pointer; background:#fff; user-select:none; }
.mod-main-hdr:hover { background:#fafaff; }
.mod-icon { width:36px; height:36px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:1rem; flex-shrink:0; }
.mod-name  { flex:1; font-weight:700; font-size:.88rem; color:#2e2b4a; }
.mod-url   { font-size:.7rem; color:#8892a4; font-family:monospace; }
.mod-price { font-size:.72rem; font-weight:700; color:#696cff; background:#f0f0ff; padding:2px 8px; border-radius:12px; }
.mod-arrow { font-size:.75rem; color:#aaa; transition:transform .2s; }
.mod-arrow.open { transform:rotate(90deg); }

/* Toggle switch */
.tog { position:relative; width:40px; height:22px; flex-shrink:0; }
.tog input { opacity:0; width:0; height:0; }
.tog-slider { position:absolute; cursor:pointer; inset:0; background:#ccc; border-radius:22px; transition:.2s; }
.tog-slider::before { content:''; position:absolute; height:16px; width:16px; left:3px; bottom:3px; background:#fff; border-radius:50%; transition:.2s; }
.tog input:checked + .tog-slider { background:var(--dev-purple); }
.tog input:checked + .tog-slider::before { transform:translateX(18px); }
.tog.sm { width:32px; height:18px; }
.tog.sm .tog-slider::before { height:12px; width:12px; }
.tog.sm input:checked + .tog-slider::before { transform:translateX(14px); }

/* Sub/inner rows */
.mod-sub-list  { background:#f9f9ff; border-top:1px solid #eeeeff; }
.mod-sub-row   { display:flex; align-items:center; gap:8px; padding:9px 16px 9px 48px; border-bottom:1px solid #f0f0f8; }
.mod-sub-row:last-child { border-bottom:none; }
.mod-inner-list { background:#f4f4ff; }
.mod-inner-row  { display:flex; align-items:center; gap:8px; padding:7px 16px 7px 72px; border-bottom:1px solid #eceeff; font-size:.8rem; }
.mod-inner-row:last-child { border-bottom:none; }
.expand-btn { background:none; border:none; cursor:pointer; font-size:.72rem; color:#696cff; padding:0; text-decoration:underline; }

/* Settings panels */
.dev-card { border:none; border-radius:14px; box-shadow:0 2px 16px rgba(105,108,255,.07); margin-bottom:20px; }
.dev-card .card-header { background:linear-gradient(135deg,var(--dev-purple),#8a84ff); border-radius:14px 14px 0 0; padding:.85rem 1.25rem; }
.dev-card .card-header h6 { color:#fff; margin:0; font-size:.82rem; font-weight:700; letter-spacing:.07em; text-transform:uppercase; }

/* Birthday cards */
.bday-card  { border:1.5px solid #ffd6e7; border-radius:12px; padding:12px; display:flex; align-items:center; gap:10px; background:#fff9fc; transition:all .18s; }
.bday-card:hover { border-color:#ff6b9d; box-shadow:0 2px 12px rgba(255,107,157,.15); }
.bday-today { border-color:#ffd700; background:#fffdf0; }
.bday-avatar { width:44px; height:44px; border-radius:50%; object-fit:cover; flex-shrink:0; }
.bday-init   { width:44px; height:44px; border-radius:50%; background:linear-gradient(135deg,#ff6b9d,#ffb3d1); color:#fff; font-size:1rem; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.bday-name   { font-weight:700; font-size:.85rem; }
.bday-sub    { font-size:.72rem; color:#8892a4; }
.bday-badge  { font-size:.65rem; font-weight:800; padding:2px 8px; border-radius:12px; }
.badge-today { background:#fff0c0; color:#b8860b; border:1px solid #ffd700; }
.badge-tmrw  { background:#e8f5e9; color:#2e7d32; border:1px solid #c8e6c9; }

/* Image preview */
.img-preview-wrap { border:1.5px dashed #dcdcff; border-radius:12px; background:#f8f8ff; display:flex; align-items:center; justify-content:center; min-height:180px; overflow:hidden; }
.img-preview-wrap img { max-width:100%; border-radius:8px; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $devMode = $settings['dev_mode'] ?? '0'; ?>
<div class="container-xxl flex-grow-1 container-p-y">

<!-- Dev Mode Banner -->
<div class="alert mb-4 d-flex align-items-center gap-3 p-3"
     style="background:<?= $devMode ? 'linear-gradient(135deg,#696cff,#8a84ff)' : '#f0f0ff' ?>;border-radius:12px;border:none;">
    <div style="width:42px;height:42px;border-radius:10px;background:<?= $devMode ? 'rgba(255,255,255,.2)' : '#e0e0ff' ?>;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;color:<?= $devMode ? '#fff' : '#696cff' ?>">
        <i class="ti tabler-code"></i>
    </div>
    <div style="flex:1;">
        <div class="fw-bold <?= $devMode ? 'text-white' : '' ?>" style="font-size:.9rem;">
            Developer Mode <?= $devMode ? '&#9989; ACTIVE' : '&#10060; INACTIVE' ?>
        </div>
        <small style="<?= $devMode ? 'color:rgba(255,255,255,.75)' : 'color:#8892a4' ?>;font-size:.75rem;">
            <?= $devMode ? 'All developer controls are visible. Disable before deploying to client.' : 'Enable developer mode to access full module controls.' ?>
        </small>
    </div>
    <!--
        PHASE 2: onchange="saveSingleSetting(...)" removed.
        Wired via DevMode.init() event delegation on [data-save-setting] attributes.
    -->
    <label class="tog">
        <input type="checkbox" id="devModeToggle"
               <?= $devMode ? 'checked' : '' ?>
               data-save-setting="dev_mode"
               data-save-bool="1">
        <span class="tog-slider"></span>
    </label>
</div>

<!-- Tab navigation -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="?tab=modules"  class="btn btn-sm <?= $activeTab==='modules'  ? 'btn-primary' : 'btn-label-secondary' ?>">
        <i class="ti tabler-layout-sidebar me-1"></i>Module Control
    </a>
    <a href="?tab=app"      class="btn btn-sm <?= $activeTab==='app'      ? 'btn-primary' : 'btn-label-secondary' ?>">
        <i class="ti tabler-settings-2 me-1"></i>App Settings
    </a>
    <a href="?tab=birthday" class="btn btn-sm <?= $activeTab==='birthday' ? 'btn-primary' : 'btn-label-secondary' ?>">
        <i class="ti tabler-cake me-1"></i>Birthdays
    </a>
    <a href="?tab=waimage"  class="btn btn-sm <?= $activeTab==='waimage'  ? 'btn-primary' : 'btn-label-secondary' ?>">
        <i class="ti tabler-photo me-1"></i>WA Image
    </a>
    <a href="?tab=footer"   class="btn btn-sm <?= $activeTab==='footer'   ? 'btn-primary' : 'btn-label-secondary' ?>">
        <i class="ti tabler-copyright me-1"></i>Footer
    </a>
    <a href="?tab=builder"  class="btn btn-sm <?= $activeTab==='builder'  ? 'btn-primary' : 'btn-label-secondary' ?>">
        <i class="ti tabler-layout-grid-add me-1"></i>Page Builder
    </a>
</div>

<div class="row g-4">

<!-- LEFT: Module Control -->
<div class="col-lg-7 col-12" id="tab-modules" style="<?= $activeTab !== 'modules' ? 'display:none;' : '' ?>">
    <div class="dev-card card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h6><i class="ti tabler-layout-sidebar me-2"></i>Module &amp; Page Control</h6>
            <div class="d-flex gap-2">
                <!--
                    PHASE 2: onclick="toggleAll(1/0)" removed.
                    Buttons use data-toggle-all attribute; JS wires via addEventListener.
                -->
                <button type="button" class="btn btn-sm"
                        style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3);font-size:.72rem;"
                        data-toggle-all="1">Enable All</button>
                <button type="button" class="btn btn-sm"
                        style="background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.2);font-size:.72rem;"
                        data-toggle-all="0">Disable All</button>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="module-tree" id="moduleTree">
                <?php foreach ($pages as $page):
                    $icon  = $page['img_path'] ?? 'ti tabler-apps';
                    $isOn  = $page['page_status'] == '1';
                    $isCore= $page['is_core']    ?? 0;
                    $price = (int)($page['module_price'] ?? 0);
                    $colors= ['#696cff','#28c76f','#ea5455','#ff9f43','#00cfe8','#7367f0'];
                    $ci    = $page['page_filterid'] % count($colors);
                ?>
                <div class="mod-main" id="main_<?= $page['page_id'] ?>">
                    <!--
                        PHASE 2: onclick="toggleMainExpand(...)" removed.
                        Uses data-expand-page attribute; JS wires via event delegation.
                    -->
                    <div class="mod-main-hdr" data-expand-page="<?= $page['page_id'] ?>">
                        <div class="mod-icon" style="background:<?= $colors[$ci] ?>22;color:<?= $colors[$ci] ?>;">
                            <i class="icon-base <?= esc($icon) ?>"></i>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div class="mod-name"><?= esc($page['page_name']) ?></div>
                            <?php if (!empty($page['page_url'])): ?>
                            <div class="mod-url">/<?= esc($page['page_url']) ?></div>
                            <?php endif ?>
                        </div>
                        <?php if ($price > 0): ?>
                        <span class="mod-price">Rs. <?= number_format($price) ?></span>
                        <?php endif ?>
                        <?php if (!$isCore): ?>
                        <label class="tog" onclick="event.stopPropagation()">
                            <!--
                                PHASE 2: onchange="toggleMainPage(...)" removed.
                                Uses data-toggle-page attribute; JS wires via event delegation.
                            -->
                            <input type="checkbox" <?= $isOn ? 'checked' : '' ?>
                                   data-toggle-page="<?= $page['page_id'] ?>">
                            <span class="tog-slider"></span>
                        </label>
                        <?php else: ?>
                        <span class="badge bg-label-secondary" style="font-size:.6rem;">CORE</span>
                        <?php endif ?>
                        <?php if ($page['sub_count'] > 0): ?>
                        <i class="ti tabler-chevron-right mod-arrow" id="arrow_<?= $page['page_id'] ?>"></i>
                        <?php endif ?>
                    </div>
                    <div class="mod-sub-list" id="sub_<?= $page['page_id'] ?>" style="display:none;"></div>
                </div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>

<!-- RIGHT: Settings + Birthday (modules tab) -->
<div class="col-lg-5 col-12" id="tab-modules-right">

    <!-- App Settings (sidebar panel) -->
    <div class="dev-card card">
        <div class="card-header"><h6><i class="ti tabler-settings me-2"></i>App Settings</h6></div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Client / School Name</label>
                    <input type="text" id="set_client_name" class="form-control form-control-sm"
                           value="<?= esc($settings['client_name'] ?? '') ?>" placeholder="Edugate School System">
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">App Version</label>
                    <input type="text" id="set_app_version" class="form-control form-control-sm"
                           value="<?= esc($settings['app_version'] ?? '1.0.0') ?>">
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">License Expiry</label>
                    <input type="date" id="set_license_expiry" class="form-control form-control-sm"
                           value="<?= esc($settings['license_expiry'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">License Key</label>
                    <input type="text" id="set_license_key" class="form-control form-control-sm"
                           value="<?= esc($settings['license_key'] ?? '') ?>" placeholder="XXXX-XXXX-XXXX-XXXX">
                </div>
                <div class="col-12">
                    <!--
                        PHASE 2: onclick="saveAllSettings()" removed — data attribute used.
                    -->
                    <button type="button" class="btn btn-primary btn-sm w-100" data-save-all-settings="1">
                        <i class="ti tabler-device-floppy me-1"></i>Save App Settings
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- WhatsApp Image Settings -->
    <div class="dev-card card">
        <div class="card-header"><h6><i class="ti tabler-photo me-2"></i>WhatsApp Image Mode</h6></div>
        <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded-3" style="background:#f0fff4;border:1px solid #c3e6cb;">
                <div>
                    <div class="fw-semibold" style="font-size:.84rem;">Enable Image Messages</div>
                    <small class="text-muted" style="font-size:.72rem;">Show "Send as Image" option on all WA buttons</small>
                </div>
                <label class="tog">
                    <input type="checkbox" id="set_wa_image"
                           <?= ($settings['wa_image_enabled'] ?? '1') == '1' ? 'checked' : '' ?>
                           data-save-setting="wa_image_enabled" data-save-bool="1">
                    <span class="tog-slider"></span>
                </label>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold" style="font-size:.76rem;">Header Color</label>
                    <input type="color" id="set_hdr_bg" class="form-control form-control-sm form-control-color w-100"
                           value="<?= esc($settings['wa_image_header_bg'] ?? '#25d366') ?>"
                           data-save-setting="wa_image_header_bg">
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold" style="font-size:.76rem;">Footer Color</label>
                    <input type="color" id="set_ftr_bg" class="form-control form-control-sm form-control-color w-100"
                           value="<?= esc($settings['wa_image_footer_bg'] ?? '#075e54') ?>"
                           data-save-setting="wa_image_footer_bg">
                </div>
            </div>
        </div>
    </div>

    <!-- Birthday Notifications (sidebar) -->
    <div class="dev-card card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h6 class="mb-0"><i class="ti tabler-cake me-2"></i>Birthday Notifications</h6>
            <button type="button" class="btn btn-sm"
                    style="background:rgba(255,255,255,.2);color:#fff;border:none;font-size:.72rem;"
                    data-load-birthdays="1">
                <i class="ti tabler-refresh me-1"></i>Refresh
            </button>
        </div>
        <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between mb-3 p-2 rounded-3" style="background:#fff9fc;border:1px solid #ffd6e7;">
                <div>
                    <span class="fw-semibold" style="font-size:.82rem;">Birthday Alerts</span>
                    <small class="text-muted d-block" style="font-size:.7rem;">Show birthday notification on dashboard</small>
                </div>
                <label class="tog">
                    <input type="checkbox" <?= ($settings['birthday_notify'] ?? '1') == '1' ? 'checked' : '' ?>
                           data-save-setting="birthday_notify" data-save-bool="1">
                    <span class="tog-slider"></span>
                </label>
            </div>
            <div id="birthdayList">
                <div class="text-center py-3 text-muted">
                    <span class="spinner-border spinner-border-sm me-2 text-pink"></span>Loading birthdays...
                </div>
            </div>
        </div>
    </div>

</div><!-- /right column -->
</div><!-- /row modules tab -->

<!-- Birthday Card / Image Preview Modal -->
<div class="modal fade" id="imagePreviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:520px;">
        <div class="modal-content" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="imgModalTitle">
                    <i class="ti tabler-photo me-2 text-primary"></i>Preview
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="img-preview-wrap mb-3">
                    <div id="imgPreviewLoader" class="text-center py-4 text-muted">
                        <span class="spinner-border spinner-border-sm me-2"></span>Generating image...
                    </div>
                    <img id="imgPreviewEl" src="" alt="" style="display:none;width:100%;">
                </div>
                <textarea id="imgMessageTxt" class="form-control form-control-sm" rows="3"
                          style="font-size:.8rem;" placeholder="Message preview..."></textarea>
            </div>
            <div class="modal-footer border-0 gap-2">
                <a id="imgDownloadBtn" href="#" download="wa-card.png" class="btn btn-primary btn-sm">
                    <i class="ti tabler-download me-1"></i>Download Image
                </a>
                <button type="button" class="btn btn-success btn-sm" id="imgSendWaBtn">
                    <i class="ti tabler-brand-whatsapp me-1"></i>Open in WhatsApp
                </button>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- App Settings Tab -->
<div id="tab-app" style="<?= $activeTab !== 'app' ? 'display:none;' : '' ?>">
    <div class="row g-4">
        <div class="col-lg-6 col-12">
            <div class="dev-card card">
                <div class="card-header"><h6><i class="ti tabler-settings-2 me-2"></i>Application Settings</h6></div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">Client / School Name</label>
                            <input type="text" id="set_client_name2" class="form-control form-control-sm"
                                   value="<?= esc($settings['client_name'] ?? '') ?>" placeholder="School Name">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">App Version</label>
                            <input type="text" id="set_app_version2" class="form-control form-control-sm"
                                   value="<?= esc($settings['app_version'] ?? '1.0.0') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">License Expiry</label>
                            <input type="date" id="set_license_expiry2" class="form-control form-control-sm"
                                   value="<?= esc($settings['license_expiry'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">License Key</label>
                            <input type="text" id="set_license_key2" class="form-control form-control-sm"
                                   value="<?= esc($settings['license_key'] ?? '') ?>" placeholder="XXXX-XXXX-XXXX-XXXX">
                        </div>
                        <div class="col-12">
                            <button type="button" class="btn btn-primary btn-sm w-100"
                                    data-save-all-settings="2">
                                <i class="ti tabler-device-floppy me-1"></i>Save Settings
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-12">
            <div class="dev-card card mb-3">
                <div class="card-header"><h6><i class="ti tabler-palette me-2"></i>Theme Colors</h6></div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">Header Color</label>
                            <div class="input-group input-group-sm">
                                <input type="color" id="color_navbar" class="form-control form-control-color" style="width:44px;padding:2px 3px;"
                                       value="<?= esc($_devSettings['navbar_bg'] ?? '#ffffff') ?>"
                                       oninput="document.getElementById('navbar_hex').value=this.value">
                                <input type="text" id="navbar_hex" class="form-control" style="font-size:.78rem;"
                                       value="<?= esc($_devSettings['navbar_bg'] ?? '#ffffff') ?>"
                                       oninput="document.getElementById('color_navbar').value=this.value"
                                       placeholder="#ffffff" maxlength="7">
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">Footer Color</label>
                            <div class="input-group input-group-sm">
                                <input type="color" id="color_footer" class="form-control form-control-color" style="width:44px;padding:2px 3px;"
                                       value="<?= esc($_devSettings['footer_bg'] ?? '#ffffff') ?>"
                                       oninput="document.getElementById('footer_hex').value=this.value">
                                <input type="text" id="footer_hex" class="form-control" style="font-size:.78rem;"
                                       value="<?= esc($_devSettings['footer_bg'] ?? '#ffffff') ?>"
                                       oninput="document.getElementById('color_footer').value=this.value"
                                       placeholder="#ffffff" maxlength="7">
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">Page Bar Color</label>
                            <div class="input-group input-group-sm">
                                <input type="color" id="color_pagebar" class="form-control form-control-color" style="width:44px;padding:2px 3px;"
                                       value="<?= esc($_devSettings['pagebar_bg'] ?? '#696cff') ?>"
                                       oninput="document.getElementById('pagebar_hex').value=this.value">
                                <input type="text" id="pagebar_hex" class="form-control" style="font-size:.78rem;"
                                       value="<?= esc($_devSettings['pagebar_bg'] ?? '#696cff') ?>"
                                       oninput="document.getElementById('color_pagebar').value=this.value"
                                       placeholder="#696cff" maxlength="7">
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">Sidebar Color</label>
                            <div class="input-group input-group-sm">
                                <input type="color" id="color_sidebar" class="form-control form-control-color" style="width:44px;padding:2px 3px;"
                                       value="<?= esc($_devSettings['sidebar_bg'] ?? '#ffffff') ?>"
                                       oninput="document.getElementById('sidebar_hex').value=this.value">
                                <input type="text" id="sidebar_hex" class="form-control" style="font-size:.78rem;"
                                       value="<?= esc($_devSettings['sidebar_bg'] ?? '') ?>"
                                       oninput="document.getElementById('color_sidebar').value=this.value"
                                       placeholder="(default)" maxlength="7">
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100 mt-3" data-save-theme-colors="1">
                        <i class="ti tabler-palette me-1"></i>Apply Theme Colors
                    </button>
                    <div id="colorSaveMsg" style="font-size:.75rem;margin-top:6px;display:none;"></div>
                </div>
            </div>
            <!-- License Status (static PHP render — no JS needed) -->
            <div class="dev-card card">
                <div class="card-header"><h6><i class="ti tabler-shield-lock me-2"></i>License Status</h6></div>
                <div class="card-body p-3">
                    <?php
                    $expiry   = $settings['license_expiry'] ?? '';
                    $expired  = $expiry && strtotime($expiry) < time();
                    $daysLeft = $expiry ? max(0, (int)((strtotime($expiry) - time()) / 86400)) : null;
                    ?>
                    <div class="p-3 rounded-3 mb-3 text-center"
                         style="background:<?= $expired ? '#fff5f5' : '#f0fff4' ?>;border:1.5px solid <?= $expired ? '#ffd0d0' : '#c3e6cb' ?>;">
                        <div style="font-size:2rem;"><?= $expired ? '&#9940;' : '&#9989;' ?></div>
                        <div class="fw-bold mt-1" style="color:<?= $expired ? '#dc2626' : '#15803d' ?>;">
                            <?= $expired ? 'License Expired' : 'License Active' ?>
                        </div>
                        <?php if ($daysLeft !== null): ?>
                        <small style="color:<?= $expired ? '#dc2626' : '#3d7a4e' ?>;">
                            <?= $expired ? 'Expired ' . abs($daysLeft) . ' days ago' : $daysLeft . ' days remaining' ?>
                        </small>
                        <?php endif ?>
                    </div>
                    <div class="p-2 rounded-3" style="background:#f8f8ff;border:1px solid #eeeeff;font-size:.78rem;">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Client</span>
                            <span class="fw-semibold"><?= esc($settings['client_name'] ?: '—') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Version</span>
                            <span class="fw-semibold"><?= esc($settings['app_version'] ?? '1.0.0') ?></span>

                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">License Key</span>
                            <span class="fw-semibold" style="font-family:monospace;font-size:.7rem;">
                                <?= $settings['license_key'] ? '****-' . substr($settings['license_key'], -4) : '—' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Birthday Tab -->
<div id="tab-birthday" style="<?= $activeTab !== 'birthday' ? 'display:none;' : '' ?>">
    <div class="row g-4">
        <div class="col-lg-5 col-12">
            <div class="dev-card card">
                <div class="card-header"><h6><i class="ti tabler-cake me-2"></i>Birthday Settings</h6></div>
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between p-3 rounded-3 mb-3" style="background:#fff9fc;border:1.5px solid #ffd6e7;">
                        <div>
                            <div class="fw-semibold" style="font-size:.84rem;">Birthday Alerts</div>
                            <small class="text-muted" style="font-size:.72rem;">Show alerts on dashboard</small>
                        </div>
                        <label class="tog">
                            <input type="checkbox" id="bday_notify_tog"
                                   <?= ($settings['birthday_notify'] ?? '1') == '1' ? 'checked' : '' ?>
                                   data-save-setting="birthday_notify" data-save-bool="1">
                            <span class="tog-slider"></span>
                        </label>
                    </div>
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Notify How Many Days Before?</label>
                    <div class="input-group input-group-sm mb-3">
                        <input type="number" id="bday_days" class="form-control" min="0" max="7"
                               value="<?= (int)($settings['birthday_notify_days'] ?? 1) ?>">
                        <span class="input-group-text">days</span>
                        <button type="button" class="btn btn-primary btn-sm" data-save-bday-days="1">
                            Save
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-7 col-12">
            <div class="dev-card card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="mb-0"><i class="ti tabler-cake me-2"></i>Today &amp; Tomorrow</h6>
                    <button type="button" class="btn btn-sm"
                            style="background:rgba(255,255,255,.2);color:#fff;border:none;font-size:.72rem;"
                            data-load-birthdays="1">
                        <i class="ti tabler-refresh me-1"></i>Refresh
                    </button>
                </div>
                <div class="card-body p-3" id="birthdayList">
                    <div class="text-center py-3 text-muted">
                        <span class="spinner-border spinner-border-sm me-2"></span>Loading...
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- WA Image Settings Tab -->
<div id="tab-waimage" style="<?= $activeTab !== 'waimage' ? 'display:none;' : '' ?>">
    <div class="row g-4">
        <div class="col-lg-5 col-12">
            <div class="dev-card card">
                <div class="card-header"><h6><i class="ti tabler-photo me-2"></i>WhatsApp Image Settings</h6></div>
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between p-3 rounded-3 mb-3" style="background:#f0fff4;border:1.5px solid #c3e6cb;">
                        <div>
                            <div class="fw-semibold" style="font-size:.84rem;">Enable Image Messages</div>
                            <small class="text-muted" style="font-size:.72rem;">Show "Send as Image" on all WA buttons</small>
                        </div>
                        <label class="tog">
                            <input type="checkbox" <?= ($settings['wa_image_enabled'] ?? '1') == '1' ? 'checked' : '' ?>
                                   data-save-setting="wa_image_enabled" data-save-bool="1">
                            <span class="tog-slider"></span>
                        </label>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">Header Color</label>
                            <input type="color" class="form-control form-control-sm form-control-color w-100"
                                   value="<?= esc($settings['wa_image_header_bg'] ?? '#25d366') ?>"
                                   data-save-setting="wa_image_header_bg">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold" style="font-size:.76rem;">Footer Color</label>
                            <input type="color" class="form-control form-control-sm form-control-color w-100"
                                   value="<?= esc($settings['wa_image_footer_bg'] ?? '#075e54') ?>"
                                   data-save-setting="wa_image_footer_bg">
                        </div>
                    </div>
                    <div class="p-3 rounded-3" style="background:#f8f8ff;border:1px solid #eeeeff;font-size:.78rem;">
                        <div class="fw-semibold mb-2">How Image Messages Work</div>
                        <ul class="mb-0 ps-3" style="font-size:.74rem;color:#8892a4;line-height:1.8;">
                            <li>Click any WhatsApp button in the system</li>
                            <li>Modal opens with "Send as Image" panel</li>
                            <li>Click Generate — branded PNG is created</li>
                            <li>Download and share via WhatsApp manually</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-7 col-12">
            <div class="dev-card card">
                <div class="card-header"><h6><i class="ti tabler-eye me-2"></i>Image Preview</h6></div>
                <div class="card-body p-3">
                    <p class="text-muted mb-3" style="font-size:.8rem;">Enter a test message to preview the WA image card design.</p>
                    <textarea id="previewMsgTxt" class="form-control form-control-sm mb-2" rows="3"
                              placeholder="Test message preview...">Dear Father,

This is a sample message from your school.

Regards,
School Name</textarea>
                    <button type="button" class="btn btn-primary btn-sm w-100" data-preview-image-design="1">
                        <i class="ti tabler-photo me-1"></i>Generate Preview
                    </button>
                    <div id="waImgDesignPreview" class="mt-3" style="display:none;">
                        <img id="waImgDesignEl" src="" alt="" style="width:100%;border-radius:10px;border:1px solid #eeeeff;">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</div><!-- /container -->
<?= $this->endSection() ?>

<!-- Page Builder Tab (outside container, outside content section — as original) -->
<div id="tab-builder" style="<?= $activeTab !== 'builder' ? 'display:none;' : '' ?>">
    <?= $this->include('developer/partials/page_builder') ?>
</div>

<!-- Footer & Copyright Tab -->
<div id="tab-footer" style="<?= $activeTab !== 'footer' ? 'display:none;' : '' ?>">
<?php $_fs = (new \App\Models\FooterSettingModel())->getFooter(); ?>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="dev-card card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0"><i class="ti tabler-eye me-2"></i>Footer Live Preview</h6>
                <small style="color:rgba(255,255,255,.7);font-size:.7rem;">Updates as you type</small>
            </div>
            <div class="card-body p-3">
                <div style="background:#f8f9fa;border:1.5px solid #e0e0f0;border-radius:12px;padding:14px 20px;font-family:inherit;" id="liveFooterWrap">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span id="lp_pill" style="display:inline-flex;align-items:center;gap:6px;background:#696cff18;border:1.5px solid #696cff33;border-radius:20px;padding:3px 12px 3px 6px;">
                                <span style="width:22px;height:22px;border-radius:50%;background:#696cff;display:inline-flex;align-items:center;justify-content:center;font-size:.65rem;color:#fff;font-weight:800;">&#127981;</span>
                                <span id="lp_school" style="font-size:.76rem;font-weight:700;color:#696cff;"><?= esc($_fs['school_name'] ?? 'School Name') ?></span>
                            </span>
                            <span style="color:#6b7280;font-size:.76rem;">
                                &copy; <span id="lp_year"><?= esc($_fs['copyright_year'] ?? date('Y')) ?></span>
                                <span id="lp_copy"><?= esc($_fs['copyright_text'] ?? 'All rights reserved.') ?></span>
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-1" style="font-size:.78rem;color:#6b7280;">
                            Made with
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="#ea5455"><path d="M12 21.593c-5.63-5.539-11-10.297-11-14.402C1 3.379 4.068 1 7.5 1c1.978 0 3.926 1.21 4.5 3.079C12.574 2.21 14.522 1 16.5 1 19.932 1 23 3.379 23 7.191c0 4.105-5.37 8.863-11 14.402z"/></svg>
                            by <span id="lp_dev" style="font-weight:700;color:#696cff;"><?= esc($_fs['company_name'] ?? 'Developer') ?></span>
                        </div>
                        <small id="lp_copy_line" style="color:#9ca3af;font-size:.7rem;">
                            &copy; <span id="lp_year2"><?= esc($_fs['copyright_year'] ?? date('Y')) ?></span>
                            <span id="lp_copy2"><?= esc($_fs['copyright_text'] ?? 'All rights reserved.') ?></span>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer settings form -->
<div class="row g-4">
    <div class="col-lg-6 col-12">
        <div class="dev-card card">
            <div class="card-header"><h6><i class="ti tabler-building me-2"></i>School / Company Info</h6></div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">School Name</label>
                        <input type="text" id="fs_school" class="form-control form-control-sm"
                               value="<?= esc($_fs['school_name'] ?? '') ?>"
                               oninput="DevMode.lpUpdate()">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Copyright Year</label>
                        <input type="number" id="fs_year" class="form-control form-control-sm"
                               value="<?= esc($_fs['copyright_year'] ?? date('Y')) ?>"
                               oninput="DevMode.lpUpdate()">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Copyright Text</label>
                        <input type="text" id="fs_copy_text" class="form-control form-control-sm"
                               value="<?= esc($_fs['copyright_text'] ?? 'All rights reserved.') ?>"
                               oninput="DevMode.lpUpdate()">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Developer / Company Name <span class="text-danger">*</span></label>
                        <input type="text" id="fs_company" class="form-control form-control-sm"
                               value="<?= esc($_fs['company_name'] ?? '') ?>"
                               oninput="DevMode.lpUpdate()">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Tagline</label>
                        <input type="text" id="fs_tagline" class="form-control form-control-sm"
                               value="<?= esc($_fs['company_tagline'] ?? '') ?>"
                               oninput="DevMode.lpUpdatePopup()">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 col-12">
        <div class="dev-card card">
            <div class="card-header"><h6><i class="ti tabler-phone me-2"></i>Contact Details</h6></div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">WhatsApp</label>
                        <input type="text" id="fs_whatsapp" class="form-control form-control-sm"
                               value="<?= esc($_fs['whatsapp_num'] ?? '') ?>" placeholder="03001234567">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Email</label>
                        <input type="email" id="fs_email" class="form-control form-control-sm"
                               value="<?= esc($_fs['contact_email'] ?? '') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Phone</label>
                        <input type="text" id="fs_phone" class="form-control form-control-sm"
                               value="<?= esc($_fs['contact_phone'] ?? '') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Website</label>
                        <input type="url" id="fs_website" class="form-control form-control-sm"
                               value="<?= esc($_fs['website_url'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Footer Text</label>
                        <textarea id="fs_text" class="form-control form-control-sm" rows="3"><?= esc($_fs['footer_text'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12 d-flex align-items-center gap-2">
                        <input type="checkbox" id="fs_powered" class="form-check-input"
                               <?= ($settings['show_powered_by'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label for="fs_powered" class="form-label mb-0 fw-semibold" style="font-size:.78rem;">Show "Powered by" badge</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="footerAlert" style="display:none;margin-top:12px;"></div>
<div class="mt-3">
    <button class="btn btn-primary btn-sm w-100" data-save-footer-settings="1">
        <i class="ti tabler-device-floppy me-1"></i>Save All Footer Settings
    </button>
</div>

</div><!-- /tab-footer -->

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/developer/developer-mode.js') ?>
<?= $this->endSection() ?>