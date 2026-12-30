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
    /** Why equipment is in Maintenance (FR-55). */
    public const MAINTENANCE_REASONS = ['PLANNED' => 'Planned maintenance', 'BROKEN' => 'Broken'];

    /** The Administrator adds an item (FR-09). Its status history starts now. */
    public static function create(int $adminId, array $data): void
    {
        Database::transaction(function (PDO $pdo) use ($adminId, $data): void {
            self::startHistory($pdo, Equipment::create($data), 'AVAILABLE', $adminId);
        });
    }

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
        return self::changeStatus($equipmentId, 'RETIRED', $byUserId);
    }

    /**
     * Technician: Available → Maintenance (FR-15), because of planned maintenance or because it is broken (FR-55).
     * @param string $reason a key of MAINTENANCE_REASONS
     * @return int how many reservations were cancelled
     */
    public static function startMaintenance(int $equipmentId, int $byUserId, string $reason, ?string $note): int
    {
        return self::changeStatus($equipmentId, 'MAINTENANCE', $byUserId, $reason, $note);
    }

    /** Technician: Maintenance → Available (FR-15). Bookings cancelled earlier are not brought back. */
    public static function endMaintenance(int $equipmentId, int $byUserId): void
    {
        self::changeStatus($equipmentId, 'AVAILABLE', $byUserId);
    }

    private static function changeStatus(int $equipmentId, string $to, int $byUserId, ?string $reason = null, ?string $note = null): int
    {
        return Database::transaction(function (PDO $pdo) use ($equipmentId, $to, $byUserId, $reason, $note): int {
            // booking locks the same row, so nobody can book between the status change and the cancellations
            $from = QualificationService::lockEquipment($pdo, $equipmentId);
            if ($from === null) {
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
            return self::setStatus($pdo, $equipmentId, $from, $to, $byUserId, $reason, $note);
        });
    }

    /**
     * Save the status and its history (FR-55), and cancel what can't go on. Call it inside a
     * transaction that has locked the equipment row and checked that the change is allowed.
     * @return int how many reservations were cancelled
     */
    public static function setStatus(PDO $pdo, int $equipmentId, string $from, string $to, int $byUserId, ?string $reason = null, ?string $note = null): int
    {
        $pdo->prepare('UPDATE equipment SET status = ? WHERE equipment_id = ?')->execute([$to, $equipmentId]);
        $pdo->prepare('UPDATE equipment_status_history SET ended_at = NOW() WHERE equipment_id = ? AND ended_at IS NULL')->execute([$equipmentId]);
        self::startHistory($pdo, $equipmentId, $to, $byUserId, $reason, $note);
        Database::afterCommit(fn () => Logger::event('EQUIPMENT_STATUS', $byUserId, "equipment:$equipmentId", "$from to $to"));
        if ($to === 'RETIRED') {
            RequestService::cancelPending($pdo, $byUserId, 'Equipment retired', $equipmentId);   // BR-16
        }
        return $to === 'AVAILABLE' ? 0 : ReservationService::cancelUpcoming($pdo, $byUserId,
            $to === 'RETIRED' ? 'Equipment retired' : 'Equipment under maintenance', $equipmentId);
    }

    private static function startHistory(PDO $pdo, int $equipmentId, string $status, int $byUserId, ?string $reason = null, ?string $note = null): void
    {
        $pdo->prepare('INSERT INTO equipment_status_history (equipment_id, status, reason, note, changed_by, started_at) VALUES (?, ?, ?, ?, ?, NOW())')
            ->execute([$equipmentId, $status, $reason, $note, $byUserId]);
    }

    private static function label(string $status): string
    {
        return ['AVAILABLE' => 'available', 'MAINTENANCE' => 'under maintenance', 'RETIRED' => 'retired'][$status];
    }
}
