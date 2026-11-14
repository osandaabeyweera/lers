<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Qualification;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();

        $qualifications = Auth::isLabUser() ? Qualification::activeForUser(Auth::id()) : [];

        View::render('dashboard/index', [
            'title'          => 'Dashboard',
            'qualifications' => $qualifications,
        ]);
    }
}
