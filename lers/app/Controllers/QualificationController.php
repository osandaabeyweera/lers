<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Qualification;

/** "My Qualifications" page for Researchers and Students (FR-25, plus the CR-02 request preview). */
final class QualificationController
{
    public function index(): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);

        View::render('qualifications/index', [
            'title'          => 'My Qualifications',
            'qualifications' => Qualification::activeForUser(Auth::id()),
            // equipment the user could request: not retired and not yet qualified
            'requestable'    => array_values(array_filter(
                Equipment::bookableFor(Auth::id()),
                fn ($e) => !$e['qualified']
            )),
        ]);
    }
}
