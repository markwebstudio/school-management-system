<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.css') ?>">
<style <?= csp_style_nonce() ?>>
.prov-section { border:1.5px solid var(--bs-border-color);border-radius:14px;padding:1.2rem 1.4rem;margin-bottom:1rem; }
.prov-section-title { font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#8892a4;margin-bottom:.75rem;display:flex;align-items:center;gap:6px; }
.type-card { border:2px solid var(--bs-border-color);border-radius:12px;padding:.9rem 1rem;text-align:center;cursor:pointer;transition:all .18s; }
.type-card:hover  { border-color:#696cff80; }
.type-card.active { border-color:#696cff;background:#696cff08; }
.type-icon { font-size:1.6rem;margin-bottom:.3rem; }
.type-lbl  { font-size:.78rem;font-weight:600; }
.plan-card { border:2px solid var(--bs-border-color);border-radius:12px;padding:.9rem;cursor:pointer;transition:all .18s;text-align:center; }
.plan-card:hover  { border-color:#696cff80;transform:translateY(-2px); }
.plan-card.active { border-color:#696cff;background:#696cff08; }
/* Steps progress */
.step-track { display:flex;align-items:flex-start;gap:0;margin-bottom:1rem; }
.step-item  { flex:1;text-align:center;position:relative; }
.step-item:not(:last-child)::after {
    content:'';position:absolute;top:14px;left:50%;width:100%;height:2px;background:var(--bs-border-color);z-index:0;
}
.step-item.done::after { background:#28c76f; }
.step-circle { width:28px;height:28px;border-radius:50%;background:var(--bs-border-color);color:#8892a4;
               font-size:.7rem;font-weight:700;display:flex;align-items:center;justify-content:center;
               margin:0 auto 4px;position:relative;z-index:1; }
.step-item.active .step-circle { background:#696cff;color:#fff; }
.step-item.done   .step-circle { background:#28c76f;color:#fff; }
.step-lbl { font-size:.62rem;color:#8892a4; }
.step-log  { font-size:.78rem;padding:6px 10px;border-radius:7px;margin-bottom:4px;background:#28c76f10;border:1px solid #28c76f30;color:#155724; }
.step-log.fail { background:#ea545510;border-color:#ea545530;color:#ea5455; }
.code-indicator { font-size:.7rem;padding:2px 8px;border-radius:20px;font-weight:600; }
.code-ok  { background:#28c76f15;color:#28c76f; }
.code-bad { background:#ea545515;color:#ea5455; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="ti tabler-building-plus me-2 text-success"></i>Client Provisioning</h4>
            <small class="text-muted">Developer Mode ? Create New School / Client in one click</small>
        </div>
        <button class="btn btn-sm btn-label-secondary" onclick="loadHistory()">
            <i class="ti tabler-history me-1"></i>Provisioning History
        </button>
    </div>

    <div class="row g-4">

        <!-- FORM COLUMN -->
        <div class="col-lg-7">

            <!-- School Type -->
            <div class="prov-section">
                <div class="prov-section-title"><i class="ti tabler-building"></i> School Type</div>
                <div class="row g-2" id="typeCards">
                    <?php foreach (['Single Campus School'=>'??','Multi Campus School'=>'??','Franchise Network'=>'??','Academy'=>'??','College'=>'??','Training Institute'=>'??'] as $type => $icon): ?>
                    <div class="col-6 col-md-4">
                        <div class="type-card <?= $type === 'Single Campus School' ? 'active' : '' ?>"
                             onclick="selectType(this, '<?= $type ?>')" data-type="<?= $type ?>">
                            <div class="type-icon"><?= $icon ?></div>
                            <div class="type-lbl"><?= $type ?></div>
                        </div>
                    </div>
                    <?php endforeach ?>
                </div>
                <input type="hidden" id="schoolType" value="Single Campus School">
            </div>

            <!-- School Info -->
            <div class="prov-section">
                <div class="prov-section-title"><i class="ti tabler-school"></i> School Information</div>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">School Name <span class="text-danger">*</span></label>
                        <input type="text" id="schoolName" class="form-control" placeholder="e.g. Beacon House School">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Tenant Code <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" id="tenantCode" class="form-control" placeholder="bhs"
                                   oninput="checkCode()" style="font-family:monospace;font-size:.85rem;">
                            <span class="input-group-text" id="codeIndicator" style="font-size:.75rem;">...</span>
                        </div>
                        <div style="font-size:.68rem;color:#8892a4;margin-top:3px;">Lowercase letters, numbers, hyphens only</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">City</label>
                        <input type="text" id="city" class="form-control" placeholder="Lahore">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Country</label>
                        <select id="country" class="form-select">
                            <option value="Pakistan" selected>Pakistan</option>
                            <option value="UAE">UAE</option>
                            <option value="UK">UK</option>
                            <option value="USA">USA</option>
                            <option value="Saudi Arabia">Saudi Arabia</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Currency</label>
                        <select id="currency" class="form-select">
                            <option value="PKR" selected>PKR — Pakistani Rupee</option>
                            <option value="USD">USD — US Dollar</option>
                            <option value="AED">AED — UAE Dirham</option>
                            <option value="GBP">GBP — British Pound</option>
                            <option value="SAR">SAR — Saudi Riyal</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Timezone</label>
                        <select id="timezone" class="form-select">
                            <option value="Asia/Karachi" selected>Asia/Karachi (PKT +5)</option>
                            <option value="Asia/Dubai">Asia/Dubai (GST +4)</option>
                            <option value="Europe/London">Europe/London (GMT)</option>
                            <option value="America/New_York">America/New_York (EST)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Owner / Admin -->
            <div class="prov-section">
                <div class="prov-section-title"><i class="ti tabler-user"></i> Owner / Admin Account</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Owner Name</label>
                        <input type="text" id="ownerName" class="form-control" placeholder="Muhammad Ali">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Email <span class="text-danger">*</span></label>
                        <input type="email" id="ownerEmail" class="form-control" placeholder="admin@school.edu.pk">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Phone</label>
                        <input type="text" id="ownerPhone" class="form-control" placeholder="03001234567">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Admin Password <span class="text-danger">*</span></label>
                        <input type="text" id="adminPassword" class="form-control" value="Admin@<?= date('Y') ?>" placeholder="Min 8 chars">
                        <div style="font-size:.68rem;color:#8892a4;margin-top:3px;">School admin login password</div>
                    </div>
                </div>
            </div>

            <!-- Limits & License -->
            <div class="prov-section">
                <div class="prov-section-title"><i class="ti tabler-license"></i> Limits & License</div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Max Students</label>
                        <input type="number" id="maxStudents" class="form-control" value="500" min="50">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Max Staff</label>
                        <input type="number" id="maxStaff" class="form-control" value="50" min="5">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Max Users</label>
                        <input type="number" id="maxUsers" class="form-control" value="10" min="2">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">License Type</label>
                        <select id="licenseType" class="form-select">
                            <option value="Basic">Basic</option>
                            <option value="Standard" selected>Standard</option>
                            <option value="Premium">Premium</option>
                            <option value="Enterprise">Enterprise</option>
                            <option value="Lifetime">Lifetime</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">License Expiry</label>
                        <input type="date" id="expiryDate" class="form-control"
                               value="<?= date('Y-m-d', strtotime('+1 year')) ?>">
                    </div>
                </div>
            </div>

            <!-- Plan -->
            <div class="prov-section">
                <div class="prov-section-title"><i class="ti tabler-package"></i> Subscription Plan</div>
                <div class="row g-2" id="planCards">
                    <div class="col-12 text-center text-muted py-2"><span class="spinner-border spinner-border-sm me-1"></span>Loading plans...</div>
                </div>
                <input type="hidden" id="planId" value="">
            </div>

            <!-- Options -->
            <div class="prov-section">
                <div class="prov-section-title"><i class="ti tabler-settings"></i> Options</div>
                <div class="form-check mb-2">
                    <input type="checkbox" id="generateDemo" class="form-check-input">
                    <label class="form-check-label" style="font-size:.82rem;" for="generateDemo">
                        Generate demo data (3 sample students, classes, sections)
                    </label>
                </div>
            </div>

        </div>

        <!-- RIGHT: Progress & Summary -->
        <div class="col-lg-5">

            <!-- Steps tracker -->
            <div class="card mb-4">
                <div class="card-header fw-bold"><i class="ti tabler-list-check me-2"></i>Provisioning Steps</div>
                <div class="card-body">
                    <div class="step-track" id="stepTrack">
                        <?php foreach (['Tenant','Admin','Academic','Classes','Subjects','Fees','License','Done'] as $i => $s): ?>
                        <div class="step-item" id="step<?= $i ?>">
                            <div class="step-circle"><?= $i + 1 ?></div>
                            <div class="step-lbl"><?= $s ?></div>
                        </div>
                        <?php endforeach ?>
                    </div>
                    <div id="stepLogs" class="mt-3" style="max-height:280px;overflow-y:auto;"></div>
                </div>
            </div>

            <!-- Action -->
            <div class="card">
                <div class="card-body p-4 text-center">
                    <button class="btn btn-success w-100 btn-lg" onclick="startProvisioning()" id="provBtn">
                        <i class="ti tabler-rocket me-2"></i>Create School
                    </button>
                    <div style="font-size:.75rem;color:#8892a4;margin-top:.75rem;">
                        Creates tenant, admin, classes, subjects, fee types,<br>
                        grade scale, license and all default settings automatically.
                    </div>
                </div>
            </div>

            <!-- History -->
            <div class="card mt-4" id="historyCard" style="display:none;">
                <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="ti tabler-history me-2"></i>Recent Provisioning</span>
                    <button class="btn btn-xs btn-label-secondary btn-sm" onclick="document.getElementById('historyCard').style.display='none'"><i class="ti tabler-x"></i></button>
                </div>
                <div class="card-body p-0" id="historyBody"></div>
            </div>

        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
<script src="<?= base_url('public/assets/libs/sweetalert2/sweetalert2.all.min.js') ?>"></script>
    <?= script_tag('public/assets/js/modules/settings/client-provisioning.js') ?>
<?= $this->endSection() ?>