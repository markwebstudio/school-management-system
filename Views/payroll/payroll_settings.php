<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<style>
.rule-card{border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);margin-bottom:1.5rem;}
.rule-card .card-header{border-bottom:2px solid #f4f4f8;padding:.9rem 1.2rem;}
.rule-table th{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap;background:#f8f8ff;}
.rule-table td{font-size:.84rem;vertical-align:middle;}
.rule-table .action-col{width:90px;text-align:center;}
.val-green{color:#28c76f;font-weight:700;}
.val-red{color:#ea5455;font-weight:700;}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- ── Allowance Rules ─────────────────────────────────── -->
    <div class="card rule-card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#28c76f;">
                    <i class="ti tabler-circle-plus me-2"></i>Allowance Rules
                </h5>
                <small class="text-muted">House allowance, medical, conveyance, etc.</small>
            </div>
            <button class="btn btn-success btn-sm" id="btnAddAllowance">
                <i class="ti tabler-plus me-1"></i>Add Rule
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="allowanceTable" class="table table-sm table-bordered mb-0 rule-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Rule Name</th>
                            <th>Type</th>
                            <th>Value</th>
                            <th>Apply To</th>
                            <th>Status</th>
                            <th class="action-col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($allowanceRules)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No allowance rules yet.</td></tr>
                        <?php else: ?>
                        <?php foreach ($allowanceRules as $i => $r): ?>
                        <tr id="ar-<?= $r['rule_id'] ?>">
                            <td class="text-muted" style="font-size:.76rem;"><?= $i+1 ?></td>
                            <td class="fw-semibold"><?= esc($r['rule_name']) ?></td>
                            <td><span class="badge bg-label-info" style="font-size:.72rem;"><?= $r['rule_type'] ?></span></td>
                            <td class="val-green">
                                <?= $r['rule_type']==='Percentage' ? $r['rule_value'].'%' : 'Rs. '.number_format($r['rule_value'],0) ?>
                            </td>
                            <td><?= esc($r['apply_to']) ?></td>
                            <td>
                                <span class="badge bg-label-<?= $r['is_active'] ? 'success' : 'secondary' ?>">
                                    <?= $r['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="action-col">
                                <div class="d-flex gap-1 justify-content-center">
                                    <button class="btn btn-sm btn-icon btn-text-primary rounded-pill btn-edit-allowance"
                                            data-rule='<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>'
                                            title="Edit">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-del-allowance"
                                            data-id="<?= $r['rule_id'] ?>"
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

    <!-- ── Deduction Rules ─────────────────────────────────── -->
    <div class="card rule-card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0 fw-bold" style="color:#ea5455;">
                    <i class="ti tabler-circle-minus me-2"></i>Deduction Rules
                </h5>
                <small class="text-muted">GP Fund, EOBI, income tax, loans, etc.</small>
            </div>
            <button class="btn btn-danger btn-sm" id="btnAddDeduction">
                <i class="ti tabler-plus me-1"></i>Add Rule
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="deductionTable" class="table table-sm table-bordered mb-0 rule-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Rule Name</th>
                            <th>Type</th>
                            <th>Value</th>
                            <th>Apply To</th>
                            <th>Status</th>
                            <th class="action-col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($deductionRules)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No deduction rules yet.</td></tr>
                        <?php else: ?>
                        <?php foreach ($deductionRules as $i => $r): ?>
                        <tr id="dr-<?= $r['rule_id'] ?>">
                            <td class="text-muted" style="font-size:.76rem;"><?= $i+1 ?></td>
                            <td class="fw-semibold"><?= esc($r['rule_name']) ?></td>
                            <td><span class="badge bg-label-warning" style="font-size:.72rem;"><?= $r['rule_type'] ?></span></td>
                            <td class="val-red">
                                <?= $r['rule_type']==='Percentage' ? $r['rule_value'].'%' : 'Rs. '.number_format($r['rule_value'],0) ?>
                            </td>
                            <td><?= esc($r['apply_to']) ?></td>
                            <td>
                                <span class="badge bg-label-<?= $r['is_active'] ? 'success' : 'secondary' ?>">
                                    <?= $r['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="action-col">
                                <div class="d-flex gap-1 justify-content-center">
                                    <button class="btn btn-sm btn-icon btn-text-primary rounded-pill btn-edit-deduction"
                                            data-rule='<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>'
                                            title="Edit">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon btn-text-danger rounded-pill btn-del-deduction"
                                            data-id="<?= $r['rule_id'] ?>"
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

    <!-- ── Info Card ────────────────────────────────────────── -->
    <div class="card" style="border-radius:14px;border:1.5px solid #eeeeff;background:#f8f8ff;">
        <div class="card-body p-3">
            <p class="mb-2 fw-semibold" style="font-size:.86rem;">
                <i class="ti tabler-info-circle me-2 text-primary"></i>How Payroll Rules Work
            </p>
            <ul class="mb-0" style="font-size:.78rem;color:#5e5873;line-height:2;">
                <li><strong>Percentage rules</strong> are calculated on Basic Salary (e.g. 45% = Basic × 0.45)</li>
                <li><strong>Fixed rules</strong> add/deduct a flat amount regardless of salary</li>
                <li><strong>Apply To: All</strong> applies to every active staff when generating payroll</li>
                <li><strong>Absent Deduction</strong> is auto-calculated: (Basic ÷ Working Days) × Absent Days</li>
                <li>Rules only apply when you click <strong>Generate Payroll</strong></li>
            </ul>
        </div>
    </div>
</div>

<!-- ── Allowance Modal ────────────────────────────── -->
<div class="modal fade" id="allowanceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0"
                 style="background:linear-gradient(135deg,#28c76f,#1a9e55);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="allowanceModalTitle">Add Allowance Rule</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="ar_rule_id">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Rule Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="ar_name" class="form-control"
                               placeholder="e.g. House Allowance, Medical">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Calculation Type</label>
                        <select id="ar_type" class="form-select">
                            <option value="Percentage">Percentage (% of Basic)</option>
                            <option value="Fixed">Fixed Amount (Rs.)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Value <span class="text-danger">*</span>
                        </label>
                        <input type="number" id="ar_value" class="form-control"
                               step="0.01" min="0" placeholder="e.g. 45 or 500">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Apply To</label>
                        <select id="ar_apply" class="form-select">
                            <option value="All">All Staff</option>
                            <option value="Designation">By Designation</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Status</label>
                        <select id="ar_active" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-success btn-sm px-4" id="btnSaveAllowance">
                    <i class="ti tabler-device-floppy me-1"></i>Save Rule
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ── Deduction Modal ────────────────────────────── -->
<div class="modal fade" id="deductionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header border-0"
                 style="background:linear-gradient(135deg,#ea5455,#c73434);border-radius:14px 14px 0 0;padding:1rem 1.4rem;">
                <h6 class="text-white fw-bold mb-0" id="deductionModalTitle">Add Deduction Rule</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="dr_rule_id">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Rule Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="dr_name" class="form-control"
                               placeholder="e.g. GP Fund, EOBI, Income Tax">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Calculation Type</label>
                        <select id="dr_type" class="form-select">
                            <option value="Percentage">Percentage (% of Gross)</option>
                            <option value="Fixed">Fixed Amount (Rs.)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">
                            Value <span class="text-danger">*</span>
                        </label>
                        <input type="number" id="dr_value" class="form-control"
                               step="0.01" min="0" placeholder="e.g. 5 or 250">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Apply To</label>
                        <select id="dr_apply" class="form-select">
                            <option value="All">All Staff</option>
                            <option value="Designation">By Designation</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" style="font-size:.78rem;">Status</label>
                        <select id="dr_active" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm px-4" id="btnSaveDeduction">
                    <i class="ti tabler-device-floppy me-1"></i>Save Rule
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <script>
window._PAGE = { BASE: '<?= base_url() ?>', CSRF_NAME: '<?= csrf_token() ?>', CSRF: '<?= csrf_hash() ?>' };
</script>
    <?= script_tag('public/assets/js/modules/payroll/payroll-settings.js') ?>
<?= $this->endSection() ?>