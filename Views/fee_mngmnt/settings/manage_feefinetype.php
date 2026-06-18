<?=$this->extend('layouts/main');?>

<?=$this->section('stylesheets');?>
<!-- Vendors CSS -->
	<?=link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css');?>
	<?=link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css');?>
	<?=link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css');?>
	<?=link_tag('public/assets/libs/@form-validation/form-validation.css');?>
	<?=link_tag('public/assets/libs/flatpickr/flatpickr.css');?>
	<?=link_tag('public/assets/libs/sweetalert2/sweetalert2.css');?>
<?=$this->endSection();?> <!-- End Style sheets -->

<!-- Start Contents Section--> 
<?= $this->section('content') ?>
	  <!-- Content -->
       <div class="container-xxl flex-grow-1 container-p-y">
              <!-- Cities List Table -->
              <div class="card">
                <div class="card-datatable table-responsive">
                  <table id="datatable" class="datatables-users table table-bordered table-sm">
                    <thead class="border-top">
                      <tr>
                        <th></th>
						<th>#</th>
						<th>Status</th>
                        <th>Fee Fine Type</th>
                        <th></th>
                      </tr>
                    </thead>
                  </table>
                </div>
                <!-- Offcanvas to add new user -->
                <div
                  class="offcanvas offcanvas-end"
                  tabindex="-1"
                  id="offcanvasAddUser"
				  data-bs-backdrop="static"
				  data-bs-keyboard="false"
                  aria-labelledby="offcanvasAddUserLabel">
                  <div class="offcanvas-header border-bottom">
                    <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Fee Fine Type</h5>
                    <button
                      type="button"
                      class="btn-close text-reset"
                      data-bs-dismiss="offcanvas"
                      aria-label="Close"></button>
                  </div>
                  <div class="offcanvas-body mx-0 flex-grow-0 p-6 h-100">
                    <form id="addNewFeeFineTypeForm">
						<?php echo form_hidden('hiddenDbId'); ?>
                      <div class="mb-6 form-control-validation">
                        <label class="form-label" for="Fee_FineType">Fee Fine Type</label>
						  <?php 
                            $data = [
                                 'name'  => 'Fee_FineType',
							     'id'  => 'Fee_FineType',
                                 'placeholder'  => 'Enter data',
                                 'class' => 'form-control'
                            ];
                        echo form_input($data);?>
                      </div>                      
                      <button type="submit" class="btn btn-primary me-3 data-submit">Submit</button>
                      <button type="reset" class="btn btn-label-danger" data-bs-dismiss="offcanvas">Cancel</button>
                    </form>
                  </div>
                </div>
              </div>
            </div> <!-- End Content -->
<?= $this->endSection() ?> <!-- End Contents Section-->
<?=$this->section('footerscripts');?>
<!-- Vendors JS -->
	<?=script_tag('public/assets/libs/moment/moment.js');?>
	<?=script_tag('public/assets/libs/datatables-bs5/datatables-bootstrap5.js');?>
	<?=script_tag('public/assets/libs/@form-validation/popular.js');?>
	<?=script_tag('public/assets/libs/@form-validation/bootstrap5.js');?>
	<?=script_tag('public/assets/libs/@form-validation/auto-focus.js');?>
	<?=script_tag('public/assets/libs/sweetalert2/sweetalert2.js');?>

<!-- compulsory files for CRUD -->
<?=script_tag('public/assets/js/core/enterprise-crud.js');?> <!-- your enterprise CRUD -->
	<?=script_tag('public/assets/js/mws-add-fee-fine-type.js');?>
<?=$this->endSection();?>