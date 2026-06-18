<?php

namespace App\Controllers;

use App\Models\CampusModel;
use App\Services\AuditLogger;

/**
 * CampusCont — Campus Management (Phase 5)
 *
 * Full CRUD for school campuses under the Settings menu.
 * Designed for franchise / multi-campus networks where each campus
 * is a separate physical location under a single tenant.
 *
 * Routes to add in Routes.php:
 *
 *   $routes->group('mws-manage-campuses', function ($routes) {
 *       $routes->get('/',               'CampusCont::Manage');
 *       $routes->get('get',             'CampusCont::GetCampuses');
 *       $routes->post('save',           'CampusCont::SaveCampus');
 *       $routes->post('delete',         'CampusCont::DeleteCampus');
 *       $routes->post('toggle-status',  'CampusCont::ToggleStatus');
 *   });
 *
 * File: app/Controllers/CampusCont.php
 */
class CampusCont extends BaseController
{
    protected CampusModel $campusModel;

    public function __construct()
    {
        $this->campusModel = new CampusModel();
    }

    // =========================================================================
    //  VIEW
    // =========================================================================

    public function Manage()
    {
        return view('settings/manage_campuses', [
            'title'    => 'Manage Campuses',
            'campuses' => $this->campusModel->getAllCampuses(),
        ]);
    }

    // =========================================================================
    //  AJAX — READ
    // =========================================================================

    public function GetCampuses()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $campuses = $this->campusModel->getAllCampuses();
        $data     = [];
        $serial   = 1;

        foreach ($campuses as $c) {
            $data[] = [
                'Serial_Num'   => $serial++,
                'campus_id'    => $c['campus_id'],
                'campus_name'  => esc($c['campus_name']),
                'campus_code'  => esc($c['campus_code']),
                'campus_addr'  => esc($c['campus_addr']  ?? '—'),
                'campus_phone' => esc($c['campus_phone'] ?? '—'),
                'campus_email' => esc($c['campus_email'] ?? '—'),
                'is_main'      => (int) $c['is_main'],
                'is_active'    => (int) $c['is_active'],
            ];
        }

        return $this->response->setJSON(['status' => true, 'data' => $data]);
    }

    // =========================================================================
    //  AJAX — CREATE / UPDATE
    // =========================================================================

    public function SaveCampus()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id   = (int) ($this->request->getPost('campus_id') ?? 0);
        $name = trim($this->request->getPost('campus_name') ?? '');
        $code = strtoupper(trim($this->request->getPost('campus_code') ?? ''));

        // ── Validation ────────────────────────────────────────────────────────
        if (empty($name)) return $this->jsonError('Campus name is required.');
        if (empty($code)) return $this->jsonError('Campus code is required.');
        if (strlen($code) > 10) return $this->jsonError('Campus code must be 10 characters or less.');

        // Duplicate check
        if ($this->campusModel->nameOrCodeExists($name, $code, $id)) {
            return $this->jsonError('A campus with this name or code already exists.');
        }

        $data = [
            'campus_name'  => $name,
            'campus_code'  => $code,
            'campus_addr'  => trim($this->request->getPost('campus_addr')  ?? ''),
            'campus_phone' => trim($this->request->getPost('campus_phone') ?? ''),
            'campus_email' => trim($this->request->getPost('campus_email') ?? ''),
            'is_active'    => 1,
        ];

        if ($id > 0) {
            // Cannot rename the main campus code
            $existing = $this->campusModel->getCampusById($id);
            if ($existing && (int) $existing['is_main'] === 1) {
                $data['campus_code'] = $existing['campus_code']; // lock code for main
            }

            $this->campusModel->updateCampus($id, $data);
            $message = 'Campus updated successfully.';
            AuditLogger::log('Settings', 'campus_updated', $id, $name);
        } else {
            // Only the very first campus can be set as main via this form
            $data['is_main'] = ($this->campusModel->getCampusCount() === 0) ? 1 : 0;
            $newId = $this->campusModel->insertCampus($data);
            $id    = (int) $newId;
            $message = 'Campus added successfully.';
            AuditLogger::log('Settings', 'campus_created', $id, $name);
        }

        return $this->response->setJSON([
            'status'    => true,
            'message'   => $message,
            'campus_id' => $id,
        ]);
    }

    // =========================================================================
    //  AJAX — DEACTIVATE (soft delete)
    // =========================================================================

    public function DeleteCampus()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) ($this->request->getPost('campus_id') ?? 0);
        if (! $id) return $this->jsonError('Invalid campus.');

        $campus = $this->campusModel->getCampusById($id);
        if (! $campus) return $this->jsonError('Campus not found.');

        if ((int) $campus['is_main'] === 1) {
            return $this->jsonError('The main campus cannot be deleted. Set another campus as main first.');
        }

        $this->campusModel->deleteCampus($id);
        AuditLogger::log('Settings', 'campus_deactivated', $id, $campus['campus_name']);

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Campus '{$campus['campus_name']}' has been deactivated.",
        ]);
    }

    // =========================================================================
    //  AJAX — TOGGLE STATUS
    // =========================================================================

    public function ToggleStatus()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id = (int) ($this->request->getPost('campus_id') ?? 0);
        if (! $id) return $this->jsonError('Invalid campus.');

        $newStatus = $this->campusModel->toggleStatus($id);
        $label     = $newStatus ? 'activated' : 'deactivated';

        AuditLogger::log('Settings', "campus_{$label}", $id);

        return $this->response->setJSON([
            'status'     => true,
            'is_active'  => $newStatus,
            'message'    => "Campus {$label} successfully.",
        ]);
    }

    // =========================================================================
    //  HELPERS
    // =========================================================================

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}