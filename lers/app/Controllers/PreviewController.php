<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;

/**
 * Screens whose design is final (Chapter 02) but whose functions are built in
 * later chapters. They are reachable from the menu and protected by role,
 * and show sample data with a "preview" notice. Their buttons do not change data.
 */
final class PreviewController
{
    public function approvals(): void
    {
        $this->show(['ADMIN'], 'approvals', 'Approval Queue', 'Approve / reject (FR-28) is planned with the dashboards and check-in work (Chapter 07).');
    }

    public function users(): void
    {
        $this->show(['ADMIN'], 'users', 'Users', 'Creating, editing and deactivating users (FR-07, FR-08) is planned for a later chapter.');
    }

    public function reports(): void
    {
        $this->show(['ADMIN'], 'reports', 'Usage Reports', 'Scheduled-vs-actual and no-show reports (FR-35 – FR-37) are planned for Chapter 09.');
    }

    public function qualifications(): void
    {
        $this->show(['TECHNICIAN'], 'qualifications', 'Qualifications', 'Granting and revoking qualifications (FR-13, FR-14) is planned for Chapter 06.');
    }

    public function equipmentStatus(): void
    {
        $this->show(['TECHNICIAN'], 'equipment-status', 'Equipment Status', 'Switching equipment between Available and Maintenance (FR-15) is planned for Chapter 06.');
    }

    public function calendar(): void
    {
        $this->show(Auth::LAB_USER_ROLES, 'calendar', 'Availability', 'The live availability calendar with 5-minute slot holds (FR-17, FR-20) is planned for Chapter 05. Book now with “Book Equipment”.');
    }

    private function show(array $roles, string $view, string $title, string $plannedFor): void
    {
        Auth::requireRole(...$roles);
        View::render('preview/page', ['title' => $title, 'screen' => $view, 'plannedFor' => $plannedFor]);
    }
}
