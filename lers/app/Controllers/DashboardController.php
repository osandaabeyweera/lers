<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Qualification;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();

        $qualifications = Auth::isLabUser() ? Qualification::activeForUser(Auth::id()) : [];

        // Request Equipment card (CR-02 preview): equipment the user is not yet qualified for
        $requestable = Auth::isLabUser()
            ? array_values(array_filter(Equipment::bookableFor(Auth::id()), fn ($e) => !$e['qualified']))
            : [];

        View::render('dashboard/index', [
            'title'          => 'Dashboard',
            'qualifications' => $qualifications,
            'requestable'    => $requestable,
        ]);
    }
}
