<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * READ queries for `reservations` (CRUD 2).
 * Changes go through App\Services\ReservationService, which applies the booking rules.
 */
final class Reservation
{
    /** The user's reservations, newest first, with equipment details. */
    public static function forUser(int $userId): array
    {
        $stmt = Database::get()->prepare(
            "SELECT r.*, e.name AS equipment_name, e.asset_tag, e.location,
                    (r.status IN ('CONFIRMED','PENDING_APPROVAL') AND r.start_time > NOW()) AS can_change,
                    (r.end_time > NOW()) AS is_upcoming
               FROM reservations r
               JOIN equipment e ON e.equipment_id = r.equipment_id
              WHERE r.user_id = ?
              ORDER BY r.start_time DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Approval queue (FR-27): pending bookings, earliest start first, with who asked and for what. */
    public static function pendingApprovals(): array
    {
        return Database::get()->query(
            "SELECT r.reservation_id, r.equipment_id, r.start_time, r.end_time, r.purpose, r.created_at,
                    e.name AS equipment_name, e.asset_tag, e.location,
                    u.full_name, u.email, ro.role_name,
                    -- CR-03: a confirmed booking (e.g. a Researcher's) that now overlaps this request
                    (SELECT CONCAT(cu.full_name, '|', cro.role_name, '|',
                                   DATE_FORMAT(c.start_time, '%H:%i'), '|', DATE_FORMAT(c.end_time, '%H:%i'), '|',
                                   DATE_FORMAT(c.created_at, '%e %b %H:%i'))
                       FROM reservations c
                       JOIN users cu  ON cu.user_id = c.user_id
                       JOIN roles cro ON cro.role_id = cu.role_id
                      WHERE c.equipment_id = r.equipment_id AND c.reservation_id <> r.reservation_id
                        AND c.start_time < r.end_time AND c.end_time > r.start_time
                        AND (c.status IN ('CONFIRMED','IN_USE') OR (c.status = 'HELD' AND c.hold_expires_at > NOW()))
                      ORDER BY c.start_time LIMIT 1) AS conflict
               FROM reservations r
               JOIN equipment e ON e.equipment_id = r.equipment_id
               JOIN users u     ON u.user_id = r.user_id
               JOIN roles ro    ON ro.role_id = u.role_id
              WHERE r.status = 'PENDING_APPROVAL'
              ORDER BY r.start_time"
        )->fetchAll();
    }

    public static function countPendingApprovals(): int
    {
        return (int) Database::get()->query(
            "SELECT COUNT(*) FROM reservations WHERE status = 'PENDING_APPROVAL' AND start_time > NOW()"
        )->fetchColumn();
    }

    /** One of the user's own reservations (never someone else's). */
    public static function findForUser(int $id, int $userId): ?array
    {
        $stmt = Database::get()->prepare(
            "SELECT r.*, e.name AS equipment_name, e.asset_tag, e.location, e.requires_approval,
                    (r.status IN ('CONFIRMED','PENDING_APPROVAL') AND r.start_time > NOW()) AS can_change
               FROM reservations r
               JOIN equipment e ON e.equipment_id = r.equipment_id
              WHERE r.reservation_id = ? AND r.user_id = ?"
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }
}
