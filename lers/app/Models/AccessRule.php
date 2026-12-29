<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** Default access rules (FR-42): which profile gets which equipment at the first sign-in. */
final class AccessRule
{
    /** Every rule with its equipment: 'items' = [equipment id => name], retired ones left out. */
    public static function all(): array
    {
        $pdo   = Database::get();
        $rules = $pdo->query('SELECT d.rule_id, d.faculty_id, f.name AS faculty, r.role_name, d.year_of_study, d.specialization, d.is_active
                                FROM default_access_rules d
                                JOIN faculties f ON f.faculty_id = d.faculty_id
                                LEFT JOIN roles r ON r.role_id = d.role_id
                               ORDER BY d.is_active DESC, f.name, d.rule_id')->fetchAll();
        $items = [];
        foreach ($pdo->query("SELECT re.rule_id, e.equipment_id, CONCAT(e.name, ' ', e.asset_tag) AS label
                                FROM default_access_rule_equipment re JOIN equipment e ON e.equipment_id = re.equipment_id
                               WHERE e.status <> 'RETIRED' ORDER BY e.name, e.asset_tag") as $row) {
            $items[$row['rule_id']][$row['equipment_id']] = $row['label'];
        }
        return array_map(fn (array $rule): array => $rule + ['items' => $items[$rule['rule_id']] ?? []], $rules);
    }

    public static function exists(int $id): bool
    {
        $stmt = Database::get()->prepare('SELECT 1 FROM default_access_rules WHERE rule_id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    /** CREATE ($id = null) or UPDATE, with its equipment. */
    public static function save(?int $id, array $d, int $adminId): void
    {
        Database::transaction(function (PDO $pdo) use ($id, $d, $adminId): void {
            $values = [$d['faculty_id'], $d['role'], $d['year_of_study'], $d['specialization']];
            if ($id === null) {
                $pdo->prepare('INSERT INTO default_access_rules (faculty_id, role_id, year_of_study, specialization, created_by)
                               VALUES (?, (SELECT role_id FROM roles WHERE role_name = ?), ?, ?, ?)')->execute([...$values, $adminId]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $pdo->prepare('UPDATE default_access_rules SET faculty_id = ?, role_id = (SELECT role_id FROM roles WHERE role_name = ?),
                                      year_of_study = ?, specialization = ? WHERE rule_id = ?')->execute([...$values, $id]);
                $pdo->prepare('DELETE FROM default_access_rule_equipment WHERE rule_id = ?')->execute([$id]);
            }
            $add = $pdo->prepare('INSERT INTO default_access_rule_equipment (rule_id, equipment_id) VALUES (?, ?)');
            foreach ($d['equipment'] as $equipmentId) {
                $add->execute([$id, $equipmentId]);
            }
        });
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::get()->prepare('UPDATE default_access_rules SET is_active = ? WHERE rule_id = ?')->execute([(int) $active, $id]);
    }

    /** The items this user's profile gets: every condition that is filled in must match (BR-15). */
    public static function equipmentFor(int $userId): array
    {
        $stmt = Database::get()->prepare(
            "SELECT DISTINCT e.equipment_id
               FROM users u
               JOIN default_access_rules d ON d.is_active AND d.faculty_id = u.faculty_id
                                          AND (d.role_id IS NULL OR d.role_id = u.role_id)
                                          AND (d.year_of_study IS NULL OR d.year_of_study = u.year_of_study)
                                          AND (d.specialization IS NULL OR d.specialization = u.specialization)
               JOIN default_access_rule_equipment re ON re.rule_id = d.rule_id
               JOIN equipment e ON e.equipment_id = re.equipment_id AND e.status <> 'RETIRED'
              WHERE u.user_id = ? ORDER BY e.equipment_id"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
