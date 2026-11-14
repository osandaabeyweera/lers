<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use Throwable;

/**
 * Business rules for booking (CRUD 2: Create, Update, Delete).
 *
 * Every change runs inside ONE transaction that first LOCKS the equipment row
 * (SELECT … FOR UPDATE). If two users try to book the same slot at the same
 * moment, the second one waits for the first to finish, then sees the new
 * booking in its overlap check and is refused. Two users can never get the
 * same slot (FR-21, NFR-06).
 */
final class ReservationService
{
    /** BR-04: reservations in these states block the slot for everyone else. */
    private const BLOCKING = "(status IN ('PENDING_APPROVAL','CONFIRMED','IN_USE')
                               OR (status = 'HELD' AND hold_expires_at > NOW()))";

    /**
     * CREATE a reservation.
     * @return string the new status: CONFIRMED, or PENDING_APPROVAL for flagged equipment (BR-05)
     */
    public static function book(int $userId, int $equipmentId, string $start, string $end, ?string $purpose): string
    {
        return self::inTransaction(function (PDO $pdo) use ($userId, $equipmentId, $start, $end, $purpose): string {
            $equipment = self::lockAndCheck($pdo, $userId, $equipmentId, $start, $end, 0);
            $status    = $equipment['requires_approval'] ? 'PENDING_APPROVAL' : 'CONFIRMED';

            $pdo->prepare(
                'INSERT INTO reservations (user_id, equipment_id, start_time, end_time, purpose, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$userId, $equipmentId, $start, $end, $purpose, $status]);

            return $status;
        });
    }

    /**
     * UPDATE: move one of the user's own bookings to a new time / purpose.
     * A new time for flagged equipment needs a fresh approval.
     */
    public static function reschedule(int $userId, int $reservationId, string $start, string $end, ?string $purpose): string
    {
        return self::inTransaction(function (PDO $pdo) use ($userId, $reservationId, $start, $end, $purpose): string {
            $current = self::findChangeable($pdo, $userId, $reservationId);
            $equipment = self::lockAndCheck($pdo, $userId, (int) $current['equipment_id'], $start, $end, $reservationId);
            $status    = $equipment['requires_approval'] ? 'PENDING_APPROVAL' : 'CONFIRMED';

            $pdo->prepare(
                'UPDATE reservations
                    SET start_time = ?, end_time = ?, purpose = ?, status = ?, decided_by = NULL, decided_at = NULL
                  WHERE reservation_id = ?'
            )->execute([$start, $end, $purpose, $status, $reservationId]);

            return $status;
        });
    }

    /** DELETE (soft): the user cancels their own future booking (FR-24). The slot is freed at once. */
    public static function cancel(int $userId, int $reservationId): void
    {
        self::inTransaction(function (PDO $pdo) use ($userId, $reservationId): void {
            self::findChangeable($pdo, $userId, $reservationId);
            $pdo->prepare(
                "UPDATE reservations
                    SET status = 'CANCELLED', cancelled_by = ?, cancelled_at = NOW(), cancel_reason = 'Cancelled by user'
                  WHERE reservation_id = ?"
            )->execute([$userId, $reservationId]);
        });
    }

    // ------------------------------------------------------------------ rules

    /**
     * Lock the equipment row, then check every rule again on the server.
     * @return array the equipment row
     */
    private static function lockAndCheck(PDO $pdo, int $userId, int $equipmentId, string $start, string $end, int $excludeId): array
    {
        // 1. lock the equipment row until COMMIT
        $stmt = $pdo->prepare('SELECT equipment_id, status, requires_approval FROM equipment WHERE equipment_id = ? FOR UPDATE');
        $stmt->execute([$equipmentId]);
        $equipment = $stmt->fetch();
        if (!$equipment) {
            throw new BookingException('That equipment does not exist.');
        }

        // 2. BR-02: equipment must be AVAILABLE
        if ($equipment['status'] !== 'AVAILABLE') {
            throw new BookingException('This equipment is not available for booking (' . strtolower($equipment['status']) . ').');
        }

        // 3. BR-02: the user must hold an active qualification
        $stmt = $pdo->prepare('SELECT 1 FROM qualifications WHERE user_id = ? AND equipment_id = ? AND revoked_at IS NULL');
        $stmt->execute([$userId, $equipmentId]);
        if (!$stmt->fetchColumn()) {
            throw new BookingException('You are not qualified to use this equipment. A Technician grants qualifications after training.');
        }

        // 4. BR-04: no overlap with another blocking reservation.
        //    Two bookings overlap when  new.start < existing.end  AND  new.end > existing.start
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM reservations
              WHERE equipment_id = ? AND reservation_id <> ?
                AND start_time < ? AND end_time > ?
                AND ' . self::BLOCKING
        );
        $stmt->execute([$equipmentId, $excludeId, $end, $start]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new BookingException('This time overlaps another booking for this equipment. Please choose a different time.');
        }

        return $equipment;
    }

    /** The user's own reservation, locked, and still allowed to change (future CONFIRMED / PENDING_APPROVAL). */
    private static function findChangeable(PDO $pdo, int $userId, int $reservationId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM reservations WHERE reservation_id = ? AND user_id = ? FOR UPDATE');
        $stmt->execute([$reservationId, $userId]);
        $reservation = $stmt->fetch();

        if (!$reservation) {
            throw new BookingException('Reservation not found.');
        }
        if (!in_array($reservation['status'], ['CONFIRMED', 'PENDING_APPROVAL'], true)
            || strtotime($reservation['start_time']) <= time()) {
            throw new BookingException('This reservation has already started or is closed, so it can no longer be changed.');
        }
        return $reservation;
    }

    /** Run $work inside BEGIN … COMMIT; ROLLBACK if anything goes wrong. */
    private static function inTransaction(callable $work): mixed
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $result = $work($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
