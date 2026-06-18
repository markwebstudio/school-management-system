<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Filter Bar -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0 fw-bold">Manage Fee Challans</h5>
            <small class="text-muted">View, print and manage all fee challans</small>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Class</label>
                    <select id="filterClass" class="form-select">
                        <option value="">All Classes</option>
                        <?php
                        $grouped = [];
                        foreach ($ActiveClasses as $row) {
                            $grouped[$row['class_id']]['name'] = $row['class_name'];
                        }
                        foreach ($grouped as $classId => $cls): ?>
                        <option value="<?= $classId ?>"><?= esc($cls['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Section</label>
                    <select id="filterSection" class="form-select">
                        <option value="">All Sections</option>
                        <?php
                        $sections = [];
                        foreach ($ActiveClasses as $r) {
                            if (!in_array($r['section_id'], array_column($sections, 'id')))
                                $sections[] = ['id' => $r['section_id'], 'name' => $r['sec_name']];
                        }
                        foreach ($sections as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Month</label>
                    <input type="month" id="filterMonth" class="form-control"
                           value="<?= $currentMonth ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Status</label>
                    <select id="filterStatus" class="form-select">
                        <option value="">All Status</option>
                        <option value="Pending">Pending</option>
                        <option value="Paid">Paid</option>
                        <option value="Partial">Partial</option>
                        <option value="Overdue">Overdue</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" id="btnFilter">
                        <i class="ti tabler-filter me-1"></i>Filter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Pills -->
    <div class="row g-3 mb-4" id="summaryRow"></div>

    <!-- Challans Table -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0" id="challansTable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Challan No.</th>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Month</th>
                            <th>Due Date</th>
                            <th>Net Payable</th>
                            <th style="color:#28c76f;">Received</th>
                            <th style="color:#ea5455;">Balance</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="challansTbody">
                        <tr><td colspan="11" class="text-center text-muted py-4">
                            Click Filter to load challans.
                        </td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/modules/fees/manage-challans.js') ?>
<?= $this->endSection() ?>