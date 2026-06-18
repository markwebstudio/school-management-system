<?php

namespace App\Models;

/**
 * TransportModel — All transport DB operations with automatic tenant scoping.
 *
 * Replaces all raw Database::connect() calls in TransportCont.
 * Extends TenantModel — every query is automatically filtered by tenant_id.
 *
 * File: app/Models/TransportModel.php
 */
class TransportModel extends TenantModel
{
    protected $table      = 'transport_vehicles';
    protected $primaryKey = 'vehicle_id';

    protected $useTimestamps = false;

    protected $allowedFields = [
        'tenant_id', 'vehicle_name', 'vehicle_type', 'reg_number', 'capacity',
        'driver_name', 'driver_phone', 'helper_name', 'helper_phone',
        'tracker_url', 'model_year', 'fuel_type', 'insurance_exp',
        'fitness_exp', 'status', 'notes', 'created_by',
    ];

    // ── Vehicles ──────────────────────────────────────────────────────────────

    public function getVehicles(): array
    {
        return $this->db->table('transport_vehicles')
            ->where('tenant_id', $this->getTenantId())
            ->orderBy('vehicle_name', 'ASC')
            ->get()->getResultArray();
    }

    public function getActiveVehicles(): array
    {
        return $this->db->table('transport_vehicles')
            ->where('tenant_id', $this->getTenantId())
            ->where('status', 'Active')
            ->orderBy('vehicle_name', 'ASC')
            ->get()->getResultArray();
    }

    public function saveVehicle(array $data, int $id = 0): bool
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($id) {
            return (bool) $this->db->table('transport_vehicles')
                ->where('vehicle_id', $id)
                ->where('tenant_id', $this->getTenantId())
                ->update($data);
        }
        return (bool) $this->db->table('transport_vehicles')->insert($data);
    }

    public function vehicleInUse(int $vehicleId): bool
    {
        return (bool) $this->db->table('transport_routes')
            ->where('vehicle_id', $vehicleId)
            ->where('tenant_id', $this->getTenantId())
            ->where('is_active', 1)
            ->countAllResults();
    }

    public function deleteVehicle(int $id): bool
    {
        return (bool) $this->db->table('transport_vehicles')
            ->where('vehicle_id', $id)
            ->where('tenant_id', $this->getTenantId())
            ->delete();
    }

    // ── Routes ────────────────────────────────────────────────────────────────

    public function getRoutes(): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT r.*, v.vehicle_name, v.reg_number, v.driver_name, v.driver_phone,
                   (SELECT COUNT(*) FROM transport_stops  ts WHERE ts.route_id  = r.route_id AND ts.tenant_id = ?) AS total_stops,
                   (SELECT COUNT(*) FROM student_transport st WHERE st.route_id = r.route_id AND st.tenant_id = ? AND st.is_active = 1) AS total_students
            FROM transport_routes r
            LEFT JOIN transport_vehicles v ON v.vehicle_id = r.vehicle_id
            WHERE r.tenant_id = ?
            ORDER BY r.route_id ASC
        ", [$tid, $tid, $tid])->getResultArray();
    }

    public function getActiveRoutes(): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT r.route_id, r.route_name, v.vehicle_name, v.driver_name
            FROM transport_routes r
            LEFT JOIN transport_vehicles v ON v.vehicle_id = r.vehicle_id
            WHERE r.tenant_id = ? AND r.is_active = 1
            ORDER BY r.route_name ASC
        ", [$tid])->getResultArray();
    }

    public function saveRoute(array $data, int $id = 0): bool
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($id) {
            return (bool) $this->db->table('transport_routes')
                ->where('route_id', $id)
                ->where('tenant_id', $this->getTenantId())
                ->update($data);
        }
        return (bool) $this->db->table('transport_routes')->insert($data);
    }

    public function routeHasStudents(int $routeId): bool
    {
        return (bool) $this->db->table('student_transport')
            ->where('route_id', $routeId)
            ->where('tenant_id', $this->getTenantId())
            ->where('is_active', 1)
            ->countAllResults();
    }

    public function deleteRoute(int $id): bool
    {
        return (bool) $this->db->table('transport_routes')
            ->where('route_id', $id)
            ->where('tenant_id', $this->getTenantId())
            ->delete();
    }

    // ── Stops ─────────────────────────────────────────────────────────────────

    public function getStops(int $routeId): array
    {
        return $this->db->table('transport_stops')
            ->where('route_id',  $routeId)
            ->where('tenant_id', $this->getTenantId())
            ->orderBy('stop_order', 'ASC')
            ->get()->getResultArray();
    }

    public function saveStop(array $data, int $id = 0): bool
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($id) {
            return (bool) $this->db->table('transport_stops')
                ->where('stop_id', $id)
                ->where('tenant_id', $this->getTenantId())
                ->update($data);
        }
        return (bool) $this->db->table('transport_stops')->insert($data);
    }

    public function deleteStop(int $id): bool
    {
        return (bool) $this->db->table('transport_stops')
            ->where('stop_id', $id)
            ->where('tenant_id', $this->getTenantId())
            ->delete();
    }

    // ── Student Transport ─────────────────────────────────────────────────────

    public function getStudentTransport(?int $routeId = null): array
    {
        $tid = $this->getTenantId();
        $builder = $this->db->table('student_transport st')
            ->select('st.*, sd.student_name, sd.reg_num, sd.roll_num,
                      c.class_name, sec.sec_name,
                      r.route_name, ts.stop_name, v.vehicle_name')
            ->join('student_data    sd',  'sd.student_id  = st.student_id')
            ->join('transport_routes r',  'r.route_id     = st.route_id')
            ->join('classes_data    c',   'c.class_id     = sd.class_id',   'left')
            ->join('section_data    sec', 'sec.section_id = sd.section_id', 'left')
            ->join('transport_stops ts',  'ts.stop_id     = st.stop_id',    'left')
            ->join('transport_vehicles v','v.vehicle_id   = st.vehicle_id', 'left')
            ->where('st.tenant_id', $tid);

        if ($routeId) $builder->where('st.route_id', $routeId);

        return $builder->orderBy('sd.student_name', 'ASC')->get()->getResultArray();
    }

    public function getStudentsByRoute(int $routeId): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT st.student_id, sd.student_name, sd.reg_num, sd.roll_num,
                   c.class_name, sec.sec_name, ts.stop_name, ts.stop_order,
                   st.transport_type
            FROM student_transport st
            JOIN  student_data   sd  ON sd.student_id  = st.student_id
            LEFT JOIN transport_stops   ts  ON ts.stop_id     = st.stop_id
            LEFT JOIN classes_data      c   ON c.class_id     = sd.class_id
            LEFT JOIN section_data      sec ON sec.section_id = sd.section_id
            WHERE st.route_id  = ?
              AND st.is_active = 1
              AND st.tenant_id = ?
            ORDER BY ts.stop_order ASC, sd.student_name ASC
        ", [$routeId, $tid])->getResultArray();
    }

    public function saveStudentTransport(array $data, int $id = 0): bool
    {
        $data['tenant_id'] = $this->getTenantId();
        if ($id) {
            return (bool) $this->db->table('student_transport')
                ->where('st_id', $id)
                ->where('tenant_id', $this->getTenantId())
                ->update($data);
        }
        return (bool) $this->db->table('student_transport')->insert($data);
    }

    public function deleteStudentTransport(int $id): bool
    {
        return (bool) $this->db->table('student_transport')
            ->where('st_id', $id)
            ->where('tenant_id', $this->getTenantId())
            ->delete();
    }

    // ── Attendance ────────────────────────────────────────────────────────────

    public function getAttendanceSheet(int $routeId, string $date, string $attType): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT st.student_id, sd.student_name, sd.reg_num, sd.roll_num,
                   c.class_name, sec.sec_name, ts.stop_name, ts.stop_order,
                   st.transport_type,
                   ta.ta_id, ta.status AS att_status
            FROM student_transport st
            JOIN  student_data     sd  ON sd.student_id  = st.student_id
            LEFT JOIN transport_stops  ts  ON ts.stop_id     = st.stop_id
            LEFT JOIN classes_data     c   ON c.class_id     = sd.class_id
            LEFT JOIN section_data     sec ON sec.section_id = sd.section_id
            LEFT JOIN transport_attendance ta
                   ON ta.student_id = st.student_id
                  AND ta.route_id   = st.route_id
                  AND ta.att_date   = ?
                  AND ta.att_type   = ?
                  AND ta.tenant_id  = ?
            WHERE st.route_id  = ?
              AND st.is_active = 1
              AND st.tenant_id = ?
            ORDER BY ts.stop_order ASC, sd.student_name ASC
        ", [$date, $attType, $tid, $routeId, $tid])->getResultArray();
    }

    public function upsertAttendance(int $routeId, ?int $vehicleId, string $date, string $attType, int $studentId, string $status, int $markedBy): bool
    {
        $tid      = $this->getTenantId();
        $existing = $this->db->table('transport_attendance')
            ->where('route_id',   $routeId)
            ->where('att_date',   $date)
            ->where('att_type',   $attType)
            ->where('student_id', $studentId)
            ->where('tenant_id',  $tid)
            ->get()->getRowArray();

        if ($existing) {
            return (bool) $this->db->table('transport_attendance')
                ->where('ta_id', $existing['ta_id'])
                ->update(['status' => $status, 'marked_by' => $markedBy]);
        }
        return (bool) $this->db->table('transport_attendance')->insert([
            'tenant_id'  => $tid,
            'route_id'   => $routeId,
            'vehicle_id' => $vehicleId,
            'att_date'   => $date,
            'att_type'   => $attType,
            'student_id' => $studentId,
            'status'     => $status,
            'marked_by'  => $markedBy,
        ]);
    }

    // ── Summary ───────────────────────────────────────────────────────────────

    public function getSummary(): array
    {
        $tid = $this->getTenantId();
        return $this->db->query("
            SELECT
              (SELECT COUNT(*) FROM transport_vehicles  WHERE tenant_id=? AND status='Active')  AS total_vehicles,
              (SELECT COUNT(*) FROM transport_routes    WHERE tenant_id=? AND is_active=1)       AS total_routes,
              (SELECT COUNT(*) FROM student_transport   WHERE tenant_id=? AND is_active=1)       AS total_students,
              (SELECT COALESCE(SUM(monthly_fee),0)
               FROM student_transport WHERE tenant_id=? AND is_active=1)                        AS monthly_revenue
        ", [$tid, $tid, $tid, $tid])->getRowArray() ?? [];
    }
}