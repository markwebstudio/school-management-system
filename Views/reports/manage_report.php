<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="mb-4">
        <h5 class="fw-bold mb-1">Transport Report</h5>
        <small class="text-muted">Overview of routes, vehicles and students</small>
    </div>

    <!-- Summary pills (populated by JS) -->
    <div class="row g-3 mb-4" id="rptSummary"></div>

    <!-- Route-wise summary table -->
    <div class="card" style="border-radius:14px;border:none;box-shadow:0 2px 18px rgba(105,108,255,.08);">
        <div class="card-header">
            <h6 class="fw-bold mb-0">Route-wise Summary</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Route</th>
                            <th>Vehicle</th>
                            <th>Driver</th>
                            <th>Driver Phone</th>
                            <th>Students</th>
                            <th>Monthly Revenue</th>
                            <th>Print</th>
                        </tr>
                    </thead>
                    <tbody id="rptTbody">
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <span class="spinner-border spinner-border-sm me-2"></span>
                                Loading...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <?= script_tag('public/assets/js/modules/reports/transport-report.js') ?>
<?= $this->endSection() ?>