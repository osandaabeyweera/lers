<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

/**
 * All SQL for the `equipment` table (CRUD 1).
 *   Create → create()     Read → search(), find()
 *   Update → update()     Delete → retire()  (soft delete, BR-10)
 */
final class Equipment
{
    /** READ: the list, with optional text search and status filter (FR-12). */
    public static function search(string $text = '', string $status = ''): array
    {
        $like = '%' . $text . '%';
        $stmt = Database::get()->prepare(
            "SELECT e.*,
                    (SELECT COUNT(*) FROM reservations r
                      WHERE r.equipment_id = e.equipment_id
                        AND r.status IN ('HELD','PENDING_APPROVAL','CONFIRMED')
                        AND r.start_time > NOW()) AS future_bookings
               FROM equipment e
              WHERE (? = '' OR e.name LIKE ? OR e.asset_tag LIKE ? OR e.category LIKE ?)
                AND (? = '' OR e.status = ?)
              ORDER BY e.status = 'RETIRED', e.asset_tag"
        );
        $stmt->execute([$text, $like, $like, $like, $status, $status]);
        return $stmt->fetchAll();
    }

    /** READ: one item, or null if the id doesn't exist. */
    public static function find(int $id): ?array
    {
        $stmt = Database::get()->prepare('SELECT * FROM equipment WHERE equipment_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Equipment for the booking form, with whether this user is qualified for each item. */
    public static function bookableFor(int $userId): array
    {
        $stmt = Database::get()->prepare(
            "SELECT e.equipment_id, e.asset_tag, e.name, e.location, e.status, e.requires_approval,
                    (q.qualification_id IS NOT NULL) AS qualified
               FROM equipment e
               LEFT JOIN qualifications q
                      ON q.equipment_id = e.equipment_id AND q.user_id = ? AND q.revoked_at IS NULL
              WHERE e.status <> 'RETIRED'
              ORDER BY e.name"
        );
        $stmt->execute([$userId]);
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
            'INSERT INTO equipment (asset_tag, name, category, location, description, requires_approval)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$d['asset_tag'], $d['name'], $d['category'], $d['location'], $d['description'], $d['requires_approval']]);
        return (int) $pdo->lastInsertId();
    }

    /** UPDATE (status is not edited here: Technicians switch Available/Maintenance, FR-15). */
    public static function update(int $id, array $d): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE equipment
                SET asset_tag = ?, name = ?, category = ?, location = ?, description = ?, requires_approval = ?
              WHERE equipment_id = ?'
        );
        $stmt->execute([$d['asset_tag'], $d['name'], $d['category'], $d['location'], $d['description'], $d['requires_approval'], $id]);
    }

    /**
     * DELETE (soft): mark the item RETIRED instead of deleting the row, so history
     * and reports stay complete (BR-10). Its future bookings are cancelled (BR-09).
     * Both changes run in ONE transaction: either both happen or neither does.
     *
     * @return int how many reservations were cancelled
     */
    public static function retire(int $id, int $byUserId): int
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE equipment SET status = 'RETIRED' WHERE equipment_id = ?")->execute([$id]);

            $cancel = $pdo->prepare(
                "UPDATE reservations
                    SET status = 'CANCELLED', cancelled_by = ?, cancelled_at = NOW(),
                        cancel_reason = 'Equipment retired'
                  WHERE equipment_id = ?
                    AND status IN ('HELD','PENDING_APPROVAL','CONFIRMED')
                    AND start_time > NOW()"
            );
            $cancel->execute([$byUserId, $id]);

            $pdo->commit();
            return $cancel->rowCount();
        } catch (Throwable $e) {
            $pdo->rollBack();   // undo everything if any step failed
            throw $e;
        }
    }
}
