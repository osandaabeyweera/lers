<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\BookingException;
use App\Services\LifecycleSweeper;
use App\Services\ReservationService;

/** Check-in and check-out for Lab Users (FR-31, FR-32, UC-05). The buttons are on the Dashboard. */
final class UsageController
{
    public function checkIn(int $id): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        LifecycleSweeper::run();
        try {
            ReservationService::checkIn(Auth::id(), $id);
            flash('success', 'You are checked in. Remember to check out when you finish.');
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect('/dashboard');
    }

    public function checkOut(int $id): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        try {
            [$actual, $scheduled] = ReservationService::checkOut(Auth::id(), $id);
            flash('success', 'Checked out. Used for ' . duration_text($actual) . ', booked for ' . duration_text($scheduled) . '.');
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect('/dashboard');
    }
}
