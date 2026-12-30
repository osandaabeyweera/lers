<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Handover;
use App\Models\QualificationRequest;
use App\Models\Reservation;
use App\Services\LifecycleSweeper;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();
        LifecycleSweeper::run();   // marks no-shows before the bookings are listed
        $labUser = Auth::isLabUser();

        $defaultAccess = $_SESSION['default_access'] ?? [];   // shown once, after the first sign-in (FR-43)
        unset($_SESSION['default_access']);

        View::render('dashboard/index', [
            'title'            => 'Dashboard',
            // Administrator: how many bookings are waiting in the approval queue
            'pendingApprovals' => Auth::role() === 'ADMIN' ? Reservation::countPendingApprovals() : 0,
            // Lab User: today's bookings and recent decisions (FR-30)
            'today'            => $labUser ? Reservation::todayForUser(Auth::id()) : [],
            'updates'          => $labUser ? Reservation::updatesForUser(Auth::id()) : [],
            'defaultAccess'    => $defaultAccess,
            // Technician: overdue equipment in their scope (FR-50), and requests for the equipment they own (FR-45)
            'overdue'          => Auth::role() === 'TECHNICIAN' ? array_sum(array_column(Handover::out(Auth::id()), 'overdue')) : 0,
            'requests'         => Auth::role() === 'TECHNICIAN' ? QualificationRequest::pendingForOwner(Auth::id()) : [],
        ]);
    }
}
