<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Reads the requests for equipment access. They are changed by App\Services\RequestService. */
final class QualificationRequest
{
    /** My Qualifications: the newest request per item, if it is waiting or was not approved (FR-44). */
    public static function openForUser(int $userId): array
    {
        $stmt = Database::get()->prepare(
            "SELECT q.request_id, q.equipment_id, q.status, q.rejection_reason, q.created_at, e.name, e.asset_tag, e.location
               FROM qualification_requests q JOIN equipment e ON e.equipment_id = q.equipment_id
              WHERE q.user_id = ? AND q.status IN ('PENDING', 'REJECTED') AND e.status <> 'RETIRED'
                AND q.request_id = (SELECT MAX(n.request_id) FROM qualification_requests n
                                     WHERE n.user_id = q.user_id AND n.equipment_id = q.equipment_id)
                AND NOT EXISTS (SELECT 1 FROM qualifications a
                                 WHERE a.user_id = q.user_id AND a.equipment_id = q.equipment_id AND a.revoked_at IS NULL)
              ORDER BY q.status, e.name"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Technician's dashboard: waiting requests for the equipment they own, oldest first (FR-45). */
    public static function pendingForOwner(int $technicianId): array
    {
        $stmt = Database::get()->prepare(
            "SELECT q.request_id, q.reason, q.created_at, e.name, e.asset_tag, u.full_name, r.role_name,
                    f.name AS faculty, u.year_of_study, u.specialization
               FROM qualification_requests q
               JOIN equipment_owners eo ON eo.equipment_id = q.equipment_id AND eo.user_id = ?
               JOIN equipment e ON e.equipment_id = q.equipment_id
               JOIN users u ON u.user_id = q.user_id
               JOIN roles r ON r.role_id = u.role_id
               LEFT JOIN faculties f ON f.faculty_id = u.faculty_id
              WHERE q.status = 'PENDING' ORDER BY q.created_at, q.request_id"
        );
        $stmt->execute([$technicianId]);
        return $stmt->fetchAll();
    }
}
