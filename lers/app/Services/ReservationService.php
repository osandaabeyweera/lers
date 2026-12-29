<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Models\Reservation;
use PDO;

/**
 * Business rules for booking (CRUD 2: Create, Update, Delete) and approval.
 *
 * Every change runs inside ONE transaction that first LOCKS the equipment row
 * (SELECT … FOR UPDATE). If two users try to book the same slot at the same
 * moment, the second one waits for the first to finish, then sees the new
 * booking in its overlap check and is refused. Two users can never get the
 * same confirmed slot (FR-21, NFR-06).
 */
final class ReservationService
{
    /** BR-04: reservations in these states block the slot. */
    public const BLOCKING = "(status IN ('PENDING_APPROVAL','CONFIRMED','IN_USE')
                               OR (status = 'HELD' AND hold_expires_at > NOW()))";

    /** What a Student is told after booking high-demand equipment. A Researcher can still book the time (CR-03). */
    public const SENT_FOR_APPROVAL = 'Booking sent for approval. While you wait, other Students can\'t book this time, but a Researcher still can.';

    /**
     * CR-03: on high-demand equipment a Researcher has priority, so a Student's
     * request that is only PENDING_APPROVAL does not block them. Only bookings
     * that are actually confirmed (or being used / held) do.
     */
    private const BLOCKING_CONFIRMED = "(status IN ('CONFIRMED','IN_USE')
                                         OR (status = 'HELD' AND hold_expires_at > NOW()))";

    /**
     * Step 1 of booking on the calendar (FR-20): keep the slot for 5 minutes while the user confirms.
     * The same rules are checked as for a booking. A user has one hold at a time: a new one replaces the old one.
     * @return int the reservation id
     */
    public static function hold(int $userId, int $equipmentId, string $start, string $end): int
    {
        return Database::transaction(function (PDO $pdo) use ($userId, $equipmentId, $start, $end): int {
            self::lockEquipment($pdo, $equipmentId);
            self::endHolds($pdo, $userId);
            self::lockAndCheck($pdo, $userId, $equipmentId, $start, $end, 0);

            $pdo->prepare(
                "INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status, hold_expires_at)
                 VALUES (?, ?, ?, ?, 'HELD', NOW() + INTERVAL " . HOLD_MINUTES . ' MINUTE)'
            )->execute([$userId, $equipmentId, $start, $end]);
            return (int) $pdo->lastInsertId();
        });
    }

    /**
     * Step 2 (FR-21): in a new transaction, check that the hold is still valid and every booking rule
     * again, then make it a booking. If a rule fails now, the hold ends and the slot is free (UC-02 8a).
     * @return string CONFIRMED or PENDING_APPROVAL, as for book()
     */
    public static function confirmHold(int $userId, int $reservationId, ?string $purpose): string
    {
        $equipmentId = self::equipmentOf($reservationId);
        try {
            return Database::transaction(function (PDO $pdo) use ($userId, $reservationId, $equipmentId, $purpose): string {
                self::lockEquipment($pdo, $equipmentId);
                $r = self::lockOwn($pdo, $userId, $reservationId);
                if (in_array($r['status'], ['CONFIRMED', 'PENDING_APPROVAL'], true)) {
                    throw new BookingException('This booking was already made. You can see it in My Reservations.');
                }
                if ($r['status'] !== 'HELD' || strtotime($r['hold_expires_at']) <= time()) {
                    throw new BookingException('Your hold has ended, so the slot was released. Please choose a time again.');
                }
                if (strtotime($r['start_time']) <= time()) {
                    throw new BookingException('The start time has passed. Please choose a later time.');
                }
                $status = self::lockAndCheck($pdo, $userId, $equipmentId, $r['start_time'], $r['end_time'], $reservationId);

                $pdo->prepare('UPDATE reservations SET status = ?, purpose = ?, hold_expires_at = NULL WHERE reservation_id = ?')
                    ->execute([$status, $purpose, $reservationId]);
                self::logBooking('BOOKING_MADE', $userId, $reservationId, $status);
                return $status;
            });
        } catch (BookingException $e) {
            // the transaction was rolled back, so the hold is still there: end it
            self::endHold(Database::get(), $userId, $reservationId);
            Logger::event('CONFIRM_FAILED', $userId, "reservation:$reservationId", $e->getMessage());
            throw $e;
        }
    }

    /** The user gives the slot back before the 5 minutes are over (UC-02 7a). */
    public static function releaseHold(int $userId, int $reservationId): void
    {
        if (!self::endHold(Database::get(), $userId, $reservationId)) {
            throw new BookingException('This slot is not held for you any more.');
        }
    }

    /**
     * CREATE a reservation in one step (the booking form).
     * @return string the new status: CONFIRMED, or PENDING_APPROVAL when a Student books flagged equipment (BR-05, CR-03)
     */
    public static function book(int $userId, int $equipmentId, string $start, string $end, ?string $purpose): string
    {
        return Database::transaction(function (PDO $pdo) use ($userId, $equipmentId, $start, $end, $purpose): string {
            self::lockEquipment($pdo, $equipmentId);
            self::endHolds($pdo, $userId);   // a slot they held on the calendar must not block their own booking
            $status = self::lockAndCheck($pdo, $userId, $equipmentId, $start, $end, 0);

            $pdo->prepare(
                'INSERT INTO reservations (user_id, equipment_id, start_time, end_time, purpose, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$userId, $equipmentId, $start, $end, $purpose, $status]);
            self::logBooking('BOOKING_MADE', $userId, (int) $pdo->lastInsertId(), $status);

            return $status;
        });
    }

    /**
     * UPDATE: move one of the user's own bookings to a new time / purpose.
     * A Student's new time on flagged equipment needs a fresh approval.
     */
    public static function reschedule(int $userId, int $reservationId, string $start, string $end, ?string $purpose): string
    {
        $equipmentId = self::equipmentOf($reservationId);

        return Database::transaction(function (PDO $pdo) use ($userId, $reservationId, $equipmentId, $start, $end, $purpose): string {
            // same lock order as decide(): equipment first, then the reservation. The other way round can deadlock.
            self::lockEquipment($pdo, $equipmentId);
            self::findChangeable($pdo, $userId, $reservationId);
            self::endHolds($pdo, $userId);
            $status = self::lockAndCheck($pdo, $userId, $equipmentId, $start, $end, $reservationId);

            $pdo->prepare(
                'UPDATE reservations
                    SET start_time = ?, end_time = ?, purpose = ?, status = ?, decided_by = NULL, decided_at = NULL
                  WHERE reservation_id = ?'
            )->execute([$start, $end, $purpose, $status, $reservationId]);
            self::logBooking('BOOKING_CHANGED', $userId, $reservationId, $status);

            return $status;
        });
    }

    /** DELETE (soft): the user cancels their own future booking (FR-24). The slot is freed at once. */
    public static function cancel(int $userId, int $reservationId): void
    {
        Database::transaction(function (PDO $pdo) use ($userId, $reservationId): void {
            self::findChangeable($pdo, $userId, $reservationId);
            $pdo->prepare(
                "UPDATE reservations
                    SET status = 'CANCELLED', cancelled_by = ?, cancelled_at = NOW(), cancel_reason = 'Cancelled by user'
                  WHERE reservation_id = ?"
            )->execute([$userId, $reservationId]);
        });
    }

    /**
     * Administrator decision on a PENDING_APPROVAL booking (FR-28).
     * Approve → CONFIRMED, but only if no confirmed booking has taken the slot meanwhile.
     * Reject  → REJECTED with a reason the Student sees (it can say which other time to request).
     * The equipment row and the request are locked, so a decision can't be made twice.
     */
    public static function decide(int $adminId, int $reservationId, bool $approve, ?string $reason = null): void
    {
        $equipmentId = self::equipmentOf($reservationId);

        Database::transaction(function (PDO $pdo) use ($adminId, $reservationId, $equipmentId, $approve, $reason): void {
            // same lock order as booking: equipment first, then the request
            self::lockEquipment($pdo, $equipmentId);
            $stmt = $pdo->prepare('SELECT status, start_time, end_time FROM reservations WHERE reservation_id = ? FOR UPDATE');
            $stmt->execute([$reservationId]);
            $r = $stmt->fetch();

            if (!$r || $r['status'] !== 'PENDING_APPROVAL') {
                throw new BookingException('This request is no longer pending. It may have been cancelled or already decided.');
            }
            if (strtotime($r['start_time']) <= time()) {
                throw new BookingException('This booking has already started, so it can no longer be approved.');
            }

            if ($approve) {
                // a Researcher may have confirmed the same slot after the Student asked (CR-03)
                $stmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM reservations
                      WHERE equipment_id = ? AND reservation_id <> ?
                        AND start_time < ? AND end_time > ? AND ' . self::BLOCKING_CONFIRMED
                );
                $stmt->execute([$equipmentId, $reservationId, $r['end_time'], $r['start_time']]);
                if ((int) $stmt->fetchColumn() > 0) {
                    Logger::event('BOOKING_CONFLICT', $adminId, "reservation:$reservationId", 'on approval');
                    throw new BookingException('A confirmed booking now overlaps this time, so it can\'t be approved. Reject it and ask the Student to request a different time.');
                }
            }

            $pdo->prepare(
                'UPDATE reservations
                    SET status = ?, decided_by = ?, decided_at = NOW(), rejection_reason = ?
                  WHERE reservation_id = ?'
            )->execute([$approve ? 'CONFIRMED' : 'REJECTED', $adminId, $approve ? null : $reason, $reservationId]);
        });
        Logger::event($approve ? 'REQUEST_APPROVED' : 'REQUEST_REJECTED', $adminId, "reservation:$reservationId");
    }

    /**
     * Check in (FR-31): opens a usage session and sets the booking to IN_USE.
     * The row is locked, so clicking twice can't open two sessions.
     */
    public static function checkIn(int $userId, int $reservationId): void
    {
        Database::transaction(function (PDO $pdo) use ($userId, $reservationId): void {
            $r      = self::lockOwn($pdo, $userId, $reservationId);
            $start  = strtotime($r['start_time']);
            $closes = date('H:i', $start + CHECKIN_GRACE_MINUTES * 60);

            if ($r['status'] === 'IN_USE') {
                throw new BookingException('You are already checked in to this booking.');
            }
            if ($r['status'] === 'NO_SHOW') {
                throw new BookingException("Check-in closed at $closes, so this booking was marked as a no-show.");
            }
            if ($r['status'] !== 'CONFIRMED') {
                throw new BookingException('Only a confirmed booking can be checked in.');
            }
            $window = self::checkInWindow($r['start_time'], time());
            if ($window === 'EARLY') {
                throw new BookingException('Check-in opens at ' . date('H:i', $start - CHECKIN_EARLY_MINUTES * 60)
                    . ' on ' . date('j M', $start) . '.');
            }
            if ($window === 'CLOSED') {
                throw new BookingException("Check-in closed at $closes.");
            }

            $pdo->prepare('INSERT INTO usage_sessions (reservation_id, check_in_at) VALUES (?, NOW())')->execute([$reservationId]);
            $pdo->prepare("UPDATE reservations SET status = 'IN_USE' WHERE reservation_id = ?")->execute([$reservationId]);
        });
    }

    /**
     * Check out (FR-32): closes the usage session and sets the booking to COMPLETED.
     * Allowed at any time after check-in, early or late (BR-08).
     *
     * @return array{0: int, 1: int}  [actual minutes, booked minutes]
     */
    public static function checkOut(int $userId, int $reservationId): array
    {
        return Database::transaction(function (PDO $pdo) use ($userId, $reservationId): array {
            $r = self::lockOwn($pdo, $userId, $reservationId);
            if ($r['status'] !== 'IN_USE') {
                throw new BookingException($r['status'] === 'COMPLETED'
                    ? 'You have already checked out of this booking.'
                    : 'You are not checked in to this booking.');
            }

            self::closeSession($pdo, $reservationId);

            $stmt = $pdo->prepare('SELECT TIMESTAMPDIFF(MINUTE, check_in_at, check_out_at) FROM usage_sessions WHERE reservation_id = ?');
            $stmt->execute([$reservationId]);
            return [(int) $stmt->fetchColumn(), intdiv(strtotime($r['end_time']) - strtotime($r['start_time']), 60)];
        });
    }

    /**
     * BR-09: cancel the bookings nobody has checked in to yet: for one item of equipment,
     * for one user (account deactivated), or for both (qualification revoked). $byUserId and $reason are saved, and the
     * owner sees the reason on their dashboard.
     *
     * Call it inside a transaction that has locked the equipment row(s), after LifecycleSweeper::run().
     * The rows are updated one at a time by id, for the same reason as in LifecycleSweeper.
     */
    public static function cancelUpcoming(PDO $pdo, int $byUserId, string $reason, ?int $equipmentId, ?int $userId = null): int
    {
        if ($equipmentId === null && $userId === null) {
            throw new \InvalidArgumentException('Give an equipment id, a user id or both.');
        }
        $stmt = $pdo->prepare('SELECT reservation_id FROM reservations WHERE (? IS NULL OR equipment_id = ?) AND (? IS NULL OR user_id = ?) AND ' . Reservation::UPCOMING);
        $stmt->execute([$equipmentId, $equipmentId, $userId, $userId]);

        $cancel = $pdo->prepare(
            "UPDATE reservations SET status = 'CANCELLED', cancelled_by = ?, cancelled_at = NOW(), cancel_reason = ?
              WHERE reservation_id = ? AND " . Reservation::UPCOMING
        );
        $count = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $cancel->execute([$byUserId, $reason, $id]);
            if ($cancel->rowCount() > 0) {
                $count++;
                Database::afterCommit(fn () => Logger::event('SYSTEM_CANCELLED', $byUserId, "reservation:$id", $reason));
            }
        }
        return $count;
    }

    /**
     * Close the sessions a user still has open, at the time of the change. Used when their account is
     * deactivated: they can't sign in to check out, and nobody else can do it for them (FR-34).
     * Call it inside a transaction.
     * @return int how many sessions were closed
     */
    public static function closeSessions(PDO $pdo, int $byUserId, string $reason, int $userId): int
    {
        // FOR UPDATE reads the newest rows, so a check-in saved a moment ago is not missed
        $stmt = $pdo->prepare("SELECT reservation_id FROM reservations WHERE user_id = ? AND status = 'IN_USE' FOR UPDATE");
        $stmt->execute([$userId]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            self::closeSession($pdo, (int) $id);
            Database::afterCommit(fn () => Logger::event('SESSION_CLOSED', $byUserId, "reservation:$id", $reason));
        }
        return count($ids);
    }

    private static function closeSession(PDO $pdo, int $reservationId): void
    {
        $pdo->prepare('UPDATE usage_sessions SET check_out_at = NOW() WHERE reservation_id = ? AND check_out_at IS NULL')
            ->execute([$reservationId]);
        $pdo->prepare("UPDATE reservations SET status = 'COMPLETED' WHERE reservation_id = ?")->execute([$reservationId]);
    }

    /** Written only once the booking is really saved. */
    private static function logBooking(string $event, int $userId, int $reservationId, string $status): void
    {
        Database::afterCommit(fn () => Logger::event($event, $userId, "reservation:$reservationId", $status));
    }

    /** BR-07: is check-in 'EARLY', 'OPEN' or 'CLOSED' at the moment $now? Both ends of the window count as open. */
    public static function checkInWindow(string $startTime, int $now): string
    {
        $start = strtotime($startTime);
        return match (true) {
            $now < $start - CHECKIN_EARLY_MINUTES * 60 => 'EARLY',
            $now > $start + CHECKIN_GRACE_MINUTES * 60 => 'CLOSED',
            default                                    => 'OPEN',
        };
    }

    /**
     * The first free slot of the same length on this equipment: later the same day
     * first, then the following days (up to 7 days ahead), inside lab hours (BR-01).
     * Shown to the Administrator as a hint for the rejection message ("please request … instead").
     *
     * $afterRequest = true skips the requested slot itself (used when it isn't in conflict).
     *
     * @return array{0: string, 1: string}|null  [start, end] as 'Y-m-d H:i:s', or null if none found
     */
    public static function suggestSlot(int $equipmentId, string $requestedStart, string $requestedEnd, int $excludeId,
                                       bool $afterRequest = false): ?array
    {
        $length = strtotime($requestedEnd) - strtotime($requestedStart);
        $day    = strtotime(date('Y-m-d', strtotime($requestedStart)));

        $stmt = Database::get()->prepare(
            'SELECT start_time, end_time FROM reservations
              WHERE equipment_id = ? AND reservation_id <> ?
                AND end_time > ? AND start_time < ? AND ' . self::BLOCKING
        );
        $stmt->execute([$equipmentId, $excludeId, date('Y-m-d H:i:s', $day), date('Y-m-d H:i:s', $day + 8 * 86400)]);
        $taken = array_map(fn ($b) => [strtotime($b['start_time']), strtotime($b['end_time'])], $stmt->fetchAll());

        for ($d = 0; $d < 7; $d++) {
            $date  = date('Y-m-d', $day + $d * 86400);
            $close = strtotime($date . ' ' . LAB_CLOSE);
            $first = strtotime($date . ' ' . LAB_OPEN);
            if ($d === 0) {
                // same day: start at the requested time, or just after it when the requested time itself is free
                $first = max($first, strtotime($afterRequest ? $requestedEnd : $requestedStart));
            }
            for ($s = $first; $s + $length <= $close; $s += SLOT_MINUTES * 60) {
                $e = $s + $length;
                if ($s <= time()) {
                    continue;
                }
                $free = true;
                foreach ($taken as [$ts, $te]) {
                    if ($s < $te && $e > $ts) {
                        $free = false;
                        break;
                    }
                }
                if ($free) {
                    return [date('Y-m-d H:i:s', $s), date('Y-m-d H:i:s', $e)];
                }
            }
        }
        return null;
    }

    // ------------------------------------------------------------------ locking

    /**
     * Which equipment a reservation is for (0 if there is no such reservation). It never changes.
     *
     * Call this BEFORE the transaction. In MySQL's REPEATABLE READ, the first plain SELECT of a
     * transaction fixes what every later plain SELECT can see. If that happens before the wait for
     * the lock, the overlap check misses a booking saved during the wait.
     */
    private static function equipmentOf(int $reservationId): int
    {
        $stmt = Database::get()->prepare('SELECT equipment_id FROM reservations WHERE reservation_id = ?');
        $stmt->execute([$reservationId]);
        return (int) $stmt->fetchColumn();
    }

    /** Wait for, then hold, the equipment row until COMMIT. Must be the first statement of the transaction. */
    private static function lockEquipment(PDO $pdo, int $equipmentId): void
    {
        $pdo->prepare('SELECT equipment_id FROM equipment WHERE equipment_id = ? FOR UPDATE')->execute([$equipmentId]);
    }

    /** End all of the user's holds. Call it after lockEquipment(): its SELECT fixes what the transaction can see. */
    private static function endHolds(PDO $pdo, int $userId): void
    {
        $stmt = $pdo->prepare("SELECT reservation_id FROM reservations WHERE user_id = ? AND status = 'HELD'");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            self::endHold($pdo, $userId, (int) $id);
        }
    }

    /** HELD → EXPIRED for one hold. @return bool false if it was not a hold of this user */
    private static function endHold(PDO $pdo, int $userId, int $reservationId): bool
    {
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'EXPIRED' WHERE reservation_id = ? AND user_id = ? AND status = 'HELD'");
        $stmt->execute([$reservationId, $userId]);
        return $stmt->rowCount() > 0;
    }

    // ------------------------------------------------------------------ rules

    /**
     * Lock the equipment row, then check every rule again on the server.
     * @return string the status the booking should get (CONFIRMED or PENDING_APPROVAL)
     */
    private static function lockAndCheck(PDO $pdo, int $userId, int $equipmentId, string $start, string $end, int $excludeId): string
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

        // The booker's role, read from the database (never trusted from the browser). An Administrator
        // may have deactivated the account or changed its role while this request waited for the lock.
        $stmt = $pdo->prepare('SELECT r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ? AND u.is_active');
        $stmt->execute([$userId]);
        $role      = $stmt->fetchColumn();
        if (!in_array($role, Auth::LAB_USER_ROLES, true)) {
            throw new BookingException('Your account can no longer make bookings.');
        }
        $flagged   = (bool) $equipment['requires_approval'];
        $priority  = $flagged && $role === 'RESEARCHER';   // CR-03: Researchers go ahead of pending Student requests

        // 4. BR-04: no overlap with another blocking reservation.
        //    Two bookings overlap when  new.start < existing.end  AND  new.end > existing.start
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM reservations
              WHERE equipment_id = ? AND reservation_id <> ?
                AND start_time < ? AND end_time > ?
                AND ' . ($priority ? self::BLOCKING_CONFIRMED : self::BLOCKING)
        );
        $stmt->execute([$equipmentId, $excludeId, $end, $start]);
        if ((int) $stmt->fetchColumn() > 0) {
            Logger::event('BOOKING_CONFLICT', $userId, "equipment:$equipmentId", "$start to $end");
            throw new BookingException('This time overlaps another booking for this equipment. Please choose a different time.');
        }

        // 5. BR-05 as amended by CR-03: only Students need approval on flagged equipment
        return $flagged && $role === 'STUDENT' ? 'PENDING_APPROVAL' : 'CONFIRMED';
    }

    /** The user's own reservation, locked until COMMIT. Someone else's id gives the same answer as a missing one. */
    private static function lockOwn(PDO $pdo, int $userId, int $reservationId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM reservations WHERE reservation_id = ? AND user_id = ? FOR UPDATE');
        $stmt->execute([$reservationId, $userId]);
        return $stmt->fetch() ?: throw new BookingException('Reservation not found.');
    }

    /** The user's own reservation, locked, and still allowed to change (future CONFIRMED / PENDING_APPROVAL). */
    private static function findChangeable(PDO $pdo, int $userId, int $reservationId): array
    {
        $reservation = self::lockOwn($pdo, $userId, $reservationId);
        if (!in_array($reservation['status'], ['CONFIRMED', 'PENDING_APPROVAL'], true)
            || strtotime($reservation['start_time']) <= time()) {
            throw new BookingException('This reservation has already started or is closed, so it can no longer be changed.');
        }
        return $reservation;
    }
}
