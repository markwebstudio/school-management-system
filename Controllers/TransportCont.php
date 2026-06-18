<?php

namespace App\Controllers;

use App\Models\TransportModel;
use App\Models\classesModel;
use App\Models\schoolRegModel;

/**
 * TransportCont — Vehicle, Route & Student Transport Management
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  SECURITY FIX — Tenant Leak Eliminated                              │
 * │                                                                     │
 * │  BEFORE: Every method called Database::connect() directly.         │
 * │          While most queries included tenant_id, any missed WHERE   │
 * │          clause or JOIN would expose cross-tenant data.            │
 * │          No model layer = no safety net.                           │
 * │                                                                     │
 * │  AFTER:  All DB access goes through TransportModel (TenantModel). │
 * │          Tenant filtering is centralised and automatically applied │
 * │          to every query, upsert and delete.                        │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * Routes (unchanged):
 *   Vehicles:          mws-transport-vehicles   → GetVehicles / SaveVehicle / DeleteVehicle
 *   Routes & Stops:    mws-transport-routes     → GetRoutes / SaveRoute / DeleteRoute / GetStops / SaveStop / DeleteStop
 *   Student Transport: mws-student-transport    → GetStudentTransport / SaveStudentTransport / DeleteStudentTransport / GetStudentsByRoute
 *   Attendance:        mws-transport-attendance → GetAttendanceSheet / SaveAttendance
 *   Report:            mws-transport-report     → GetSummary / PrintRouteList
 *
 * File: app/Controllers/TransportCont.php
 */
class TransportCont extends BaseController
{
    protected TransportModel $transportModel;
    protected classesModel   $classModel;
    protected schoolRegModel $schoolModel;

    public function __construct()
    {
        $this->transportModel = new TransportModel();
        $this->classModel     = new classesModel();
        $this->schoolModel    = new schoolRegModel();
    }

    // =========================================================================
    //  VEHICLES
    // =========================================================================

    public function ManageVehicles()
    {
        return view('transport/manage_vehicles', ['title' => 'Manage Vehicles']);
    }

    public function GetVehicles()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON([
            'status' => true,
            'data'   => $this->transportModel->getVehicles(),
        ]);
    }

    public function SaveVehicle()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id   = (int) ($this->request->getPost('vehicle_id') ?? 0);
        $name = trim($this->request->getPost('vehicle_name') ?? '');
        $reg  = trim($this->request->getPost('reg_number')   ?? '');

        if (empty($name)) return $this->jsonError('Vehicle name is required.');
        if (empty($reg))  return $this->jsonError('Registration number is required.');

        $this->transportModel->saveVehicle([
            'vehicle_name'  => $name,
            'vehicle_type'  => $this->request->getPost('vehicle_type')  ?? 'Bus',
            'reg_number'    => $reg,
            'capacity'      => (int)   ($this->request->getPost('capacity')      ?? 30),
            'driver_name'   => trim($this->request->getPost('driver_name')   ?? '') ?: null,
            'driver_phone'  => trim($this->request->getPost('driver_phone')  ?? '') ?: null,
            'helper_name'   => trim($this->request->getPost('helper_name')   ?? '') ?: null,
            'helper_phone'  => trim($this->request->getPost('helper_phone')  ?? '') ?: null,
            'tracker_url'   => trim($this->request->getPost('tracker_url')   ?? '') ?: null,
            'model_year'    => $this->request->getPost('model_year')    ?: null,
            'fuel_type'     => $this->request->getPost('fuel_type')     ?? 'Diesel',
            'insurance_exp' => $this->request->getPost('insurance_exp') ?: null,
            'fitness_exp'   => $this->request->getPost('fitness_exp')   ?: null,
            'status'        => $this->request->getPost('status') ?? 'Active',
            'notes'         => trim($this->request->getPost('notes') ?? '') ?: null,
            'created_by'    => (int) session()->get('user_id'),
        ], $id);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Vehicle updated.' : 'Vehicle added.',
        ]);
    }

    public function DeleteVehicle()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id = (int) $this->request->getPost('vehicle_id');

        if ($this->transportModel->vehicleInUse($id)) {
            return $this->jsonError('Cannot delete: vehicle is assigned to active routes.');
        }
        $this->transportModel->deleteVehicle($id);
        return $this->response->setJSON(['status' => true]);
    }

    // =========================================================================
    //  ROUTES & STOPS
    // =========================================================================

    public function ManageRoutes()
    {
        return view('transport/manage_routes', [
            'title'    => 'Routes & Stops',
            'vehicles' => $this->transportModel->getActiveVehicles(),
        ]);
    }

    public function GetRoutes()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $routes = $this->transportModel->getRoutes();
        return $this->response->setJSON(['status' => true, 'data' => $routes, 'count' => count($routes)]);
    }

    public function SaveRoute()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id   = (int) ($this->request->getPost('route_id') ?? 0);
        $name = trim($this->request->getPost('route_name') ?? '');
        if (empty($name)) return $this->jsonError('Route name is required.');

        $vid = (int) ($this->request->getPost('vehicle_id') ?? 0) ?: null;

        $this->transportModel->saveRoute([
            'route_name'     => $name,
            'route_code'     => trim($this->request->getPost('route_code') ?? '') ?: null,
            'vehicle_id'     => $vid,
            'from_area'      => trim($this->request->getPost('from_area')  ?? '') ?: null,
            'departure_time' => $this->request->getPost('departure_time') ?: null,
            'arrival_time'   => $this->request->getPost('arrival_time')   ?: null,
            'return_time'    => $this->request->getPost('return_time')    ?: null,
            'monthly_fee'    => (float) ($this->request->getPost('monthly_fee')    ?? 0),
            'total_distance' => (float) ($this->request->getPost('total_distance') ?? 0) ?: null,
            'is_active'      => (int)   ($this->request->getPost('is_active')      ?? 1),
            'notes'          => trim($this->request->getPost('notes') ?? '') ?: null,
            'created_by'     => (int) session()->get('user_id'),
        ], $id);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Route updated.' : 'Route added.',
        ]);
    }

    public function DeleteRoute()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id = (int) $this->request->getPost('route_id');

        if ($this->transportModel->routeHasStudents($id)) {
            return $this->jsonError('Cannot delete: students are assigned to this route.');
        }
        $this->transportModel->deleteRoute($id);
        return $this->response->setJSON(['status' => true]);
    }

    public function GetStops(int $routeId)
    {
        $stops = $this->transportModel->getStops($routeId);
        return $this->response->setJSON(['status' => true, 'data' => $stops]);
    }

    public function SaveStop()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id      = (int) ($this->request->getPost('stop_id')  ?? 0);
        $routeId = (int) ($this->request->getPost('route_id') ?? 0);
        $name    = trim($this->request->getPost('stop_name')  ?? '');

        if (!$routeId || !$name) return $this->jsonError('Route and stop name are required.');

        $this->transportModel->saveStop([
            'route_id'   => $routeId,
            'stop_name'  => $name,
            'stop_order' => (int)   ($this->request->getPost('stop_order') ?? 1),
            'latitude'   => $this->request->getPost('latitude')  ?: null,
            'longitude'  => $this->request->getPost('longitude') ?: null,
            'notes'      => trim($this->request->getPost('notes') ?? '') ?: null,
        ], $id);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Stop updated.' : 'Stop added.',
        ]);
    }

    public function DeleteStop()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id = (int) $this->request->getPost('stop_id');
        $this->transportModel->deleteStop($id);
        return $this->response->setJSON(['status' => true]);
    }

    // =========================================================================
    //  STUDENT TRANSPORT
    // =========================================================================

    public function ManageStudentTransport()
    {
        return view('transport/manage_students', [
            'title'   => 'Student Transport',
            'routes'  => $this->transportModel->getActiveRoutes(),
            'classes' => $this->classModel->getActiveClassesWithActiveSections(),
        ]);
    }

    public function GetStudentTransport()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $routeId = (int) ($this->request->getGet('route_id') ?? 0) ?: null;
        $data    = $this->transportModel->getStudentTransport($routeId);
        return $this->response->setJSON(['status' => true, 'data' => $data]);
    }

    public function GetStudentsByRoute(int $routeId)
    {
        $students = $this->transportModel->getStudentsByRoute($routeId);
        return $this->response->setJSON(['status' => true, 'students' => $students]);
    }

    public function SaveStudentTransport()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id        = (int) ($this->request->getPost('st_id')      ?? 0);
        $studentId = (int) ($this->request->getPost('student_id') ?? 0);
        $routeId   = (int) ($this->request->getPost('route_id')   ?? 0);

        if (!$studentId || !$routeId) return $this->jsonError('Student and route are required.');

        $stopId    = (int) ($this->request->getPost('stop_id')    ?? 0) ?: null;
        $vehicleId = (int) ($this->request->getPost('vehicle_id') ?? 0) ?: null;

        $this->transportModel->saveStudentTransport([
            'student_id'     => $studentId,
            'route_id'       => $routeId,
            'stop_id'        => $stopId,
            'vehicle_id'     => $vehicleId,
            'transport_type' => $this->request->getPost('transport_type') ?? 'Both',
            'seat_num'       => trim($this->request->getPost('seat_num') ?? '') ?: null,
            'monthly_fee'    => (float) ($this->request->getPost('monthly_fee') ?? 0),
            'start_date'     => $this->request->getPost('start_date') ?? date('Y-m-d'),
            'end_date'       => $this->request->getPost('end_date') ?: null,
            'is_active'      => 1,
            'notes'          => trim($this->request->getPost('notes') ?? '') ?: null,
            'created_by'     => (int) session()->get('user_id'),
        ], $id);

        return $this->response->setJSON([
            'status'  => true,
            'message' => $id ? 'Transport record updated.' : 'Student assigned to route.',
        ]);
    }

    public function DeleteStudentTransport()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id = (int) $this->request->getPost('st_id');
        $this->transportModel->deleteStudentTransport($id);
        return $this->response->setJSON(['status' => true]);
    }

    // =========================================================================
    //  ATTENDANCE
    // =========================================================================

    public function ManageAttendance()
    {
        return view('transport/manage_attendance', [
            'title'  => 'Transport Attendance',
            'routes' => $this->transportModel->getActiveRoutes(),
        ]);
    }

    public function GetAttendanceSheet()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $routeId = (int) $this->request->getGet('route_id');
        $date    = $this->request->getGet('date')     ?? date('Y-m-d');
        $attType = $this->request->getGet('att_type') ?? 'Pickup';

        if (!$routeId) return $this->jsonError('Select a route.');

        $students = $this->transportModel->getAttendanceSheet($routeId, $date, $attType);
        $present  = count(array_filter($students, fn($s) => $s['att_status'] === 'Present'));
        $absent   = count(array_filter($students, fn($s) => $s['att_status'] === 'Absent'));

        return $this->response->setJSON([
            'status'   => true,
            'students' => $students,
            'count'    => count($students),
            'present'  => $present,
            'absent'   => $absent,
        ]);
    }

    public function SaveAttendance()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $routeId   = (int) $this->request->getPost('route_id');
        $vehicleId = (int) ($this->request->getPost('vehicle_id') ?? 0) ?: null;
        $date      = $this->request->getPost('date')     ?? date('Y-m-d');
        $attType   = $this->request->getPost('att_type') ?? 'Pickup';
        $records   = $this->request->getPost('records')  ?? [];
        $userId    = (int) session()->get('user_id');

        if (empty($records)) return $this->jsonError('No attendance data.');

        $this->transportModel->db->transStart();
        $saved = 0;
        foreach ($records as $rec) {
            $studentId = (int) $rec['student_id'];
            $status    = $rec['status'] ?? 'Present';
            $this->transportModel->upsertAttendance($routeId, $vehicleId, $date, $attType, $studentId, $status, $userId);
            $saved++;
        }
        $this->transportModel->db->transComplete();

        return $this->response->setJSON([
            'status'  => true,
            'message' => "Attendance saved for {$saved} students.",
        ]);
    }

    // =========================================================================
    //  REPORT
    // =========================================================================

    public function ManageReport()
    {
        return view('transport/manage_report', [
            'title'  => 'Transport Report',
            'routes' => $this->transportModel->getActiveRoutes(),
        ]);
    }

    public function GetSummary()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON([
            'status'  => true,
            'summary' => $this->transportModel->getSummary(),
        ]);
    }

    public function PrintRouteList(int $routeId)
    {
        $students = $this->transportModel->getStudentsByRoute($routeId);
        $routes   = $this->transportModel->getActiveRoutes();
        $school   = $this->schoolModel->getSchoolRegistrations();

        // Find the current route detail
        $route = null;
        foreach ($routes as $r) {
            if ((int)$r['route_id'] === $routeId) {
                $route = $r;
                break;
            }
        }

        return view('transport/print_route_list', [
            'title'    => 'Route List',
            'students' => $students,
            'route'    => $route,
            'school'   => $school,
        ]);
    }
}