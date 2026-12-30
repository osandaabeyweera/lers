<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** What each Technician looks after: whole categories (scope, FR-47) and single items they own (FR-48). */
final class TechnicianScope
{
    /** [category id => name] */
    public static function categories(int $technicianId): array
    {
        $stmt = Database::get()->prepare('SELECT c.category_id, c.name FROM technician_categories tc
                                            JOIN equipment_categories c ON c.category_id = tc.category_id
                                           WHERE tc.user_id = ? ORDER BY c.name');
        $stmt->execute([$technicianId]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** BR-12 */
    public static function covers(int $technicianId, int $equipmentId): bool
    {
        return self::exists('SELECT 1 FROM equipment e JOIN technician_categories tc ON tc.category_id = e.category_id
                              WHERE tc.user_id = ? AND e.equipment_id = ?', [$technicianId, $equipmentId]);
    }

    /** BR-13 */
    public static function owns(int $technicianId, int $equipmentId): bool
    {
        return self::exists('SELECT 1 FROM equipment_owners WHERE user_id = ? AND equipment_id = ?', [$technicianId, $equipmentId]);
    }

    /**
     * Make the scope and the owned items exactly these (none for other roles). Items that are not in
     * the scope or are retired are left out (BR-13). Call it inside a transaction.
     */
    public static function save(int $technicianId, array $categoryIds, array $equipmentIds, int $adminId): void
    {
        $pdo = Database::get();
        $pdo->prepare('DELETE FROM technician_categories WHERE user_id = ?')->execute([$technicianId]);
        $add = $pdo->prepare('INSERT INTO technician_categories (user_id, category_id) VALUES (?, ?)');
        foreach ($categoryIds as $id) {
            $add->execute([$technicianId, $id]);
        }

        // rows that stay keep who assigned them and when
        $stmt = $pdo->prepare('SELECT equipment_id FROM equipment_owners WHERE user_id = ?');
        $stmt->execute([$technicianId]);
        $remove = $pdo->prepare('DELETE FROM equipment_owners WHERE user_id = ? AND equipment_id = ?');
        foreach (array_diff($stmt->fetchAll(PDO::FETCH_COLUMN), $equipmentIds) as $id) {
            $remove->execute([$technicianId, $id]);
        }
        $add = $pdo->prepare("INSERT IGNORE INTO equipment_owners (equipment_id, user_id, assigned_by)
                              SELECT e.equipment_id, tc.user_id, ? FROM equipment e
                                JOIN technician_categories tc ON tc.category_id = e.category_id
                               WHERE tc.user_id = ? AND e.equipment_id = ? AND e.status <> 'RETIRED'");
        foreach ($equipmentIds as $id) {
            $add->execute([$adminId, $technicianId, $id]);
        }
        self::removeOwnersOutsideScope('eo.user_id', $technicianId);
    }

    /** After an item moved to another category (BR-13). */
    public static function equipmentMoved(int $equipmentId): void
    {
        self::removeOwnersOutsideScope('eo.equipment_id', $equipmentId);
    }

    /** @param string $column a fixed column name from the two methods above, never user input */
    private static function removeOwnersOutsideScope(string $column, int $id): void
    {
        Database::get()->prepare("DELETE eo FROM equipment_owners eo JOIN equipment e ON e.equipment_id = eo.equipment_id
                                   WHERE $column = ? AND NOT EXISTS (SELECT 1 FROM technician_categories tc
                                                                      WHERE tc.user_id = eo.user_id AND tc.category_id = e.category_id)")
            ->execute([$id]);
    }

    private static function exists(string $sql, array $params): bool
    {
        $stmt = Database::get()->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }
}
