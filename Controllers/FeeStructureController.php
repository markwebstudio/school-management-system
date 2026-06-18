<?php

namespace App\Controllers;

use App\Models\feeStructureModel;
use App\Models\classesModel;

class FeeStructureController extends BaseController
{
    protected feeStructureModel $feeStructureModel;
    protected classesModel      $classModel;

    public function __construct()
    {
        $this->feeStructureModel = new feeStructureModel();
        $this->classModel        = new classesModel();
    }

    // ─── Views ───────────────────────────────────────────────────────────────────

    /**
     * Render the Manage Fee Structure page.
     */
    public function Manage_FeeStructure()
    {
        return view('fee_mngmnt/settings/manage_feestructure', [
            'title'         => 'Manage Fee Structure',
            'ActiveClasses' => $this->classModel->getActiveClasses(),
        ]);
    }

    // ─── AJAX: Get ────────────────────────────────────────────────────────────────

    /**
     * Return all fee types + existing structure for a given class.
     * GET mws-add-fee-structure/get-feestructure/:id
     */
    public function getFeeStructureClassWise(int $id)
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $records = $this->feeStructureModel->getFeeStructureWithClass($id);

        return $this->response->setJSON([
            'status'  => true,
            'records' => $records,
        ]);
    }

    /**
     * Return a flat list of all fee structures (for the DataTable).
     * GET mws-add-fee-structure/get-all
     */
    public function Get_FeeStructure()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        // Fetch all rows in one query to avoid N+1.
        $rows    = $this->feeStructureModel->getfeeStructures();
        $classes = [];  // local cache so we don't re-query the same class_id twice
        $data    = [];
        $serial  = 1;

        foreach ($rows as $row) {
            $classId = $row['class_id'];

            if (! isset($classes[$classId])) {
                $classes[$classId] = $this->classModel->getClassName($classId);
            }

            $data[] = [
                'Serial_Num'       => $serial++,
                'Class_Name'       => $classes[$classId]['class_name'] ?? '—',
                'Structure_Status' => $row['fee_structstatus'],
                'view_id'          => $row['fee_structid'],
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    // ─── AJAX: Save (Insert / Update) ─────────────────────────────────────────────

    /**
     * Upsert fee structure rows for a class.
     * POST mws-add-fee-structure/add-update-feestructure
     */
    public function Add_FeeStructure()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $classId  = (int) $this->request->getPost('class_id');
        $feeTypes = $this->request->getPost('fee_type_id');
        $amounts  = $this->request->getPost('amount');
        $statuses = $this->request->getPost('status');

        // ── Input validation ───────────────────────────────────────────────────
        if (! $classId) {
            return $this->jsonError('Please select a class.');
        }

        if (empty($feeTypes)) {
            return $this->jsonError('No fee types found.');
        }

        // ── Process each row ───────────────────────────────────────────────────
        foreach ($feeTypes as $key => $feeTypeId) {

            $feeTypeId = (int) $feeTypeId;
            $amount    = trim($amounts[$key] ?? '');

            // Status is sent explicitly as 1 or 0 from JS (not a raw checkbox).
            $status = isset($statuses[$key]) ? (int) $statuses[$key] : 0;

            // Issue 2: active but amount missing.
            if ($status === 1 && $amount === '') {
                return $this->jsonError('Amount is required for every active fee type.');
            }

            // Issue 2: amount entered but row marked inactive.
            if ($status === 0 && $amount !== '') {
                return $this->jsonError('Please tick the checkbox for any fee type with an amount entered.');
            }

            // Check whether a DB row already exists for this class + fee type.
            $existing = $this->feeStructureModel
                ->where('class_id',    $classId)
                ->where('fee_type_id', $feeTypeId)
                ->first();

            if ($existing) {
                // Issue 3: always update existing rows so unchecking persists status = 0.
                $this->feeStructureModel->upsert($classId, $feeTypeId, [
                    'class_id'         => $classId,
                    'fee_type_id'      => $feeTypeId,
                    'fee_structamt'    => $status === 1 ? $amount : '',
                    'fee_structstatus' => $status,
                ]);

            } elseif ($status === 1) {
                // Issue 1: only insert a brand-new row when active + amount present.
                $this->feeStructureModel->upsert($classId, $feeTypeId, [
                    'class_id'         => $classId,
                    'fee_type_id'      => $feeTypeId,
                    'fee_structamt'    => $amount,
                    'fee_structstatus' => 1,
                ]);
            }
            // New inactive rows with no amount are intentionally skipped.
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Fee structure saved successfully.',
        ]);
    }

    // ─── AJAX: Delete ─────────────────────────────────────────────────────────────

    /**
     * Delete a fee structure row.
     * POST mws-add-fee-structure/delete
     */
    public function Delete_FeeStructure()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonError('Invalid request.');
        }

        $id = (int) $this->request->getPost('id');

        if (! $id) {
            return $this->jsonError('Invalid record ID.');
        }

        $deleted = $this->feeStructureModel->deleteFeeStructure($id);

        return $this->response->setJSON([
            'success' => $deleted,
            'message' => $deleted ? 'Deleted successfully.' : 'Delete failed.',
        ]);
    }

    // ─── Private helpers ─────────────────────────────────────────────────────────

    /**
     * Return a standard JSON error response.
     */
    private function jsonError(string $message)
    {
        return $this->response->setJSON([
            'status'  => false,
            'message' => $message,
        ]);
    }
}