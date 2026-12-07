<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Reservation;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();
        View::render('dashboard/index', [
            'title'            => 'Dashboard',
            // Administrator: how many bookings are waiting in the approval queue
            'pendingApprovals' => Auth::role() === 'ADMIN' ? Reservation::countPendingApprovals() : 0,
        ]);
    }
}
