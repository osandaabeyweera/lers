<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Qualification
{
    /** How it was granted => the label shown to users (docs/requirements-changes.md) */
    public const SOURCES = ['MANUAL' => 'added by technician', 'DEFAULT_RULE' => 'default access', 'REQUEST' => 'approved request'];

    /** Shown where a Technician's name would be, for grants by a default access rule (FR-43). */
    private const GRANTED_BY = "COALESCE(g.full_name, 'System (default rule)') AS granted_by_name";

    /** Equipment the user is currently qualified to book (revoked ones are left out). */
    public static function activeForUser(int $userId): array
    {
        $stmt = Database::get()->prepare(
            'SELECT e.equipment_id, e.asset_tag, e.name, e.location, e.status, q.granted_at, q.source, ' . self::GRANTED_BY . '
               FROM qualifications q
               LEFT JOIN users g ON g.user_id = q.granted_by
               JOIN equipment e ON e.equipment_id = q.equipment_id
              WHERE q.user_id = ? AND q.revoked_at IS NULL AND e.status <> "RETIRED"
              ORDER BY e.name'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Technician: every item in their scope that isn't retired, with this user's active qualification, or
     * else the last one that was revoked (FR-16).
     */
    public static function overviewForUser(int $technicianId, int $userId, string $category = ''): array
    {
        $stmt = Database::get()->prepare(
            "SELECT e.equipment_id, e.asset_tag, e.name, e.status, q.granted_at, IF(q.qualification_id IS NULL, NULL, COALESCE(g.full_name, 'System (default rule)')) AS granted_by_name,
                    old.revoked_at, rv.full_name AS revoked_by_name,
                    (SELECT COUNT(*) FROM reservations r
                      WHERE r.equipment_id = e.equipment_id AND r.user_id = ? AND " . Reservation::UPCOMING . ") AS upcoming_bookings
               FROM equipment e
               JOIN technician_categories tc ON tc.category_id = e.category_id AND tc.user_id = ?
               JOIN equipment_categories c ON c.category_id = e.category_id
               LEFT JOIN qualifications q ON q.equipment_id = e.equipment_id AND q.user_id = ? AND q.revoked_at IS NULL
               LEFT JOIN users g ON g.user_id = q.granted_by
               LEFT JOIN qualifications old ON old.qualification_id =
                    (SELECT MAX(o.qualification_id) FROM qualifications o
                      WHERE o.equipment_id = e.equipment_id AND o.user_id = ? AND o.revoked_at IS NOT NULL)
               LEFT JOIN users rv ON rv.user_id = old.revoked_by
              WHERE e.status <> 'RETIRED' AND (? = '' OR c.name = ?)
              ORDER BY e.name, e.asset_tag"
        );
        $stmt->execute([$userId, $technicianId, $userId, $userId, $category, $category]);
        return $stmt->fetchAll();
    }

    /** The user's full revoked history, newest first (FR-16). For a Technician: only items in their scope. */
    public static function revokedForUser(int $userId, ?int $technicianId = null, string $category = ''): array
    {
        $stmt = Database::get()->prepare(
            "SELECT e.asset_tag, e.name, q.granted_at, q.revoked_at, " . self::GRANTED_BY . ", rv.full_name AS revoked_by_name
               FROM qualifications q
               JOIN equipment e ON e.equipment_id = q.equipment_id
               JOIN equipment_categories c ON c.category_id = e.category_id
               LEFT JOIN users g ON g.user_id = q.granted_by
               JOIN users rv ON rv.user_id = q.revoked_by
              WHERE q.user_id = ? AND q.revoked_at IS NOT NULL
                AND (? IS NULL OR e.category_id IN (SELECT category_id FROM technician_categories WHERE user_id = ?))
                AND (? = '' OR c.name = ?)
              ORDER BY q.revoked_at DESC, q.qualification_id DESC"
        );
        $stmt->execute([$userId, $technicianId, $technicianId, $category, $category]);
        return $stmt->fetchAll();
    }
}
