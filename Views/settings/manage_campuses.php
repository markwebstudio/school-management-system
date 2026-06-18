<?php
/**
 * View: settings/manage_campuses.php
 *
 * Campus management page — Phase 5.
 * Lists all campuses for the tenant with Add / Edit / Toggle Status actions.
 * The main campus row shows a lock icon to indicate it cannot be deleted.
 *
 * File: app/Views/settings/manage_campuses.php
 */
?>

<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

  <!-- Header -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="mb-1">
        <i class="ti tabler-building-skyscraper me-2 text-primary"></i>
        <?= esc($title) ?>
      </h4>
      <p class="text-muted mb-0">
        Manage your school campuses. Each campus can be assigned to students, staff, and classes.
      </p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCampus" id="addNewBtn">
      <i class="ti tabler-plus me-1"></i> Add Campus
    </button>
  </div>

  <!-- Campus cards -->
  <div class="row g-4" id="campusCards">
    <?php if (empty($campuses)): ?>
      <div class="col-12">
        <div class="card text-center py-5">
          <div class="card-body">
            <i class="ti tabler-building-off fs-1 text-muted mb-3 d-block"></i>
            <h5 class="text-muted">No campuses found</h5>
            <p class="text-muted">Click "Add Campus" to create your first campus.</p>
          </div>
        </div>
      </div>
    <?php else: ?>
      <?php foreach ($campuses as $c): ?>
        <div class="col-md-6 col-xl-4">
          <div class="card campus-card h-100 <?= (int)$c['is_active'] === 0 ? 'border-danger opacity-75' : '' ?>">
            <div class="card-body">

              <!-- Header row -->
              <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="d-flex align-items-center gap-2">
                  <span class="badge bg-label-primary fs-6 px-2 py-1">
                    <?= esc($c['campus_code']) ?>
                  </span>
                  <?php if ((int)$c['is_main'] === 1): ?>
                    <span class="badge bg-success">Main</span>
                  <?php endif; ?>
                  <?php if ((int)$c['is_active'] === 0): ?>
                    <span class="badge bg-danger">Inactive</span>
                  <?php endif; ?>
                </div>
                <div class="dropdown">
                  <button class="btn btn-sm btn-icon btn-text-secondary rounded-pill"
                          data-bs-toggle="dropdown">
                    <i class="ti tabler-dots-vertical"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <a class="dropdown-item edit-campus" href="#"
                         data-id="<?= (int)$c['campus_id'] ?>"
                         data-name="<?= esc($c['campus_name']) ?>"
                         data-code="<?= esc($c['campus_code']) ?>"
                         data-addr="<?= esc($c['campus_addr'] ?? '') ?>"
                         data-phone="<?= esc($c['campus_phone'] ?? '') ?>"
                         data-email="<?= esc($c['campus_email'] ?? '') ?>">
                        <i class="ti tabler-edit me-2 text-primary"></i> Edit
                      </a>
                    </li>
                    <?php if ((int)$c['is_main'] !== 1): ?>
                      <li>
                        <a class="dropdown-item toggle-status" href="#"
                           data-id="<?= (int)$c['campus_id'] ?>"
                           data-active="<?= (int)$c['is_active'] ?>">
                          <i class="ti tabler-refresh me-2 text-warning"></i>
                          <?= (int)$c['is_active'] ? 'Deactivate' : 'Activate' ?>
                        </a>
                      </li>
                      <li>
                        <a class="dropdown-item delete-campus text-danger" href="#"
                           data-id="<?= (int)$c['campus_id'] ?>"
                           data-name="<?= esc($c['campus_name']) ?>">
                          <i class="ti tabler-trash me-2"></i> Deactivate & Hide
                        </a>
                      </li>
                    <?php else: ?>
                      <li>
                        <span class="dropdown-item text-muted">
                          <i class="ti tabler-lock me-2"></i> Main campus — protected
                        </span>
                      </li>
                    <?php endif; ?>
                  </ul>
                </div>
              </div>

              <!-- Campus name -->
              <h5 class="card-title mb-2"><?= esc($c['campus_name']) ?></h5>

              <!-- Details -->
              <ul class="list-unstyled text-sm text-muted mb-0">
                <?php if (!empty($c['campus_addr'])): ?>
                  <li class="mb-1">
                    <i class="ti tabler-map-pin me-2 text-primary"></i>
                    <?= esc($c['campus_addr']) ?>
                  </li>
                <?php endif; ?>
                <?php if (!empty($c['campus_phone'])): ?>
                  <li class="mb-1">
                    <i class="ti tabler-phone me-2 text-success"></i>
                    <?= esc($c['campus_phone']) ?>
                  </li>
                <?php endif; ?>
                <?php if (!empty($c['campus_email'])): ?>
                  <li class="mb-1">
                    <i class="ti tabler-mail me-2 text-info"></i>
                    <?= esc($c['campus_email']) ?>
                  </li>
                <?php endif; ?>
              </ul>

            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

</div>

<!-- ── Add / Edit Offcanvas ──────────────────────────────────────────────── -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasCampus">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title" id="offcanvasTitle">Add Campus</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
    <form id="campusForm">
      <input type="hidden" id="campus_id" name="campus_id" value="0">

      <div class="mb-3">
        <label class="form-label">Campus Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="campus_name" name="campus_name"
               placeholder="e.g. Main Campus, North Branch" maxlength="100" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Campus Code <span class="text-danger">*</span></label>
        <input type="text" class="form-control text-uppercase" id="campus_code" name="campus_code"
               placeholder="e.g. MAIN, NORTH" maxlength="10" required>
        <div class="form-text">Short unique code. Max 10 characters. Auto-uppercased.</div>
      </div>

      <div class="mb-3">
        <label class="form-label">Address</label>
        <textarea class="form-control" id="campus_addr" name="campus_addr"
                  rows="2" maxlength="300" placeholder="Campus address (optional)"></textarea>
      </div>

      <div class="mb-3">
        <label class="form-label">Phone</label>
        <input type="text" class="form-control" id="campus_phone" name="campus_phone"
               placeholder="03xx-xxxxxxx" maxlength="20">
      </div>

      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" class="form-control" id="campus_email" name="campus_email"
               placeholder="campus@school.edu.pk" maxlength="100">
      </div>

      <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary w-100" id="saveBtn">
          <i class="ti tabler-device-floppy me-1"></i> Save Campus
        </button>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">
          Cancel
        </button>
      </div>
    </form>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
    <script>
window._PAGE = { SAVE_URL: '<?= base_url("mws-manage-campuses/save") ?>', DELETE_URL: '<?= base_url("mws-manage-campuses/delete") ?>', TOGGLE_URL: '<?= base_url("mws-manage-campuses/toggle-status") ?>', PAGE_URL: '<?= base_url("mws-manage-campuses") ?>' };
</script>
    <?= script_tag('public/assets/js/modules/settings/manage-campuses.js') ?>
<?= $this->endSection() ?>