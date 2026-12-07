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
}
