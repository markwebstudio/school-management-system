<?=$this->extend('layouts/main');?>

<?=$this->section('stylesheets');?>
<!-- Vendors CSS -->
	<?=link_tag('public/assets/libs/datatables-bs5/datatables.bootstrap5.css');?>
	<?=link_tag('public/assets/libs/datatables-responsive-bs5/responsive.bootstrap5.css');?>
	<?=link_tag('public/assets/libs/datatables-buttons-bs5/buttons.bootstrap5.css');?>
	<?=link_tag('public/assets/libs/@form-validation/form-validation.css');?>
	<?=link_tag('public/assets/libs/flatpickr/flatpickr.css');?>
	<?=link_tag('public/assets/libs/bootstrap-select/bootstrap-select.css');?>
	<?=link_tag('public/assets/libs/sweetalert2/sweetalert2.css');?>
<?=$this->endSection();?> <!-- End Style sheets -->

<!-- Start Contents Section--> 
<?=$this->section('content') ?>
	  <!-- Content -->
       <div class="container-xxl flex-grow-1 container-p-y">
              <!-- Cities List Table -->
              <div class="card">
				<div class="card-datatable table-responsive">
                  <table id="datatable" class="datatables-users table table-bordered table-sm">
                    <thead class="border-top">
                      <tr>
                        <th></th>
                        <th>Active/InActive</th>
                        <th>Code -> Description</th>
                        <th>Type</th>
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
                    <h5 id="offcanvasAddUserLabel" class="offcanvas-title">Add Chart of Accountss</h5>
                    <button
                      type="button"
                      class="btn-close text-reset"
                      data-bs-dismiss="offcanvas"
                      aria-label="Close"></button>
                  </div>
                  <div class="offcanvas-body mx-0 flex-grow-0 p-2 h-100">
                      <div class="nav-align-top">
                        <ul class="nav nav-tabs" role="tablist">
                          <li class="nav-item">
                            <button
                              type="button"
                              class="nav-link active"
                              data-bs-toggle="tab"
                              data-bs-target="#form-tabs-level1"
                              aria-controls="form-tabs-level1"
                              role="tab"
                              aria-selected="true">
                              <span class="icon-base ti tabler-user icon-lg d-sm-none"></span
                              ><span class="d-none d-sm-block">1st Lvl</span>
                            </button>
                          </li>
                          <li class="nav-item">
                            <button
                              type="button"
                              class="nav-link"
                              data-bs-toggle="tab"
                              data-bs-target="#form-tabs-level2"
                              aria-controls="form-tabs-level2"
                              role="tab"
                              aria-selected="false">
                              <span class="icon-base ti tabler-user-cog icon-lg d-sm-none"></span
                              ><span class="d-none d-sm-block">2nd Lvl</span>
                            </button>
                          </li>
                          <li class="nav-item">
                            <button
                              type="button"
                              class="nav-link"
                              data-bs-toggle="tab"
                              data-bs-target="#form-tabs-level3"
                              aria-controls="form-tabs-level3"
                              role="tab"
                              aria-selected="false">
                              <span class="icon-base ti tabler-link icon-lg d-sm-none"></span
                              ><span class="d-none d-sm-block">3rd Lvl</span>
                            </button>
                          </li>
						  <li class="nav-item">
                            <button
                              type="button"
                              class="nav-link"
                              data-bs-toggle="tab"
                              data-bs-target="#form-tabs-level4"
                              aria-controls="form-tabs-level4"
                              role="tab"
                              aria-selected="false">
                              <span class="icon-base ti tabler-link icon-lg d-sm-none"></span
                              ><span class="d-none d-sm-block">4th Lvl</span>
                            </button>
                          </li>
                        </ul>
                      </div>
        

                      <div class="tab-content">
                        <div class="tab-pane fade active show" id="form-tabs-level1" role="tabpanel">
							<form class="add-new-user pt-0" id="addChartofAccountsForm" data-url="<?=base_url('mws-add-chart-of-accounts/add-update-formlevel1');?>" >
						  <?php echo form_hidden('hiddenDbId1'); ?>
								  
                            <div class="mb-6 form-control-validation">
                        <label class="form-label" for="First_LevelName">1st Level Name</label>
						  <?php 
                            $data = [
                                 'name'  => 'First_LevelName',
							     'id'  => 'First_LevelName',
                                 'placeholder'  => 'Enter First Level Name',
                                 'class' => 'form-control'
                            ];
                        echo form_input($data);?>
                      </div>
         <button type="submit" class="btn btn-primary me-3 data-submit">Submit</button>
                     <button type="reset" class="btn btn-label-danger" data-bs-dismiss="offcanvas">Cancel</button>
							  
                          </form>
                        </div>
                        <div class="tab-pane fade" id="form-tabs-level2" role="tabpanel">
						<form class="add-new-user pt-0" id="addChartofAccountsForm2" data-url="<?=base_url('mws-add-chart-of-accounts/add-update-formlevel2');?>" >
							  <?php echo form_hidden('hiddenDbId2'); ?>					
							
							
							
							<div class="mb-6 form-control-validation">
                        <label class="form-label" for="Second_FirstLevelVal">1st Level</label>
						  <select
							name="Second_FirstLevelVal"
                            id="Second_FirstLevelVal"
                            class="selectpicker w-100"
							data-level="1"
                            data-style="btn-default">
							  <option value="">Select 1st Level</option>
							<?php if(!empty($FirstLevelQry)):
								foreach($FirstLevelQry as $rowData):
								?>
                            <option value="<?=$rowData['lvl1_id'];?>"><?=$rowData['lvl1_name'];?></option>
							 <?php endforeach; endif;?>                            
                          </select>
                      </div> 
						
							  
                        <div class="mb-6 form-control-validation">
                        <label class="form-label" for="Second_LevelName">2nd Level Name</label>
						  <?php 
                            $data = [
                                 'name'  => 'Second_LevelName',
							     'id'  => 'Second_LevelName',
                                 'placeholder'  => 'Enter Second Level Name',
                                 'class' => 'form-control'
                            ];
                        echo form_input($data);?>
                      </div>
							  
							  
                           <button type="submit" class="btn btn-primary me-3 data-submit">Submit</button>
                     <button type="reset" class="btn btn-label-danger" data-bs-dismiss="offcanvas">Cancel</button>
                          </form>
                        </div>
                        <div class="tab-pane fade" id="form-tabs-level3" role="tabpanel">
						<form class="add-new-user pt-0" id="addChartofAccountsForm3" data-url="<?=base_url('mws-add-chart-of-accounts/add-update-formlevel3');?>" >
							  <?php echo form_hidden('hiddenDbId3'); ?>	  
							 
                            <div class="mb-6 form-control-validation">
                        <label class="form-label" for="Third_LevelDrop1">1st Level</label>
							<select
							  name="Third_LevelDrop1"
							  id="Third_LevelDrop1"
							  class="selectpicker w-100"
							  data-level="1"
							  data-style="btn-default"
							  data-live-search="true">
							  <option value="">Select 1st Level</option>
							 <?php if(!empty($FirstLevelQry)):
								foreach($FirstLevelQry as $rowData):
								?>
                            <option value="<?=$rowData['lvl1_id'];?>"><?=$rowData['lvl1_name'];?></option>
							 <?php endforeach; endif;?>   
							</select>	
								
                      </div> 
						<div class="mb-6 form-control-validation">
                        <label class="form-label" for="Third_LevelDrop2">2nd Level</label>
							
						<select
							  name="Third_LevelDrop2"
							  id="Third_LevelDrop2"
							  class="selectpicker w-100"
							  data-level="2"
							  data-style="btn-default"
							  data-live-search="true">
							  <option value="">Select 2nd Level</option>
							  
							</select>		

                      </div> 
							  
                        <div class="mb-6 form-control-validation">
                        <label class="form-label" for="Third_LevelName">3rd Level Name</label>
						  <?php 
                            $data = [
                                 'name'  => 'Third_LevelName',
							     'id'  => 'Third_LevelName',
                                 'placeholder'  => 'Enter Third Level Name',
                                 'class' => 'form-control'
                            ];
                        echo form_input($data);?>
                      </div>
                            
							<button type="submit" class="btn btn-primary me-3 data-submit">Submit</button>
                     <button type="reset" class="btn btn-label-danger" data-bs-dismiss="offcanvas">Cancel</button>  
							  
							  
                          </form>
                        </div>
						<div class="tab-pane fade" id="form-tabs-level4" role="tabpanel">
						<form class="add-new-user pt-0" id="addChartofAccountsForm4" data-url="<?=base_url('mws-add-chart-of-accounts/add-update-formlevel4');?>" >
							  <?php echo form_hidden('hiddenDbId4'); ?>
                       <div class="mb-6 form-control-validation">
                        <label class="form-label" for="Fourth_LevelDrop1">1st Level</label>
						   <select
							  name="Fourth_LevelDrop1"
							  id="Fourth_LevelDrop1"
							  class="selectpicker w-100"
						      data-level="1"
							  data-style="btn-default"
							  data-live-search="true">
							  <option value="">Select 1st Level</option>
							  <?php if(!empty($FirstLevelQry)):
								foreach($FirstLevelQry as $rowData):
								?>
                            <option value="<?=$rowData['lvl1_id'];?>"><?=$rowData['lvl1_name'];?></option>
							 <?php endforeach; endif;?> 
							</select>	

                      </div> 
					<div class="mb-6 form-control-validation">
                        <label class="form-label" for="Fourth_LevelDrop2">2nd Level</label>
						<select
							  name="Fourth_LevelDrop2"
							  id="Fourth_LevelDrop2"
							  class="selectpicker w-100"
							  data-level="2"
							  data-style="btn-default"
							  data-live-search="true">
							  <option value="">Select 2nd Level</option>
							 
							</select>	

                      </div> 
					<div class="mb-6 form-control-validation">
                        <label class="form-label" for="Fourth_LevelDrop3">3rd Level</label>
						<select
							  name="Fourth_LevelDrop3"
							  id="Fourth_LevelDrop3"
							  class="selectpicker w-100"
							  data-level="3"
							  data-style="btn-default"
							  data-live-search="true">
							  <option value="">Select 3rd Level</option>
							  
							</select>	
                      </div> 
							  
                        <div class="mb-6 form-control-validation">
                        <label class="form-label" for="Fourth_LevelName">4th Level Name</label>
						  <?php 
                            $data = [
                                 'name'  => 'Fourth_LevelName',
							     'id'  => 'Fourth_LevelName',
                                 'placeholder'  => 'Enter Fourth Level Name',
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
	<?=script_tag('public/assets/libs/bootstrap-select/bootstrap-select.js');?>
	<?=script_tag('public/assets/libs/sweetalert2/sweetalert2.js');?>
<!-- Page JS -->

	<?=script_tag('public/assets/js/mws-chart-of-accounts.js');?>
<?=$this->endSection();?>