<?=$this->extend('layouts/main');?>

<?=$this->section('stylesheets');?>
<!-- Vendors CSS -->
	<?=link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css');?>
	<?=link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css');?>
	<?=link_tag('public/assets/libs/@form-validation/form-validation.css');?>
	<?=link_tag('public/assets/libs/flatpickr/flatpickr.css');?>
	<?=link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css');?>
<?=$this->endSection();?> <!-- End Style sheets -->

<!-- Start Contents Section--> 
<?= $this->section('content') ?>
	  <!-- Content -->
       <div class="container-xxl flex-grow-1 container-p-y">
              <!-- Form Table -->
<form id="addOpenBalForm">

<div class="card">
<div class="card-body">

<!-- Financial Year -->
<div class="mb-4 text-center">
  <h4 class="fw-bold">Financial Year</h4>

  <select id="Financial_Year" class="selectpicker w-100" data-style="btn-outline-secondary">
    <option value="">Select</option>
    <?php foreach($FinalcialYears as $row): ?>
      <option value="<?=$row['financialyear_id'];?>"><?=$row['fy_name'];?></option>
    <?php endforeach; ?>
  </select>
</div>

</div>
</div>

<!-- Dynamic Table -->
<div id="dynamicBody"></div>

</form>

<!-- Toast -->
<div class="position-fixed bottom-0 end-0 p-3">
  <div id="liveToast" class="toast text-bg-primary">
    <div class="d-flex">
      <div class="toast-body" id="toastMsg"></div>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

            </div> <!-- End Content -->
<?= $this->endSection() ?> <!-- End Contents Section-->
<?=$this->section('footerscripts');?>
<!-- Vendors JS -->
	<?=script_tag('public/assets/libs/moment/moment.js');?>
	<?=script_tag('public/assets/libs/@form-validation/popular.js');?>
	<?=script_tag('public/assets/libs/@form-validation/bootstrap5.js');?>
	<?=script_tag('public/assets/libs/@form-validation/auto-focus.js');?>
	<?=script_tag('public/assets/libs/bootstrap-select/bootstrap-select.js');?>

<!-- Page JS -->
	<?=script_tag('public/assets/js/mws-add-opening-balance.js');?>
<?=$this->endSection();?>