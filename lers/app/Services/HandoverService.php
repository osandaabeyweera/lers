<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use PDO;

/**
 * What a Technician records when equipment changes hands (CR-05): collection (FR-31), return (FR-32),
 * an early no-show (FR-53) and corrections (FR-54).
 *
 * Every change locks the equipment row first and then the reservation, the same order as booking.
 * So two Technicians can't hand over one item twice (BR-18), and clicking twice can't save two sessions.
 */
final class HandoverService
{
    /** The conditions in which equipment counts as damaged (FR-52, BR-21). */
    public const DAMAGED = ['DAMAGED', 'NOT_WORKING'];

    /** @param array{condition: string, note: ?string} $state checked by Validation::condition() */
    public static function collect(int $technicianId, int $reservationId, array $state): void
    {
        self::change($technicianId, $reservationId, function (PDO $pdo, array $r, string $equipmentStatus) use ($technicianId, $reservationId, $state): void {
            if ($r['status'] === 'IN_USE') {
                throw new BookingException('This collection is already recorded.');
            }
            if ($r['status'] === 'NO_SHOW') {
                throw new BookingException('This booking was marked as a no-show. If the equipment was collected, correct the record.');
            }
            if ($r['status'] !== 'CONFIRMED') {
                throw new BookingException('Only a confirmed booking can be collected.');
            }
            $now    = time();
            $window = self::collectionWindow($r['start_time'], $r['end_time'], $now);
            if ($window === 'EARLY') {
                $opens = strtotime($r['start_time']) - COLLECT_EARLY_MINUTES * 60;
                throw new BookingException('This booking can be collected from ' . date('H:i', $opens) . ' on ' . date('j M', $opens) . '.');
            }
            if ($window === 'CLOSED') {
                throw new BookingException('This booking has ended. If the equipment was collected, correct the record.');
            }
            if ($equipmentStatus !== 'AVAILABLE') {
                throw new BookingException('This equipment is not available (' . strtolower($equipmentStatus) . ').');
            }
            $holder = self::holder($pdo, (int) $r['equipment_id']);
            if ($holder !== null) {
                throw new BookingException("$holder still has this equipment. Record its return first.");
            }
            if (strtotime($r['start_time']) > $now) {
                // the few minutes before the start may belong to somebody else's booking
                $stmt = $pdo->prepare("SELECT end_time FROM reservations WHERE equipment_id = ? AND reservation_id <> ? AND status = 'CONFIRMED'
                                          AND start_time <= NOW() AND end_time > NOW() LIMIT 1");
                $stmt->execute([$r['equipment_id'], $reservationId]);
                if ($end = $stmt->fetchColumn()) {
                    throw new BookingException('Another user has booked this equipment until ' . substr($end, 11, 5) . '. If they are not coming, mark their booking as a no-show first.');
                }
            }

            $pdo->prepare('INSERT INTO usage_sessions (reservation_id, check_in_at, condition_out, note_out, collected_by) VALUES (?, NOW(), ?, ?, ?)')
                ->execute([$reservationId, $state['condition'], $state['note'], $technicianId]);
            self::setStatus($pdo, $reservationId, 'IN_USE');
            self::log('EQUIPMENT_COLLECTED', $technicianId, $reservationId, $state['condition']);
        });
    }

    /**
     * Allowed at any time after the collection, early or late (BR-08).
     *
     * @param ?bool $broken FR-52: also set damaged equipment to Maintenance, which cancels its upcoming bookings; null = not answered
     * @return array{used: int, booked: int, cancelled: int} minutes, minutes, bookings
     */
    public static function returned(int $technicianId, int $reservationId, array $state, ?bool $broken): array
    {
        return self::change($technicianId, $reservationId, function (PDO $pdo, array $r, string $equipmentStatus) use ($technicianId, $reservationId, $state, $broken): array {
            if ($r['status'] !== 'IN_USE') {
                throw new BookingException($r['status'] === 'COMPLETED' ? 'This return is already recorded.' : 'This equipment has not been collected.');
            }
            $damaged = in_array($state['condition'], self::DAMAGED, true) && $equipmentStatus === 'AVAILABLE';
            if ($damaged && $broken === null) {
                throw new BookingException('Choose whether to set the equipment to maintenance.');
            }
            $pdo->prepare('UPDATE usage_sessions SET check_out_at = NOW(), condition_in = ?, note_in = ?, returned_by = ? WHERE reservation_id = ?')
                ->execute([$state['condition'], $state['note'], $technicianId, $reservationId]);
            self::setStatus($pdo, $reservationId, 'COMPLETED');
            self::log('EQUIPMENT_RETURNED', $technicianId, $reservationId, $state['condition']);

            $cancelled = 0;
            if ($damaged && $broken) {
                $cancelled = EquipmentService::setStatus($pdo, (int) $r['equipment_id'], 'AVAILABLE', 'MAINTENANCE', $technicianId, 'BROKEN', $state['note']);
            }
            $stmt = $pdo->prepare('SELECT TIMESTAMPDIFF(MINUTE, check_in_at, check_out_at) FROM usage_sessions WHERE reservation_id = ?');
            $stmt->execute([$reservationId]);
            return ['used' => (int) $stmt->fetchColumn(), 'cancelled' => $cancelled,
                    'booked' => intdiv(strtotime($r['end_time']) - strtotime($r['start_time']), 60)];
        });
    }

    /** FR-53: the rest of the time is free for others at once. */
    public static function markNoShow(int $technicianId, int $reservationId): void
    {
        self::change($technicianId, $reservationId, function (PDO $pdo, array $r) use ($technicianId, $reservationId): void {
            if ($r['status'] !== 'CONFIRMED') {
                throw new BookingException('Only a confirmed booking that nobody collected can be a no-show.');
            }
            $from = strtotime($r['start_time']) + NO_SHOW_AFTER_MINUTES * 60;
            if (time() < $from) {
                throw new BookingException('This booking can be marked as a no-show from ' . date('H:i', $from) . ' on ' . date('j M', $from) . '.');
            }
            $holder = self::holder($pdo, (int) $r['equipment_id']);
            if ($holder !== null) {   // BR-19: the user could not collect it
                throw new BookingException("$holder still has this equipment, so this is not a no-show. Record its return first.");
            }
            self::setStatus($pdo, $reservationId, 'NO_SHOW');
            self::log('NO_SHOW_MARKED', $technicianId, $reservationId);
        });
    }

    /**
     * FR-54, BR-20: the real times and conditions, entered later. The values from before are kept in usage_corrections.
     *
     * @param array $new checked by Validation::correction(): check_in_at, check_out_at (null = still out),
     *                   condition_out, note_out, condition_in, note_in, reason
     * @return string the new status
     */
    public static function correct(int $technicianId, int $reservationId, array $new): string
    {
        return self::change($technicianId, $reservationId, function (PDO $pdo, array $r) use ($technicianId, $reservationId, $new): string {
            if (!in_array($r['status'], ['NO_SHOW', 'COMPLETED'], true)) {
                throw new BookingException('Only a no-show or a used booking can be corrected.');
            }
            if ($r['status'] === 'COMPLETED' && $new['check_out_at'] === null) {
                throw new BookingException('Enter when the equipment was returned.');
            }
            $stmt = $pdo->prepare('SELECT * FROM usage_sessions WHERE reservation_id = ?');
            $stmt->execute([$reservationId]);
            $old = $stmt->fetch() ?: [];

            // the form shows whole minutes: a time that was not changed keeps its seconds
            foreach (['check_in_at', 'check_out_at'] as $field) {
                if ($new[$field] !== null && substr($old[$field] ?? '', 0, 16) === substr($new[$field], 0, 16)) {
                    $new[$field] = $old[$field];
                }
            }
            self::checkTimes($pdo, $r, $new, $old);

            $values = [$new['check_in_at'], $new['check_out_at'], $new['condition_out'], $new['note_out'], $new['condition_in'], $new['note_in']];
            if ($old === []) {
                $pdo->prepare('INSERT INTO usage_sessions (check_in_at, check_out_at, condition_out, note_out, condition_in, note_in, collected_by, returned_by, reservation_id)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([...$values, $technicianId, $new['check_out_at'] === null ? null : $technicianId, $reservationId]);
            } else {
                $pdo->prepare('UPDATE usage_sessions SET check_in_at = ?, check_out_at = ?, condition_out = ?, note_out = ?, condition_in = ?, note_in = ? WHERE reservation_id = ?')
                    ->execute([...$values, $reservationId]);
            }
            $status = $new['check_out_at'] === null ? 'IN_USE' : 'COMPLETED';
            self::setStatus($pdo, $reservationId, $status);

            $row = ['reservation_id' => $reservationId, 'old_status' => $r['status'], 'new_status' => $status, 'reason' => $new['reason'], 'corrected_by' => $technicianId];
            foreach (['check_in_at', 'check_out_at', 'condition_out', 'condition_in', 'note_out', 'note_in'] as $field) {
                $row["old_$field"] = $old[$field] ?? null;
                $row["new_$field"] = $new[$field];
            }
            $pdo->prepare('INSERT INTO usage_corrections (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')')
                ->execute(array_values($row));
            self::log('USAGE_CORRECTED', $technicianId, $reservationId, "{$r['status']} to $status");
            return $status;
        });
    }

    /** BR-07: can equipment be collected at the moment $now? 'EARLY', 'OPEN' or 'CLOSED'. Closed from the end of the booking on. */
    public static function collectionWindow(string $startTime, string $endTime, int $now): string
    {
        return match (true) {
            $now < strtotime($startTime) - COLLECT_EARLY_MINUTES * 60 => 'EARLY',
            $now >= strtotime($endTime)                               => 'CLOSED',
            default                                                   => 'OPEN',
        };
    }

    // ------------------------------------------------------------------ helpers

    /** Run $work($pdo, reservation row, equipment status) with both rows locked, once the Technician's scope is checked (BR-17). */
    private static function change(int $technicianId, int $reservationId, callable $work): mixed
    {
        $equipmentId = ReservationService::equipmentOf($reservationId);   // before the transaction, see there
        return Database::transaction(function (PDO $pdo) use ($technicianId, $reservationId, $equipmentId, $work): mixed {
            $equipmentStatus = QualificationService::lockEquipment($pdo, $equipmentId);
            if ($equipmentStatus === null) {
                throw new BookingException('Reservation not found.');
            }
            QualificationService::checkScope($technicianId, $equipmentId);
            $stmt = $pdo->prepare('SELECT * FROM reservations WHERE reservation_id = ? FOR UPDATE');
            $stmt->execute([$reservationId]);
            return $work($pdo, $stmt->fetch(), $equipmentStatus);
        });
    }

    private static function checkTimes(PDO $pdo, array $r, array $new, array $old): void
    {
        [$in, $out] = [$new['check_in_at'], $new['check_out_at']];
        $changedIn  = $in !== ($old['check_in_at'] ?? null);

        if ($changedIn && self::collectionWindow($r['start_time'], $r['end_time'], strtotime($in)) !== 'OPEN') {
            throw new BookingException('The collection must be between ' . date('H:i', strtotime($r['start_time']) - COLLECT_EARLY_MINUTES * 60)
                . ' and ' . substr($r['end_time'], 11, 5) . ' on ' . date('j M Y', strtotime($r['start_time'])) . '.');
        }
        if ($out !== null && ($out < $in || ($out === $in && ($changedIn || $out !== $old['check_out_at'])))) {
            throw new BookingException('The return must be after the collection.');
        }
        if (max($in, $out ?? $in) > date('Y-m-d H:i:s')) {
            throw new BookingException('The times can\'t be in the future.');
        }

        // BR-20: the item was with one user at a time. A return and the next collection may be in the same minute.
        $stmt = $pdo->prepare(
            "SELECT u.full_name, s.check_in_at, s.check_out_at
               FROM usage_sessions s
               JOIN reservations o ON o.reservation_id = s.reservation_id
               JOIN users u        ON u.user_id = o.user_id
              WHERE o.equipment_id = ? AND o.reservation_id <> ?
                AND (? IS NULL OR s.check_in_at < ?) AND (s.check_out_at IS NULL OR s.check_out_at >= ? + INTERVAL 1 MINUTE)
              ORDER BY s.check_in_at LIMIT 1"
        );
        $stmt->execute([$r['equipment_id'], $r['reservation_id'], $out, $out, $in]);
        if ($other = $stmt->fetch()) {
            throw new BookingException($other['full_name'] . ' had this equipment from ' . date('j M H:i', strtotime($other['check_in_at']))
                . ($other['check_out_at'] ? ' to ' . date('j M H:i', strtotime($other['check_out_at'])) : ' and has not returned it')
                . ', so these times overlap.');
        }
    }

    /** Who has the item now, or null (BR-18). */
    private static function holder(PDO $pdo, int $equipmentId): ?string
    {
        $stmt = $pdo->prepare("SELECT u.full_name FROM reservations r JOIN users u ON u.user_id = r.user_id
                                WHERE r.equipment_id = ? AND r.status = 'IN_USE' LIMIT 1");
        $stmt->execute([$equipmentId]);
        return $stmt->fetchColumn() ?: null;
    }

    private static function setStatus(PDO $pdo, int $reservationId, string $status): void
    {
        $pdo->prepare('UPDATE reservations SET status = ? WHERE reservation_id = ?')->execute([$status, $reservationId]);
    }

    private static function log(string $event, int $technicianId, int $reservationId, string $detail = ''): void
    {
        Database::afterCommit(fn () => Logger::event($event, $technicianId, "reservation:$reservationId", $detail));
    }
}
