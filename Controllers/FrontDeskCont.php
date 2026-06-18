<?php

namespace App\Controllers;

use App\Models\FrontDeskModel;
use App\Models\studentModel;
use App\Models\schoolRegModel;
use App\Services\AuditLogger;

/**
 * FrontDeskCont — Front Desk Module Controller
 *
 * Handles:
 *   Visitor Register    →  mws-visitor-register
 *   Complaint Register  →  mws-complaint-register
 *   Applications/Forms  →  mws-applications-forms
 *   Daily Gate Log      →  mws-gate-log
 *
 * Routes (add to app/Config/Routes.php):
 *
 *   // Visitor Register
 *   $routes->group('mws-visitor-register', function ($routes) {
 *       $routes->get('/',              'FrontDeskCont::ManageVisitors');
 *       $routes->get('get',            'FrontDeskCont::GetVisitors');
 *       $routes->post('save',          'FrontDeskCont::SaveVisitor');
 *       $routes->post('checkout',      'FrontDeskCont::CheckOutVisitor');
 *       $routes->post('delete',        'FrontDeskCont::DeleteVisitor');
 *       $routes->get('stats',          'FrontDeskCont::VisitorStats');
 *   });
 *
 *   // Complaint Register
 *   $routes->group('mws-complaint-register', function ($routes) {
 *       $routes->get('/',              'FrontDeskCont::ManageComplaints');
 *       $routes->get('get',            'FrontDeskCont::GetComplaints');
 *       $routes->post('save',          'FrontDeskCont::SaveComplaint');
 *       $routes->post('resolve',       'FrontDeskCont::ResolveComplaint');
 *       $routes->post('update-status', 'FrontDeskCont::UpdateComplaintStatus');
 *       $routes->post('delete',        'FrontDeskCont::DeleteComplaint');
 *   });
 *
 *   // Applications & Forms
 *   $routes->group('mws-applications-forms', function ($routes) {
 *       $routes->get('/',              'FrontDeskCont::ManageApplications');
 *       $routes->get('get',            'FrontDeskCont::GetApplications');
 *       $routes->post('save',          'FrontDeskCont::SaveApplication');
 *       $routes->post('update-status', 'FrontDeskCont::UpdateApplicationStatus');
 *       $routes->post('delete',        'FrontDeskCont::DeleteApplication');
 *   });
 *
 *   // Gate Log
 *   $routes->group('mws-gate-log', function ($routes) {
 *       $routes->get('/',              'FrontDeskCont::ManageGateLog');
 *       $routes->get('get',            'FrontDeskCont::GetGateLog');
 *       $routes->post('save',          'FrontDeskCont::SaveGateEntry');
 *       $routes->post('exit',          'FrontDeskCont::MarkGateExit');
 *       $routes->post('delete',        'FrontDeskCont::DeleteGateEntry');
 *       $routes->get('stats',          'FrontDeskCont::GateStats');
 *   });
 *
 * File: app/Controllers/FrontDeskCont.php
 */
class FrontDeskCont extends BaseController
{
    protected FrontDeskModel $fdModel;
    protected studentModel   $studentModel;
    protected schoolRegModel $schoolModel;

    public function __construct()
    {
        $this->fdModel      = new FrontDeskModel();
        $this->studentModel = new studentModel();
        $this->schoolModel  = new schoolRegModel();
    }

    // =========================================================================
    //  VISITOR REGISTER
    // =========================================================================

    public function ManageVisitors()
    {
        return view('front_desk/manage_visitor_register', [
            'title' => 'Visitor Register',
            'today' => date('Y-m-d'),
        ]);
    }

    public function GetVisitors()
    {
        $this->response->setContentType('application/json');

        $date   = $this->request->getGet('date')   ?? date('Y-m-d');
        $status = $this->request->getGet('status') ?? '';
        $search = trim($this->request->getGet('search') ?? '');

        $rows = $this->fdModel->getVisitors($date, $status, $search);
        $stats = $this->fdModel->getVisitorStats($date);

        return $this->response->setJSON([
            'status' => true,
            'data'   => $rows,
            'stats'  => $stats,
        ]);
    }

    public function SaveVisitor()
    {
        $this->response->setContentType('application/json');

        $id   = (int) ($this->request->getPost('visitor_id') ?? 0);
        $name = trim($this->request->getPost('visitor_name') ?? '');

        if (empty($name)) return $this->jsonError('Visitor name is required.');

        $checkIn = trim($this->request->getPost('check_in') ?? '') ?: date('H:i:s');

        $data = [
            'visit_date'    => $this->request->getPost('visit_date')    ?? date('Y-m-d'),
            'visitor_name'  => $name,
            'visitor_cnic'  => trim($this->request->getPost('visitor_cnic')  ?? '') ?: null,
            'visitor_phone' => trim($this->request->getPost('visitor_phone') ?? '') ?: null,
            'visitor_type'  => $this->request->getPost('visitor_type')  ?? 'Other',
            'purpose'       => trim($this->request->getPost('purpose')  ?? ''),
            'whom_to_meet'  => trim($this->request->getPost('whom_to_meet') ?? '') ?: null,
            'student_id'    => ((int) ($this->request->getPost('student_id') ?? 0)) ?: null,
            'check_in'      => $checkIn,
            'check_out'     => trim($this->request->getPost('check_out') ?? '') ?: null,
            'id_card_type'  => $this->request->getPost('id_card_type') ?? 'CNIC',
            'vehicle_num'   => trim($this->request->getPost('vehicle_num')   ?? '') ?: null,
            'items_brought' => trim($this->request->getPost('items_brought') ?? '') ?: null,
            'items_taken'   => trim($this->request->getPost('items_taken')   ?? '') ?: null,
            'remarks'       => trim($this->request->getPost('remarks')       ?? '') ?: null,
            'badge_issued'  => (int) ($this->request->getPost('badge_issued') ?? 0),
            'badge_num'     => trim($this->request->getPost('badge_num')  ?? '') ?: null,
            'status'        => $this->request->getPost('status') ?? 'Checked In',
        ];

        $resultId = $this->fdModel->saveVisitor($data, $id);
        $message  = $id ? 'Visitor record updated.' : 'Visitor checked in.';

        AuditLogger::log('FrontDesk', $id ? 'visitor_updated' : 'visitor_added',
            (int) $resultId, $name, $message);

        return $this->response->setJSON([
            'status'     => true,
            'message'    => $message,
            'visitor_id' => $resultId,
        ]);
    }

    public function CheckOutVisitor()
    {
        $this->response->setContentType('application/json');

        $id       = (int) ($this->request->getPost('visitor_id') ?? 0);
        $checkOut = trim($this->request->getPost('check_out') ?? '') ?: date('H:i:s');

        if (! $id) return $this->jsonError('Visitor ID required.');

        $this->fdModel->checkOutVisitor($id, $checkOut);

        AuditLogger::log('FrontDesk', 'visitor_checked_out', $id, null,
            "Visitor #{$id} checked out at {$checkOut}");

        return $this->response->setJSON(['status' => true, 'message' => 'Visitor checked out.']);
    }

    public function DeleteVisitor()
    {
        $this->response->setContentType('application/json');

        $id = (int) ($this->request->getPost('visitor_id') ?? 0);
        if (! $id) return $this->jsonError('Visitor ID required.');

        $this->fdModel->deleteVisitor($id);
        return $this->response->setJSON(['status' => true, 'message' => 'Visitor record deleted.']);
    }

    public function VisitorStats()
    {
        $this->response->setContentType('application/json');
        $date  = $this->request->getGet('date') ?? date('Y-m-d');
        $stats = $this->fdModel->getVisitorStats($date);
        return $this->response->setJSON(['status' => true, 'stats' => $stats]);
    }


    public function GetVisitor()
    {
        $this->response->setContentType('application/json');
        $id  = (int) ($this->request->getGet('id') ?? 0);
        if (! $id) return $this->response->setJSON(['status' => false, 'message' => 'ID required.']);
        $row = $this->fdModel->getVisitor($id);
        if (! $row) return $this->response->setJSON(['status' => false, 'message' => 'Record not found.']);
        return $this->response->setJSON(['status' => true, 'data' => $row]);
    }

    // =========================================================================
    //  COMPLAINT REGISTER
    // =========================================================================

    public function ManageComplaints()
    {
        return view('front_desk/manage_complaint_register', [
            'title' => 'Complaint Register',
            'stats' => $this->fdModel->getComplaintStats(),
        ]);
    }

    public function GetComplaints()
    {
        $this->response->setContentType('application/json');

        $filters = [
            'status'    => $this->request->getGet('status')    ?? '',
            'category'  => $this->request->getGet('category')  ?? '',
            'priority'  => $this->request->getGet('priority')  ?? '',
            'date_from' => $this->request->getGet('date_from') ?? '',
            'date_to'   => $this->request->getGet('date_to')   ?? '',
            'search'    => trim($this->request->getGet('search') ?? ''),
        ];

        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->fdModel->getComplaints($filters),
            'stats'  => $this->fdModel->getComplaintStats(),
        ]);
    }

    public function SaveComplaint()
    {
        $this->response->setContentType('application/json');

        $id      = (int) ($this->request->getPost('complaint_id') ?? 0);
        $subject = trim($this->request->getPost('subject') ?? '');
        $name    = trim($this->request->getPost('complainant_name') ?? '');
        $desc    = trim($this->request->getPost('description') ?? '');

        if (empty($name))    return $this->jsonError('Complainant name is required.');
        if (empty($subject)) return $this->jsonError('Subject is required.');
        if (empty($desc))    return $this->jsonError('Description is required.');

        $data = [
            'complaint_date'    => $this->request->getPost('complaint_date')    ?? date('Y-m-d'),
            'complainant_name'  => $name,
            'complainant_phone' => trim($this->request->getPost('complainant_phone') ?? '') ?: null,
            'complainant_type'  => $this->request->getPost('complainant_type')  ?? 'Parent',
            'student_id'        => ((int) ($this->request->getPost('student_id') ?? 0)) ?: null,
            'against_whom'      => trim($this->request->getPost('against_whom') ?? '') ?: null,
            'category'          => $this->request->getPost('category')          ?? 'Other',
            'subject'           => $subject,
            'description'       => $desc,
            'priority'          => $this->request->getPost('priority')          ?? 'Medium',
            'follow_up_date'    => $this->request->getPost('follow_up_date')    ?: null,
            'status'            => $this->request->getPost('status')            ?? 'Open',
            'remarks'           => trim($this->request->getPost('remarks') ?? '') ?: null,
        ];

        $resultId = $this->fdModel->saveComplaint($data, $id);
        $message  = $id ? 'Complaint updated.' : 'Complaint registered.';
        $ref      = $id ? "CMP-#{$id}" : $this->fdModel->getComplaint((int) $resultId)['complaint_num'] ?? '';

        AuditLogger::log('FrontDesk', $id ? 'complaint_updated' : 'complaint_registered',
            (int) $resultId, $ref, "{$name}: {$subject}");

        return $this->response->setJSON([
            'status'       => true,
            'message'      => $message,
            'complaint_id' => $resultId,
        ]);
    }

    public function ResolveComplaint()
    {
        $this->response->setContentType('application/json');

        $id           = (int) ($this->request->getPost('complaint_id') ?? 0);
        $actionTaken  = trim($this->request->getPost('action_taken') ?? '');
        $userId       = (int) session()->get('user_id');


        if (! $id)          return $this->jsonError('Complaint ID required.');
        if (empty($actionTaken)) return $this->jsonError('Action taken is required.');

        $this->fdModel->resolveComplaint($id, $actionTaken, $userId);

        AuditLogger::log('FrontDesk', 'complaint_resolved', $id, null,
            "Resolved by user #{$userId}: {$actionTaken}");

        return $this->response->setJSON(['status' => true, 'message' => 'Complaint marked as resolved.']);
    }

    public function UpdateComplaintStatus()
    {
        $this->response->setContentType('application/json');

        $id     = (int) ($this->request->getPost('complaint_id') ?? 0);
        $status = trim($this->request->getPost('status') ?? '');
        $valid  = ['Open','In Progress','Resolved','Closed','Dismissed'];

        if (! $id)                      return $this->jsonError('Complaint ID required.');
        if (! in_array($status, $valid)) return $this->jsonError('Invalid status.');

        $this->fdModel->saveComplaint(['status' => $status], $id);
        return $this->response->setJSON(['status' => true, 'message' => "Status changed to {$status}."]);
    }

    public function DeleteComplaint()
    {
        $this->response->setContentType('application/json');
        $id = (int) ($this->request->getPost('complaint_id') ?? 0);
        if (! $id) return $this->jsonError('Complaint ID required.');
        $this->fdModel->deleteComplaint($id);
        return $this->response->setJSON(['status' => true, 'message' => 'Complaint deleted.']);
    }


    public function GetComplaint()
    {
        $this->response->setContentType('application/json');
        $id  = (int) ($this->request->getGet('id') ?? 0);
        if (! $id) return $this->response->setJSON(['status' => false, 'message' => 'ID required.']);
        $row = $this->fdModel->getComplaint($id);
        if (! $row) return $this->response->setJSON(['status' => false, 'message' => 'Record not found.']);
        return $this->response->setJSON(['status' => true, 'data' => $row]);
    }

    // =========================================================================
    //  APPLICATIONS & FORMS
    // =========================================================================

    public function ManageApplications()
    {
        return view('front_desk/manage_applications_forms', [
            'title' => 'Applications & Forms',
        ]);
    }

    public function GetApplications()
    {
        $this->response->setContentType('application/json');

        $filters = [
            'status'    => $this->request->getGet('status')    ?? '',
            'form_type' => $this->request->getGet('form_type') ?? '',
            'date_from' => $this->request->getGet('date_from') ?? '',
            'date_to'   => $this->request->getGet('date_to')   ?? '',
            'search'    => trim($this->request->getGet('search') ?? ''),
        ];

        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->fdModel->getApplications($filters),
        ]);
    }

    public function SaveApplication()
    {
        $this->response->setContentType('application/json');

        $id   = (int) ($this->request->getPost('application_id') ?? 0);
        $name = trim($this->request->getPost('applicant_name') ?? '');

        if (empty($name)) return $this->jsonError('Applicant name is required.');

        $formType   = $this->request->getPost('form_type') ?? 'Admission Form';
        $customName = trim($this->request->getPost('custom_form_name') ?? '') ?: null;
        if ($formType !== 'Custom') $customName = null;

        $data = [
            'app_date'          => $this->request->getPost('app_date')          ?? date('Y-m-d'),
            'applicant_name'    => $name,
            'applicant_phone'   => trim($this->request->getPost('applicant_phone')  ?? '') ?: null,
            'applicant_email'   => trim($this->request->getPost('applicant_email')  ?? '') ?: null,
            'applicant_type'    => $this->request->getPost('applicant_type')    ?? 'New Student',
            'student_id'        => ((int) ($this->request->getPost('student_id') ?? 0)) ?: null,
            'form_type'         => $formType,
            'custom_form_name'  => $customName,
            'description'       => trim($this->request->getPost('description') ?? '') ?: null,
            'documents_submitted'=> trim($this->request->getPost('documents_submitted') ?? '') ?: null,
            'fee_charged'       => (float) ($this->request->getPost('fee_charged') ?? 0),
            'fee_paid'          => (int) ($this->request->getPost('fee_paid') ?? 0),
            'delivery_date'     => $this->request->getPost('delivery_date') ?: null,
            'remarks'           => trim($this->request->getPost('remarks') ?? '') ?: null,
            'status'            => $this->request->getPost('status') ?? 'Received',
        ];

        $resultId = $this->fdModel->saveApplication($data, $id);
        $message  = $id ? 'Application updated.' : 'Application received.';
        $ref      = $id ? "APP-#{$id}" : $this->fdModel->getApplication((int) $resultId)['app_num'] ?? '';

        AuditLogger::log('FrontDesk', $id ? 'application_updated' : 'application_received',
            (int) $resultId, $ref, "{$name} — {$formType}");

        return $this->response->setJSON([
            'status'         => true,
            'message'        => $message,
            'application_id' => $resultId,
        ]);
    }

    public function UpdateApplicationStatus()
    {
        $this->response->setContentType('application/json');

        $id     = (int) ($this->request->getPost('application_id') ?? 0);
        $status = trim($this->request->getPost('status') ?? '');
        $userId = (int) session()->get('user_id');
        $valid  = ['Received','Under Review','Approved','Ready','Collected','Rejected','Cancelled'];

        if (! $id)                      return $this->jsonError('Application ID required.');
        if (! in_array($status, $valid)) return $this->jsonError('Invalid status.');

        $this->fdModel->updateApplicationStatus($id, $status, $userId);

        AuditLogger::log('FrontDesk', 'application_status_updated', $id, null,
            "Status → {$status} by user #{$userId}");

        return $this->response->setJSON(['status' => true, 'message' => "Status changed to {$status}."]);
    }

    public function DeleteApplication()
    {
        $this->response->setContentType('application/json');
        $id = (int) ($this->request->getPost('application_id') ?? 0);
        if (! $id) return $this->jsonError('Application ID required.');
        $this->fdModel->deleteApplication($id);
        return $this->response->setJSON(['status' => true, 'message' => 'Application deleted.']);
    }


    public function GetApplication()
    {
        $this->response->setContentType('application/json');
        $id  = (int) ($this->request->getGet('id') ?? 0);
        if (! $id) return $this->response->setJSON(['status' => false, 'message' => 'ID required.']);
        $row = $this->fdModel->getApplication($id);
        if (! $row) return $this->response->setJSON(['status' => false, 'message' => 'Record not found.']);
        return $this->response->setJSON(['status' => true, 'data' => $row]);
    }

    // =========================================================================
    //  GATE LOG
    // =========================================================================

    public function ManageGateLog()
    {
        return view('front_desk/manage_gate_log', [
            'title' => 'Daily Gate Log',
            'today' => date('Y-m-d'),
        ]);
    }

    public function GetGateLog()
    {
        $this->response->setContentType('application/json');

        $date       = $this->request->getGet('date')        ?? date('Y-m-d');
        $personType = $this->request->getGet('person_type') ?? '';
        $search     = trim($this->request->getGet('search') ?? '');

        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->fdModel->getGateLog($date, $personType, $search),
            'stats'  => $this->fdModel->getGateStats($date),
        ]);
    }

    public function SaveGateEntry()
    {
        $this->response->setContentType('application/json');

        $id   = (int) ($this->request->getPost('log_id') ?? 0);
        $name = trim($this->request->getPost('person_name') ?? '');

        if (empty($name)) return $this->jsonError('Person name is required.');

        $data = [
            'log_date'    => $this->request->getPost('log_date')    ?? date('Y-m-d'),
            'person_type' => $this->request->getPost('person_type') ?? 'Visitor',
            'person_name' => $name,
            'person_ref'  => trim($this->request->getPost('person_ref')  ?? '') ?: null,
            'student_id'  => ((int) ($this->request->getPost('student_id') ?? 0)) ?: null,
            'staff_id'    => ((int) ($this->request->getPost('staff_id')   ?? 0)) ?: null,
            'entry_time'  => trim($this->request->getPost('entry_time') ?? '') ?: date('H:i:s'),
            'exit_time'   => trim($this->request->getPost('exit_time')  ?? '') ?: null,
            'entry_point' => $this->request->getPost('entry_point') ?? 'Main Gate',
            'reason'      => trim($this->request->getPost('reason')    ?? '') ?: null,
            'vehicle_num' => trim($this->request->getPost('vehicle_num') ?? '') ?: null,
            'remarks'     => trim($this->request->getPost('remarks')   ?? '') ?: null,
        ];

        $resultId = $this->fdModel->saveGateEntry($data, $id);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Gate entry updated.' : 'Entry logged.',
            'log_id'  => $resultId,
        ]);
    }

    public function MarkGateExit()
    {
        $this->response->setContentType('application/json');

        $id       = (int) ($this->request->getPost('log_id') ?? 0);
        $exitTime = trim($this->request->getPost('exit_time') ?? '') ?: date('H:i:s');

        if (! $id) return $this->jsonError('Log ID required.');

        $this->fdModel->markGateExit($id, $exitTime);
        return $this->response->setJSON(['status' => true, 'message' => 'Exit time recorded.']);
    }

    public function DeleteGateEntry()
    {
        $this->response->setContentType('application/json');
        $id = (int) ($this->request->getPost('log_id') ?? 0);
        if (! $id) return $this->jsonError('Log ID required.');
        $this->fdModel->deleteGateEntry($id);
        return $this->response->setJSON(['status' => true, 'message' => 'Entry deleted.']);
    }

    public function GateStats()
    {
        $this->response->setContentType('application/json');
        $date  = $this->request->getGet('date') ?? date('Y-m-d');
        $stats = $this->fdModel->getGateStats($date);
        return $this->response->setJSON(['status' => true, 'stats' => $stats]);
    }


    public function GetGateEntry()
    {
        $this->response->setContentType('application/json');
        $id  = (int) ($this->request->getGet('id') ?? 0);
        if (! $id) return $this->response->setJSON(['status' => false, 'message' => 'ID required.']);
        $row = $this->fdModel->getGateEntry($id);
        if (! $row) return $this->response->setJSON(['status' => false, 'message' => 'Record not found.']);
        return $this->response->setJSON(['status' => true, 'data' => $row]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}