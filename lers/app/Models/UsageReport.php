<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** SQL for the usage reports (FR-35 – FR-38). A booking belongs to the day it starts on. */
final class UsageReport
{
    /** Only bookings whose time was really kept for the user count as scheduled (FR-35). */
    private const COUNTED = "r.status IN ('COMPLETED', 'IN_USE', 'NO_SHOW')
                             AND r.start_time >= ? AND r.start_time < ? + INTERVAL 1 DAY";

    private const FIGURES = "COUNT(r.reservation_id) AS bookings,
                             COALESCE(SUM(TIMESTAMPDIFF(SECOND, r.start_time, r.end_time)), 0) AS scheduled_seconds,
                             COALESCE(SUM(TIMESTAMPDIFF(SECOND, s.check_in_at, s.check_out_at)), 0) AS actual_seconds,
                             COALESCE(SUM(r.status = 'NO_SHOW'), 0) AS no_shows,
                             COALESCE(SUM(r.status = 'IN_USE' AND r.end_time <= NOW()), 0) AS not_checked_out";

    /** One row per item. Items nobody booked are included, unless retired, because they are the least used. */
    public static function byEquipment(string $from, string $to): array
    {
        return self::rows("SELECT CONCAT(e.name, ' ', e.asset_tag) AS label, " . self::FIGURES . "
                             FROM equipment e
                             LEFT JOIN reservations r ON r.equipment_id = e.equipment_id AND " . self::COUNTED . "
                             LEFT JOIN usage_sessions s ON s.reservation_id = r.reservation_id
                            GROUP BY e.equipment_id
                           HAVING bookings > 0 OR MAX(e.status) <> 'RETIRED'
                            ORDER BY e.name, e.asset_tag", $from, $to);
    }

    /** One row per role, by the role the user has now. */
    public static function byRole(string $from, string $to): array
    {
        return self::rows("SELECT CONCAT(LEFT(ro.role_name, 1), LOWER(SUBSTRING(ro.role_name, 2))) AS label, " . self::FIGURES . "
                             FROM roles ro
                             LEFT JOIN users u ON u.role_id = ro.role_id
                             LEFT JOIN reservations r ON r.user_id = u.user_id AND " . self::COUNTED . "
                             LEFT JOIN usage_sessions s ON s.reservation_id = r.reservation_id
                            GROUP BY ro.role_id
                           HAVING bookings > 0 OR MAX(ro.role_name) IN ('RESEARCHER', 'STUDENT')
                            ORDER BY ro.role_name", $from, $to);
    }

    /** FR-38: sessions still open after the booked time ended. */
    public static function notCheckedOut(string $from, string $to): array
    {
        return self::rows("SELECT e.name AS equipment_name, e.asset_tag, u.full_name, u.email, r.start_time, r.end_time, s.check_in_at
                             FROM reservations r
                             JOIN usage_sessions s ON s.reservation_id = r.reservation_id
                             JOIN equipment e ON e.equipment_id = r.equipment_id
                             JOIN users u ON u.user_id = r.user_id
                            WHERE " . self::COUNTED . " AND r.status = 'IN_USE' AND r.end_time <= NOW()
                            ORDER BY r.end_time", $from, $to);
    }

    private static function rows(string $sql, string $from, string $to): array
    {
        $stmt = Database::get()->prepare($sql);
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }
}
