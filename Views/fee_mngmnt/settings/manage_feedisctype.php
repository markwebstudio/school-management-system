<?=$this->extend('layouts/main');?>

<?=$this->section('stylesheets');?>
<?=link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css');?>
<?=link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css');?>
<?=link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css');?>
<?=link_tag('public/assets/libs/@form-validation/form-validation.css');?>
<?=link_tag('public/assets/libs/flatpickr/flatpickr.css');?>
<?=link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css');?>
<?=link_tag('public/assets/libs/sweetalert2/sweetalert2.css');?>
<?=$this->endSection();?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">

  <div class="card">
    <div class="card-datatable table-responsive">
		<table id="datatable" class="datatables-users table table-bordered table-sm">
        <thead class="border-top">
          <tr>
            <th></th>
			<th>#</th>
            <th>Status</th>
            <th>Discount Type</th>
            <th>Code → Description</th>
            <th></th>
          </tr>
        </thead>
      </table>
    </div>

    <!-- OFFCANVAS -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser"
      data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="offcanvasAddUserLabel">

		
      <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="offcanvasAddUserLabel">Add Fee Discount Type</h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>

      <div class="offcanvas-body p-4">
        <form id="addNewFeeDiscTypeForm">
		<?php echo form_hidden('hiddenDbId'); ?>

          <div class="mb-3 form-control-validation">
            <label class="form-label">Fee Discount Type</label>
            <input type="text" name="Fee_DiscType" id="Fee_DiscType"
              class="form-control" placeholder="e.g. Director Discount" required>
          </div>

          <div class="mb-3 form-control-validation">
            <label class="form-label">Chart of Accounts</label>
            <select name="Chart_OfAccounts" id="Chart_OfAccounts"
              class="selectpicker w-100" data-style="btn-default" required>
              <option value="">Select</option>
              <?php foreach ($FeeDiscTypesLevel4 as $row): ?>
                <option value="<?= $row['lvl4_id']; ?>">
                  <?= $row['lvl4_final_codes'].' - '.$row['lvl4_names']; ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
			<button type="submit" id="submitBtn" class="btn btn-primary me-2">Submit</button>
          <button type="reset" class="btn btn-danger" data-bs-dismiss="offcanvas">Cancel</button>

        </form>
      </div>
    </div>

  </div>
</div>
<?= $this->endSection() ?>

<?=$this->section('footerscripts');?>
<?=script_tag('public/assets/libs/datatables-bs5/datatables-bootstrap5.js');?>
<?=script_tag('public/assets/libs/@form-validation/popular.js');?>
<?=script_tag('public/assets/libs/@form-validation/bootstrap5.js');?>
<?=script_tag('public/assets/libs/@form-validation/auto-focus.js');?>
<?=script_tag('public/assets/libs/bootstrap-select/bootstrap-select.js');?>
<?=script_tag('public/assets/libs/sweetalert2/sweetalert2.js');?>


<!-- compulsory files for CRUD -->
<?=script_tag('public/assets/js/core/enterprise-crud.js');?> <!-- your enterprise CRUD -->
<?=script_tag('public/assets/js/modules/fees/mws-add-fee-disc-type.js');?>
<?=$this->endSection();?>