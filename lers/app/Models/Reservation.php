<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\ReservationService;

/**
 * READ queries for `reservations` (CRUD 2).
 * Changes go through App\Services\ReservationService, which applies the booking rules.
 */
final class Reservation
{
    /**
     * Not used yet, but still could be: the bookings that are cancelled when equipment or a
     * qualification is withdrawn (BR-09). A booking that has just started counts until its
     * check-in window closes; otherwise its owner would be marked as a no-show.
     */
    public const UPCOMING = "(status IN ('HELD','PENDING_APPROVAL','CONFIRMED')
                              AND start_time >= NOW() - INTERVAL " . CHECKIN_GRACE_MINUTES . " MINUTE)";

    /** The user's reservations, newest first, with equipment details. */
    public static function forUser(int $userId): array
    {
        $stmt = Database::get()->prepare(
            "SELECT r.*, e.name AS equipment_name, e.asset_tag, e.location, s.check_in_at, s.check_out_at,
                    (r.status IN ('CONFIRMED','PENDING_APPROVAL') AND r.start_time > NOW()) AS can_change,
                    (r.end_time > NOW()) AS is_upcoming
               FROM reservations r
               JOIN equipment e ON e.equipment_id = r.equipment_id
               LEFT JOIN usage_sessions s ON s.reservation_id = r.reservation_id
              WHERE r.user_id = ?
                -- a hold that was never confirmed was not a booking
                AND NOT (r.status = 'EXPIRED' AND r.hold_expires_at IS NOT NULL)
              ORDER BY r.start_time DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Dashboard: the user's bookings for today, plus any session still open from an
     * earlier day, so a forgotten check-out can always be closed (BR-08).
     */
    public static function todayForUser(int $userId): array
    {
        $stmt = Database::get()->prepare(
            "SELECT r.reservation_id, r.start_time, r.end_time, r.status, e.name AS equipment_name, e.asset_tag, e.location,
                    s.check_in_at, s.check_out_at, (r.end_time <= NOW()) AS is_over,
                    TIMESTAMPDIFF(MINUTE, s.check_in_at, COALESCE(s.check_out_at, NOW())) AS used_minutes
               FROM reservations r
               JOIN equipment e ON e.equipment_id = r.equipment_id
               LEFT JOIN usage_sessions s ON s.reservation_id = r.reservation_id
              WHERE r.user_id = ?
                AND (r.status = 'IN_USE'
                     OR (r.start_time >= CURDATE() AND r.start_time < CURDATE() + INTERVAL 1 DAY
                         AND r.status IN ('PENDING_APPROVAL','CONFIRMED','COMPLETED','NO_SHOW')))
              ORDER BY r.start_time"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Dashboard: decisions made by someone else in the last 7 days (FR-30): approvals for
     * bookings still to come, rejections, and cancellations by the system.
     */
    public static function updatesForUser(int $userId): array
    {
        $stmt = Database::get()->prepare(
            "SELECT r.start_time, r.end_time, r.status, r.rejection_reason, r.cancel_reason, e.name AS equipment_name, e.asset_tag
               FROM reservations r
               JOIN equipment e ON e.equipment_id = r.equipment_id
              WHERE r.user_id = ?
                AND ((r.status = 'CONFIRMED' AND r.start_time > NOW() AND r.decided_at > NOW() - INTERVAL 7 DAY)
                     OR (r.status = 'REJECTED' AND r.decided_at > NOW() - INTERVAL 7 DAY)
                     OR (r.status = 'CANCELLED' AND r.cancelled_by <> r.user_id AND r.cancelled_at > NOW() - INTERVAL 7 DAY))
              ORDER BY COALESCE(r.cancelled_at, r.decided_at) DESC
              LIMIT 5"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Calendar: every reservation that blocks a slot on this day (BR-04). */
    public static function blockingOn(string $date): array
    {
        $stmt = Database::get()->prepare(
            'SELECT equipment_id, user_id, start_time, end_time, status FROM reservations
              WHERE start_time < ? + INTERVAL 1 DAY AND end_time > ? AND ' . ReservationService::BLOCKING
        );
        $stmt->execute([$date, $date]);
        return $stmt->fetchAll();
    }

    /** The slot held for this user now, with the seconds that are left, or null. */
    public static function liveHold(int $userId, ?int $id = null): ?array
    {
        $stmt = Database::get()->prepare(
            "SELECT r.reservation_id, r.start_time, r.end_time, e.name AS equipment_name, e.asset_tag, e.location, e.requires_approval,
                    TIMESTAMPDIFF(SECOND, NOW(), r.hold_expires_at) AS seconds_left
               FROM reservations r JOIN equipment e ON e.equipment_id = r.equipment_id
              WHERE r.user_id = ? AND r.status = 'HELD' AND r.hold_expires_at > NOW() AND (? IS NULL OR r.reservation_id = ?)
              ORDER BY r.reservation_id DESC LIMIT 1"
        );
        $stmt->execute([$userId, $id, $id]);
        return $stmt->fetch() ?: null;
    }

    /** Approval queue (FR-27): pending bookings, earliest start first, with who asked and for what. */
    public static function pendingApprovals(): array
    {
        return Database::get()->query(
            "SELECT r.reservation_id, r.equipment_id, r.start_time, r.end_time, r.purpose, r.created_at,
                    e.name AS equipment_name, e.asset_tag, e.location,
                    u.full_name, u.email, ro.role_name,
                    -- CR-03: a confirmed booking (e.g. a Researcher's) that now overlaps this request
                    (SELECT CONCAT(cu.full_name, '|', cro.role_name, '|',
                                   DATE_FORMAT(c.start_time, '%H:%i'), '|', DATE_FORMAT(c.end_time, '%H:%i'), '|',
                                   DATE_FORMAT(c.created_at, '%e %b %H:%i'))
                       FROM reservations c
                       JOIN users cu  ON cu.user_id = c.user_id
                       JOIN roles cro ON cro.role_id = cu.role_id
                      WHERE c.equipment_id = r.equipment_id AND c.reservation_id <> r.reservation_id
                        AND c.start_time < r.end_time AND c.end_time > r.start_time
                        AND (c.status IN ('CONFIRMED','IN_USE') OR (c.status = 'HELD' AND c.hold_expires_at > NOW()))
                      ORDER BY c.start_time LIMIT 1) AS conflict
               FROM reservations r
               JOIN equipment e ON e.equipment_id = r.equipment_id
               JOIN users u     ON u.user_id = r.user_id
               JOIN roles ro    ON ro.role_id = u.role_id
              WHERE r.status = 'PENDING_APPROVAL'
              ORDER BY r.start_time"
        )->fetchAll();
    }

    public static function countPendingApprovals(): int
    {
        return (int) Database::get()->query(
            "SELECT COUNT(*) FROM reservations WHERE status = 'PENDING_APPROVAL' AND start_time > NOW()"
        )->fetchColumn();
    }

    /** One of the user's own reservations (never someone else's). */
    public static function findForUser(int $id, int $userId): ?array
    {
        $stmt = Database::get()->prepare(
            "SELECT r.*, e.name AS equipment_name, e.asset_tag, e.location, e.requires_approval,
                    (r.status IN ('CONFIRMED','PENDING_APPROVAL') AND r.start_time > NOW()) AS can_change
               FROM reservations r
               JOIN equipment e ON e.equipment_id = r.equipment_id
              WHERE r.reservation_id = ? AND r.user_id = ?"
        );
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }
}
