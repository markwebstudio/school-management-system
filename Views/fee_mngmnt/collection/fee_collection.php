<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<script <?= csp_script_nonce() ?>>
window._feeCollectionData = { lateFine: <?= (float)($school['late_feefine'] ?? 0) ?> };
</script>
<style {csp-style-nonce}>
/* ----------------------------------------------------------
   FEE COLLECTION — DESIGN SYSTEM
---------------------------------------------------------- */

/* -- Search tabs --------------------------------------- */
.fc-tab { border:none;padding:6px 16px;border-radius:8px;font-size:.78rem;font-weight:600;
          background:#f4f5fb;color:#8892a4;cursor:pointer;transition:all .15s; }
.fc-tab.active { background:#696cff;color:#fff;box-shadow:0 4px 12px #696cff40; }
.fc-tab:hover:not(.active) { background:#eaebff;color:#696cff; }

/* -- Student card -------------------------------------- */
.fc-stu-card { border-radius:14px;border:1.5px solid #eeeeff;background:linear-gradient(135deg,#f8f8ff,#fff);
               padding:14px 16px;margin-bottom:10px; }

/* -- Challan cards in list ----------------------------- */
.fc-challan-card { border:1.5px solid #eeeeff;border-radius:12px;padding:12px 14px;
                   margin-bottom:8px;cursor:pointer;transition:all .18s;background:#fff; }
.fc-challan-card:hover { border-color:#696cff;background:#696cff06;transform:translateX(2px); }
.fc-challan-card.selected { border-color:#696cff;background:#696cff08;
                             box-shadow:0 2px 12px #696cff22; }
.fc-challan-card.overdue  { border-left:3px solid #ea5455; }
.fc-challan-card.paid     { opacity:.5;cursor:default; }

/* -- Empty state --------------------------------------- */
.fc-empty { text-align:center;padding:32px 20px;color:#c0c4cf; }
.fc-empty i { font-size:2.4rem;display:block;margin-bottom:8px;opacity:.35; }
.fc-empty p { font-size:.82rem;margin:0; }

/* -- Section label ------------------------------------- */
.fc-section-lbl { font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;
                  color:#b0b5c8;margin-bottom:6px; }

/* -- Summary pills ------------------------------------- */
.fc-stat { border-radius:12px;padding:12px 10px;text-align:center;border:1.5px solid #eeeeff; }
.fc-stat-val { font-size:1rem;font-weight:800;line-height:1.1; }
.fc-stat-lbl { font-size:.67rem;color:#a0a8b8;margin-top:3px;font-weight:600; }

/* -- Balance tracker ----------------------------------- */
.fc-remaining-wrap { border-radius:16px;padding:18px 20px;border:1.5px solid #eeeeff;
                     transition:all .25s;position:relative;overflow:hidden; }
.fc-remaining-wrap.state-positive { background:linear-gradient(135deg,#fff5f5,#fff9f9);border-color:#ea545530; }
.fc-remaining-wrap.state-zero     { background:linear-gradient(135deg,#f0fff8,#f5fffc);border-color:#28c76f30; }
.fc-remaining-wrap.state-over     { background:linear-gradient(135deg,#f6f5ff,#f9f8ff);border-color:#696cff30; }
.fc-remaining-wrap::before { content:'';position:absolute;top:0;right:0;width:80px;height:80px;
                               border-radius:50%;opacity:.06;transform:translate(25px,-25px); }
.fc-remaining-wrap.state-positive::before { background:#ea5455; }
.fc-remaining-wrap.state-zero::before     { background:#28c76f; }
.fc-remaining-wrap.state-over::before     { background:#696cff; }
.fc-remaining-icon { width:40px;height:40px;border-radius:10px;display:flex;align-items:center;
                     justify-content:center;flex-shrink:0;font-size:1.1rem;transition:all .25s; }
.fc-prog-track { height:6px;border-radius:10px;background:#f0f1f8;overflow:hidden;margin-top:10px; }
.fc-prog-bar   { height:100%;border-radius:10px;transition:width .4s ease,background .3s; }
.fc-partial-pill { display:inline-block;padding:2px 10px;border-radius:20px;font-size:.7rem;
                   font-weight:700;background:#ff9f4318;color:#ff9f43;border:1px solid #ff9f4330; }

/* -- Fee breakdown table ------------------------------- */
#feeBreakTable th { background:#f4f5fb;color:#6b7280;font-size:.72rem;font-weight:700;
                    text-transform:uppercase;letter-spacing:.05em;padding:7px 10px; }
#feeBreakTable td { padding:7px 10px;font-size:.82rem;border-color:#f0f1f8; }
#feeBreakTable tfoot td { background:#f8f8ff;font-weight:700;font-size:.84rem; }

/* -- Payment form fields ------------------------------- */
.fc-form-group label { font-size:.78rem;font-weight:700;color:#4b5563;margin-bottom:4px; }
.fc-form-group .form-control,
.fc-form-group .form-select { border-radius:10px;border-color:#e5e7f0;font-size:.84rem; }
.fc-form-group .form-control:focus,
.fc-form-group .form-select:focus { border-color:#696cff;box-shadow:0 0 0 3px #696cff18; }

/* -- Collect button ------------------------------------ */
.fc-collect-btn { background:linear-gradient(135deg,#28c76f,#20a55a);color:#fff;border:none;
                  padding:11px 28px;border-radius:12px;font-weight:700;font-size:.86rem;
                  box-shadow:0 4px 14px #28c76f40;transition:all .18s;cursor:pointer; }
.fc-collect-btn:hover { transform:translateY(-1px);box-shadow:0 6px 18px #28c76f50; }
.fc-collect-btn:active { transform:translateY(0); }

/* -- Overdue badge ------------------------------------- */
.fc-overdue-alert { background:#fff5f5;border:1.5px solid #ea545530;border-radius:10px;
                    padding:8px 12px;font-size:.78rem;color:#ea5455;font-weight:600; }

/* -- Total due strip ----------------------------------- */
.fc-due-strip { background:linear-gradient(135deg,#2e2b4a,#3d3870);border-radius:12px;
                padding:12px 16px;margin-top:10px; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
<div class="row g-4">

    <!-- ------------------------------------------------------
         LEFT PANEL — Search + Student + Challan List
    ------------------------------------------------------ -->
    <div class="col-xl-4 col-lg-5">

        <!-- Search Card -->
        <div class="card mb-3" style="border-radius:16px;border:none;box-shadow:0 2px 20px rgba(105,108,255,.08);">
            <div class="card-body p-0">

                <!-- Header -->
                <div style="padding:16px 18px 14px;border-bottom:1px solid #f0f1f8;">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#696cff,#8a84ff);
                                    display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="ti tabler-cash" style="color:#fff;font-size:1rem;"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0" style="font-size:.9rem;">Fee Collection</h6>
                            <div style="font-size:.72rem;color:#a0a8b8;">Search student or challan</div>
                        </div>
                    </div>

                    <!-- Search Tabs -->
                    <div class="d-flex gap-2">
                        <button class="fc-tab active" id="tabStudent" onclick="FeeCollection.switchTab('student')">
                            <i class="ti tabler-user me-1"></i>By Student
                        </button>
                        <button class="fc-tab" id="tabChallan" onclick="FeeCollection.switchTab('challan')">
                            <i class="ti tabler-file-invoice me-1"></i>By Challan No.
                        </button>
                    </div>
                </div>

                <!-- By Student -->
                <div id="searchByStudent" style="padding:14px 16px;">
                    <div style="position:relative;">
                        <i class="ti tabler-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);
                                                            color:#a0a8b8;font-size:.9rem;z-index:1;"></i>
                        <input type="text" id="studentSearch" class="form-control"
                               style="padding-left:36px;border-radius:10px;border-color:#e5e7f0;font-size:.84rem;"
                               placeholder="Name or registration number...">
                        <div id="searchDrop" style="position:absolute;z-index:999;background:#fff;
                             border:1.5px solid #eeeeff;border-radius:12px;width:100%;top:calc(100% + 4px);
                             max-height:240px;overflow-y:auto;box-shadow:0 8px 24px rgba(0,0,0,.1);
                             display:none;"></div>
                    </div>
                </div>

                <!-- By Challan Number -->
                <div id="searchByChallan" style="display:none;padding:14px 16px;">
                    <div class="input-group">
                        <input type="text" id="challanNumInput" class="form-control"
                               style="border-radius:10px 0 0 10px;border-color:#e5e7f0;font-size:.84rem;"
                               placeholder="e.g. CHN-2026-00001"
                               onkeydown="if(event.key==='Enter') FeeCollection.searchByChallanNum()">
                        <button class="btn btn-primary" style="border-radius:0 10px 10px 0;padding:0 14px;"
                                onclick="FeeCollection.searchByChallanNum()">
                            <i class="ti tabler-search"></i>
                        </button>
                    </div>
                    <div id="challanSearchResult" style="margin-top:10px;"></div>
                </div>

            </div>
        </div>

        <!-- Student Info + Challan List Card -->
        <div class="card" style="border-radius:16px;border:none;box-shadow:0 2px 20px rgba(105,108,255,.08);">
            <div class="card-body" style="padding:16px;">

                <!-- Student info (hidden until selected) -->
                <div id="studentCard" style="display:none;" class="fc-stu-card mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div id="stuAvatar"
                             style="width:44px;height:44px;border-radius:12px;flex-shrink:0;
                                    background:linear-gradient(135deg,#696cff,#8a84ff);
                                    display:flex;align-items:center;justify-content:center;
                                    font-size:.75rem;font-weight:800;color:#fff;
                                    box-shadow:0 4px 12px #696cff40;"></div>
                        <div style="flex:1;min-width:0;">
                            <div id="stuName" class="fw-bold" style="font-size:.88rem;color:#2e2b4a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></div>
                            <div id="stuInfo" style="font-size:.73rem;color:#a0a8b8;margin-top:1px;"></div>
                        </div>
                    </div>
                    <!-- Total due strip -->
                    <div class="fc-due-strip mt-2 d-flex align-items-center justify-content-between">
                        <span style="font-size:.72rem;color:rgba(255,255,255,.65);font-weight:600;">Total Outstanding</span>
                        <span id="stuTotalDueAmt" style="font-size:.95rem;font-weight:800;color:#fff;">Rs. 0</span>
                    </div>
                </div>

                <!-- Pending challans list -->
                <div class="fc-section-lbl" id="challansLabel" style="display:none;">Select Challan to Pay</div>
                <div id="pendingList">
                    <div class="fc-empty">
                        <i class="ti tabler-user-search"></i>
                        <p>Search a student to view pending challans</p>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- ------------------------------------------------------
         RIGHT PANEL — Payment Form
    ------------------------------------------------------ -->
    <div class="col-xl-8 col-lg-7">

        <!-- Payment Card (shown when challan selected) -->
        <div class="card" id="paymentCard" style="display:none;border-radius:16px;border:none;box-shadow:0 2px 20px rgba(105,108,255,.08);">
            <div class="card-body" style="padding:0;">

                <!-- Card Header -->
                <div style="padding:16px 20px 14px;border-bottom:1px solid #f0f1f8;
                            background:linear-gradient(135deg,#2e2b4a,#3d3870);border-radius:16px 16px 0 0;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="fw-bold mb-1" style="color:#fff;font-size:.92rem;">Collect Payment</h6>
                            <div id="paymentChallanInfo" style="font-size:.73rem;color:rgba(255,255,255,.6);"></div>
                        </div>
                        <span id="challanStatusBadge"
                              style="font-size:.7rem;padding:3px 12px;border-radius:20px;
                                     background:rgba(255,255,255,.15);color:#fff;font-weight:700;"></span>
                    </div>
                </div>

                <div style="padding:18px 20px;">

                    <!-- -- Row 1: Fee Breakdown + Balance Tracker ----- -->
                    <div class="row g-3 mb-3">

                        <!-- Fee Breakdown Table -->
                        <div class="col-md-7">
                            <div class="fc-section-lbl">Fee Breakdown</div>
                            <div style="border:1.5px solid #eeeeff;border-radius:12px;overflow:hidden;">
                                <table class="table table-sm mb-0" id="feeBreakTable">
                                    <thead>
                                        <tr>
                                            <th>Fee Type</th>
                                            <th style="text-align:right;">Amount</th>
                                            <th style="text-align:right;">Discount</th>
                                            <th style="text-align:right;">Net</th>
                                        </tr>
                                    </thead>
                                    <tbody id="feeBreakTbody"></tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="3" style="text-align:right;color:#6b7280;">Total Payable</td>
                                            <td id="breakTotal" style="text-align:right;color:#696cff;font-weight:800;"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- Payment History Timeline (shown only for partial/paid challans) -->
                            <div id="paymentHistoryWrap" style="display:none;margin-top:12px;">
                                <div class="fc-section-lbl mb-2">
                                    <i class="ti tabler-history" style="margin-right:4px;"></i>Payment History
                                </div>
                                <div style="border:1.5px solid #eeeeff;border-radius:12px;padding:14px 16px;background:#fafbff;">
                                    <div id="paymentHistoryList"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Balance Tracker Panel -->
                        <div class="col-md-5 d-flex flex-column gap-2">

                            <!-- Summary pills — 4 pills now including Received & Balance -->
                            <div class="row g-2">
                                <div class="col-6">
                                    <div class="fc-stat" style="background:#f8f8ff;">
                                        <div class="fc-stat-val text-primary" id="sumTotal">—</div>
                                        <div class="fc-stat-lbl">Total Fee</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="fc-stat" id="sumReceivedPill" style="background:#f0fff8;border-color:#28c76f30;">
                                        <div class="fc-stat-val" id="sumReceived" style="color:#28c76f;">—</div>
                                        <div class="fc-stat-lbl">Already Paid</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="fc-stat" id="sumBalancePill" style="background:#fff5f5;border-color:#ea545530;">
                                        <div class="fc-stat-val" id="sumBalance" style="color:#ea5455;">—</div>
                                        <div class="fc-stat-lbl">Remaining</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="fc-stat" style="background:#fff9f0;">
                                        <div class="fc-stat-val text-warning" id="sumFine">—</div>
                                        <div class="fc-stat-lbl">Late Fine</div>
                                    </div>
                                </div>
                            </div>

                            <!-- LIVE Balance Tracker -->
                            <div class="fc-remaining-wrap state-positive" id="remainingWrap" style="flex:1;">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="fc-remaining-icon" id="remainingIcon"
                                         style="background:#ea545518;">
                                        <i class="ti tabler-clock-hour-4" style="color:#ea5455;"></i>
                                    </div>
                                    <div style="flex:1;">
                                        <div style="font-size:.7rem;font-weight:700;color:#a0a8b8;text-transform:uppercase;letter-spacing:.06em;"
                                             id="remainingLabel">Remaining Balance</div>
                                        <div style="font-size:1.4rem;font-weight:800;line-height:1.1;margin-top:2px;"
                                             id="remainingVal">—</div>
                                    </div>
                                </div>
                                <!-- Progress bar -->
                                <div class="fc-prog-track">
                                    <div class="fc-prog-bar" id="remainingBar" style="width:0%;background:#ea5455;"></div>
                                </div>
                                <!-- Paying amount -->
                                <div style="display:flex;justify-content:space-between;margin-top:7px;">
                                    <span style="font-size:.7rem;color:#a0a8b8;">Paying Now</span>
                                    <span style="font-size:.7rem;font-weight:700;color:#696cff;" id="payingAmt">Rs. 0</span>
                                </div>
                                <!-- Partial note -->
                                <div id="partialNote" style="display:none;margin-top:8px;">
                                    <span class="fc-partial-pill">? Partial Payment — Balance will remain</span>
                                </div>
                            </div>

                            <!-- Overdue alert (shown when overdue) -->
                            <div id="overdueAlert" style="display:none;" class="fc-overdue-alert">
                                <i class="ti tabler-alert-triangle me-1"></i>
                                Overdue challan — Late fine of <strong>Rs. <?= (int)($school['late_feefine'] ?? 0) ?></strong> applied.
                            </div>

                        </div>
                    </div>

                    <!-- -- Row 2: Payment Form ------------------------ -->
                    <div style="border-top:1px solid #f0f1f8;padding-top:16px;">
                        <div class="fc-section-lbl mb-3">Payment Details</div>
                        <form id="paymentForm">
                            <input type="hidden" id="pf_challan_id">
                            <input type="hidden" id="pf_student_id">
                            <div class="row g-3">

                                <!-- Amount Paid -->
                                <div class="col-md-4 fc-form-group">
                                    <label>Amount Paid <span class="text-danger">*</span></label>
                                    <div style="position:relative;">
                                        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);
                                                     font-size:.78rem;font-weight:700;color:#a0a8b8;">Rs.</span>
                                        <input type="number" id="pf_amount" class="form-control"
                                               style="padding-left:36px;"
                                               placeholder="0" step="1" min="0"
                                               oninput="FeeCollection.onAmountInput()">
                                    </div>
                                </div>

                                <!-- Late Fine -->
                                <div class="col-md-4 fc-form-group" id="fineRow" style="display:none;">
                                    <label>Late Fine</label>
                                    <div style="position:relative;">
                                        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);
                                                     font-size:.78rem;font-weight:700;color:#a0a8b8;">Rs.</span>
                                        <input type="number" id="pf_fine" class="form-control"
                                               style="padding-left:36px;"
                                               value="0" step="1" min="0"
                                               oninput="FeeCollection.onAmountInput()">
                                    </div>
                                </div>

                                <!-- Payment Method -->
                                <div class="col-md-4 fc-form-group">
                                    <label>Payment Method</label>
                                    <select id="pf_method" class="form-select">
                                        <option value="Cash">?? Cash</option>
                                        <option value="Cheque">?? Cheque</option>
                                        <option value="Bank Transfer">?? Bank Transfer</option>
                                        <option value="JazzCash">?? JazzCash</option>
                                        <option value="EasyPaisa">?? EasyPaisa</option>
                                    </select>
                                </div>

                                <!-- Payment Date -->
                                <div class="col-md-4 fc-form-group">
                                    <label>Payment Date</label>
                                    <input type="date" id="pf_date" class="form-control"
                                           value="<?= date('Y-m-d') ?>">
                                </div>

                                <!-- Bank (Cheque / Bank Transfer only) -->
                                <div class="col-md-4 fc-form-group" id="bankRow" style="display:none;">
                                    <label>Bank Account</label>
                                    <select id="pf_bank" class="form-select">
                                        <option value="">-- Select Bank --</option>
                                        <?php foreach ($banks as $b): ?>
                                        <option value="<?= $b['bank_dbid'] ?>"><?= esc($b['bank_name']) ?></option>
                                        <?php endforeach ?>
                                    </select>
                                </div>

                                <!-- Cheque Number (Cheque only) -->
                                <div class="col-md-4 fc-form-group" id="chequeRow" style="display:none;">
                                    <label>Cheque No.</label>
                                    <input type="text" id="pf_cheque" class="form-control" placeholder="Cheque number">
                                </div>

                                <!-- Mobile Number (JazzCash / EasyPaisa) -->
                                <div class="col-md-4 fc-form-group" id="mobileRow" style="display:none;">
                                    <label id="mobileLabel">Mobile Number</label>
                                    <input type="text" id="pf_mobile" class="form-control" placeholder="e.g. 03001234567">
                                </div>

                                <!-- Remarks -->
                                <div class="col-12 fc-form-group">
                                    <label>Remarks</label>
                                    <input type="text" id="pf_remarks" class="form-control"
                                           placeholder="Optional notes about this payment...">
                                </div>

                            </div>

                            <!-- Collect Button -->
                            <div class="mt-4 d-flex align-items-center gap-3">
                                <button type="submit" class="fc-collect-btn">
                                    <i class="ti tabler-cash me-1"></i>Collect Payment
                                </button>
                                <div style="font-size:.75rem;color:#a0a8b8;">
                                    Collecting: <strong id="payingAmtBtn" style="color:#696cff;">Rs. 0</strong>
                                </div>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>

        <!-- Empty State (shown before challan selected) -->
        <div id="collectEmpty" class="card"
             style="border-radius:16px;border:none;box-shadow:0 2px 20px rgba(105,108,255,.08);">
            <div class="card-body text-center py-5">
                <div style="width:72px;height:72px;border-radius:20px;background:#696cff10;
                            display:flex;align-items:center;justify-content:center;
                            margin:0 auto 16px;">
                    <i class="ti tabler-cash-off" style="font-size:2rem;color:#696cff;opacity:.5;"></i>
                </div>
                <h6 class="fw-bold" style="color:#4b5563;margin-bottom:6px;">No Challan Selected</h6>
                <p class="text-muted" style="font-size:.82rem;margin:0;">
                    Search for a student on the left, then select a pending challan to collect payment.
                </p>
            </div>
        </div>

    </div>
</div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/fees/mws-fee-collection.js') ?>
<?= $this->endSection() ?>