<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * All SQL for the `equipment` table (CRUD 1).
 *   Create → create(), through App\Services\EquipmentService::create()     Read → search(), find()
 *   Update → update(), through App\Services\EquipmentService::update()
 *   Delete → App\Services\EquipmentService::retire()  (soft delete, BR-10)
 */
final class Equipment
{
    /** READ: the list, with optional text search and status filter (FR-12). */
    public static function search(string $text = '', string $status = ''): array
    {
        $like = '%' . $text . '%';
        $stmt = Database::get()->prepare(
            "SELECT e.*, c.name AS category,
                    (SELECT GROUP_CONCAT(u.full_name ORDER BY u.full_name SEPARATOR ', ') FROM equipment_owners eo
                       JOIN users u ON u.user_id = eo.user_id AND u.is_active WHERE eo.equipment_id = e.equipment_id) AS owners,
                    (SELECT COUNT(*) FROM qualification_requests qr
                      WHERE qr.equipment_id = e.equipment_id AND qr.status = 'PENDING') AS pending_requests,
                    (SELECT COUNT(*) FROM reservations r
                      WHERE r.equipment_id = e.equipment_id
                        AND " . Reservation::UPCOMING . ") AS future_bookings,
                    EXISTS (SELECT 1 FROM reservations r
                             WHERE r.equipment_id = e.equipment_id AND r.status = 'IN_USE') AS in_use,
                    h.reason AS status_reason, h.note AS status_note, h.started_at AS status_since
               FROM equipment e JOIN equipment_categories c ON c.category_id = e.category_id
               LEFT JOIN equipment_status_history h ON h.equipment_id = e.equipment_id AND h.ended_at IS NULL
              WHERE (? = '' OR e.name LIKE ? OR e.asset_tag LIKE ? OR c.name LIKE ?)
                AND (? = '' OR e.status = ?)
              ORDER BY e.status = 'RETIRED', e.asset_tag"
        );
        $stmt->execute([$text, $like, $like, $like, $status, $status]);
        return $stmt->fetchAll();
    }

    /** Every item that isn't retired, for forms and the Technician's pages. */
    public static function active(): array
    {
        return array_values(array_filter(self::search(), fn (array $e): bool => $e['status'] !== 'RETIRED'));
    }

    /** READ: one item, or null if the id doesn't exist. */
    public static function find(int $id): ?array
    {
        $stmt = Database::get()->prepare('SELECT e.*, c.name AS category FROM equipment e JOIN equipment_categories c ON c.category_id = e.category_id
              WHERE e.equipment_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Equipment for the calendar and the booking form, with whether this user is qualified for each item. */
    public static function bookableFor(int $userId, string $text = '', string $category = ''): array
    {
        $like = '%' . $text . '%';
        $stmt = Database::get()->prepare(
            "SELECT e.equipment_id, e.asset_tag, e.name, e.location, e.status, e.requires_approval,
                    (q.qualification_id IS NOT NULL) AS qualified
               FROM equipment e
               JOIN equipment_categories c ON c.category_id = e.category_id
               LEFT JOIN qualifications q
                      ON q.equipment_id = e.equipment_id AND q.user_id = ? AND q.revoked_at IS NULL
              WHERE e.status <> 'RETIRED'
                AND (? = '' OR e.name LIKE ? OR e.asset_tag LIKE ?) AND (? = '' OR c.name = ?)
              ORDER BY e.name, e.asset_tag"
        );
        $stmt->execute([$userId, $text, $like, $like, $category, $category]);
        return $stmt->fetchAll();
    }

    /** Is this asset tag already used by another item? */
    public static function tagExists(string $tag, ?int $exceptId = null): bool
    {
        $stmt = Database::get()->prepare('SELECT 1 FROM equipment WHERE asset_tag = ? AND equipment_id <> ?');
        $stmt->execute([$tag, $exceptId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    /** CREATE */
    public static function create(array $d): int
    {
        $pdo  = Database::get();
        $stmt = $pdo->prepare(
            'INSERT INTO equipment (asset_tag, name, category_id, location, description, requires_approval)
             VALUES (?, ?, (SELECT category_id FROM equipment_categories WHERE name = ?), ?, ?, ?)'
        );
        $stmt->execute([$d['asset_tag'], $d['name'], $d['category'], $d['location'], $d['description'], $d['requires_approval']]);
        return (int) $pdo->lastInsertId();
    }

    /** UPDATE (status is not edited here: Technicians switch Available/Maintenance, FR-15). */
    public static function update(int $id, array $d): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE equipment
                SET asset_tag = ?, name = ?, category_id = (SELECT category_id FROM equipment_categories WHERE name = ?),
                    location = ?, description = ?, requires_approval = ?
              WHERE equipment_id = ?'
        );
        $stmt->execute([$d['asset_tag'], $d['name'], $d['category'], $d['location'], $d['description'], $d['requires_approval'], $id]);
    }
}
