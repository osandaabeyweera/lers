<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\Equipment;
use App\Models\TechnicianScope;
use PDO;

/**
 * Equipment status changes. Taking an item out of use also cancels its upcoming
 * bookings (BR-09), in the same transaction: either both happen or neither does.
 */
final class EquipmentService
{
    /** Save the Administrator's changes. A Technician can't own an item that moved out of their scope (BR-13). */
    public static function update(int $equipmentId, array $data): void
    {
        Database::transaction(function () use ($equipmentId, $data): void {
            Equipment::update($equipmentId, $data);
            TechnicianScope::equipmentMoved($equipmentId);
        });
    }

    /**
     * The Administrator's "delete": the row stays, marked RETIRED, so history and reports stay complete (BR-10).
     * @return int how many reservations were cancelled
     */
    public static function retire(int $equipmentId, int $byUserId): int
    {
        return self::changeStatus($equipmentId, 'RETIRED', $byUserId, 'Equipment retired');
    }

    /**
     * Technician: Available → Maintenance (FR-15).
     * @return int how many reservations were cancelled
     */
    public static function startMaintenance(int $equipmentId, int $byUserId): int
    {
        return self::changeStatus($equipmentId, 'MAINTENANCE', $byUserId, 'Equipment under maintenance');
    }

    /** Technician: Maintenance → Available (FR-15). Bookings cancelled earlier are not brought back. */
    public static function endMaintenance(int $equipmentId, int $byUserId): void
    {
        self::changeStatus($equipmentId, 'AVAILABLE', $byUserId, null);
    }

    private static function changeStatus(int $equipmentId, string $to, int $byUserId, ?string $cancelReason): int
    {
        return Database::transaction(function (PDO $pdo) use ($equipmentId, $to, $byUserId, $cancelReason): int {
            // booking locks the same row, so nobody can book between the status change and the cancellations
            $stmt = $pdo->prepare('SELECT status FROM equipment WHERE equipment_id = ? FOR UPDATE');
            $stmt->execute([$equipmentId]);
            $from = $stmt->fetchColumn();

            if ($from === false) {
                throw new BookingException('That equipment does not exist.');
            }
            if ($to !== 'RETIRED') {   // Technicians change the status, only the Administrator retires
                QualificationService::checkScope($byUserId, $equipmentId);
            }
            if ($from === $to) {
                throw new BookingException('This equipment is already ' . self::label($to) . '.');
            }
            if ($from === 'RETIRED') {
                throw new BookingException('This equipment is retired, so its status can no longer be changed.');
            }

            $pdo->prepare('UPDATE equipment SET status = ? WHERE equipment_id = ?')->execute([$to, $equipmentId]);
            Database::afterCommit(fn () => Logger::event('EQUIPMENT_STATUS', $byUserId, "equipment:$equipmentId", "$from to $to"));
            if ($to === 'RETIRED') {
                RequestService::cancelPending($pdo, $byUserId, 'Equipment retired', $equipmentId);   // BR-16
            }
            return $cancelReason === null ? 0 : ReservationService::cancelUpcoming($pdo, $byUserId, $cancelReason, $equipmentId);
        });
    }

    private static function label(string $status): string
    {
        return ['AVAILABLE' => 'available', 'MAINTENANCE' => 'under maintenance', 'RETIRED' => 'retired'][$status];
    }
}
