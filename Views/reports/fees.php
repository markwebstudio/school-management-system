<?= $this->extend('layouts/main') ?>
<?= $this->section('stylesheets') ?>
<link rel="stylesheet" href="<?= base_url('public/assets/libs/apex-charts/apex-charts.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h5 class="fw-bold mb-1">Fee Reports</h5>
            <small class="text-muted">Collection trends, type breakdown, defaulters</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <input type="month" id="fMonth" class="form-control form-control-sm"
                   value="<?= $currentMonth ?>">
            <button class="btn btn-primary btn-sm" id="btnLoad">
                <i class="ti tabler-search me-1"></i>Load
            </button>
        </div>
    </div>

    <!-- KPI Summary (filled by JS) -->
    <div class="row g-3 mb-4" id="feeSummary"></div>

    <!-- Charts Row 1: Monthly trend + Payment mode -->
    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Monthly Collection Trend</h6></div>
                <div class="card-body"><div id="feeMonthChart" style="height:250px;"></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Payment Mode</h6></div>
                <div class="card-body"><div id="payModeChart" style="height:250px;"></div></div>
            </div>
        </div>
    </div>

    <!-- Charts Row 2: Fee type breakdown + Class-wise table -->
    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Fee Type Breakdown</h6></div>
                <div class="card-body"><div id="feeTypeChart" style="height:250px;"></div></div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
                <div class="card-header"><h6 class="fw-bold mb-0">Class-wise Collection</h6></div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height:280px;overflow-y:auto;">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light" style="position:sticky;top:0;">
                                <tr>
                                    <th>Class</th>
                                    <th>Billed</th>
                                    <th>Collected</th>
                                    <th>Pending</th>
                                    <th>Rate</th>
                                </tr>
                            </thead>
                            <tbody id="feeClassTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Defaulters -->
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header">
            <h6 class="fw-bold mb-0" style="color:#ea5455;">
                <i class="ti tabler-alert-triangle me-1"></i>Top Fee Defaulters
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Pending Challans</th>
                            <th>Total Due</th>
                        </tr>
                    </thead>
                    <tbody id="defTbody"></tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <script src="<?= base_url('public/assets/libs/apex-charts/apexcharts.js') ?>"></script>
    <?= script_tag('public/assets/js/modules/reports/fees-report.js') ?>
<?= $this->endSection() ?>