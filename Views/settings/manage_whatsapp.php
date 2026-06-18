<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
/* -- Variables -- */
:root{
    --wa-green:#25d366; --wa-dark:#128c7e;
    --wa-green-bg:#f0fff4; --wa-green-bd:#c3e6cb;
    --mode-radius:14px;
}

/* -- Mode selector tabs -- */
.wa-mode-tabs{display:flex;border-radius:12px;background:#f4f4f8;padding:4px;gap:4px;margin-bottom:24px;}
.wa-mode-tab{
    flex:1;display:flex;align-items:center;justify-content:center;gap:8px;
    padding:10px 16px;border-radius:9px;cursor:pointer;
    font-size:.84rem;font-weight:600;color:#8d8d9f;
    border:none;background:transparent;
    transition:all .2s;
}
.wa-mode-tab.active-manual{background:#fff;color:#155724;box-shadow:0 2px 8px rgba(37,211,102,.15);border:1.5px solid var(--wa-green-bd);}
.wa-mode-tab.active-api   {background:#fff;color:#4338ca;box-shadow:0 2px 8px rgba(105,108,255,.12);border:1.5px solid #c7d2fe;}
.wa-mode-tab-icon{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;}
.tab-manual .wa-mode-tab-icon{background:#f0fff4;color:var(--wa-green);}
.tab-api    .wa-mode-tab-icon{background:#f0f0ff;color:#696cff;}
.wa-mode-tab:not(.active-manual):not(.active-api):hover{background:rgba(255,255,255,.6);}

/* -- Manual info strip -- */
.manual-strip{
    display:flex;align-items:center;gap:10px;
    background:var(--wa-green-bg);border:1.5px solid var(--wa-green-bd);
    border-radius:12px;padding:14px 16px;margin-bottom:20px;
}
.manual-strip-badge{
    background:var(--wa-green);color:#fff;
    padding:3px 10px;border-radius:20px;font-size:.7rem;font-weight:800;
    letter-spacing:.05em;flex-shrink:0;
}

/* -- Section headings inside form -- */
.form-section-title{
    font-size:.7rem;font-weight:700;letter-spacing:.12em;
    text-transform:uppercase;color:#8d8d9f;
    margin-bottom:12px;margin-top:4px;
    display:flex;align-items:center;gap:8px;
}
.form-section-title::after{
    content:'';flex:1;height:1px;background:#eeeeff;
}

/* -- Provider selector -- */
.provider-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:16px;}
.pvd-card{
    border:1.5px solid #e8e8f8;border-radius:10px;padding:10px;
    cursor:pointer;transition:all .18s;text-align:center;position:relative;
}
.pvd-card:hover{border-color:#696cff;background:#fafaff;}
.pvd-card.selected{border-color:#696cff;background:#f0f0ff;}
.pvd-check{
    position:absolute;top:6px;right:6px;
    width:16px;height:16px;border-radius:50%;
    background:#696cff;color:#fff;
    display:none;align-items:center;justify-content:center;font-size:.5rem;
}
.pvd-card.selected .pvd-check{display:flex;}
.pvd-icon{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1rem;margin:0 auto 6px;}
.pvd-name{font-size:.78rem;font-weight:700;margin-bottom:1px;}
.pvd-sub{font-size:.65rem;color:#8d8d9f;}

/* -- Toggle row -- */
.toggle-row{
    display:flex;align-items:center;justify-content:space-between;
    padding:12px 14px;border-radius:10px;border:1.5px solid;
}
.toggle-row.green{background:#f0fff4;border-color:var(--wa-green-bd);}
.toggle-row.amber{background:#fffbf0;border-color:#fde68a;}
.toggle-row-label{font-size:.84rem;font-weight:600;}
.toggle-row-sub  {font-size:.7rem;color:#8d8d9f;margin-top:1px;}

/* -- Placeholder tags -- */
.tag-pill{
    display:inline-flex;align-items:center;background:#f0f0ff;
    border:1px solid #dcdcff;color:#696cff;padding:3px 10px;
    border-radius:16px;font-size:.72rem;font-weight:700;
    cursor:pointer;transition:all .15s;user-select:none;
}
.tag-pill:hover{background:#696cff;color:#fff;}

/* -- Hero banner -- */
.wa-hero{
    background:linear-gradient(135deg,var(--wa-green),var(--wa-dark));
    border-radius:14px;padding:1.4rem 1.75rem;color:#fff;
    position:relative;overflow:hidden;
    box-shadow:0 6px 24px rgba(37,211,102,.22);
    margin-bottom:20px;


}
.wa-hero::before{content:'';position:absolute;top:-40px;right:-40px;width:180px;height:180px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.14) 0%,transparent 70%);}
.wa-hero-inner{position:relative;z-index:1;}
.wa-status-pill{display:inline-flex;align-items:center;gap:5px;background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.35);padding:3px 12px;border-radius:20px;font-size:.72rem;font-weight:700;}
.wa-sdot{width:6px;height:6px;border-radius:50%;background:#fff;}
.wa-sdot.pulse{animation:blink 1.5s infinite;}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}

/* -- Log panel -- */
.log-item{padding:10px 14px;border-bottom:1px solid #f4f4f4;font-size:.8rem;}
.log-item:last-child{border-bottom:none;}
.log-sent  {border-left:3px solid #28c76f;}
.log-failed{border-left:3px solid #ea5455;}

/* -- Test result -- */
.test-result{border-radius:10px;padding:10px 14px;font-size:.82rem;font-weight:600;display:none;}
.test-result.ok {background:#f0fff4;border:1px solid var(--wa-green-bd);color:#155724;}
.test-result.err{background:#fff5f5;border:1px solid #ffd0d0;color:#721c24;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$mode     = $settings['wa_mode']      ?? 'manual';
$isActive = (bool)($settings['wa_is_active'] ?? false);
?>
<div class="container-xxl flex-grow-1 container-p-y">
<div class="row g-4">

<!-- ------------------------------------------------------------------
     LEFT COLUMN ? All settings inline (no right-panel split)
--------------------------------------------------------------------- -->
<div class="col-lg-8 col-12">

    <!-- Hero -->
    <div class="wa-hero">
        <div class="wa-hero-inner">
            <div class="d-flex align-items-center gap-3 mb-2">
                <div style="width:48px;height:48px;border-radius:12px;background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.3);display:flex;align-items:center;justify-content:center;font-size:1.4rem;">
                    <i class="ti tabler-brand-whatsapp"></i>
                </div>
                <div class="flex-1">
                    <h6 class="text-white fw-bold mb-0">WhatsApp Integration</h6>
                    <small style="opacity:.8;font-size:.75rem;">Connect your school to WhatsApp for instant parent communication</small>
                </div>
                <div class="ms-auto">
                    <span class="wa-status-pill">
                        <span class="wa-sdot <?= $isActive ? 'pulse' : '' ?>"></span>
                        <?= $isActive ? 'Active' : 'Inactive' ?>
                    </span>
                </div>
            </div>
            <div class="d-flex gap-3 flex-wrap" style="font-size:.74rem;opacity:.85;">
                <span><i class="ti tabler-check me-1"></i>Custom templates</span>
                <span><i class="ti tabler-check me-1"></i>Bulk messaging</span>
                <span><i class="ti tabler-check me-1"></i>Delivery logs</span>
                <span><i class="ti tabler-check me-1"></i>Test mode</span>
            </div>
        </div>
    </div>

    <!-- -- SETTINGS FORM -- -->
    <div class="card" style="border-radius:14px;border:1px solid #eeeeff;box-shadow:0 2px 16px rgba(105,108,255,.06);">
        <div class="card-body p-4">
        <form id="waSettingsForm">
        <input type="hidden" name="wa_mode" id="wa_mode" value="<?= esc($mode) ?>">

        <!-- -- STEP 1: Choose Mode -- -->
        <div class="form-section-title"><i class="ti tabler-toggle-left text-primary"></i> Step 1 ? Choose Mode</div>

        <div class="wa-mode-tabs">
            <!-- Manual tab -->
            <button type="button" id="tabManual"
                    class="wa-mode-tab tab-manual"
                    onclick="selectMode('manual')">
                <span class="wa-mode-tab-icon"><i class="ti tabler-hand-click"></i></span>
                <span>
                    <span style="display:block;">Manual Mode</span>
                    <span style="font-size:.68rem;font-weight:400;opacity:.75;">wa.me link ? FREE</span>
                </span>
            </button>
            <!-- API tab -->
            <button type="button" id="tabApi"
                    class="wa-mode-tab tab-api"
                    onclick="selectMode('api')">
                <span class="wa-mode-tab-icon"><i class="ti tabler-plug-connected"></i></span>
                <span>
                    <span style="display:block;">API Mode</span>
                    <span style="font-size:.68rem;font-weight:400;opacity:.75;">UltraMsg / Meta</span>
                </span>
            </button>
        </div>

        <!-- Manual mode info (shown only in manual mode) -->
        <div id="manualInfoPanel" class="manual-strip">
            <div style="width:40px;height:40px;border-radius:10px;background:var(--wa-green);display:flex;align-items:center;justify-content:center;font-size:1.1rem;color:#fff;flex-shrink:0;">
                <i class="ti tabler-brand-whatsapp"></i>
            </div>
            <div style="flex:1;">
                <div class="fw-bold" style="font-size:.88rem;color:#155724;">Manual (wa.me) mode is active</div>
                <div style="font-size:.74rem;color:#3d7a4e;margin-top:2px;">
                    Every WhatsApp button in the system opens <code>https://wa.me/92XXXXXXXXXX?text=...</code> directly in WhatsApp. No API needed. Your school number is never at risk of being blocked.
                </div>
            </div>
            <span class="manual-strip-badge">FREE</span>
        </div>

        <!-- API mode info (shown only in API mode) -->
        <div id="apiInfoPanel" class="d-none mb-4 p-3 rounded-3" style="background:#f0f0ff;border:1.5px solid #dcdcff;">
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="ti tabler-plug-connected text-primary"></i>
                <span class="fw-bold" style="font-size:.88rem;color:#4338ca;">API mode is active</span>
            </div>
            <div style="font-size:.74rem;color:#4b5563;">
                Messages are sent automatically via your configured provider. Configure your API credentials below.
            </div>
        </div>

        <!-- --------------------------------------
             MANUAL SETTINGS SECTION
        --------------------------------------- -->
        <div id="manualSettingsBlock">
            <div class="form-section-title"><i class="ti tabler-message-2 text-success"></i> Step 2 ? Message Templates</div>

            <!-- Template tabs -->
            <div class="d-flex flex-wrap gap-2 mb-3" id="tplTabBtns">
                <?php
                $tplTabs = [
                    'welcome'     => ['icon'=>'ti tabler-confetti',       'label'=>'Welcome',     'color'=>'#25d366'],
                    'fee'         => ['icon'=>'ti tabler-cash',           'label'=>'Fee',         'color'=>'#696cff'],
                    'siblings'    => ['icon'=>'ti tabler-users',          'label'=>'Siblings',    'color'=>'#ff9f43'],
                    'withdrawal'  => ['icon'=>'ti tabler-user-off',       'label'=>'Withdrawal',  'color'=>'#ea5455'],
                    'readmission' => ['icon'=>'ti tabler-user-check',     'label'=>'Re-admission','color'=>'#28c76f'],
                    'notice'      => ['icon'=>'ti tabler-speakerphone',   'label'=>'Notice',      'color'=>'#7367f0'],
                ];
                foreach ($tplTabs as $key => $tab): ?>
                <button type="button"
                        class="tpl-tab-btn"
                        id="tplBtn_<?= $key ?>"
                        data-tpl="<?= $key ?>"
                        onclick="switchTpl('<?= $key ?>')"
                        style="display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:8px;border:1.5px solid #e0e0f0;background:#fff;font-size:.78rem;font-weight:600;color:#8d8d9f;cursor:pointer;transition:all .18s;">
                    <i class="<?= $tab['icon'] ?>" style="font-size:.85rem;"></i>
                    <?= $tab['label'] ?>
                </button>
                <?php endforeach ?>
            </div>

            <!-- Placeholder tags -->
            <div class="d-flex flex-wrap gap-2 mb-2">
                <?php foreach (['{student_name}','{father_name}','{class_name}','{reg_num}','{school_name}','{school_phone}','{contact}','{roll_num}','{admisn_date}','{fee_details}','{total_fee}','{siblings_list}','{total_family_fee}','{disch_date}','{disch_reason}','{remaining_dues}','{readmission_date}'] as $tag): ?>
                <span class="tag-pill" onclick="insertTplTag('<?= $tag ?>')"><?= $tag ?></span>
                <?php endforeach ?>
            </div>
            <small class="text-muted d-block mb-2" style="font-size:.7rem;">Fee/siblings tags only work for those message types. Withdrawal tags only for withdrawal messages.</small>

            <!-- Template textareas (one per type, only active is visible) -->
            <?php foreach ($tplTabs as $key => $tab): ?>
            <div class="tpl-editor" id="tplEditor_<?= $key ?>" style="display:none;">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="<?= $tab['icon'] ?>" style="color:<?= $tab['color'] ?>;font-size:1rem;"></i>
                    <span class="fw-semibold" style="font-size:.82rem;color:<?= $tab['color'] ?>;"><?= $tab['label'] ?> Template</span>
                </div>
                <textarea name="tpl_<?= $key ?>" id="tpl_<?= $key ?>"
                          class="form-control" rows="6"
                          placeholder="Write your <?= strtolower($tab['label']) ?> message here..."
                          ><?= esc($settings['tpl_' . $key] ?? '') ?></textarea>
            </div>
            <?php endforeach ?>

            <!-- Test section -->
            <div class="mt-3 p-3 rounded-3" style="background:#f8f8ff;border:1.5px dashed #dcdcff;">
                <div class="fw-semibold mb-1" style="font-size:.84rem;"><i class="ti tabler-test-pipe me-1 text-primary"></i>Test wa.me link</div>
                <div class="input-group input-group-sm">
                    <span class="input-group-text" style="background:#f0fff4;border-color:var(--wa-green-bd);color:var(--wa-green);"><i class="ti tabler-phone"></i></span>
                    <input type="text" id="manualTestPhone" class="form-control" placeholder="03001234567" style="border-color:var(--wa-green-bd);">
                    <button type="button" class="btn btn-success btn-sm" onclick="testManualLink()">
                        <i class="ti tabler-brand-whatsapp me-1"></i>Open Test Link
                    </button>
                </div>
            </div>
        </div>

        <!-- --------------------------------------
             API SETTINGS SECTION
        --------------------------------------- -->
        <div id="apiSettingsBlock" class="d-none">

            <div class="form-section-title"><i class="ti tabler-server text-primary"></i> Step 2 ? Choose Provider</div>
            <div class="provider-grid">
                <?php
                $providers = [
                    'ultramsg'   => ['icon'=>'ti tabler-bolt',       'color'=>'#25d366','name'=>'UltraMsg',     'sub'=>'Pakistan friendly'],
                    'wabusiness' => ['icon'=>'ti tabler-brand-meta', 'color'=>'#1877f2','name'=>'Cloud API',    'sub'=>'Meta official'],
                    'custom'     => ['icon'=>'ti tabler-api',        'color'=>'#696cff','name'=>'Custom API',   'sub'=>'Any REST gateway'],
                ];
                foreach ($providers as $key => $p):
                    $sel = ($settings['wa_provider'] ?? 'custom') === $key ? 'selected' : '';
                ?>
                <div class="pvd-card <?= $sel ?>" onclick="selectProvider('<?= $key ?>')">
                    <div class="pvd-check"><i class="ti tabler-check"></i></div>
                    <div class="pvd-icon" style="background:<?= $p['color'] ?>22;color:<?= $p['color'] ?>;"><i class="<?= $p['icon'] ?>"></i></div>
                    <div class="pvd-name"><?= $p['name'] ?></div>
                    <div class="pvd-sub"><?= $p['sub'] ?></div>
                </div>
                <?php endforeach ?>
            </div>
            <input type="hidden" name="wa_provider" id="wa_provider" value="<?= esc($settings['wa_provider'] ?? 'custom') ?>">

            <div class="form-section-title mt-3"><i class="ti tabler-key text-primary"></i> Step 3 ? API Credentials</div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">API Token / Key</label>
                    <div class="input-group">
                        <input type="password" name="wa_api_token" id="wa_api_token" class="form-control" placeholder="Your API token" value="<?= esc($settings['wa_api_token'] ?? '') ?>">
                        <button type="button" class="btn btn-outline-secondary" onclick="toggleToken()"><i class="ti tabler-eye" id="tokenEye"></i></button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Instance ID <small class="text-muted">(UltraMsg)</small></label>
                    <input type="text" name="wa_instance_id" class="form-control" placeholder="instance123" value="<?= esc($settings['wa_instance_id'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">Sender Phone <small class="text-muted">(Cloud API)</small></label>
                    <input type="text" name="wa_phone_from" class="form-control" placeholder="923001234567" value="<?= esc($settings['wa_phone_from'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" style="font-size:.78rem;">API URL <small class="text-muted">(Custom only)</small></label>
                    <input type="url" name="wa_api_url" class="form-control" placeholder="https://api.example.com/send" value="<?= esc($settings['wa_api_url'] ?? '') ?>">
                </div>
            </div>

            <div class="form-section-title mt-2"><i class="ti tabler-message-2 text-primary"></i> Step 4 ? Message Templates</div>
            <p class="text-muted mb-2" style="font-size:.74rem;">Same templates as manual mode ? configured once, used across all send events.</p>
            <div class="p-2 rounded-3" style="background:#f0f0ff;border:1px solid #dcdcff;font-size:.74rem;color:#4338ca;">
                <i class="ti tabler-info-circle me-1"></i>Templates are shared between Manual and API modes. Switch to Manual mode above to edit them.
            </div>

            <div class="form-section-title mt-3"><i class="ti tabler-toggle-right text-primary"></i> Step 5 ? Activation</div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="toggle-row green">
                        <div>
                            <div class="toggle-row-label">Enable WhatsApp</div>
                            <div class="toggle-row-sub">Allow API messages to be sent</div>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="wa_is_active" id="wa_is_active" value="1"
                                   <?= ($settings['wa_is_active'] ?? 0) ? 'checked' : '' ?>>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="toggle-row amber">
                        <div>
                            <div class="toggle-row-label">Test Mode</div>
                            <div class="toggle-row-sub">Simulate ? no real messages</div>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="wa_test_mode" id="wa_test_mode" value="1"
                                   <?= ($settings['wa_test_mode'] ?? 1) ? 'checked' : '' ?>>
                        </div>
                    </div>
                </div>
            </div>

            <!-- API test connection inline -->
            <div class="p-3 rounded-3 mb-2" style="background:#f8f8ff;border:1.5px dashed #dcdcff;">
                <div class="fw-semibold mb-1" style="font-size:.84rem;"><i class="ti tabler-test-pipe me-1 text-primary"></i>Test API Connection</div>
                <div class="text-muted mb-2" style="font-size:.74rem;">Sends a real test message to verify your credentials work.</div>
                <div class="input-group input-group-sm mb-2">
                    <span class="input-group-text"><i class="ti tabler-phone"></i></span>
                    <input type="text" id="apiTestPhone" class="form-control" placeholder="03001234567">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="apiTestBtn" onclick="testApiConnection()">
                        <i class="ti tabler-send me-1"></i>Test Send
                    </button>
                </div>
                <div id="apiTestResult" class="test-result"></div>
            </div>

        </div>
        <!-- /apiSettingsBlock -->

        <!-- Save button (always visible) -->
        <div class="d-flex gap-2 pt-3 border-top">
            <button type="submit" class="btn btn-primary px-4">
                <i class="ti tabler-device-floppy me-1"></i> Save Settings
            </button>
            <div id="saveStatusMsg" class="d-flex align-items-center gap-2 text-muted" style="font-size:.78rem;display:none!important;"></div>
        </div>

        </form>
        </div>
    </div>
</div>

<!-- ------------------------------------------------------------------
     RIGHT COLUMN ? Controls + Logs
--------------------------------------------------------------------- -->
<div class="col-lg-4 col-12">

    <!-- -- Global WA Button Toggle -------------------------------- -->
    <div class="card mb-3" style="border-radius:14px;border:none;overflow:hidden;box-shadow:0 2px 16px rgba(0,0,0,.06);">
        <div style="background:linear-gradient(135deg,#25d366,#128c7e);padding:14px 18px;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="fw-bold text-white" style="font-size:.9rem;">
                        <i class="ti tabler-brand-whatsapp me-2"></i>WhatsApp Buttons
                    </div>
                    <small style="color:rgba(255,255,255,.75);font-size:.72rem;">
                        Show/hide WA buttons across all pages
                    </small>
                </div>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="waShowButtons"
                           style="width:44px;height:22px;"
                           <?= ($settings['wa_show_buttons'] ?? 1) ? 'checked' : '' ?>
                           onchange="toggleWaButtons(this.checked)">
                </div>
            </div>
        </div>
        <div class="px-3 py-2" style="background:#f0fff4;font-size:.72rem;color:#3d7a4e;">
            <span id="waBtnStatusText">
                <?= ($settings['wa_show_buttons'] ?? 1)
                    ? '? WhatsApp buttons are visible on all pages'
                    : '? WhatsApp buttons are hidden everywhere' ?>
            </span>
        </div>
    </div>

    <!-- -- Logs Panel ---------------------------------------------- -->
    <div class="card" style="border-radius:14px;border:1px solid #eeeeff;position:sticky;top:76px;">
        <div class="card-header border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="mb-0 fw-bold" style="font-size:.88rem;">
                    <i class="ti tabler-history me-1 text-success"></i>
                    Message Logs
                    <span class="badge bg-label-secondary ms-1" style="font-size:.62rem;" id="logCountBadge">
                        <?= count($logs) ?>
                    </span>
                </h6>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-label-danger py-1 px-2"
                            style="font-size:.72rem;" onclick="confirmClearAllLogs()">
                        <i class="ti tabler-trash me-1"></i>Clear All
                    </button>
                </div>
            </div>
            <!-- Date range clear -->
            <div class="d-flex gap-1 align-items-center">
                <input type="date" id="logClearFrom" class="form-control form-control-sm"
                       style="font-size:.72rem;padding:3px 6px;">
                <span class="text-muted" style="font-size:.7rem;">to</span>
                <input type="date" id="logClearTo" class="form-control form-control-sm"
                       style="font-size:.72rem;padding:3px 6px;">
                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 flex-shrink-0"
                        style="font-size:.72rem;" onclick="clearLogsByDate()">
                    <i class="ti tabler-trash"></i>
                </button>
            </div>
        </div>

        <!-- Auto-clear schedule -->
        <div class="px-3 py-2 border-bottom" style="background:#fffbf0;">
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="logAutoClear"
                           <?= ($settings['wa_log_auto_clear'] ?? 0) ? 'checked' : '' ?>>
                </div>
                <label for="logAutoClear" style="font-size:.75rem;font-weight:600;cursor:pointer;">
                    Auto-clear logs every month
                </label>
            </div>
            <div class="d-flex align-items-center gap-2" id="autoClearDayWrap"
                 style="<?= ($settings['wa_log_auto_clear'] ?? 0) ? '' : 'display:none!important;' ?>">
                <span style="font-size:.72rem;color:#8d8d9f;">On day</span>
                <input type="number" id="logClearDay" class="form-control form-control-sm"
                       style="width:60px;font-size:.72rem;"
                       min="1" max="28"
                       value="<?= (int)($settings['wa_log_clear_day'] ?? 1) ?>">
                <span style="font-size:.72rem;color:#8d8d9f;">of each month</span>
                <button type="button" class="btn btn-warning btn-sm py-1 px-2"
                        style="font-size:.7rem;" onclick="saveLogSchedule()">Save</button>
            </div>
        </div>

        <!-- Log items -->
        <div id="logsContainer" style="max-height:420px;overflow-y:auto;">
            <?php if (empty($logs)): ?>
                <div class="text-center py-4 text-muted" id="noLogsMsg">
                    <i class="ti tabler-message-off" style="font-size:2rem;opacity:.25;"></i>
                    <p class="mt-1 mb-0" style="font-size:.78rem;">No messages sent yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                <div class="log-item log-<?= $log['status']==='sent'?'sent':'failed' ?>"
                     title="<?= esc($log['message']) ?>">
                    <div class="d-flex align-items-start justify-content-between mb-1">
                        <span class="badge bg-label-<?= $log['status']==='sent'?'success':'danger' ?>"
                              style="font-size:.6rem;"><?= strtoupper($log['status']) ?></span>
                        <small class="text-muted" style="font-size:.66rem;">
                            <?= date('d M H:i', strtotime($log['sent_at'])) ?>
                        </small>
                    </div>
                    <div class="fw-semibold" style="font-size:.76rem;">?? <?= esc($log['phone_to']) ?></div>
                    <div class="text-muted text-truncate" style="font-size:.68rem;max-width:200px;cursor:help;"
                         title="<?= esc($log['message']) ?>"><?= esc($log['message']) ?></div>
                    <div style="font-size:.62rem;color:#bbb;margin-top:1px;"><?= esc($log['provider']??'') ?></div>
                </div>
                <?php endforeach ?>
            <?php endif ?>
        </div>
    </div>
</div>

</div>
</div><!-- /container -->
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
window._PAGE = { MODE: '<?= esc($mode) ?>' };
</script>
    <?= script_tag('public/assets/js/modules/communication/manage-whatsapp.js') ?>
<?= $this->endSection() ?>