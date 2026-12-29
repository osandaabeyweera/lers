<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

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
        ['CONFIRMED', 'start_time < NOW() - INTERVAL ' . CHECKIN_GRACE_MINUTES . ' MINUTE', 'NO_SHOW'],            // BR-07
    ];

    public static function run(): void
    {
        $pdo = Database::get();
        foreach (self::RULES as [$from, $due, $to]) {
            $ids = $pdo->query("SELECT reservation_id FROM reservations WHERE status = '$from' AND $due")
                       ->fetchAll(\PDO::FETCH_COLUMN);

            // One row per statement: a single UPDATE over a range also locks the gaps between
            // rows, and could deadlock with someone booking or checking in at the same moment.
            // The conditions are checked again in case the row changed since the SELECT.
            $update = $pdo->prepare("UPDATE reservations SET status = '$to' WHERE reservation_id = ? AND status = '$from' AND $due");
            foreach ($ids as $id) {
                $update->execute([$id]);
            }
        }
    }
}
