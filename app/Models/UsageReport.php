<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** SQL for the reports (FR-35 – FR-38, FR-56 – FR-58). A booking belongs to the day it starts on. */
final class UsageReport
{
    /** Only bookings whose time was really kept for the user count as scheduled (FR-35). */
    private const COUNTED = "r.status IN ('COMPLETED', 'IN_USE', 'NO_SHOW')
                             AND r.start_time >= ? AND r.start_time < ? + INTERVAL 1 DAY";

    private const FIGURES = "COUNT(r.reservation_id) AS bookings,
                             COALESCE(SUM(TIMESTAMPDIFF(SECOND, r.start_time, r.end_time)), 0) AS scheduled_seconds,
                             COALESCE(SUM(TIMESTAMPDIFF(SECOND, s.check_in_at, s.check_out_at)), 0) AS actual_seconds,
                             COALESCE(SUM(r.status = 'NO_SHOW'), 0) AS no_shows,
                             COALESCE(SUM(" . Handover::OVERDUE . "), 0) AS overdue";

    /** One row per item. Items nobody booked are included, unless retired, because they are the least used. */
    public static function byEquipment(string $from, string $to): array
    {
        return self::rows("SELECT e.equipment_id, CONCAT(e.name, ' ', e.asset_tag) AS label, " . self::FIGURES . "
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

    /** One row per day with bookings; ReportService adds them up by week or month (FR-58). */
    public static function byDay(string $from, string $to): array
    {
        return self::rows('SELECT DATE(r.start_time) AS label, ' . self::FIGURES . '
                             FROM reservations r
                             LEFT JOIN usage_sessions s ON s.reservation_id = r.reservation_id
                            WHERE ' . self::COUNTED . '
                            GROUP BY DATE(r.start_time)', $from, $to);
    }

    /** FR-38: equipment that is still out more than 15 minutes after its booking ended. */
    public static function overdueNow(string $from, string $to): array
    {
        return self::rows("SELECT e.name AS equipment_name, e.asset_tag, u.full_name, u.email, r.start_time, r.end_time, s.check_in_at
                             FROM reservations r
                             JOIN usage_sessions s ON s.reservation_id = r.reservation_id
                             JOIN equipment e ON e.equipment_id = r.equipment_id
                             JOIN users u ON u.user_id = r.user_id
                            WHERE " . self::COUNTED . " AND r.status = 'IN_USE' AND " . Handover::OVERDUE . "
                            ORDER BY r.end_time", $from, $to);
    }

    /** BR-21: it came back damaged, and worse than it was handed over. ENUM values compare in the order of the list, best first. */
    private const DAMAGE = "(COALESCE(s.condition_in IN ('DAMAGED', 'NOT_WORKING') AND s.condition_in + 0 > s.condition_out + 0, FALSE))";

    /** FR-57: one row per Lab User. Users without bookings are included while their account is active. */
    public static function byUser(string $from, string $to): array
    {
        return self::rows("SELECT u.user_id, u.full_name, u.email, ro.role_name, COUNT(s.session_id) AS borrowed,
                                  COALESCE(SUM(TIMESTAMPDIFF(SECOND, s.check_in_at, s.check_out_at)), 0) AS actual_seconds,
                                  COALESCE(SUM(" . Handover::OVERDUE . "), 0) AS overdue,
                                  COALESCE(SUM(" . self::DAMAGE . "), 0) AS damages,
                                  COALESCE(SUM(r.status = 'NO_SHOW'), 0) AS no_shows
                             FROM users u
                             JOIN roles ro ON ro.role_id = u.role_id
                             LEFT JOIN reservations r ON r.user_id = u.user_id AND " . self::COUNTED . "
                             LEFT JOIN usage_sessions s ON s.reservation_id = r.reservation_id
                            GROUP BY u.user_id
                           HAVING COUNT(r.reservation_id) > 0 OR (MAX(u.is_active) AND MAX(ro.role_name) IN ('RESEARCHER', 'STUDENT'))
                            ORDER BY borrowed DESC, u.full_name", $from, $to);
    }

    /** FR-57: everything one user borrowed or did not collect, newest first. */
    public static function ofUser(int $userId, string $from, string $to): array
    {
        $stmt = Database::get()->prepare(
            'SELECT e.name AS equipment_name, e.asset_tag, r.start_time, r.end_time, r.status, s.check_in_at, s.check_out_at,
                    s.condition_out, s.note_out, s.condition_in, s.note_in, ' . Handover::OVERDUE . ' AS overdue, ' . self::DAMAGE . ' AS damaged
               FROM reservations r
               JOIN equipment e ON e.equipment_id = r.equipment_id
               LEFT JOIN usage_sessions s ON s.reservation_id = r.reservation_id
              WHERE ' . self::COUNTED . ' AND r.user_id = ?
              ORDER BY r.start_time DESC'
        );
        $stmt->execute([$from, $to, $userId]);
        return $stmt->fetchAll();
    }

    /** FR-56: every item with its status now, and how often it was collected in the period. */
    public static function equipment(string $from, string $to, int $categoryId = 0): array
    {
        $stmt = Database::get()->prepare(
            "SELECT e.equipment_id, e.name, e.asset_tag, e.status, e.created_at, c.name AS category, h.reason AS status_reason,
                    EXISTS (SELECT 1 FROM reservations r WHERE r.equipment_id = e.equipment_id AND r.status = 'IN_USE') AS in_use_now,
                    (SELECT COUNT(*) FROM usage_sessions s JOIN reservations r ON r.reservation_id = s.reservation_id
                      WHERE r.equipment_id = e.equipment_id AND s.check_in_at >= ? AND s.check_in_at < ? + INTERVAL 1 DAY) AS times_used
               FROM equipment e
               JOIN equipment_categories c ON c.category_id = e.category_id
               LEFT JOIN equipment_status_history h ON h.equipment_id = e.equipment_id AND h.ended_at IS NULL
              WHERE (? = 0 OR e.category_id = ?)
              ORDER BY c.name, e.name, e.asset_tag"
        );
        $stmt->execute([$from, $to, $categoryId, $categoryId]);
        return $stmt->fetchAll();
    }

    /** All status periods, in order: equipment id => rows (FR-55). */
    public static function statusHistory(): array
    {
        return Database::get()->query('SELECT equipment_id, status, reason, started_at, ended_at FROM equipment_status_history
                                        ORDER BY equipment_id, started_at, history_id')->fetchAll(PDO::FETCH_GROUP);
    }

    /** The sessions that touch the period: equipment id => rows. */
    public static function sessions(string $from, string $to): array
    {
        $stmt = Database::get()->prepare('SELECT r.equipment_id, s.check_in_at, s.check_out_at
                                            FROM usage_sessions s JOIN reservations r ON r.reservation_id = s.reservation_id
                                           WHERE s.check_in_at < ? + INTERVAL 1 DAY AND (s.check_out_at IS NULL OR s.check_out_at > ?)');
        $stmt->execute([$to, $from]);
        return $stmt->fetchAll(PDO::FETCH_GROUP);
    }

    private static function rows(string $sql, string $from, string $to): array
    {
        $stmt = Database::get()->prepare($sql);
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }
}
