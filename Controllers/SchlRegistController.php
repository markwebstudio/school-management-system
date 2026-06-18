<?php

namespace App\Controllers;

use App\Models\schoolRegModel;

class SchlRegistController extends BaseController
{
    protected schoolRegModel $schoolRegistModel;

    public function __construct()
    {
        $this->schoolRegistModel = new schoolRegModel();
    }

    // ── Add / Update ─────────────────────────────────────────────────────────

    public function Add_SchoolRegist()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid request.']);
        }

        $hiddenId = $this->request->getPost('hiddenDbId');

        // ── Collect text fields ───────────────────────────────────────────────
        $email = trim($this->request->getPost('Valid_SchoolEmail') ?? '');

        $data = [
            'schl_name'            => trim($this->request->getPost('Valid_SchoolName') ?? ''),
            'schl_abbr'            => trim($this->request->getPost('SchoolAbrr') ?? ''),
            'schl_email'           => ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) ? $email : null,
            'schl_cont_primary'    => $this->request->getPost('Valid_SchoolContPrimary'),
            'schl_cont_second'     => $this->request->getPost('School_ContSecondary'),
            'schl_whatsapp'        => $this->request->getPost('School_whatsapp'),
            'city_id'              => $this->request->getPost('City_Id') ?: null,
            'schl_address'         => trim($this->request->getPost('School_Address') ?? ''),
            'reg_prefix'           => trim($this->request->getPost('Reg_Prefix') ?? ''),
            'reg_postfix'          => trim($this->request->getPost('Reg_Postfix') ?? ''),
            'family_codeprefix'    => trim($this->request->getPost('RegPre_FamilyCode') ?? ''),
            'family_codepostfix'   => trim($this->request->getPost('RegPost_FamilyCode') ?? ''),
            'staff_prefix'         => trim($this->request->getPost('Staff_Prefix') ?? ''),
            'staff_postfix'        => trim($this->request->getPost('Staff_Postfix') ?? ''),
            'academicsess_id'      => $this->request->getPost('Valid_AcademicSession') ?: null,
            'currency_name'        => trim($this->request->getPost('Currency_Name') ?? ''),
            'currency_symbol'      => trim($this->request->getPost('Currency_Symbol') ?? ''),
            'bank_dbid'            => $this->request->getPost('Bank_Account') ?: null,
            'late_feefine'         => $this->request->getPost('Late_FeeFine') ?: null,
            'fee_fine_typeid'      => $this->request->getPost('Fine_Type') ?: null,
            'dir1_name'            => trim($this->request->getPost('Dir_Name1') ?? ''),
            'dir1_desig_name'      => trim($this->request->getPost('Dir_Title1') ?? ''),
            'dir2_name'            => trim($this->request->getPost('Dir_Name2') ?? ''),
            'dir2_desig_name'      => trim($this->request->getPost('Dir_Title2') ?? ''),
            'principal_name'       => trim($this->request->getPost('Principal_Name') ?? ''),
            'principal_desig_name' => trim($this->request->getPost('Principal_Title') ?? ''),
            'user_id'              => 1,
        ];

        // ── Image uploads ─────────────────────────────────────────────────────
        // Load old record only once for old-file reference on updates
        $oldRecord = $hiddenId ? ($this->schoolRegistModel->getSchoolRegistration((int) $hiddenId) ?? []) : [];

        $imageFields = [
            // db_key            => [input_name,          folder,      old_field_key]
            'schl_logo'           => ['Valid_SchoolImage',    'logo',      'schl_logo'],
            'dir1_signature'      => ['Dir_Signature1',       'signature', 'dir1_signature'],
            'dir2_signature'      => ['Dir_Signature2',       'signature', 'dir2_signature'],
            'principal_signature' => ['Principal_Signature',  'signature', 'principal_signature'],
        ];

        foreach ($imageFields as $dbKey => [$inputName, $folder, $oldKey]) {
            $file = $this->request->getFile($inputName);
            if ($file && $file->isValid() && ! $file->hasMoved()) {
                $oldFile       = $oldRecord[$oldKey] ?? '';
                $data[$dbKey]  = upload_image($file, $folder, $oldFile);
            }
        }

        // ── Save ──────────────────────────────────────────────────────────────
        if ($hiddenId) {
            $this->schoolRegistModel->updateSchoolRegistration((int) $hiddenId, $data);
            $message = 'School registration updated successfully.';
            $rowId   = (int) $hiddenId;
        } else {
            $this->schoolRegistModel->insertSchoolRegistration($data);
            $message = 'School registration saved successfully.';
            $rowId   = $this->schoolRegistModel->getInsertID();
        }

        // Return fresh row so JS can update image previews and hidden ID
        $row = $this->schoolRegistModel->getSchoolRegistration($rowId);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $message,
            'data'    => $row,
        ]);
    }

    // ── Get (for pre-filling the form on page load) ───────────────────────────

    public function Get_City()
    {
        // This method name is kept as-is to match the existing route
        $record = $this->schoolRegistModel->getSchoolRegistrations();
        return $this->response->setJSON(['data' => $record]);
    }
}