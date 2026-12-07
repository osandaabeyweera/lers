<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Reservation;
use App\Services\BookingException;
use App\Services\ReservationService;

/**
 * Hybrid approval (proposal 4.2, amended by CR-03): Student bookings for
 * high-demand equipment wait here as PENDING_APPROVAL until an Administrator
 * approves or rejects them (FR-27, FR-28, UC-03). The rejection message can tell
 * the Student which other time to request.
 */
final class ApprovalController
{
    public function index(): void
    {
        Auth::requireRole('ADMIN');
        ReservationService::expireStalePending();   // BR-06, applied lazily on each visit (BR-11)

        $requests = Reservation::pendingApprovals();
        foreach ($requests as &$r) {
            // next free slot of the same length, offered as a hint for the rejection message
            // (when there's no conflict, the requested time itself is free, so offer the next one after it)
            $r['suggestion'] = ReservationService::suggestSlot(
                (int) $r['equipment_id'], $r['start_time'], $r['end_time'], (int) $r['reservation_id'], $r['conflict'] === null
            );
            $r['conflict'] = $r['conflict'] ? array_combine(['name', 'role', 'from', 'to', 'booked'], explode('|', $r['conflict'])) : null;
        }
        unset($r);

        View::render('admin/approvals', [
            'title'    => 'Approval Queue',
            'requests' => $requests,
        ]);
    }

    public function approve(int $id): void
    {
        Auth::requireRole('ADMIN');
        try {
            ReservationService::decide(Auth::id(), $id, true);
            flash('success', 'Booking approved. The user now sees it as confirmed.');
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect('/admin/approvals');
    }

    public function reject(int $id): void
    {
        Auth::requireRole('ADMIN');
        $reason = trim((string) ($_POST['rejection_reason'] ?? ''));

        if (!mb_check_encoding($reason, 'UTF-8') || mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            flash('danger', 'Enter a message of 5–255 characters. The Student will see it.');   // UC-03 3a.3a
            redirect('/admin/approvals');
        }

        try {
            ReservationService::decide(Auth::id(), $id, false, $reason);
            flash('success', 'Booking rejected. The slot is free again and the Student sees your message.');
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect('/admin/approvals');
    }
}
