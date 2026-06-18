<?php

namespace App\Validators;

/**
 * StudentValidator
 *
 * Single source of truth for every student-related validation rule
 * in the EduERP system.
 *
 * Consolidates the scattered inline checks that previously lived in:
 *   - StudentCont::Add_StudentInquiry()     (create / update)
 *   - StudentCont::ProcessWithdrawal()      (withdraw / reactivate)
 *   - StudentCont::CreateParentAccount()    (parent portal)
 *   - AttendanceApiController               (student_id presence)
 *
 * Scenarios (public methods, each returns bool):
 *   validateForCreate()       Full create validation (required + format)
 *   validateForUpdate()       Update validation (same rules; hiddenDbId required)
 *   validateForWithdrawal()   Withdrawal action (date + reason)
 *   validateForReactivation() Re-activation action (readmission date optional)
 *   validateForParentAccount() Parent portal account creation
 *
 * Usage in a controller:
 *
 *   $v = (new StudentValidator())->load($this->request->getPost());
 *
 *   // Create
 *   if ($v->fails()) return $this->jsonError($v->firstError());
 *   if (! $v->validateForCreate()) return $this->jsonError($v->firstError());
 *
 *   // Bulk — collect all errors at once
 *   if (! $v->validateForCreate()) {
 *       return $this->response->setJSON(['status'=>false,'errors'=>$v->errors()]);
 *   }
 *
 * File: app/Validators/StudentValidator.php
 */
class StudentValidator extends BaseValidator
{
    // ── Allowed enum values (mirrors DB / controller constants) ───────────────

    private const GENDERS   = ['1', '2'];               // 1=Male, 2=Female
    private const RELIGIONS = ['1', '2', '3', '4', '5']; // Islam, Christian, Hindu, Ahmadi, Other

    // =========================================================================
    //  SCENARIO 1 — CREATE  (Add_StudentInquiry, new record)
    // =========================================================================

    /**
     * Full validation for inserting a new student record.
     *
     * Required fields mirror the mandatory step gates in mws-add-student-inquiry.js.
     * Optional fields are still format-checked when provided.
     */
    public function validateForCreate(): bool
    {
        $this->reset();

        // ── Identity ─────────────────────────────────────────────────────────
        $this->required('Student_Name', 'Student name')
             ->maxLength('Student_Name', 100, 'Student name')
             ->required('Gender_Id', 'Gender')
             ->inList('Gender_Id', self::GENDERS, 'Gender');

        // ── Dates ─────────────────────────────────────────────────────────────
        $this->required('Date_ofBirth', 'Date of birth')
             ->date('Date_ofBirth', 'Date of birth')
             ->notFutureDate('Date_ofBirth', 'Date of birth')
             ->required('Date_ofAdmission', 'Admission date')
             ->date('Date_ofAdmission', 'Admission date');

        // ── Class & Section ───────────────────────────────────────────────────
        $this->validateClassSection();

        // ── Registration number ───────────────────────────────────────────────
        $this->required('Registration_Num', 'Registration number')
             ->maxLength('Registration_Num', 30, 'Registration number');

        // ── Father / guardian (minimum: father name) ──────────────────────────
        $this->required('Father_Name', 'Father name')
             ->maxLength('Father_Name', 100, 'Father name')
             ->cnic('Father_Cnic', 'Father CNIC')
             ->phone('Father_Number', "Father's contact number");

        // ── Contact numbers (optional but format-checked when given) ──────────
        $this->phone('Mother_Number',   "Mother's contact number")
             ->phone('Guardian_Number', "Guardian's contact number")
             ->phone('Whatsaap_Number', 'WhatsApp number');

        // ── Optional format checks ────────────────────────────────────────────
        $this->inList('St_Religion', self::RELIGIONS, 'Religion')
             ->maxLength('St_Address',   200, 'Student address')
             ->maxLength('Prev_School',  150, 'Previous school')
             ->maxLength('St_Remarks',   500, 'Remarks');

        return $this->passes();
    }

    // =========================================================================
    //  SCENARIO 2 — UPDATE  (Add_StudentInquiry, existing record)
    // =========================================================================

    /**
     * Validation for updating an existing student record.
     *
     * Applies the same rules as create, plus verifies that a valid
     * student ID was provided (hiddenDbId from the edit form).
     */
    public function validateForUpdate(): bool
    {
        $this->reset();

        // The edit form sends a positive integer in hiddenDbId
        if ($this->int('hiddenDbId') <= 0) {
            $this->addError('Invalid student record. Please reload the page and try again.');
            return false; // No point running further checks
        }

        // Re-use all create rules
        $this->validateForCreate();

        return $this->passes();
    }

    // =========================================================================
    //  SCENARIO 3 — WITHDRAWAL  (ProcessWithdrawal, action=withdraw)
    // =========================================================================

    /**
     * Validation for withdrawing a student.
     *
     * Payload keys: student_id, action, disch_date, disch_reason
     */
    public function validateForWithdrawal(): bool
    {
        $this->reset();

        $this->requiredId('student_id', 'Student')
             ->required('disch_date',   'Withdrawal date')
             ->date('disch_date',       'Withdrawal date')
             ->required('disch_reason', 'Withdrawal reason')
             ->maxLength('disch_reason', 500, 'Withdrawal reason');

        return $this->passes();
    }

    // =========================================================================
    //  SCENARIO 4 — REACTIVATION  (ProcessWithdrawal, action=reactivate)
    // =========================================================================

    /**
     * Validation for re-activating a previously withdrawn student.
     *
     * Payload keys: student_id, action, readmission_date (optional)
     */
    public function validateForReactivation(): bool
    {
        $this->reset();

        $this->requiredId('student_id', 'Student');

        // readmission_date is optional; validate format only when supplied
        $this->whenPresent('readmission_date', function () {
            $this->date('readmission_date', 'Re-admission date')
                 ->notFutureDate('readmission_date', 'Re-admission date');
        });

        return $this->passes();
    }

    // =========================================================================
    //  SCENARIO 5 — PARENT PORTAL ACCOUNT  (CreateParentAccount)
    // =========================================================================

    /**
     * Validation for creating a parent portal login from a student record.
     *
     * Payload keys: student_id, phone, password, full_name
     */
    public function validateForParentAccount(): bool
    {
        $this->reset();

        $this->requiredId('student_id', 'Student')
             ->required('full_name', 'Parent / guardian name')
             ->maxLength('full_name', 100, 'Parent / guardian name')
             ->required('phone', 'Phone number / username')
             ->phone('phone', 'Phone number')
             ->required('password', 'Password');

        // Password length is a hard security requirement — checked separately
        // so the message is clear rather than being swallowed by minLength's generic text.
        if ($this->passes() && strlen($this->str('password')) < 8) {
            $this->addError('Password must be at least 8 characters.');
        }

        return $this->passes();
    }

    // =========================================================================
    //  SCENARIO 6 — FEE ROWS  (inline fee table in Add_StudentInquiry)
    // =========================================================================

    /**
     * Validate fee row arrays submitted alongside the student form.
     *
     * Each index must have a positive fee_type_id, and discount_amount
     * must not exceed standard_fee when both are provided.
     *
     * Payload keys (all arrays indexed 0..n):
     *   fee_type_id[], standard_fee[], disc_amount[], disc_type[]
     *
     * @return bool  True when all fee rows pass, or when no fee rows were submitted.
     */
    public function validateFeeRows(): bool
    {
        $this->reset();

        $feeTypeIds  = $this->data['fee_type_id']  ?? [];
        $standardFees= $this->data['standard_fee'] ?? [];
        $discAmounts = $this->data['disc_amount']  ?? [];

        if (empty($feeTypeIds)) return true; // Fee rows are optional on create

        foreach ((array) $feeTypeIds as $i => $feeTypeId) {
            if (empty($feeTypeId)) continue; // Skip blank rows from dynamic table

            $row     = $i + 1;
            $stdFee  = (float) ($standardFees[$i] ?? 0);
            $discAmt = (float) ($discAmounts[$i]  ?? 0);

            if ((int) $feeTypeId <= 0) {
                $this->addError("Fee row {$row}: fee type is invalid.");
            }

            if ($stdFee < 0) {
                $this->addError("Fee row {$row}: standard fee cannot be negative.");
            }

            if ($discAmt < 0) {
                $this->addError("Fee row {$row}: discount amount cannot be negative.");
            }

            if ($discAmt > $stdFee && $stdFee > 0) {
                $this->addError("Fee row {$row}: discount (PKR {$discAmt}) cannot exceed the standard fee (PKR {$stdFee}).");
            }
        }

        return $this->passes();
    }

    // =========================================================================
    //  PRIVATE HELPERS
    // =========================================================================

    /**
     * Validate the combined Class_Id field (sent as "classId,sectionId").
     * Mirrors the check in StudentCont::Add_StudentInquiry().
     */
    private function validateClassSection(): void
    {
        $classSection = $this->str('Class_Id');

        if ($classSection === '' || ! str_contains($classSection, ',')) {
            $this->addError('Please select a valid class and section.');
            return;
        }

        [$classId, $sectionId] = array_map('intval', explode(',', $classSection, 2));

        if ($classId  <= 0) $this->addError('Class selection is invalid.');
        if ($sectionId <= 0) $this->addError('Section selection is invalid.');
    }
}