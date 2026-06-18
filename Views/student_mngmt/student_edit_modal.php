<?php /* Student admission/edit modal — included in both add and view pages */ ?>

<!-- ════════════════════════════════════════════════════════════════════════
         STUDENT ADMISSION MODAL
    ════════════════════════════════════════════════════════════════════════════ -->
    <div class="modal fade" id="createApp" tabindex="-1" aria-modal="true" role="dialog">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header border-bottom py-3">
                    <div>
                        <h5 class="modal-title fw-bold mb-0">
                            <i class="ti tabler-user-plus me-2 text-primary"></i>Student Admission Form
                        </h5>
                        <small class="text-muted">Fill all steps to complete admission</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <!-- ── Withdrawn student warning banner ── -->
                <div id="withdrawn-banner" style="display:none;background:linear-gradient(135deg,#ea5455,#ff6b6b);padding:10px 20px;">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="ti tabler-user-off" style="font-size:1.2rem;color:#fff;"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div style="font-weight:700;color:#fff;font-size:.92rem;">
                                <i class="fas fa-exclamation-triangle me-1"></i>Withdrawn Student
                            </div>
                            <div style="color:rgba(255,255,255,.85);font-size:.78rem;" id="withdrawn-banner-detail">
                                This student has been withdrawn.
                            </div>
                        </div>
                        <span style="background:rgba(255,255,255,.2);color:#fff;font-size:.72rem;font-weight:700;padding:4px 12px;border-radius:20px;border:1px solid rgba(255,255,255,.4);">
                            WITHDRAWN
                        </span>
                    </div>
                </div>

                <div class="modal-body p-3">
                    <div id="wizard-create-app" class="bs-stepper vertical mt-2 shadow-none">

                        <!-- ── Stepper nav ── -->
                        <div class="bs-stepper-header border-0 p-1">

                            <div class="step" data-target="#step_student">
                                <button type="button" class="step-trigger">
                                    <span class="bs-stepper-circle"><i class="ti tabler-user-graduate"></i></span>
                                    <span class="bs-stepper-label">
                                        <span class="bs-stepper-title">Student Info</span>
                                        <span class="bs-stepper-subtitle">Basic details</span>
                                    </span>
                                </button>
                            </div>
                            <div class="line"></div>

                            <div class="step" data-target="#step_family">
                                <button type="button" class="step-trigger">
                                    <span class="bs-stepper-circle"><i class="ti tabler-users"></i></span>
                                    <span class="bs-stepper-label">
                                        <span class="bs-stepper-title">Family Info</span>
                                        <span class="bs-stepper-subtitle">Parent details</span>
                                    </span>
                                </button>
                            </div>
                            <div class="line"></div>

                            <div class="step" data-target="#step_admission">
                                <button type="button" class="step-trigger">
                                    <span class="bs-stepper-circle"><i class="ti tabler-file-pen"></i></span>
                                    <span class="bs-stepper-label">
                                        <span class="bs-stepper-title">Admission Test</span>
                                        <span class="bs-stepper-subtitle">Test & documents</span>
                                    </span>
                                </button>
                            </div>
                            <div class="line"></div>

                            <div class="step" data-target="#step_fee">
                                <button type="button" class="step-trigger">
                                    <span class="bs-stepper-circle"><i class="ti tabler-cash"></i></span>
                                    <span class="bs-stepper-label">
                                        <span class="bs-stepper-title">Fee Info</span>
                                        <span class="bs-stepper-subtitle">Fee & discount</span>
                                    </span>
                                </button>
                            </div>
                            <div class="line"></div>

                            <div class="step" data-target="#step_submit">
                                <button type="button" class="step-trigger">
                                    <span class="bs-stepper-circle"><i class="ti tabler-check"></i></span>
                                    <span class="bs-stepper-label">
                                        <span class="bs-stepper-title">Submit</span>
                                        <span class="bs-stepper-subtitle">Confirm & save</span>
                                    </span>
                                </button>
                            </div>

                        </div><!-- /stepper-header -->

                        <!-- ── Stepper content ── -->
                        <div class="bs-stepper-content px-2 pt-0 pb-2">
                          <form enctype="multipart/form-data"
                                method="post"
                                id="addNewStudentForm"
                                class="row g-0"
                                data-url="<?= base_url('mws-student-inquiry/add-update-student-inquiry') ?>">

                            <?= form_hidden('hiddenDbId') ?>

                            <!-- ════════ STEP 1 — Student Info ════════ -->
                            <div id="step_student" class="content pt-1">
                                <p class="section-heading" style="margin-top:0;">Registration &amp; Identity</p>
                                <div class="row g-3">

                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Reg. No.</label>
                                        <?= form_input(['name' => 'Registration_Num', 'id' => 'Registration_Num', 'class' => 'form-control', 'readonly' => 'readonly', 'value' => $RegistrationNum]) ?>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Family Code <small class="text-muted">(ID)</small></label>
                                        <?= form_input(['name' => 'Family_Code', 'id' => 'Family_Code_Modal', 'class' => 'form-control', 'readonly' => 'readonly', 'value' => $FamilyCode]) ?>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Student Picture</label>
                                        <?= form_upload(['name' => 'Student_Pic', 'id' => 'Student_Pic', 'class' => 'form-control', 'accept' => 'image/*']) ?>
                                    </div>

                                </div>

                                <p class="section-heading mt-3">Personal Information</p>
                                <div class="row g-3">

                                    <div class="col-lg-4 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">Student Name <span class="text-danger">*</span></label>
                                        <?= form_input(['name' => 'Student_Name', 'id' => 'Student_Name', 'placeholder' => 'Full name', 'class' => 'form-control', 'maxlength' => '100']) ?>
                                    </div>

                                    <div class="col-lg-2 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">Gender <span class="text-danger">*</span></label>
                                        <select name="Gender_Id" id="Gender_Id" class="selectpicker w-100" data-style="btn-default">
                                            <option value="">Select</option>
                                            <option value="1">Male</option>
                                            <option value="2">Female</option>
                                        </select>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">Date of Birth <span class="text-danger">*</span></label>
                                        <?= form_input(['name' => 'Date_ofBirth', 'id' => 'Date_ofBirth', 'type' => 'date', 'class' => 'form-control']) ?>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold d-block">&nbsp;</label>
                                        <div class="img-preview-box">
                                            <img id="StudentPreview" src="" data-title="Student Picture" class="image-preview" alt="">
                                        </div>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">Date of Admission <span class="text-danger">*</span></label>
                                        <?= form_input(['name' => 'Date_ofAdmission', 'id' => 'Date_ofAdmission', 'type' => 'date', 'class' => 'form-control']) ?>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">Class <span class="text-danger">*</span> <small class="text-muted">(to be admitted)</small></label>
                                        <select name="Class_Id" id="Class_Id" class="selectpicker w-100" data-style="btn-default" data-live-search="true">
                                            <option value="">Select Class</option>
                                            <?php foreach ($ActiveClasses as $row) : ?>
                                                <option value="<?= esc($row['class_id'] . ',' . $row['section_id']) ?>">
                                                    <?= esc($row['class_name'] . ' (' . $row['sec_name'] . ')') ?>
                                                </option>
                                            <?php endforeach ?>
                                        </select>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">WhatsApp No.</label>
                                        <?= form_input(['name' => 'Whatsaap_Number', 'id' => 'Whatsaap_Number', 'placeholder' => '0300-1234567', 'class' => 'form-control PhoneNumOnly']) ?>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Roll No.</label>
                                        <?= form_input(['name' => 'Roll_Number', 'id' => 'Roll_Number', 'placeholder' => 'Enter roll number', 'class' => 'form-control']) ?>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">B-Form No.</label>
                                        <?= form_input(['name' => 'B_Form', 'id' => 'B_Form', 'placeholder' => '12345-1234567-1', 'class' => 'form-control cnic-mask-only']) ?>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">Religion <span class="text-danger">*</span></label>
                                        <select name="St_Religion" id="St_Religion" class="selectpicker w-100" data-style="btn-default">
                                            <option value="">Select</option>
                                            <option value="1" selected>Islam</option>
                                            <option value="2">Christian</option>
                                            <option value="3">Hindu</option>
                                            <option value="4">Ahmadi</option>
                                            <option value="5">Other</option>
                                        </select>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                                        <select name="St_City" id="St_City" class="selectpicker w-100" data-style="btn-default" data-live-search="true">
                                            <option value="">Select City</option>
                                            <?php foreach ($CityNames as $city) : ?>
                                                <option value="<?= esc($city['city_id']) ?>"><?= esc($city['city_name']) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    </div>

                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Disability</label>
                                        <?= form_input(['name' => 'St_Disability', 'id' => 'St_Disability', 'placeholder' => 'If any', 'class' => 'form-control']) ?>
                                    </div>

                                    <div class="col-lg-6 col-md-12 col-12">
                                        <label class="form-label fw-semibold">Address</label>
                                        <?= form_textarea(['name' => 'St_Address', 'id' => 'St_Address', 'placeholder' => 'Student residential address', 'class' => 'form-control', 'rows' => '2']) ?>
                                    </div>

                                </div>

                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" class="btn btn-label-secondary btn-prev" disabled>
                                        <i class="ti tabler-arrow-left me-1"></i> Previous
                                    </button>
                                    <button type="button" class="btn btn-primary btn-next">
                                        Next <i class="ti tabler-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- ════════ STEP 2 — Family Info ════════ -->
                            <div id="step_family" class="content pt-1">

                                <p class="section-heading">Father Information</p>
                                <div class="row g-3">
                                    <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">Father Name <span class="text-danger">*</span></label>
                                        <?= form_input(['name' => 'Father_Name', 'id' => 'Father_Name', 'placeholder' => 'Full name', 'class' => 'form-control']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">Father CNIC <span class="text-danger">*</span></label>
                                        <?= form_input(['name' => 'Father_Cnic', 'id' => 'Father_Cnic', 'placeholder' => '12345-1234567-1', 'class' => 'form-control cnic-mask-only']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                                        <label class="form-label fw-semibold">Father Contact <span class="text-danger">*</span></label>
                                        <?= form_input(['name' => 'Father_Number', 'id' => 'Father_Number', 'placeholder' => '0300-1234567', 'class' => 'form-control PhoneNumOnly']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Occupation</label>
                                        <?= form_input(['name' => 'Father_Occup', 'id' => 'Father_Occup', 'placeholder' => 'e.g. Teacher', 'class' => 'form-control']) ?>
                                    </div>
                                </div>

                                <p class="section-heading mt-3">Mother Information</p>
                                <div class="row g-3">
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Mother Name</label>
                                        <?= form_input(['name' => 'Mother_Name', 'id' => 'Mother_Name', 'placeholder' => 'Full name', 'class' => 'form-control']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Mother CNIC</label>
                                        <?= form_input(['name' => 'Mother_Cnic', 'id' => 'Mother_Cnic', 'placeholder' => '12345-1234567-1', 'class' => 'form-control cnic-mask-only']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Mother Contact</label>
                                        <?= form_input(['name' => 'Mother_Number', 'id' => 'Mother_Number', 'placeholder' => '0300-1234567', 'class' => 'form-control PhoneNumOnly']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Occupation</label>
                                        <?= form_input(['name' => 'Mother_Occup', 'id' => 'Mother_Occup', 'placeholder' => 'e.g. Housewife', 'class' => 'form-control']) ?>
                                    </div>
                                </div>

                                <p class="section-heading mt-3">Guardian Information</p>
                                <div class="row g-3">
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Guardian Name</label>
                                        <?= form_input(['name' => 'Guardian_Name', 'id' => 'Guardian_Name', 'placeholder' => 'Full name', 'class' => 'form-control']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Guardian CNIC</label>
                                        <?= form_input(['name' => 'Guardian_Cnic_Modal', 'id' => 'Guardian_Cnic_Modal', 'placeholder' => '12345-1234567-1', 'class' => 'form-control cnic-mask-only']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Guardian Contact</label>
                                        <?= form_input(['name' => 'Guardian_Number', 'id' => 'Guardian_Number', 'placeholder' => '0300-1234567', 'class' => 'form-control PhoneNumOnly']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Occupation</label>
                                        <?= form_input(['name' => 'Guardian_Occup', 'id' => 'Guardian_Occup', 'placeholder' => 'Occupation', 'class' => 'form-control']) ?>
                                    </div>
                                </div>

                                <p class="section-heading mt-3">Pictures &amp; Documents</p>
                                <div class="row g-3">
                                    <div class="col-lg-4 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Father Picture</label>
                                        <?= form_upload(['name' => 'Father_Pic', 'id' => 'Father_Pic', 'class' => 'form-control', 'accept' => 'image/*']) ?>
                                    </div>
                                    <div class="col-lg-4 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Mother Picture</label>
                                        <?= form_upload(['name' => 'Mother_Pic', 'id' => 'Mother_Pic', 'class' => 'form-control', 'accept' => 'image/*']) ?>
                                    </div>
                                    <div class="col-lg-4 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Guardian Picture</label>
                                        <?= form_upload(['name' => 'Guardian_Pic', 'id' => 'Guardian_Pic', 'class' => 'form-control', 'accept' => 'image/*']) ?>
                                    </div>
                                    <div class="col-lg-4 col-md-6 col-12">
                                        <label class="form-label fw-semibold d-block">&nbsp;</label>
                                        <div class="img-preview-box">
                                            <img id="FatherPreview" src="" data-title="Father Picture" class="image-preview" alt="">
                                        </div>
                                    </div>
                                    <div class="col-lg-4 col-md-6 col-12">
                                        <label class="form-label fw-semibold d-block">&nbsp;</label>
                                        <div class="img-preview-box">
                                            <img id="MotherPreview" src="" data-title="Mother Picture" class="image-preview" alt="">
                                        </div>
                                    </div>
                                    <div class="col-lg-4 col-md-6 col-12">
                                        <label class="form-label fw-semibold d-block">&nbsp;</label>
                                        <div class="img-preview-box">
                                            <img id="GuardianPreview" src="" data-title="Guardian Picture" class="image-preview" alt="">
                                        </div>
                                    </div>
                                    <div class="col-lg-4 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Documents (if any)</label>
                                        <?= form_input(['name' => 'St_Documents', 'id' => 'St_Documents', 'placeholder' => 'List attached documents', 'class' => 'form-control']) ?>
                                    </div>
                                    <div class="col-lg-8 col-md-12 col-12">
                                        <label class="form-label fw-semibold">Family Address</label>
                                        <?= form_input(['name' => 'Guardian_Addr', 'id' => 'Guardian_Addr', 'placeholder' => 'Permanent family address', 'class' => 'form-control']) ?>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" class="btn btn-label-secondary btn-prev">
                                        <i class="ti tabler-arrow-left me-1"></i> Previous
                                    </button>
                                    <button type="button" class="btn btn-primary btn-next">
                                        Next <i class="ti tabler-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- ════════ STEP 3 — Admission Test ════════ -->
                            <div id="step_admission" class="content pt-1">
                                <div class="row g-3">
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Previous Class</label>
                                        <select name="Prev_Class" id="Prev_Class" class="selectpicker w-100" data-style="btn-default" data-live-search="true">
                                            <option value="">Select</option>
                                            <?php foreach ($ActiveClasses as $row) : ?>
                                                <option value="<?= esc($row['class_id'] . ',' . $row['section_id']) ?>">
                                                    <?= esc($row['class_name'] . ' (' . $row['sec_name'] . ')') ?>
                                                </option>
                                            <?php endforeach ?>
                                        </select>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Previous School</label>
                                        <?= form_input(['name' => 'Prev_School', 'id' => 'Prev_School', 'placeholder' => 'School name', 'class' => 'form-control']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">How did you hear about us?</label>
                                        <select name="Heard_AbtUs" id="Heard_AbtUs" class="selectpicker w-100" data-style="btn-default">
                                            <option value="">Select</option>
                                            <option value="1">Advertisement</option>
                                            <option value="2">Friend</option>
                                            <option value="3">Social Media</option>
                                            <option value="4">Newspaper</option>
                                            <option value="5">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Documents Attached</label>
                                        <?= form_upload(['name' => 'Documents_Attached', 'id' => 'Documents_Attached', 'class' => 'form-control', 'accept' => '.pdf,image/*']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Test Marks</label>
                                        <?= form_input(['name' => 'Test_Marks', 'id' => 'Test_Marks', 'placeholder' => 'e.g. 45/50', 'class' => 'form-control']) ?>
                                    </div>
                                    <div class="col-lg-3 col-md-6 col-12">
                                        <label class="form-label fw-semibold">Reference</label>
                                        <?= form_input(['name' => 'Any_Reference', 'id' => 'Any_Reference', 'placeholder' => 'Referral person or source', 'class' => 'form-control']) ?>
                                    </div>
                                    <div class="col-lg-6 col-md-12 col-12">
                                        <label class="form-label fw-semibold">Remarks</label>
                                        <?= form_textarea(['name' => 'Test_Remarks', 'id' => 'Test_Remarks', 'placeholder' => 'Any additional remarks', 'class' => 'form-control', 'rows' => '2']) ?>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" class="btn btn-label-secondary btn-prev">
                                        <i class="ti tabler-arrow-left me-1"></i> Previous
                                    </button>
                                    <button type="button" class="btn btn-primary btn-next">
                                        Next <i class="ti tabler-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- ════════ STEP 4 — Fee Info ════════ -->
                            <div id="step_fee" class="content pt-1">

                                <!-- Empty state — shown when no class selected yet -->
                                <div id="feeEmptyState" class="text-center py-5 text-muted">
                                    <i class="ti tabler-cash-off" style="font-size:2.5rem;opacity:.3;"></i>
                                    <p class="mt-2 mb-0">Select a <strong>Class</strong> in Step 1 to load the fee structure.</p>
                                </div>

                                <!-- Fee table — populated by JS when class is selected -->
                                <div id="feeTableWrapper" style="display:none;">
                                    <div class="table-responsive">
                                        <table class="table align-middle mb-0">
                                            <thead style="background:linear-gradient(135deg,#696cff 0%,#8a84ff 100%);">
                                                <tr class="text-white">
                                                    <th>Fee Type</th>
                                                    <th>Standard Fee</th>
                                                    <th>Discount (Rs.)</th>
                                                    <th>Discount (%)</th>
                                                    <th>Discount Type</th>
                                                    <th>Actual Fee</th>
                                                </tr>
                                            </thead>
                                            <tbody id="feeTableBody">
                                                <!-- Rows injected by loadFeeStructure() in JS -->
                                            </tbody>
                                            <tfoot style="background:#f8f8ff;">
                                                <tr>
                                                    <td class="total-label text-end">TOTAL</td>
                                                    <td><span id="total_standard" class="fw-bold text-dark">Rs. 0</span></td>
                                                    <td><span id="total_disc" class="fw-bold text-danger">Rs. 0</span></td>
                                                    <td colspan="2"></td>
                                                    <td><span id="total_actual" class="fw-bold text-success">Rs. 0</span></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>

                                    <!-- Summary cards -->
                                    <div class="row g-3 mt-3">
                                        <div class="col-md-4">
                                            <div class="fee-summary-card" style="background:#f0f0ff;border:1px solid #dcdcff;">
                                                <span class="fee-summary-label">Total Standard Fee</span>
                                                <span id="summary_standard" class="fee-summary-value text-primary">Rs. 0</span>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="fee-summary-card" style="background:#fff5f5;border:1px solid #ffd0d0;">
                                                <span class="fee-summary-label">Total Discount</span>
                                                <span id="summary_disc" class="fee-summary-value text-danger">Rs. 0</span>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="fee-summary-card" style="background:#f0fff4;border:1px solid #c3e6cb;">
                                                <span class="fee-summary-label">Net Payable</span>
                                                <span id="summary_actual" class="fee-summary-value text-success">Rs. 0</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" class="btn btn-label-secondary btn-prev">
                                        <i class="ti tabler-arrow-left me-1"></i> Previous
                                    </button>
                                    <button type="button" class="btn btn-primary btn-next">
                                        Next <i class="ti tabler-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- ════════ STEP 5 — Submit ════════ -->
                            <div id="step_submit" class="content pt-3 text-center">
                                <div class="py-4">
                                    <div style="width:70px;height:70px;border-radius:50%;background:linear-gradient(135deg,#696cff,#8a84ff);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                                        <i class="ti tabler-check" style="font-size:2rem;color:#fff;"></i>
                                    </div>
                                    <h5 class="fw-bold mb-1">Ready to Submit?</h5>
                                    <p class="text-muted mb-0">Please review all information before confirming.</p>
                                </div>

                                <!-- Validation summary -->
                                <div id="validation-summary" class="alert alert-danger text-start d-none" role="alert">
                                    <h6 class="alert-heading fw-bold mb-2">
                                        <i class="ti tabler-alert-circle me-1"></i>Please fix the following:
                                    </h6>
                                    <ul id="error-list" class="mb-0"></ul>
                                </div>

                                <!-- ══ Auto-Create Student Login Account ══════════════════════════ -->
                                <div id="autoLoginRow" class="mb-3 mt-3 p-3 rounded-3"
                                     style="background:#f0f0ff;border:1.5px dashed #c5c7ff;text-align:left;">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="form-check mb-0 mt-1">
                                            <input class="form-check-input" type="checkbox"
                                                   id="auto_create_login" checked
                                                   style="accent-color:#696cff;width:16px;height:16px;cursor:pointer;">
                                        </div>
                                        <div style="flex:1">
                                            <label class="form-check-label fw-semibold mb-0"
                                                   for="auto_create_login"
                                                   style="font-size:.85rem;cursor:pointer;color:#2e2b4a;">
                                                <i class="ti tabler-device-mobile me-1" style="color:#696cff;"></i>
                                                Create Student Portal Login Account Automatically
                                            </label>
                                            <div class="text-muted" style="font-size:.72rem;margin-top:2px;">
                                                Student will get a username &amp; password to access the
                                                <a href="<?= base_url('student/login') ?>" target="_blank"
                                                   style="color:#696cff;">Student Portal</a>
                                                &nbsp;·&nbsp;
                                                Only for <strong>new</strong> students — skipped on edit
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Result box: shown after save + account creation -->
                                    <div id="autoLoginResult" style="display:none;margin-top:10px;"></div>
                                </div>
                                <!-- ══ End Auto-Create Block ══════════════════════════════════════ -->

                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" class="btn btn-label-secondary btn-prev">
                                        <i class="ti tabler-arrow-left me-1"></i> Previous
                                    </button>
                                    <button type="submit" class="btn btn-success btn-submit px-5">
                                        <i class="ti tabler-device-floppy me-1"></i> Submit Admission
                                    </button>
                                </div>
                            </div>

                          </form>
                        </div><!-- /stepper-content -->
                    </div><!-- /wizard -->
                </div><!-- /modal-body -->
            </div>
        </div>
    </div><!-- /modal -->

<!-- Image Crop Modal -->
<!-- Image Crop Modal -->
    <div class="modal fade" id="imageCropModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content shadow rounded-3">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Adjust Image</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-3">
                    <div class="border rounded overflow-hidden" style="max-height:280px;">
                        <img id="cropperImage" class="img-fluid" style="max-width:100%;object-fit:contain;">
                    </div>
                </div>
                <div class="modal-footer justify-content-center border-0 flex-wrap gap-1">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="cropZoomIn"><i class="ti tabler-zoom-in"></i> +</button>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="cropZoomOut"><i class="ti tabler-zoom-out"></i> −</button>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="cropRotate"><i class="ti tabler-rotate"></i></button>
                    <button type="button" class="btn btn-primary btn-sm" id="cropSave"><i class="ti tabler-check"></i> Apply</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Preview Modal -->
    <div class="modal fade" id="imagePreviewModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="previewModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-3">
                    <img id="previewModalImage" src="" class="img-fluid rounded" style="max-height:80vh;">
                </div>
            </div>
        </div>
    </div>

<!-- ══════════════════════════════════════════════════════════════════════════
     AUTO-CREATE STUDENT LOGIN — JS
     Called from mws-add-student-inquiry.js after a new student is saved.

     HOW TO WIRE IT UP in mws-add-student-inquiry.js:
     ─────────────────────────────────────────────────
     In the submitStudentForm() success handler, after the student is saved
     and you have the new student_id, add this call:

         if (r.status && r.student_id) {
             afterStudentSaved(r.student_id);   // ← ADD THIS LINE
         }

     The function will check the checkbox state, skip on edit mode,
     and show the credentials inline inside the modal.
════════════════════════════════════════════════════════════════════════════ -->
<script>
/**
 * afterStudentSaved(studentId)
 * Called after a NEW student is successfully saved.
 * Checks if the auto-create checkbox is ticked, then fires the API.
 */
function afterStudentSaved(studentId) {
    const chk = document.getElementById('auto_create_login');
    if (!chk || !chk.checked) return;

    // Only for new students (hiddenDbId is empty on add, has a value on edit)
    const hiddenId = document.querySelector('[name="hiddenDbId"]');
    if (hiddenId && hiddenId.value && hiddenId.value !== '0' && hiddenId.value !== '') {
        // Edit mode — skip silently
        return;
    }

    const box = document.getElementById('autoLoginResult');
    if (box) {
        box.style.display = '';
        box.innerHTML = `
            <div style="display:flex;align-items:center;gap:8px;font-size:.76rem;color:#696cff;">

                <span style="width:14px;height:14px;border:2px solid rgba(105,108,255,.3);border-top-color:#696cff;border-radius:50%;animation:spin .7s linear infinite;display:inline-block;flex-shrink:0;"></span>
                Creating student portal account…
            </div>`;
    }

    $.ajax({
        url     : BASE_URL + 'mws-student-login-mgmt/create-account',
        type    : 'POST',
        data    : Object.assign({ student_id: studentId }, { [CSRF_NAME]: CSRF_TOKEN }),
        headers : { 'X-Requested-With': 'XMLHttpRequest' },
        dataType: 'json',
        success : function (r) {
            if (!box) return;

            if (r.status) {
                // Show green success box with credentials
                box.innerHTML = `
                    <div style="background:#e5f9ee;border-radius:8px;padding:10px 14px;border:1.5px solid #a3e9bf;">
                        <div style="font-weight:700;color:#28c76f;font-size:.78rem;margin-bottom:6px;">
                            <i class="ti tabler-circle-check me-1"></i>Student Portal Account Created!
                        </div>
                        <div style="font-size:.76rem;color:#444;line-height:1.8;">
                            <span style="color:#8892a4;">Username:</span>
                            <strong style="color:#696cff;font-family:monospace;margin-left:4px;">${r.username}</strong>
                            &nbsp;&nbsp;
                            <span style="color:#8892a4;">Password:</span>
                            <strong style="color:#ea5455;font-family:monospace;margin-left:4px;">${r.plain_password}</strong>
                        </div>
                        <div style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;">
                            <button type="button"
                                    onclick="copyStudentCreds('${r.username}','${r.plain_password}')"
                                    style="background:#696cff;color:#fff;border:none;border-radius:6px;padding:4px 12px;font-size:.72rem;cursor:pointer;display:inline-flex;align-items:center;gap:4px;">
                                <i class="ti tabler-copy"></i> Copy Login Details
                            </button>
                            <a href="<?= base_url('student/login') ?>" target="_blank"
                               style="background:#fff;color:#696cff;border:1.5px solid #c5c7ff;border-radius:6px;padding:4px 12px;font-size:.72rem;display:inline-flex;align-items:center;gap:4px;text-decoration:none;">
                                <i class="ti tabler-external-link"></i> Open Student Portal
                            </a>
                        </div>
                    </div>`;
            } else {
                // Yellow warning — account may already exist or settings disabled
                box.innerHTML = `
                    <div style="background:#fff5e0;border-radius:8px;padding:10px 14px;border:1.5px solid #ffe0a0;font-size:.76rem;color:#b06000;">
                        <i class="ti tabler-alert-triangle me-1"></i>${r.message}
                    </div>`;
            }
        },
        error: function () {
            if (box) {
                box.innerHTML = `
                    <div style="background:#ffeae9;border-radius:8px;padding:10px 14px;border:1.5px solid #ffd0d0;font-size:.76rem;color:#ea5455;">
                        <i class="ti tabler-alert-circle me-1"></i>Failed to create portal account. You can create it later from Student Login Management.
                    </div>`;
            }
        }
    });
}

/**
 * copyStudentCreds(username, password)
 * Copies the portal login details to clipboard and shows brief feedback.
 */
function copyStudentCreds(username, password) {
    const portalUrl = '<?= base_url('student/login') ?>';
    const text = `Student Portal Login Details\n\nURL: ${portalUrl}\nUsername: ${username}\nPassword: ${password}`;

    navigator.clipboard.writeText(text).then(function () {
        const btn = event.currentTarget;
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="ti tabler-check"></i> Copied!';
        btn.style.background = '#28c76f';
        setTimeout(function () {
            btn.innerHTML = orig;
            btn.style.background = '#696cff';
        }, 2000);
    }).catch(function () {
        // Fallback for older browsers
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
    });
}

/**
 * resetAutoLoginBox()
 * Called when the modal is opened for a new student — resets the box.
 * Add a call to this from openEditModal() when hiddenDbId is empty.
 */
function resetAutoLoginBox() {
    const box = document.getElementById('autoLoginResult');
    const chk = document.getElementById('auto_create_login');
    if (box) { box.style.display = 'none'; box.innerHTML = ''; }
    if (chk) { chk.checked = true; }
    const row = document.getElementById('autoLoginRow');
    if (row) row.style.display = '';
}
</script>