<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style {csp-style-nonce}>
/* ── Search tabs ──────────────────────────────────────── */
.fs-tab { border:none;padding:6px 16px;border-radius:8px;font-size:.78rem;font-weight:600;
          background:#f4f5fb;color:#8892a4;cursor:pointer;transition:all .15s; }
.fs-tab.active { background:#696cff;color:#fff;box-shadow:0 4px 12px #696cff40; }
.fs-tab:hover:not(.active) { background:#eaebff;color:#696cff; }

/* ── Challan cards ────────────────────────────────────── */
.fs-challan-card { border:1.5px solid #eeeeff;border-radius:12px;padding:12px 14px;
                   margin-bottom:8px;background:#fff;cursor:pointer;transition:all .18s; }
.fs-challan-card:hover { border-color:#696cff50;transform:translateX(2px); }
.fs-challan-card.selected { border-color:#696cff;background:#696cff06;
                             box-shadow:0 2px 12px #696cff22; }
.fs-challan-card.overdue  { border-left:3px solid #ea5455; }

/* ── Search dropdown ──────────────────────────────────── */
.fs-drop { position:absolute;z-index:999;background:#fff;border:1.5px solid #eeeeff;
           border-radius:12px;width:100%;top:calc(100% + 4px);
           max-height:240px;overflow-y:auto;
           box-shadow:0 8px 24px rgba(0,0,0,.1);display:none; }
.fs-drop-item { padding:10px 14px;cursor:pointer;border-bottom:1px solid #f4f4f8;font-size:.82rem; }
.fs-drop-item:hover { background:#f8f8ff; }
.fs-drop-item:last-child { border-bottom:none; }

/* ── Student card ─────────────────────────────────────── */
.fs-stu-card { border-radius:12px;border:1.5px solid #eeeeff;
               background:linear-gradient(135deg,#f8f8ff,#fff);padding:12px 14px; }

/* ── Settlement form ──────────────────────────────────── */
.fs-stat { border-radius:10px;padding:10px;text-align:center;border:1.5px solid #eeeeff; }
.fs-stat-val { font-size:1.05rem;font-weight:800; }
.fs-stat-lbl { font-size:.68rem;color:#a0a8b8;font-weight:600; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
<div class="row g-4">

    <!-- ══ LEFT: Search + Student + Challans ════════════════════════════ -->
    <div class="col-xl-5">
        <div class="card" style="border-radius:16px;border:none;box-shadow:0 2px 20px rgba(105,108,255,.08);">
            <div class="card-body" style="padding:0;">

                <!-- Header -->
                <div style="padding:16px 18px 14px;border-bottom:1px solid #f0f1f8;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:36px;height:36px;border-radius:10px;
                                    background:linear-gradient(135deg,#ff9f43,#ffb976);
                                    display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="ti tabler-adjustments" style="color:#fff;font-size:1rem;"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0" style="font-size:.9rem;">Fee Settlement</h6>
                            <div style="font-size:.72rem;color:#a0a8b8;">Apply discounts, waivers or write-offs</div>
                        </div>
                    </div>

                    <!-- Search Tabs -->
                    <div class="d-flex gap-2">
                        <button class="fs-tab active" id="tabStudent"
                                onclick="FeeSettlement.switchTab('student')">
                            <i class="ti tabler-user me-1"></i>By Student
                        </button>
                        <button class="fs-tab" id="tabChallan"
                                onclick="FeeSettlement.switchTab('challan')">
                            <i class="ti tabler-file-invoice me-1"></i>By Challan No.
                        </button>
                    </div>
                </div>

                <!-- By Student -->
                <div id="searchByStudent" style="padding:14px 16px;">
                    <div style="position:relative;">
                        <i class="ti tabler-search"
                           style="position:absolute;left:12px;top:50%;transform:translateY(-50%);
                                  color:#a0a8b8;font-size:.9rem;z-index:1;"></i>
                        <input type="text" id="stuSearch" class="form-control"
                               style="padding-left:36px;border-radius:10px;border-color:#e5e7f0;font-size:.84rem;"
                               placeholder="Student name or registration number...">
                        <div id="stuDrop" class="fs-drop"></div>
                    </div>
                </div>

                <!-- By Challan Number -->
                <div id="searchByChallan" style="display:none;padding:14px 16px;">
                    <div class="input-group">
                        <input type="text" id="challanNumInput" class="form-control"
                               style="border-radius:10px 0 0 10px;border-color:#e5e7f0;font-size:.84rem;"
                               placeholder="e.g. CHN-2026-00001"
                               onkeydown="if(event.key==='Enter') FeeSettlement.searchByChallan()">
                        <button class="btn btn-primary" style="border-radius:0 10px 10px 0;padding:0 14px;"
                                onclick="FeeSettlement.searchByChallan()">
                            <i class="ti tabler-search"></i>
                        </button>
                    </div>
                    <div id="challanSearchResult" style="margin-top:10px;"></div>
                </div>

                <!-- Student info card -->
                <div id="stuInfo" style="display:none;padding:0 16px 14px;">
                    <div class="fs-stu-card">
                        <div class="d-flex align-items-center gap-3">
                            <div id="stuAvatar"
                                 style="width:40px;height:40px;border-radius:10px;flex-shrink:0;
                                        background:linear-gradient(135deg,#696cff,#8a84ff);
                                        display:flex;align-items:center;justify-content:center;
                                        font-size:.72rem;font-weight:800;color:#fff;"></div>
                            <div>
                                <div id="stuInfoName" class="fw-bold" style="font-size:.88rem;color:#2e2b4a;"></div>
                                <div id="stuInfoSub" style="font-size:.73rem;color:#a0a8b8;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Challan list -->
                <div style="padding:0 16px 16px;">
                    <div id="challansLabel" style="display:none;font-size:.68rem;font-weight:700;
                         text-transform:uppercase;letter-spacing:.08em;color:#b0b5c8;margin-bottom:8px;">
                        Select Challan to Settle
                    </div>
                    <div id="pendingChallans">
                        <div style="text-align:center;padding:32px 20px;color:#c0c4cf;">
                            <i class="ti tabler-user-search"
                               style="font-size:2.2rem;display:block;opacity:.3;margin-bottom:8px;"></i>
                            <p style="font-size:.82rem;margin:0;">Search a student to view their challans</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ RIGHT: Settlement Form ════════════════════════════════════════ -->
    <div class="col-xl-7">

        <!-- Empty state -->
        <div id="settlementEmpty" class="card"
             style="border-radius:16px;border:none;box-shadow:0 2px 20px rgba(105,108,255,.08);">
            <div class="card-body text-center py-5">
                <div style="width:64px;height:64px;border-radius:18px;background:#ff9f4312;
                            display:flex;align-items:center;justify-content:center;margin:0 auto 14px;">
                    <i class="ti tabler-adjustments" style="font-size:1.9rem;color:#ff9f43;opacity:.6;"></i>
                </div>
                <h6 class="fw-bold" style="color:#4b5563;margin-bottom:6px;">No Challan Selected</h6>
                <p class="text-muted" style="font-size:.82rem;margin:0;">
                    Search for a student or challan number, then select a challan to apply settlement.
                </p>
            </div>
        </div>

        <!-- Settlement form card -->
        <div id="settlementForm" style="display:none;" class="card"
             style="border-radius:16px;border:none;box-shadow:0 2px 20px rgba(105,108,255,.08);">

            <!-- Dark header -->
            <div style="padding:16px 20px;border-radius:16px 16px 0 0;
                        background:linear-gradient(135deg,#2e2b4a,#3d3870);">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-bold mb-1" style="color:#fff;font-size:.92rem;">Apply Settlement</h6>
                        <div id="settleInfo" style="font-size:.73rem;color:rgba(255,255,255,.6);"></div>
                    </div>
                    <span id="settleStatusBadge"
                          style="font-size:.7rem;padding:3px 12px;border-radius:20px;
                                 background:rgba(255,159,67,.2);color:#ff9f43;font-weight:700;"></span>
                </div>
            </div>

            <div style="padding:18px 20px;">

                <!-- Summary stats -->
                <div class="row g-2 mb-4" id="settleStats">
                    <!-- Filled by JS -->
                </div>

                <form id="settleForm">
                    <input type="hidden" id="sf_challan_id">
                    <input type="hidden" id="sf_student_id">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">Settlement Type</label>
                            <select id="sf_type" class="form-select"
                                    style="border-radius:10px;border-color:#e5e7f0;font-size:.84rem;"
                                    onchange="FeeSettlement.updateSettleType()">
                                <option value="discount">Additional Discount</option>
                                <option value="partial_waiver">Partial Waiver</option>
                                <option value="waiver">Full Fee Waiver</option>
                                <option value="write_off">Write-Off (Bad Debt)</option>
                            </select>
                        </div>

                        <div class="col-md-6" id="amountRow">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">
                                Settlement Amount <span class="text-danger">*</span>
                            </label>
                            <div style="position:relative;">
                                <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);
                                             font-size:.78rem;font-weight:700;color:#a0a8b8;">Rs.</span>
                                <input type="number" id="sf_amount" class="form-control"
                                       style="padding-left:36px;border-radius:10px;border-color:#e5e7f0;"
                                       placeholder="0" step="1" min="0"
                                       oninput="FeeSettlement.updateSettlePreview()">
                            </div>
                        </div>

                        <!-- Live preview of what will remain after settlement -->
                        <div class="col-12" id="settlePreview" style="display:none;">
                            <div style="background:#f8f9ff;border:1.5px solid #eeeeff;border-radius:10px;
                                        padding:10px 14px;font-size:.8rem;">
                                <span style="color:#6b7280;">After settlement: </span>
                                <strong id="settleAfterAmt" style="color:#696cff;"></strong>
                                <span style="color:#6b7280;"> will remain payable</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">
                                Reason / Remarks <span class="text-danger">*</span>
                            </label>
                            <textarea id="sf_reason" class="form-control"
                                      style="border-radius:10px;border-color:#e5e7f0;font-size:.84rem;"
                                      rows="2" placeholder="Reason for this settlement..."></textarea>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label fw-semibold" style="font-size:.78rem;">Authorized By</label>
                            <input type="text" id="sf_auth" class="form-control"
                                   style="border-radius:10px;border-color:#e5e7f0;font-size:.84rem;"
                                   placeholder="Principal / Management name"
                                   value="<?= esc(session()->get('full_name') ?? '') ?>">
                        </div>

                        <div class="col-12 mt-2">
                            <button type="submit" class="btn btn-warning px-4 fw-bold"
                                    style="border-radius:10px;box-shadow:0 4px 12px #ff9f4340;">
                                <i class="ti tabler-adjustments me-1"></i>Apply Settlement
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/fees/fee-settlement.js') ?>
<?= $this->endSection() ?>