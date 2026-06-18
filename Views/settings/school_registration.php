<?= $this->extend('layouts/main') ?>

<?= $this->section('stylesheets') ?>
    <?= link_tag('public/assets/libs/select2/select2.css') ?>
    <?= link_tag('public/assets/libs/@form-validation/form-validation.css') ?>
    <?= link_tag('public/assets/libs/sweetalert2/sweetalert2.css') ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">

<style>
/* ── Section headings ───────────────────────────────────────────── */
.section-heading {
    font-size: .7rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #a5a5b8;
    padding-bottom: .5rem;
    border-bottom: 1px solid #f0f0f8;
    margin: 1.5rem 0 1.25rem;
}
.section-heading:first-child { margin-top: 0; }

/* ── Image preview box ──────────────────────────────────────────── */
.img-preview-box {
    height: 72px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1.5px dashed #d0d0e8;
    border-radius: 8px;
    background: #f8f8fc;
    overflow: hidden;
}
.img-preview-box img {
    max-height: 60px;
    max-width: 100%;
    object-fit: contain;
    cursor: pointer;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
        <div class="card-body">

            <form enctype="multipart/form-data"
                  id="formValidationSchoolRegistration"
                  class="row g-3"
                  data-url="<?= base_url('mws-school-registration/add-update-school-reg') ?>">

                <?= form_hidden('hiddenDbId', ($mainQuery['schl_regid'] ?? '')) ?>

                <!-- ══════════════════════════════════════════════════════════ -->
                <!-- SECTION 1 — School Account Registration                   -->
                <!-- ══════════════════════════════════════════════════════════ -->
                <div class="col-12">
                    <p class="section-heading"><i class="ti tabler-school me-1"></i> School Account Registration</p>
                </div>

                <!-- School Name -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="formValidationName">
                        School Name <span class="text-danger">*</span>
                    </label>
                    <?= form_input([
                        'name'        => 'Valid_SchoolName',
                        'id'          => 'formValidationName',
                        'placeholder' => 'Enter school name',
                        'class'       => 'form-control',
                        'value'       => ($mainQuery['schl_name'] ?? ''),
                    ]) ?>
                </div>

                <!-- Abbreviation -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="SchoolAbrr">School Abbreviation</label>
                    <?= form_input([
                        'name'        => 'SchoolAbrr',
                        'id'          => 'SchoolAbrr',
                        'placeholder' => 'e.g. SMS',
                        'class'       => 'form-control',
                        'value'       => ($mainQuery['schl_abbr'] ?? ''),
                    ]) ?>
                </div>

                <!-- Email -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="SchoolEmail">School Email</label>
                    <?= form_input([
                        'name'        => 'Valid_SchoolEmail',
                        'id'          => 'SchoolEmail',
                        'type'        => 'email',
                        'placeholder' => 'school@example.com',
                        'class'       => 'form-control',
                        'value'       => ($mainQuery['schl_email'] ?? ''),
                    ]) ?>
                </div>

                <!-- School Logo upload + preview -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Valid_SchoolImage">School Logo</label>
                    <?= form_upload(['name' => 'Valid_SchoolImage', 'id' => 'Valid_SchoolImage', 'class' => 'form-control', 'accept' => 'image/*']) ?>
                </div>

                <!-- Primary Contact -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="Valid_SchoolContPrimary">
                        Primary Contact <span class="text-danger">*</span>
                    </label>
                    <?= form_input([
                        'name'        => 'Valid_SchoolContPrimary',
                        'id'          => 'Valid_SchoolContPrimary',
                        'placeholder' => '0300-1234567',
                        'class'       => 'form-control PhoneNumOnly',
                        'value'       => ($mainQuery['schl_cont_primary'] ?? ''),
                    ]) ?>
                </div>

                <!-- Secondary Contact -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="School_ContSecondary">Secondary Contact</label>
                    <?= form_input([
                        'name'        => 'School_ContSecondary',
                        'id'          => 'School_ContSecondary',
                        'placeholder' => '0300-1234567',
                        'class'       => 'form-control PhoneNumOnly',
                        'value'       => ($mainQuery['schl_cont_second'] ?? ''),
                    ]) ?>
                </div>

                <!-- WhatsApp -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="School_whatsapp">WhatsApp</label>
                    <?= form_input([
                        'name'        => 'School_whatsapp',
                        'id'          => 'School_whatsapp',
                        'placeholder' => '0300-1234567',
                        'class'       => 'form-control PhoneNumOnly',
                        'value'       => ($mainQuery['schl_whatsapp'] ?? ''),
                    ]) ?>
                </div>

                <!-- Logo preview -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold d-block">&nbsp;</label>
                    <div class="img-preview-box">
                        <img id="logoPreview"
                             src="<?= esc(! empty($mainQuery['schl_logo']) ? view_image('logo', $mainQuery['schl_logo']) : '') ?>"
                             data-title="School Logo"
                             class="image-preview"
                             alt="School Logo">
                    </div>
                </div>

                <!-- City -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="City_Id">
                        City <span class="text-danger">*</span>
                    </label>
                    <select id="City_Id" name="City_Id" class="form-select select2" data-allow-clear="true">
                        <option value="">Select City</option>
                        <?php if (! empty($cities)) : foreach ($cities as $row) : ?>
                            <option value="<?= esc($row['city_id']) ?>"
                                <?= (($mainQuery['city_id'] ?? '') == $row['city_id']) ? 'selected' : '' ?>>
                                <?= esc($row['city_name']) ?>
                            </option>
                        <?php endforeach; endif ?>
                    </select>
                </div>

                <!-- Address -->
                <div class="col-lg-9 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="School_Address">
                        Address <span class="text-danger">*</span>
                    </label>
                    <?= form_textarea([
                        'name'        => 'School_Address',
                        'id'          => 'School_Address',
                        'placeholder' => 'Enter school address',
                        'class'       => 'form-control',
                        'rows'        => '1',
                        'value'       => ($mainQuery['schl_address'] ?? ''),
                    ]) ?>
                </div>

                <!-- ══════════════════════════════════════════════════════════ -->
                <!-- SECTION 2 — General Settings                              -->
                <!-- ══════════════════════════════════════════════════════════ -->
                <div class="col-12">
                    <p class="section-heading"><i class="ti tabler-settings me-1"></i> General Settings</p>
                </div>

                <!-- Registration Prefix -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="Reg_Prefix">
                        Registration Prefix <span class="text-danger">*</span>
                    </label>
                    <?= form_input(['name' => 'Reg_Prefix', 'id' => 'Reg_Prefix', 'placeholder' => 'e.g. REG', 'class' => 'form-control', 'value' => ($mainQuery['reg_prefix'] ?? '')]) ?>
                </div>

                <!-- Registration Postfix -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="Reg_Postfix">
                        Registration Postfix <span class="text-danger">*</span>
                    </label>
                    <?= form_input(['name' => 'Reg_Postfix', 'id' => 'Reg_Postfix', 'placeholder' => 'e.g. 2026', 'class' => 'form-control', 'value' => ($mainQuery['reg_postfix'] ?? '')]) ?>
                </div>

                <!-- Family Code Prefix -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="RegPre_FamilyCode">
                        Family Code Prefix <span class="text-danger">*</span>
                    </label>
                    <?= form_input(['name' => 'RegPre_FamilyCode', 'id' => 'RegPre_FamilyCode', 'placeholder' => 'e.g. FAM', 'class' => 'form-control', 'value' => ($mainQuery['family_codeprefix'] ?? '')]) ?>
                </div>

                <!-- Family Code Postfix -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="RegPost_FamilyCode">
                        Family Code Postfix <span class="text-danger">*</span>
                    </label>
                    <?= form_input(['name' => 'RegPost_FamilyCode', 'id' => 'RegPost_FamilyCode', 'placeholder' => 'e.g. 2026', 'class' => 'form-control', 'value' => ($mainQuery['family_codepostfix'] ?? '')]) ?>
                </div>

                <!-- Staff Prefix -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="Staff_Prefix">
                        Staff Prefix <span class="text-danger">*</span>
                    </label>
                    <?= form_input(['name' => 'Staff_Prefix', 'id' => 'Staff_Prefix', 'placeholder' => 'e.g. STF', 'class' => 'form-control', 'value' => ($mainQuery['staff_prefix'] ?? '')]) ?>
                </div>

                <!-- Staff Postfix -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="Staff_Postfix">
                        Staff Postfix <span class="text-danger">*</span>
                    </label>
                    <?= form_input(['name' => 'Staff_Postfix', 'id' => 'Staff_Postfix', 'placeholder' => 'e.g. 2026', 'class' => 'form-control', 'value' => ($mainQuery['staff_postfix'] ?? '')]) ?>
                </div>

                <!-- Default Academic Session -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="Valid_AcademicSession">
                        Default Academic Session <span class="text-danger">*</span>
                    </label>
                    <select id="Valid_AcademicSession" name="Valid_AcademicSession" class="select2" data-allow-clear="true">
                        <option value="">Select Session</option>
                        <?php if (! empty($academicSess)) : foreach ($academicSess as $row) : ?>
                            <option value="<?= esc($row['academicsess_id']) ?>"
                                <?= (($mainQuery['academicsess_id'] ?? '') == $row['academicsess_id']) ? 'selected' : '' ?>>
                                <?= esc($row['acadsess_name']) ?>
                            </option>
                        <?php endforeach; endif ?>
                    </select>
                </div>

                <!-- Currency Name -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="Currency_Name">
                        Currency Name <span class="text-danger">*</span>
                    </label>
                    <?= form_input(['name' => 'Currency_Name', 'id' => 'Currency_Name', 'placeholder' => 'e.g. PKR', 'class' => 'form-control', 'value' => ($mainQuery['currency_name'] ?? '')]) ?>
                </div>

                <!-- Currency Symbol -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="Currency_Symbol">
                        Currency Symbol <span class="text-danger">*</span>
                    </label>
                    <?= form_input(['name' => 'Currency_Symbol', 'id' => 'Currency_Symbol', 'placeholder' => 'e.g. Rs.', 'class' => 'form-control', 'value' => ($mainQuery['currency_symbol'] ?? '')]) ?>
                </div>

                <!-- Fee Challan Bank Account -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Bank_Account">Fee Challan Bank Account</label>
                    <select id="Bank_Account" name="Bank_Account" class="select2" data-allow-clear="true">
                        <option value="">Select Bank</option>
                        <?php if (! empty($bankNames)) : foreach ($bankNames as $row) : ?>
                            <option value="<?= esc($row['bank_dbid']) ?>"
                                <?= (($mainQuery['bank_dbid'] ?? '') == $row['bank_dbid']) ? 'selected' : '' ?>>
                                <?= esc($row['bank_name'] . ' (' . $row['account_num'] . ')') ?>
                            </option>
                        <?php endforeach; endif ?>
                    </select>
                </div>

                <!-- Late Fee Fine -->
                <div class="col-lg-3 col-md-6 col-12 form-control-validation">
                    <label class="form-label fw-semibold" for="Late_FeeFine">Late Fee Fine</label>
                    <?= form_input([
                        'name'        => 'Late_FeeFine',
                        'id'          => 'Late_FeeFine',
                        'placeholder' => 'e.g. 100',
                        'class'       => 'form-control num_only',
                        'maxlength'   => '5',
                        'value'       => ($mainQuery['late_feefine'] ?? ''),
                    ]) ?>
                </div>

                <!-- Fine Type -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Fine_Type">Fine Type</label>
                    <select id="Fine_Type" name="Fine_Type" class="select2" data-allow-clear="true">
                        <option value="">Select Fine Type</option>
                        <?php if (! empty($feeFineTypes)) : foreach ($feeFineTypes as $row) : ?>
                            <option value="<?= esc($row['fee_fine_typeid']) ?>"
                                <?= (($mainQuery['fee_fine_typeid'] ?? '') == $row['fee_fine_typeid']) ? 'selected' : '' ?>>
                                <?= esc($row['fine_type_name']) ?>
                            </option>
                        <?php endforeach; endif ?>
                    </select>
                </div>

                <!-- ══════════════════════════════════════════════════════════ -->
                <!-- SECTION 3 — Authorised Signatories                        -->
                <!-- ══════════════════════════════════════════════════════════ -->
                <div class="col-12">
                    <p class="section-heading"><i class="ti tabler-signature me-1"></i> Authorised Signatories</p>
                </div>

                <!-- Director 1 -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Dir_Name1">Director 1 Name</label>
                    <?= form_input(['name' => 'Dir_Name1', 'id' => 'Dir_Name1', 'placeholder' => 'Enter name', 'class' => 'form-control', 'value' => ($mainQuery['dir1_name'] ?? '')]) ?>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Dir_Title1">Designation</label>
                    <?= form_input(['name' => 'Dir_Title1', 'id' => 'Dir_Title1', 'placeholder' => 'Enter designation', 'class' => 'form-control', 'value' => ($mainQuery['dir1_desig_name'] ?? '')]) ?>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Dir_Signature1">Signature</label>
                    <?= form_upload(['name' => 'Dir_Signature1', 'id' => 'Dir_Signature1', 'class' => 'form-control', 'accept' => 'image/*']) ?>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold d-block">&nbsp;</label>
                    <div class="img-preview-box">
                        <img id="logoPreview_Dir1"
                             src="<?= esc(! empty($mainQuery['dir1_signature']) ? view_image('signature', $mainQuery['dir1_signature']) : '') ?>"
                             data-title="Director 1 Signature"
                             class="image-preview"
                             alt="Director 1 Signature">
                    </div>
                </div>

                <!-- Director 2 -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Dir_Name2">Director 2 Name</label>
                    <?= form_input(['name' => 'Dir_Name2', 'id' => 'Dir_Name2', 'placeholder' => 'Enter name', 'class' => 'form-control', 'value' => ($mainQuery['dir2_name'] ?? '')]) ?>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Dir_Title2">Designation</label>
                    <?= form_input(['name' => 'Dir_Title2', 'id' => 'Dir_Title2', 'placeholder' => 'Enter designation', 'class' => 'form-control', 'value' => ($mainQuery['dir2_desig_name'] ?? '')]) ?>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Dir_Signature2">Signature</label>
                    <?= form_upload(['name' => 'Dir_Signature2', 'id' => 'Dir_Signature2', 'class' => 'form-control', 'accept' => 'image/*']) ?>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold d-block">&nbsp;</label>
                    <div class="img-preview-box">
                        <img id="logoPreview_Dir2"
                             src="<?= esc(! empty($mainQuery['dir2_signature']) ? view_image('signature', $mainQuery['dir2_signature']) : '') ?>"
                             data-title="Director 2 Signature"
                             class="image-preview"
                             alt="Director 2 Signature">
                    </div>
                </div>

                <!-- Principal -->
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Principal_Name">Principal Name</label>
                    <?= form_input(['name' => 'Principal_Name', 'id' => 'Principal_Name', 'placeholder' => 'Enter name', 'class' => 'form-control', 'value' => ($mainQuery['principal_name'] ?? '')]) ?>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Principal_Title">Designation</label>
                    <?= form_input(['name' => 'Principal_Title', 'id' => 'Principal_Title', 'placeholder' => 'Enter designation', 'class' => 'form-control', 'value' => ($mainQuery['principal_desig_name'] ?? '')]) ?>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold" for="Principal_Signature">Signature</label>
                    <?= form_upload(['name' => 'Principal_Signature', 'id' => 'Principal_Signature', 'class' => 'form-control', 'accept' => 'image/*']) ?>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label fw-semibold d-block">&nbsp;</label>
                    <div class="img-preview-box">
                        <img id="logoPreview_Principal"
                             src="<?= esc(! empty($mainQuery['principal_signature']) ? view_image('signature', $mainQuery['principal_signature']) : '') ?>"
                             data-title="Principal Signature"
                             class="image-preview"
                             alt="Principal Signature">
                    </div>
                </div>

                <!-- ── Submit ─────────────────────────────────────────────── -->
                <div class="col-12 mt-2">
                    <hr class="mb-3">
                    <button type="submit" class="btn btn-primary px-5 float-end">
                        <i class="ti tabler-device-floppy me-1"></i> Save Settings
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- ── Image Crop Modal ───────────────────────────────────────────────────── -->
<div class="modal fade" id="imageCropModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content shadow rounded-3">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Adjust Image</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-3">
                <div class="border rounded overflow-hidden" style="max-height:300px;">
                    <img id="cropperImage" class="img-fluid" style="max-width:100%;object-fit:contain;">
                </div>
            </div>
            <div class="modal-footer justify-content-center border-0 flex-wrap gap-1">
                <button type="button" class="btn btn-outline-primary btn-sm" id="cropZoomIn">
                    <i class="ti tabler-zoom-in"></i> Zoom +
                </button>
                <button type="button" class="btn btn-outline-primary btn-sm" id="cropZoomOut">
                    <i class="ti tabler-zoom-out"></i> Zoom −
                </button>
                <button type="button" class="btn btn-outline-primary btn-sm" id="cropRotate">
                    <i class="ti tabler-rotate"></i> Rotate
                </button>
                <button type="button" class="btn btn-primary btn-sm" id="cropSave">
                    <i class="ti tabler-check"></i> Apply
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ── Image Preview Modal ───────────────────────────────────────────────── -->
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
<?= $this->endSection() ?>

<?= $this->section('footerscripts') ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
    <?= script_tag('public/assets/js/helpers/image-cropper.js') ?>
    <?= script_tag('public/assets/libs/select2/select2.js') ?>
    <?= script_tag('public/assets/libs/moment/moment.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/popular.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/bootstrap5.js') ?>
    <?= script_tag('public/assets/libs/@form-validation/auto-focus.js') ?>
    <?= script_tag('public/assets/libs/cleave-zen/cleave-zen.js') ?>
    <?= script_tag('public/assets/libs/sweetalert2/sweetalert2.js') ?>
    <?= script_tag('public/assets/js/form-validation-schl-registration.js') ?>
<?= $this->endSection() ?>