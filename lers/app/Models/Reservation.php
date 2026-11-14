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
