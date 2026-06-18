<?php

namespace App\Controllers;

/**
 * SettingCont — Settings page dispatcher
 *
 * Phase 5 addition:
 *   Manage_Campuses() — new method, renders the campus management page.
 *   All existing methods are untouched.
 *
 * File: app/Controllers/SettingCont.php
 */
class SettingCont extends BaseController
{
    public function index()
    {
        return view('dashboard/index', ['title' => 'Dashboard']);
    }

    // ── School Registration ───────────────────────────────────────────────────

    public function SchoolRegistration()
    {
        $schlRegModel  = model('App\Models\schoolRegModel');
        $cityModel     = model('App\Models\cityNamesModel');
        $academicModel = model('App\Models\academicSessionModel');
        $bankModel     = model('App\Models\bankModel');
        $FineTypeModel = model('App\Models\feeFineTypeModel');

        return view('settings/school_registration', [
            'title'       => 'School Registration',
            'mainQuery'   => $schlRegModel->getSchoolRegistrations(),
            'cities'      => $cityModel->getCityNames(),
            'academicSess'=> $academicModel->getAcademicSessions(),
            'bankNames'   => $bankModel->getBanksDetails(),
            'feeFineTypes'=> $FineTypeModel->getFeeFineTypes(),
        ]);
    }

    // ── City ─────────────────────────────────────────────────────────────────

    public function Manage_city()
    {
        return view('settings/gen_settings/add_city', ['title' => 'Manage Cities']);
    }

    // ── Financial Year ────────────────────────────────────────────────────────

    public function Manage_FinancialYear()
    {
        return view('settings/manage_financialyear', ['title' => 'Manage Financial Year']);
    }

    // ── Academic Session ──────────────────────────────────────────────────────

    public function Manage_AcademicSession()
    {
        return view('settings/manage_academicsession', ['title' => 'Manage Academic Session']);
    }

    // ── Campuses (Phase 5) ────────────────────────────────────────────────────

    /**
     * Render the campus management page.
     * Actual CRUD AJAX endpoints are in CampusCont.
     */
    public function Manage_Campuses()
    {
        $campusModel = model('App\Models\CampusModel');

        return view('settings/manage_campuses', [
            'title'    => 'Manage Campuses',
            'campuses' => $campusModel->getAllCampuses(),
        ]);
    }
}