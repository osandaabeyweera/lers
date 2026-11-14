<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;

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
        $this->show(['ADMIN'], 'users', 'Users',
            'Creating, editing and deactivating users (FR-07, FR-08), academic profiles (FR-41) and Technician scope and ownership (FR-47, FR-48) are planned for a later chapter.',
            ['equipment' => self::activeEquipment()]);
    }

    public function reports(): void
    {
        $this->show(['ADMIN'], 'reports', 'Usage Reports', 'Scheduled-vs-actual and no-show reports (FR-35 – FR-37) are planned for Chapter 09.');
    }

    public function qualifications(): void
    {
        $this->show(['TECHNICIAN'], 'qualifications', 'Qualifications', 'Granting and revoking qualifications (FR-13, FR-14), limited to the Technician’s category scope (BR-12), is planned for Chapter 06.');
    }

    public function equipmentStatus(): void
    {
        $this->show(['TECHNICIAN'], 'equipment-status', 'Equipment Status', 'Switching equipment between Available and Maintenance (FR-15), limited to the Technician’s category scope (BR-12), is planned for Chapter 06.');
    }

    public function calendar(): void
    {
        $this->show(Auth::LAB_USER_ROLES, 'calendar', 'Availability', 'The live availability calendar with 5-minute slot holds (FR-17, FR-20) is planned for Chapter 05. Book now with “Book Equipment”.');
    }

    /** CR-02 / FR-42: rules that grant equipment automatically by faculty, role and year. */
    public function defaultAccess(): void
    {
        $this->show(['ADMIN'], 'default-access', 'Default Access',
            'Default access rules (FR-42) and granting them at first sign-in (FR-43) are planned for Chapter 06.',
            ['equipment' => self::activeEquipment()]);
    }

    private function show(array $roles, string $view, string $title, string $plannedFor, array $data = []): void
    {
        Auth::requireRole(...$roles);
        View::render('preview/page', ['title' => $title, 'screen' => $view, 'plannedFor' => $plannedFor] + $data);
    }

    /** Real equipment (not retired), so the previews offer the lab's actual items. */
    private static function activeEquipment(): array
    {
        return array_values(array_filter(Equipment::search('', ''), fn ($e) => $e['status'] !== 'RETIRED'));
    }
}
