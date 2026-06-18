<?php

namespace App\Controllers;

use App\Models\studentModel;
use App\Models\studentPromotionModel;
use App\Models\classesModel;
use App\Models\studentFeeModel;
use App\Models\feeStructureModel;
use App\Models\feeDiscTypeModel;
use App\Models\schoolRegModel;

class StudentPromotionCont extends BaseController
{
    protected studentModel         $studentModel;
    protected studentPromotionModel $promotionModel;
    protected classesModel         $classModel;
    protected studentFeeModel      $feeModel;
    protected feeStructureModel    $feeStructureModel;
    protected feeDiscTypeModel     $discTypeModel;
    protected schoolRegModel       $schoolModel;

    public function __construct()
    {
        $this->studentModel      = new studentModel();
        $this->promotionModel    = new studentPromotionModel();
        $this->classModel        = new classesModel();
        $this->feeModel          = new studentFeeModel();
        $this->feeStructureModel = new feeStructureModel();
        $this->discTypeModel     = new feeDiscTypeModel();
        $this->schoolModel       = new schoolRegModel();
    }

    // ── Main manage page ──────────────────────────────────────────────────────
    public function ManagePromotion()
    {
        $schoolData = $this->schoolModel->getSchoolRegistrations();

        return view('student_mngmt/manage_promotion', [
            'title'         => 'Promote / Demote Students',
            'ActiveClasses' => $this->classModel->getActiveClassesWithActiveSections(),
            'sessionId'     => $schoolData['academicsess_id'] ?? null,
        ]);
    }

    // ── Get students by class/section for DataTable ───────────────────────────
    public function GetStudentsByClass()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $classId   = (int) $this->request->getGet('class_id');
        $sectionId = (int) $this->request->getGet('section_id');

        if (! $classId || ! $sectionId) {
            return $this->response->setJSON(['data' => []]);
        }

        $rows = $this->studentModel
            ->where('class_id',   $classId)
            ->where('section_id', $sectionId)
            ->where('st_status',  1)
            ->orderBy('student_name', 'ASC')
            ->findAll();

        $data = [];
        foreach ($rows as $row) {
            $historyCount = $this->promotionModel->countByStudent((int) $row['student_id']);
            $data[] = [
                'student_id'   => $row['student_id'],
                'reg_num'      => $row['reg_num'],
                'student_name' => $row['student_name'],
                'father_name'  => $row['father_name'],
                'class_name'   => $this->classModel->getClassAndSectionOnbaseIds($classId, $sectionId),
                'student_pic'  => $row['student_pic'] ?? null,
                'history_count'=> $historyCount,
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ── Get new class fee structure (for preview before promoting) ────────────
    public function GetPromotionFeePreview()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $newClassId = (int) $this->request->getGet('class_id');
        if (! $newClassId) return $this->jsonError('Class is required.');

        $structures = $this->feeStructureModel->getActiveFeeStructureForClass($newClassId);
        $discTypes  = $this->discTypeModel->where('disc_type_status', 1)->findAll();

        return $this->response->setJSON([
            'status'     => true,
            'structures' => $structures,
            'disc_types' => $discTypes,
        ]);
    }

    // ── Get promotion history for a student ───────────────────────────────────
    public function GetPromotionHistory(int $studentId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $history = $this->promotionModel->getHistoryByStudent($studentId);
        $result  = [];

        foreach ($history as $h) {
            $result[] = [
                'promotion_id' => $h['promotion_id'],
                'action_type'  => $h['action_type'],
                'from_class'   => $this->classModel->getClassAndSectionOnbaseIds(
                                      (int) $h['from_class_id'],
                                      (int) $h['from_section_id']
                                  ) ?? '—',
                'to_class'     => $this->classModel->getClassAndSectionOnbaseIds(
                                      (int) $h['to_class_id'],
                                      (int) $h['to_section_id']
                                  ) ?? '—',
                'remarks'      => $h['remarks'] ?? '',
                'promoted_at'  => $h['promoted_at'],
            ];
        }

        return $this->response->setJSON(['status' => true, 'data' => $result]);
    }

    // ── Process promotion / demotion ──────────────────────────────────────────
    public function ProcessPromotion()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentIds   = $this->request->getPost('student_ids')   ?? [];
        $toClassStr   = $this->request->getPost('to_class')      ?? '';   // "classId,sectionId"
        $actionType   = $this->request->getPost('action_type')   ?? 'promote';
        $remarks      = trim($this->request->getPost('remarks')  ?? '');
        $updateFees   = (bool) $this->request->getPost('update_fees');
        $sessionId    = $this->request->getPost('session_id')    ?: null;

        if (empty($studentIds))  return $this->jsonError('No students selected.');
        if (empty($toClassStr))  return $this->jsonError('Please select a target class.');

        if (! str_contains($toClassStr, ',')) return $this->jsonError('Invalid target class.');
        [$toClassId, $toSectionId] = array_map('intval', explode(',', $toClassStr));
        if (! $toClassId || ! $toSectionId) return $this->jsonError('Invalid target class.');

        $processed = 0;
        $skipped   = 0;
        $errors    = [];

        foreach ($studentIds as $studentId) {
            $studentId = (int) $studentId;
            $student   = $this->studentModel->getStudentData($studentId);
            if (! $student) { $skipped++; continue; }

            $fromClassId   = (int) $student['class_id'];
            $fromSectionId = (int) $student['section_id'];

            // Skip if already in target class+section
            if ($fromClassId === $toClassId && $fromSectionId === $toSectionId) {
                $skipped++;
                continue;
            }

            // ── 1. Update student's class ─────────────────────────────────────
            $this->studentModel->updateStudentData($studentId, [
                'prev_classid'    => $fromClassId,
                'prev_section_id' => $fromSectionId,
                'class_id'        => $toClassId,
                'section_id'      => $toSectionId,
            ]);

            // ── 2. Log to promotion history ───────────────────────────────────
            $this->promotionModel->insert([
                'student_id'      => $studentId,
                'session_id'      => $sessionId,
                'action_type'     => $actionType,
                'from_class_id'   => $fromClassId,
                'from_section_id' => $fromSectionId,
                'to_class_id'     => $toClassId,
                'to_section_id'   => $toSectionId,
                'promoted_by'     => 1,
                'remarks'         => $remarks,
                'promoted_at'     => date('Y-m-d H:i:s'),
            ]);

            // ── 3. Optionally update fee structure for new class ──────────────
            if ($updateFees) {
                $newFeeStructure = $this->feeStructureModel->getActiveFeeStructureForClass($toClassId);

                if (! empty($newFeeStructure)) {
                    $this->feeModel->deleteByStudentId($studentId);

                    $feeRows = [];
                    foreach ($newFeeStructure as $fs) {
                        $feeRows[] = [
                            'student_id'   => $studentId,
                            'fee_structid' => $fs['fee_structid'],
                            'fee_type_id'  => $fs['fee_type_id'],
                            'disc_type_id' => null,
                            'standard_fee' => (int) $fs['fee_structamt'],
                            'discount_amt' => 0,
                            'actual_fee'   => (int) $fs['fee_structamt'],
                        ];
                    }
                    $this->feeModel->insertFeeRows($feeRows);
                }
            }

            $processed++;
        }

        $label   = $actionType === 'promote' ? 'Promoted' : 'Demoted';
        $message = "{$label} {$processed} student(s) successfully.";
        if ($skipped > 0) $message .= " ({$skipped} skipped — already in target class)";

        return $this->response->setJSON([
            'status'    => true,
            'message'   => $message,
            'processed' => $processed,
            'skipped'   => $skipped,
        ]);
    }

    // ── Undo last promotion for a student ─────────────────────────────────────
    public function UndoPromotion(int $studentId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $student = $this->studentModel->getStudentData($studentId);
        if (! $student) return $this->jsonError('Student not found.');

        // Get latest promotion record
        $last = $this->promotionModel
            ->where('student_id', $studentId)
            ->orderBy('promoted_at', 'DESC')
            ->first();

        if (! $last) return $this->jsonError('No promotion history found for this student.');

        // Restore previous class
        $this->studentModel->updateStudentData($studentId, [
            'class_id'        => $last['from_class_id'],
            'section_id'      => $last['from_section_id'],
            'prev_classid'    => null,
            'prev_section_id' => null,
        ]);

        // Delete the promotion record
        $this->promotionModel->delete($last['promotion_id']);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Promotion reversed. Student moved back to ' .
                         ($this->classModel->getClassAndSectionOnbaseIds(
                             (int) $last['from_class_id'],
                             (int) $last['from_section_id']
                         ) ?? 'previous class'),
        ]);
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}