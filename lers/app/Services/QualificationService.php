<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\User;
use PDO;

/** Granting and revoking qualifications (FR-13, FR-14, UC-04). */
final class QualificationService
{
    public static function grant(int $technicianId, int $userId, int $equipmentId): void
    {
        if (User::findLabUser($userId) === null) {
            throw new BookingException('Choose an active Researcher or Student.');
        }
        Database::transaction(function (PDO $pdo) use ($technicianId, $userId, $equipmentId): void {
            // the lock also makes a double click wait, so the second one sees the first one's row
            $status = self::lockEquipment($pdo, $equipmentId);
            if ($status === null || $status === 'RETIRED') {
                throw new BookingException('This equipment is not in use any more, so nobody can be qualified for it.');
            }
            if (self::activeId($pdo, $userId, $equipmentId) !== null) {
                throw new BookingException('This user is already qualified for this equipment.');
            }
            $pdo->prepare('INSERT INTO qualifications (user_id, equipment_id, granted_by) VALUES (?, ?, ?)')
                ->execute([$userId, $equipmentId, $technicianId]);
        });
    }

    /**
     * The row stays, with who revoked it and when. The user's upcoming bookings for the
     * equipment are cancelled; a session already in use may finish.
     * @return int how many reservations were cancelled
     */
    public static function revoke(int $technicianId, int $userId, int $equipmentId): int
    {
        return Database::transaction(function (PDO $pdo) use ($technicianId, $userId, $equipmentId): int {
            self::lockEquipment($pdo, $equipmentId);   // same lock as booking
            $id = self::activeId($pdo, $userId, $equipmentId)
                ?? throw new BookingException('This user is not qualified for this equipment, so there is nothing to revoke.');

            $pdo->prepare('UPDATE qualifications SET revoked_by = ?, revoked_at = NOW() WHERE qualification_id = ?')
                ->execute([$technicianId, $id]);
            return ReservationService::cancelUpcoming($pdo, $technicianId, 'Qualification revoked', $equipmentId, $userId);
        });
    }

    private static function lockEquipment(PDO $pdo, int $equipmentId): ?string
    {
        $stmt = $pdo->prepare('SELECT status FROM equipment WHERE equipment_id = ? FOR UPDATE');
        $stmt->execute([$equipmentId]);
        return $stmt->fetchColumn() ?: null;
    }

    private static function activeId(PDO $pdo, int $userId, int $equipmentId): ?int
    {
        $stmt = $pdo->prepare('SELECT qualification_id FROM qualifications WHERE user_id = ? AND equipment_id = ? AND revoked_at IS NULL');
        $stmt->execute([$userId, $equipmentId]);
        return $stmt->fetchColumn() ?: null;
    }
}
