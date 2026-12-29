<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Qualification
{
    /** Equipment the user is currently qualified to book (revoked ones are left out). */
    public static function activeForUser(int $userId): array
    {
        $stmt = Database::get()->prepare(
            'SELECT e.equipment_id, e.asset_tag, e.name, e.location, e.status, q.granted_at
               FROM qualifications q
               JOIN equipment e ON e.equipment_id = q.equipment_id
              WHERE q.user_id = ? AND q.revoked_at IS NULL AND e.status <> "RETIRED"
              ORDER BY e.name'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Technician: every item that isn't retired, with this user's active qualification, or
     * else the last one that was revoked (FR-16).
     */
    public static function overviewForUser(int $userId, string $category = ''): array
    {
        $stmt = Database::get()->prepare(
            "SELECT e.equipment_id, e.asset_tag, e.name, e.status, q.granted_at, g.full_name AS granted_by_name,
                    old.revoked_at, rv.full_name AS revoked_by_name,
                    (SELECT COUNT(*) FROM reservations r
                      WHERE r.equipment_id = e.equipment_id AND r.user_id = ? AND " . Reservation::UPCOMING . ") AS upcoming_bookings
               FROM equipment e
               LEFT JOIN qualifications q ON q.equipment_id = e.equipment_id AND q.user_id = ? AND q.revoked_at IS NULL
               LEFT JOIN users g ON g.user_id = q.granted_by
               LEFT JOIN qualifications old ON old.qualification_id =
                    (SELECT MAX(o.qualification_id) FROM qualifications o
                      WHERE o.equipment_id = e.equipment_id AND o.user_id = ? AND o.revoked_at IS NOT NULL)
               LEFT JOIN users rv ON rv.user_id = old.revoked_by
              WHERE e.status <> 'RETIRED' AND (? = '' OR e.category = ?)
              ORDER BY e.name, e.asset_tag"
        );
        $stmt->execute([$userId, $userId, $userId, $category, $category]);
        return $stmt->fetchAll();
    }

    /** Technician: the user's full revoked history, newest first (FR-16). */
    public static function revokedForUser(int $userId, string $category = ''): array
    {
        $stmt = Database::get()->prepare(
            "SELECT e.asset_tag, e.name, q.granted_at, q.revoked_at, g.full_name AS granted_by_name, rv.full_name AS revoked_by_name
               FROM qualifications q
               JOIN equipment e ON e.equipment_id = q.equipment_id
               JOIN users g  ON g.user_id = q.granted_by
               JOIN users rv ON rv.user_id = q.revoked_by
              WHERE q.user_id = ? AND q.revoked_at IS NOT NULL AND (? = '' OR e.category = ?)
              ORDER BY q.revoked_at DESC, q.qualification_id DESC"
        );
        $stmt->execute([$userId, $category, $category]);
        return $stmt->fetchAll();
    }
}
