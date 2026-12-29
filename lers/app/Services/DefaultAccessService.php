<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\AccessRule;
use PDO;

/** Default equipment at a Lab User's first sign-in (FR-43, BR-15). */
final class DefaultAccessService
{
    /**
     * Does nothing when it already ran for this user. It waits while the profile has no faculty,
     * because then no rule can match; the Administrator may still fill it in.
     * @return string[] the names of the items that were granted
     */
    public static function applyAtSignIn(int $userId): array
    {
        $items = AccessRule::equipmentFor($userId);
        return Database::transaction(function (PDO $pdo) use ($userId, $items): array {
            foreach ($items as $equipmentId) {   // in order of id: lock equipment first, then the user
                QualificationService::lockEquipment($pdo, (int) $equipmentId);
            }
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE user_id = ? AND defaults_applied_at IS NULL AND faculty_id IS NOT NULL FOR UPDATE');
            $stmt->execute([$userId]);
            if (!$stmt->fetchColumn()) {
                return [];
            }
            $granted = [];
            $name    = $pdo->prepare("SELECT CONCAT(name, ' ', asset_tag) FROM equipment WHERE equipment_id = ? AND status <> 'RETIRED'");
            foreach ($items as $equipmentId) {
                $name->execute([$equipmentId]);
                $label = $name->fetchColumn();
                if ($label === false || QualificationService::activeId($pdo, $userId, (int) $equipmentId) !== null) {
                    continue;
                }
                $pdo->prepare("INSERT INTO qualifications (user_id, equipment_id, source) VALUES (?, ?, 'DEFAULT_RULE')")->execute([$userId, $equipmentId]);
                RequestService::cancelPending($pdo, $userId, 'Default access granted', (int) $equipmentId, $userId);
                $granted[] = $label;
            }
            $pdo->prepare('UPDATE users SET defaults_applied_at = NOW() WHERE user_id = ?')->execute([$userId]);
            return $granted;
        });
    }
}
