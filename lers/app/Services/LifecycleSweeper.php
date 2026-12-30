<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use PDO;

/**
 * Status changes that happen because time has passed (BR-11). There is no scheduled
 * job: controllers call run() before they read or change reservations.
 */
final class LifecycleSweeper
{
    /** Which rows are due: [current status, time condition, new status]. */
    private const RULES = [
        ['HELD',             'hold_expires_at <= NOW()', 'EXPIRED'],                                               // BR-03
        ['PENDING_APPROVAL', 'start_time <= NOW()',      'EXPIRED'],                                               // BR-06
        ['CONFIRMED',        'end_time <= NOW()',        'NO_SHOW'],                                               // BR-07
    ];

    public static function run(): void
    {
        $pdo = Database::get();
        self::cancelNotAvailable($pdo);
        foreach (self::RULES as [$from, $due, $to]) {
            $ids = $pdo->query("SELECT reservation_id FROM reservations WHERE status = '$from' AND $due")
                       ->fetchAll(PDO::FETCH_COLUMN);

            // One row per statement: a single UPDATE over a range also locks the gaps between
            // rows, and could deadlock with someone booking or checking in at the same moment.
            // The conditions are checked again in case the row changed since the SELECT.
            $update = $pdo->prepare("UPDATE reservations SET status = '$to' WHERE reservation_id = ? AND status = '$from' AND $due");
            foreach ($ids as $id) {
                $update->execute([$id]);
            }
        }
    }

    /**
     * BR-19: a booking that ended while an earlier user still had the equipment is not a no-show.
     * Runs before the rules above, which would mark it as one.
     */
    private static function cancelNotAvailable(PDO $pdo): void
    {
        $ids = $pdo->query(
            "SELECT r.reservation_id FROM reservations r
              WHERE r.status = 'CONFIRMED' AND r.end_time <= NOW()
                AND EXISTS (SELECT 1 FROM usage_sessions s JOIN reservations o ON o.reservation_id = s.reservation_id
                             WHERE o.equipment_id = r.equipment_id AND o.start_time < r.start_time
                               AND s.check_in_at < r.end_time AND (s.check_out_at IS NULL OR s.check_out_at >= r.end_time))"
        )->fetchAll(PDO::FETCH_COLUMN);

        // no cancelled_by: nobody decided it
        $cancel = $pdo->prepare("UPDATE reservations SET status = 'CANCELLED', cancelled_at = NOW(), cancel_reason = 'Equipment was not returned in time'
                                  WHERE reservation_id = ? AND status = 'CONFIRMED' AND end_time <= NOW()");
        foreach ($ids as $id) {
            $cancel->execute([$id]);
            if ($cancel->rowCount() > 0) {
                Logger::event('SYSTEM_CANCELLED', null, "reservation:$id", 'Equipment was not returned in time');
            }
        }
    }
}
