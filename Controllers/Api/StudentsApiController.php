<?php

namespace App\Controllers\Api;

use App\Models\studentModel;
use App\Models\classesModel;

/**
 * StudentsApiController — REST endpoint for student data.
 *
 * Required scope: students:read
 *
 * Endpoints:
 *   GET  api/v1/students                → list (paginated, filterable)
 *   GET  api/v1/students/{id}           → single student record
 *
 * Query parameters (list):
 *   page         int     Page number (default 1)
 *   per_page     int     Records per page (default 25, max 100)
 *   class_id     int     Filter by class
 *   section_id   int     Filter by section
 *   status       int     1 = active, 0 = inactive (default 1)
 *   search       string  Partial match on student_name, reg_num, father_name
 *
 * Response shape (list):
 *   {
 *     "success": true,
 *     "data": [ { ...student } ],
 *     "meta": { "total": 120, "page": 1, "per_page": 25, ... }
 *   }
 *
 * File: app/Controllers/Api/StudentsApiController.php
 */
class StudentsApiController extends BaseApiController
{
    protected studentModel $studentModel;
    protected classesModel $classModel;

    public function __construct()
    {
        $this->studentModel = new studentModel();
        $this->classModel   = new classesModel();
    }

    // ── GET /api/v1/students ──────────────────────────────────────────────────

    public function index()
    {
        [$limit, $offset, $page] = $this->paginate();

        $classId   = (int) ($this->request->getGet('class_id')   ?? 0);
        $sectionId = (int) ($this->request->getGet('section_id') ?? 0);
        $status    = $this->request->getGet('status') !== null
                        ? (int) $this->request->getGet('status') : 1;
        $search    = trim($this->request->getGet('search') ?? '');

        // Build query — TenantModel auto-applies tenant_id via scope
        $query = $this->studentModel->withTenantScope();

        if ($status !== -1) {
            $query->where('st_status', $status);
        }
        if ($classId)   $query->where('class_id',   $classId);
        if ($sectionId) $query->where('section_id', $sectionId);

        if ($search) {
            $s = $this->studentModel->db->escapeLikeString($search);
            $query->groupStart()
                  ->like('student_name', $s)
                  ->orLike('reg_num',    $s)
                  ->orLike('father_name',$s)
                  ->groupEnd();
        }

        $total   = $query->countAllResults(false);
        $rows    = $query->orderBy('student_name', 'ASC')
                         ->limit($limit, $offset)
                         ->findAll();

        return $this->ok(
            array_map([$this, 'formatStudent'], $rows),
            $this->paginationMeta($total, $page, $limit)
        );
    }

    // ── GET /api/v1/students/{id} ─────────────────────────────────────────────

    public function show(int $id)
    {
        $student = $this->studentModel
            ->where('student_id', $id)
            ->first();   // TenantModel scope auto-applies

        if (! $student) {
            return $this->notFound("Student #{$id} not found.");
        }

        // Load class/section name, fee structure
        $student['class_label'] = $this->classModel->getClassAndSectionOnbaseIds(
            (int) $student['class_id'],
            (int) $student['section_id']
        ) ?? null;

        // Load fee assignment
        $feeRows = $this->studentModel->db->table('student_fee_system sfs')
            ->select('sfs.standard_fee, sfs.discount_amt, sfs.actual_fee, ft.ftype_name')
            ->join('fee_type ft', 'ft.fee_type_id = sfs.fee_type_id', 'left')
            ->where('sfs.student_id', $id)
            ->where('sfs.tenant_id',  $this->tenantId())
            ->get()->getResultArray();

        $student['fee_structure'] = $feeRows;

        return $this->ok($this->formatStudent($student, true));
    }

    // ── Format helper (controls exactly which fields are exposed) ─────────────

    /**
     * @param bool $detail  true = include extra fields for single-record view
     */
    private function formatStudent(array $s, bool $detail = false): array
    {
        $base = [
            'student_id'   => (int) $s['student_id'],
            'reg_num'      => $s['reg_num'],
            'student_name' => $s['student_name'],
            'father_name'  => $s['father_name'],
            'gender_id'    => (int) ($s['gender_id'] ?? 0),
            'date_birth'   => $s['date_birth'],
            'class_id'     => (int) $s['class_id'],
            'section_id'   => (int) $s['section_id'],
            'class_label'  => $s['class_label'] ?? null,
            'st_status'    => (int) $s['st_status'],
            'session_id'   => (int) ($s['session_id'] ?? 0),
            'admisn_date'  => $s['admisn_date'],
        ];

        if ($detail) {
            $base['roll_num']      = $s['roll_num'];
            $base['whatsapp_num']  = $s['whatsapp_num'];
            $base['fath_num']      = $s['fath_num'];
            $base['mother_name']   = $s['mother_name'];
            $base['st_address']    = $s['st_address'];
            $base['prev_school']   = $s['prev_school'];
            $base['disch_date']    = $s['disch_date']   ?? null;
            $base['disch_reason']  = $s['disch_reason'] ?? null;
            $base['fee_structure'] = $s['fee_structure'] ?? [];
            $base['created_at']    = $s['created_at'];
            $base['updated_at']    = $s['updated_at'];

            // Never expose: b_form, fath_cnic, moth_cnic, guard_cnic, st_documents
        }

        return $base;
    }
}