<?php
namespace App\Controllers;

use App\Models\HrStaffModel;
use App\Models\HrDepartmentModel;
use App\Models\HrDesignationModel;
use App\Models\HrAttendanceModel;
use App\Models\HrLeaveModel;
use App\Models\HrLeaveTypeModel;
use App\Models\HrPayrollModel;
use App\Models\cityNamesModel;
use App\Models\schoolRegModel;
use App\Services\AuditLogger;
use App\Services\WhatsAppNotificationService;   // ← NEW

class HrCont extends BaseController
{
    protected HrStaffModel       $staffModel;
    protected HrDepartmentModel  $deptModel;
    protected HrDesignationModel $desigModel;
    protected HrAttendanceModel  $attModel;
    protected HrLeaveModel       $leaveModel;
    protected HrLeaveTypeModel   $leaveTypeModel;
    protected HrPayrollModel     $payrollModel;
    protected cityNamesModel     $cityModel;
    protected schoolRegModel     $schoolModel;

    const GENDERS   = ['Male', 'Female', 'Other'];
    const RELIGIONS = ['Islam', 'Christian', 'Hindu', 'Other'];
    const STATUSES  = ['Active', 'Inactive', 'Terminated', 'On Leave'];

    public function __construct()
    {
        $this->staffModel     = new HrStaffModel();
        $this->deptModel      = new HrDepartmentModel();
        $this->desigModel     = new HrDesignationModel();
        $this->attModel       = new HrAttendanceModel();
        $this->leaveModel     = new HrLeaveModel();
        $this->leaveTypeModel = new HrLeaveTypeModel();
        $this->payrollModel   = new HrPayrollModel();
        $this->cityModel      = new cityNamesModel();
        $this->schoolModel    = new schoolRegModel();
    }

    // ══ STAFF ══════════════════════════════════════════════════════════════════

    public function ManageStaff()
    {
        return view('hr_mngmt/manage_staff', [
            'title'        => 'Manage Staff',
            'departments'  => $this->deptModel->getActive(),
            'designations' => $this->desigModel->getActive(),
            'cities'       => $this->cityModel->getCityNames(),
            'nextEmpNum'   => $this->staffModel->getNextEmpNum(),
            'schoolData'   => $this->schoolModel->getSchoolRegistrations(),
            'genders'      => self::GENDERS,
            'religions'    => self::RELIGIONS,
            'statuses'     => self::STATUSES,
        ]);
    }

    public function GetStaffData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        // Accept optional filter params sent by DataTable JS
        $deptId = (int)   ($this->request->getGet('dept_id') ?? 0);
        $status = trim($this->request->getGet('status')      ?? '');

        // Use filtered method if any filter is active, else get all
        if ($deptId || $status) {
            $staff = $this->staffModel->getFilteredStaff($deptId, $status);
        } else {
            $staff = $this->staffModel->getAllStaff();
        }
        $out   = [];
        foreach ($staff as $s) {
            // Avatar
            $pic = $s['profile_pic']
                ? '<img src="' . base_url('public/uploads/staff/' . $s['profile_pic']) . '" class="rounded-circle" width="36" height="36" style="object-fit:cover;border:2px solid #eeeeff;">'
                : '<div style="width:36px;height:36px;border-radius:50%;background:#696cff;color:#fff;display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:800;">'
                  . strtoupper(substr($s['full_name'], 0, 2)) . '</div>';

            // Status badge
            $statusColors = [
                'Active'     => 'success',
                'Inactive'   => 'secondary',
                'Terminated' => 'danger',
                'On Leave'   => 'warning',
            ];
            $badgeColor = $statusColors[$s['status']] ?? 'secondary';

            $out[] = [
                $pic,
                esc($s['emp_num']      ?? '—'),
                esc($s['full_name']),
                esc($s['dept_name']    ?? '—'),
                esc($s['desig_name']   ?? '—'),
                esc($s['phone']        ?? '—'),
                '<span class="badge bg-label-' . $badgeColor . '">' . esc($s['status']) . '</span>',
                $this->actionButtons($s['staff_id']),
            ];
        }
        return $this->response->setJSON(['data' => $out]);
    }

    public function GetNextEmpNum()
    {
        return $this->response->setJSON(['next_id' => $this->staffModel->getNextEmpNum()]);
    }

    public function SaveStaff()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $staffId  = (int)   ($this->request->getPost('staff_id') ?? 0);
        $fullName = trim($this->request->getPost('full_name')      ?? '');
        $cnic     = trim($this->request->getPost('cnic')           ?? '');

        // Validation
        if (empty($fullName))
            return $this->jsonError('Full name is required.');
        if (empty($this->request->getPost('joining_date')))
            return $this->jsonError('Joining date is required.');
        if (! empty($cnic) && $this->staffModel->cnicExists($cnic, $staffId))
            return $this->jsonError('This CNIC is already registered for another staff member.');

        // Auto emp_num if blank
        $empNum = trim($this->request->getPost('emp_num') ?? '');
        if (empty($empNum)) $empNum = $this->staffModel->getNextEmpNum();

        // dept_id and desig_id must be NULL (not 0) when not selected — FK constraint
        $deptId  = (int) ($this->request->getPost('dept_id')  ?? 0);
        $desigId = (int) ($this->request->getPost('desig_id') ?? 0);

        $data = [
            'emp_num'       => $empNum,
            'campus_id'     => (int)  ($this->request->getPost('campus_id') ?? 1),
            'dept_id'       => $deptId  ?: null,   // NULL not 0
            'desig_id'      => $desigId ?: null,   // NULL not 0
            'full_name'     => $fullName,
            'father_name'   => trim($this->request->getPost('father_name')   ?? ''),
            'gender'        => $this->request->getPost('gender')             ?? 'Male',
            'date_birth'    => $this->request->getPost('date_birth')         ?: null,
            'joining_date'  => $this->request->getPost('joining_date')       ?? date('Y-m-d'),
            'cnic'          => $cnic,
            'phone'         => trim($this->request->getPost('phone')         ?? ''),
            'whatsapp_num'  => trim($this->request->getPost('whatsapp_num')  ?? ''),
            'email'         => trim($this->request->getPost('email')         ?? ''),
            'address'       => trim($this->request->getPost('address')       ?? ''),
            'city_id'       => ((int)($this->request->getPost('city_id') ?? 0)) ?: null,
            'religion'      => $this->request->getPost('religion')           ?? 'Islam',
            'qualification' => trim($this->request->getPost('qualification') ?? ''),
            'experience'    => trim($this->request->getPost('experience')    ?? ''),
            'basic_salary'  => (float) ($this->request->getPost('basic_salary') ?? 0),
            'allowances'    => (float) ($this->request->getPost('allowances')   ?? 0),
            'deductions'    => (float) ($this->request->getPost('deductions')   ?? 0),
            'bank_name'     => trim($this->request->getPost('bank_name')     ?? ''),
            'bank_account'  => trim($this->request->getPost('bank_account')  ?? ''),
            'remarks'       => trim($this->request->getPost('remarks')       ?? ''),
            'status'        => $this->request->getPost('status')             ?? 'Active',
        ];

        // Profile picture upload
        $file = $this->request->getFile('profile_pic');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $dir = ROOTPATH . 'public/uploads/staff/';
            if (! is_dir($dir)) mkdir($dir, 0755, true);
            $name = 'staff_' . ($staffId ?: time()) . '_' . time() . '.' . $file->getExtension();
            $file->move($dir, $name);
            $data['profile_pic'] = $name;
        }

        try {
            if ($staffId) {
                if ($this->staffModel->update($staffId, $data)) {
                    AuditLogger::hr('staff_updated', $staffId, $empNum, 'Staff record updated: ' . $fullName);
                    return $this->response->setJSON([
                        'status'       => true,
                        'message'      => 'Staff updated successfully.',
                        'csrf'         => csrf_hash(),
                        'next_emp_num' => $this->staffModel->getNextEmpNum(),
                    ]);
                }
                return $this->jsonError('Failed to update. Please try again.');
            }

            $data['created_by'] = session()->get('user_id') ?? 1;
            if ($this->staffModel->insert($data)) {
                $newId = (int) $this->staffModel->getInsertID();
                AuditLogger::hr('staff_added', $newId, $empNum, 'New staff added: ' . $fullName);
                return $this->response->setJSON([
                    'status'       => true,
                    'message'      => 'Staff added successfully.',
                    'csrf'         => csrf_hash(),
                    'next_emp_num' => $this->staffModel->getNextEmpNum(),
                ]);
            }
            return $this->jsonError('Failed to add staff. Please try again.');
        } catch (\Exception $e) {
            return $this->jsonError('Database error: ' . $e->getMessage());
        }
    }

    public function GetStaffById(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $staff = $this->staffModel->getStaffWithDetails($id);
        if (! $staff) return $this->jsonError('Staff member not found.');
        return $this->response->setJSON(['status' => true, 'data' => $staff]);
    }

    public function GetStaffStats()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $data = $this->staffModel->getStaffStats();
        return $this->response->setJSON(['status' => true, 'data' => $data]);
    }

    public function ToggleStaffStatus()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id     = (int) $this->request->getPost('id');
        $status = $this->request->getPost('status');

        if (! in_array($status, self::STATUSES))
            return $this->jsonError('Invalid status selection.');

        if (! $id) return $this->jsonError('Staff ID is required.');

        try {
            $this->staffModel->update($id, ['status' => $status]);
            return $this->response->setJSON([
                'status'  => true,
                'message' => "Status updated to {$status} successfully.",
                'csrf'    => csrf_hash(),
            ]);
        } catch (\Exception $e) {
            return $this->jsonError('Database error: ' . $e->getMessage());
        }
    }

    public function ViewStaff(int $id)
    {
        $staff = $this->staffModel->getStaffWithDetails($id);
        if (! $staff) {
            return redirect()->to(base_url('mws-manage-staff'))
                ->with('error', 'Staff member not found.');
        }
        return view('hr_mngmt/view_staff', [
            'title'        => 'Staff Profile — ' . $staff['full_name'],
            'staff'        => $staff,
            'leaves'       => $this->leaveModel->getStaffLeaves($id),
            // ── Modal data — needed for inline Edit Staff modal on this page ──
            'departments'  => $this->deptModel->getActive(),
            'cities'       => $this->cityModel->getCityNames(),
            'genders'      => self::GENDERS,
            'religions'    => self::RELIGIONS,
            'statuses'     => self::STATUSES,
            'nextEmpNum'   => $staff['emp_num'], // pre-fill with current emp#
        ]);
    }

    public function PrintStaffProfile(int $id)
    {
        $staff = $this->staffModel->getStaffWithDetails($id);
        if (! $staff) return 'Staff not found.';

        $schoolData = $this->schoolModel->getSchoolRegistrations();
        return view('hr_mngmt/view_staff_pdf', [
            'staff'      => $staff,
            'leaves'     => $this->leaveModel->getStaffLeaves($id),
            'schoolData' => $schoolData,
            'schoolName' => $schoolData['schl_name'] ?? 'School System',
            'autoPrint'  => ($this->request->getGet('print') == 'true'),
        ]);
    }

    // ══ ATTENDANCE ═════════════════════════════════════════════════════════════

    public function ManageAttendance()
    {
        return view('hr_mngmt/manage_attendance', [
            'title'       => 'Staff Attendance',
            'date'        => date('Y-m-d'),
            'departments' => $this->deptModel->getActive(),
        ]);
    }

    public function GetAttendanceSheet()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $date   = $this->request->getGet('date')   ?? date('Y-m-d');
        $dept   = $this->request->getGet('dept')   ?? '';
        $sheet  = $this->attModel->getDailySheet($date);

        if ($dept) {
            $sheet = array_values(array_filter($sheet, fn($r) => ($r['dept_name'] ?? '') === $dept));
        }

        $summary = [
            'total'    => count($sheet),
            'present'  => 0, 'absent' => 0,
            'late'     => 0, 'leave'  => 0,
            'half_day' => 0, 'holiday'=> 0,
            'unmarked' => 0,
        ];
        foreach ($sheet as $s) {
            $status = $s['status'] ?? null;
            if (! $status) { $summary['unmarked']++; continue; }
            match ($status) {
                'Present'  => $summary['present']++,
                'Absent'   => $summary['absent']++,
                'Late'     => $summary['late']++,
                'Leave'    => $summary['leave']++,
                'Half Day' => $summary['half_day']++,
                'Holiday'  => $summary['holiday']++,
                default    => $summary['unmarked']++,
            };
        }

        return $this->response->setJSON(['status' => true, 'data' => $sheet, 'summary' => $summary]);
    }

    public function SaveAttendance()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $date    = $this->request->getPost('date')    ?? date('Y-m-d');
        $records = $this->request->getPost('records') ?? [];

        if (is_string($records)) $records = json_decode($records, true) ?? [];
        if (empty($records)) return $this->jsonError('No attendance data received.');

        $result = $this->attModel->bulkSave($date, $records);

        if (! empty($result['errors'])) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Some attendance rows failed to save.',
                'errors'  => $result['errors'],
                'csrf'    => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Attendance saved for ' . date('d M Y', strtotime($date)) . '.',
            'csrf'    => csrf_hash(),
        ]);
    }

    public function GetMonthlySummary()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $month = $this->request->getGet('month') ?? date('Y-m');
        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->attModel->getMonthlySummary($month),
        ]);
    }

    public function GetAttendanceHistory()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $rows = $this->attModel->getAttendanceHistory(10);

        $lastDate   = $rows[0]['att_date_fmt']   ?? null;
        $lastMarker = $rows[0]['marked_by_name'] ?? 'N/A';
        $totalRec   = count($rows);
        $totalStaff = $rows[0]['total_staff']    ?? 0;

        $avgPct = 0;
        if ($totalRec > 0) {
            $sumPct = 0;
            foreach ($rows as $r) {
                $total = (int) $r['total_staff'];
                $pres  = (int) $r['present'];
                $sumPct += $total > 0 ? round(($pres / $total) * 100) : 0;
            }
            $avgPct = round($sumPct / $totalRec);
        }

        return $this->response->setJSON([
            'status' => true,
            'rows'   => $rows,
            'stats'  => [
                'last_date'   => $lastDate,
                'total_staff' => $totalStaff,
                'avg_pct'     => $avgPct,
                'last_marker' => $lastMarker,
                'total_rec'   => $totalRec,
            ],
        ]);
    }

    // ══ LEAVE ══════════════════════════════════════════════════════════════════

    public function ManageLeave()
    {
        return view('hr_mngmt/manage_leave', [
            'title'      => 'Leave Management',
            'staff'      => $this->staffModel->getActiveStaff(),
            'leaveTypes' => $this->leaveTypeModel->getActive(),
            'leaves'     => $this->leaveModel->getLeaveWithDetails(),
        ]);
    }

    public function GetLeavesData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $leaves = $this->leaveModel->getLeaveWithDetails();

        // Build stat counts
        $counts = ['total' => 0, 'Pending' => 0, 'Approved' => 0, 'Rejected' => 0, 'Cancelled' => 0];
        foreach ($leaves as $lv) {
            $counts['total']++;
            $st = $lv['status'] ?? 'Pending';
            if (isset($counts[$st])) $counts[$st]++;
        }

        return $this->response->setJSON([
            'status'    => true,
            'leaves'    => $leaves,
            'counts'    => $counts,
            'csrf'      => csrf_hash(),
        ]);
    }

    public function SaveLeave()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $leaveId  = (int)  ($this->request->getPost('leave_id') ?? 0);
        $staffId  = (int)   $this->request->getPost('staff_id');
        $fromDate = $this->request->getPost('from_date');
        $toDate   = $this->request->getPost('to_date');

        if (! $staffId)  return $this->jsonError('Staff member is required.');
        if (! $fromDate) return $this->jsonError('From date is required.');
        if (! $toDate)   return $this->jsonError('To date is required.');
        if ($toDate < $fromDate) return $this->jsonError('To date cannot be before from date.');

        $totalDays = (int) ceil((strtotime($toDate) - strtotime($fromDate)) / 86400) + 1;
        $leaveTypeId = (int)($this->request->getPost('leave_type_id') ?? 0);

        $data = [
            'staff_id'      => $staffId,
            'leave_type_id' => $leaveTypeId ?: null,
            'from_date'     => $fromDate,
            'to_date'       => $toDate,
            'total_days'    => $totalDays,
            'reason'        => trim($this->request->getPost('reason') ?? ''),
            'status'        => $this->request->getPost('status') ?? 'Pending',
            'created_by'    => session()->get('user_id') ?? 1,
        ];

        if ($leaveId) {
            $this->leaveModel->update($leaveId, $data);
            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Leave updated successfully.',
                'csrf'    => csrf_hash(),
            ]);
        }

        $this->leaveModel->insert($data);
        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Leave application submitted.',
            'csrf'    => csrf_hash(),
        ]);
    }

    public function ApproveLeave()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $leaveId = (int) $this->request->getPost('leave_id');
        $action  = $this->request->getPost('action');
        $note    = trim($this->request->getPost('note') ?? '');

        // ── New: permission level and override options from the interactive modal ──
        $permissionLevel = trim($this->request->getPost('permission_level') ?? 'standard');
        $overrideOptionsRaw = $this->request->getPost('override_options') ?? '{}';
        $overrideOptions = json_decode($overrideOptionsRaw, true) ?: [];

        if (! in_array($action, ['Approved', 'Rejected']))
            return $this->jsonError('Invalid action.');
        if (! $leaveId)
            return $this->jsonError('Leave ID is required.');

        // ── Validate: rejection note is mandatory for decline ─────────────────
        if ($action === 'Rejected' && empty($note))
            return $this->jsonError('A rejection reason is mandatory. Please provide remarks.');

        $data = [
            'status'      => $action,
            'approved_by' => session()->get('user_id') ?? 1,
            'approved_at' => date('Y-m-d H:i:s'),
        ];
        if ($action === 'Rejected') $data['rejection_note'] = $note;
        if ($action === 'Approved' && ! empty($note)) $data['rejection_note'] = $note; // store approval remarks too

        $this->leaveModel->update($leaveId, $data);

        // ── Audit log with rich context ────────────────────────────────────────
        $auditContext = sprintf(
            'Leave %s | Permission: %s | Overrides: %s',
            strtolower($action),
            $permissionLevel,
            $overrideOptionsRaw
        );
        AuditLogger::hr(
            $action === 'Approved' ? 'leave_approved' : 'leave_rejected',
            $leaveId,
            null,
            $auditContext
        );

        // ── WhatsApp notification to the staff member ─────────────────────────
        try {
            $leave = $this->leaveModel->find($leaveId);
            if ($leave && ! empty($leave['staff_id'])) {
                // Append rejection/approval note to the leave record for the WA template
                if (! empty($note)) {
                    $leave['rejection_note'] = $note;
                }
                $staff = $this->staffModel->find((int) $leave['staff_id']);
                if ($staff) {
                    $phone = $staff['whatsapp_num'] ?: ($staff['phone'] ?? '');
                    if ($phone) {
                        WhatsAppNotificationService::leaveStatusChanged(
                            leave:      $leave,
                            staff:      $staff,
                            staffPhone: $phone,
                            status:     $action
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            // Non-fatal — leave approval succeeds even if WA fails
            log_message('error', '[HrCont::ApproveLeave] WA notification failed: ' . $e->getMessage());
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Leave ' . strtolower($action) . ' successfully.',
            'csrf'    => csrf_hash(),
        ]);
    }

    // ══ HR SETTINGS ════════════════════════════════════════════════════════════

    public function ManageHrSettings()
    {
        return view('hr_mngmt/hr_settings', [
            'title'        => 'HR Settings',
            'departments'  => $this->deptModel->findAll(),
            'designations' => $this->desigModel->getAllWithDepartment(),
            'leaveTypes'   => $this->leaveTypeModel->getAll(),
        ]);
    }

    /** GetHrSettingsData — AJAX refresh for HR Settings page (no full reload) */
    public function GetHrSettingsData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON([
            'status'       => true,
            'departments'  => $this->deptModel->findAll(),
            'designations' => $this->desigModel->getAllWithDepartment(),
            'leaveTypes'   => $this->leaveTypeModel->getAll(),
            'csrf'         => csrf_hash(),
        ]);
    }

    public function SaveDepartment()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id   = (int)  ($this->request->getPost('dept_id')    ?? 0);
        $name = trim($this->request->getPost('dept_name')     ?? '');
        if (empty($name)) return $this->jsonError('Department name is required.');

        $data = [
            'dept_name'   => $name,
            'dept_status' => (int) ($this->request->getPost('dept_status') ?? 1),
        ];
        $id ? $this->deptModel->update($id, $data) : $this->deptModel->insert($data);
        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Department updated.' : 'Department added.',
            'csrf'    => csrf_hash(),
        ]);
    }

    public function SaveDesignation()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id   = (int)  ($this->request->getPost('desig_id')   ?? 0);
        $name = trim($this->request->getPost('desig_name')    ?? '');
        if (empty($name)) return $this->jsonError('Designation name is required.');

        $data = [
            'desig_name'   => $name,
            'dept_id'      => (int) ($this->request->getPost('dept_id')      ?? 1),
            'desig_status' => (int) ($this->request->getPost('desig_status') ?? 1),
        ];
        $id ? $this->desigModel->update($id, $data) : $this->desigModel->insert($data);
        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Designation updated.' : 'Designation added.',
            'csrf'    => csrf_hash(),
        ]);
    }

    public function SaveLeaveType()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id   = (int)  ($this->request->getPost('leave_type_id') ?? 0);
        $name = trim($this->request->getPost('leave_name')        ?? '');
        if (empty($name)) return $this->jsonError('Leave type name is required.');

        $data = [
            'leave_name'   => $name,
            'max_days'     => (int)  ($this->request->getPost('max_days')     ?? 0),
            'is_paid'      => (int)  ($this->request->getPost('is_paid')      ?? 1),
            'leave_status' => (int)  ($this->request->getPost('leave_status') ?? 1),
        ];

        $this->leaveTypeModel->saveLeaveType($id, $data);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Leave type updated.' : 'Leave type added.',
            'csrf'    => csrf_hash(),
        ]);
    }

    public function GetDesignationsByDept()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $deptId = (int) $this->request->getGet('dept_id');
        if (! $deptId) return $this->jsonError('Department ID is required.');
        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->desigModel->getByDept($deptId),
        ]);
    }

    // ══ HELPERS ════════════════════════════════════════════════════════════════

    private function actionButtons(int $id): string
    {
        $base = rtrim(base_url(), '/');
        return <<<HTML
        <div class="d-flex align-items-center gap-1">
            <a href="{$base}/mws-view-staff/{$id}"
               class="btn btn-sm btn-icon btn-text-info rounded-pill" title="View Profile">
                <i class="ti tabler-eye"></i>
            </a>
            <button class="btn btn-sm btn-icon btn-text-primary rounded-pill"
                    onclick="editStaff({$id})" title="Edit">
                <i class="ti tabler-edit"></i>
            </button>
            <button class="btn btn-sm btn-icon btn-text-warning rounded-pill"
                    onclick="toggleStaffStatus({$id})" title="Change Status">
                <i class="ti tabler-refresh"></i>
            </button>
        </div>
        HTML;
    }

    private function jsonError(string $msg): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}