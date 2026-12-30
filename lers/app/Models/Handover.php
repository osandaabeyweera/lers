<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** What the Technician's Handovers page lists (FR-50). Changes go through App\Services\HandoverService. */
final class Handover
{
    /** The equipment was not back 15 minutes after the booking ended: returned late, or still out. Never true without a collection. */
    public const OVERDUE = "(s.check_in_at IS NOT NULL
                             AND COALESCE(s.check_out_at, NOW()) > r.end_time + INTERVAL " . RETURN_GRACE_MINUTES . " MINUTE)";

    private const SELECT = "SELECT r.reservation_id, r.equipment_id, r.start_time, r.end_time, r.status,
                                   e.name AS equipment_name, e.asset_tag, e.location, e.status AS equipment_status, u.full_name, u.email,
                                   s.check_in_at, s.check_out_at, s.condition_out, s.note_out, s.condition_in, s.note_in, " . self::OVERDUE . " AS overdue
                              FROM reservations r
                              JOIN equipment e ON e.equipment_id = r.equipment_id
                              JOIN technician_categories tc ON tc.category_id = e.category_id AND tc.user_id = ?
                              JOIN users u ON u.user_id = r.user_id
                              LEFT JOIN usage_sessions s ON s.reservation_id = r.reservation_id ";

    /** Equipment that is with a user now, the longest overdue first. */
    public static function out(int $technicianId): array
    {
        return self::rows(self::SELECT . "WHERE r.status = 'IN_USE' ORDER BY r.end_time", [$technicianId]);
    }

    /** Today's confirmed bookings that nobody has collected yet. */
    public static function toCollect(int $technicianId): array
    {
        return self::rows(self::SELECT . "WHERE r.status = 'CONFIRMED' AND r.start_time < CURDATE() + INTERVAL 1 DAY AND r.end_time > NOW()
                                          ORDER BY r.start_time, e.name", [$technicianId]);
    }

    /** No-shows and returns of the last $days days, newest first. */
    public static function past(int $technicianId, int $days): array
    {
        return self::rows(self::SELECT . "WHERE r.status IN ('NO_SHOW', 'COMPLETED') AND r.start_time >= CURDATE() - INTERVAL ? DAY
                                          ORDER BY r.start_time DESC, r.reservation_id DESC", [$technicianId, $days]);
    }

    /** One booking that can be corrected (FR-54), or null: also when it is outside this Technician's scope. */
    public static function findCorrectable(int $technicianId, int $reservationId): ?array
    {
        return self::rows(self::SELECT . "WHERE r.status IN ('NO_SHOW', 'COMPLETED') AND r.reservation_id = ?", [$technicianId, $reservationId])[0] ?? null;
    }

    /** Earlier corrections of one booking, newest first (BR-20). */
    public static function corrections(int $reservationId): array
    {
        return self::rows('SELECT c.*, u.full_name FROM usage_corrections c JOIN users u ON u.user_id = c.corrected_by
                            WHERE c.reservation_id = ? ORDER BY c.correction_id DESC', [$reservationId]);
    }

    private static function rows(string $sql, array $params): array
    {
        $stmt = Database::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
