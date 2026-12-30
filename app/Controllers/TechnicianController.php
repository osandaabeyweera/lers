<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Qualification;
use App\Models\TechnicianScope;
use App\Models\User;
use App\Services\BookingException;
use App\Services\EquipmentService;
use App\Services\LifecycleSweeper;
use App\Services\QualificationService;
use App\Validation;

/** The Technician's two pages: Qualifications (FR-13, FR-14, FR-16) and Equipment Status (FR-15). */
final class TechnicianController
{
    public function qualifications(): void
    {
        Auth::requireRole('TECHNICIAN');
        LifecycleSweeper::run();

        $categories = TechnicianScope::categories(Auth::id());   // BR-12
        $category   = (string) ($_GET['category'] ?? '');
        if (!in_array($category, $categories, true)) {
            $category = '';
        }
        $labUser = User::findLabUser((int) ($_GET['user_id'] ?? 0));

        View::render('tech/qualifications', [
            'title'    => 'Qualifications',
            'labUsers' => User::labUsers(),
            'labUser'  => $labUser,
            'category' => $category, 'categories' => $categories,
            'rows'     => $labUser ? Qualification::overviewForUser(Auth::id(), (int) $labUser['user_id'], $category) : [],
            'history'  => $labUser ? Qualification::revokedForUser((int) $labUser['user_id'], Auth::id(), $category) : [],
        ]);
    }

    public function grant(): void
    {
        $this->changeQualification(function (int $userId, int $equipmentId): string {
            QualificationService::grant(Auth::id(), $userId, $equipmentId);
            return 'Qualification granted. The user can book this equipment while it is available.';
        });
    }

    public function revoke(): void
    {
        $this->changeQualification(function (int $userId, int $equipmentId): string {
            return 'Qualification revoked.' . cancelled_text(QualificationService::revoke(Auth::id(), $userId, $equipmentId));
        });
    }

    public function equipmentStatus(): void
    {
        Auth::requireRole('TECHNICIAN');
        LifecycleSweeper::run();
        $categories = TechnicianScope::categories(Auth::id());   // BR-12
        View::render('tech/equipment-status', [
            'title' => 'Equipment Status', 'categories' => $categories,
            'items' => array_filter(Equipment::active(), fn ($e) => isset($categories[$e['category_id']])),
        ]);
    }

    public function startMaintenance(int $id): void
    {
        $this->changeStatus($id, function (string $tag) use ($id): string {
            [$why, $errors] = Validation::maintenance($_POST);
            if ($errors !== []) {
                throw new BookingException(implode(' ', $errors));
            }
            return "$tag is now under maintenance." . cancelled_text(EquipmentService::startMaintenance($id, Auth::id(), $why['reason'], $why['note']));
        });
    }

    public function endMaintenance(int $id): void
    {
        $this->changeStatus($id, function (string $tag) use ($id): string {
            EquipmentService::endMaintenance($id, Auth::id());
            return "$tag is available for booking again.";
        });
    }

    // ------------------------------------------------------------------ helpers

    /** Runs $change with the posted user and equipment, then returns to that user's list. */
    private function changeQualification(callable $change): void
    {
        Auth::requireRole('TECHNICIAN');
        LifecycleSweeper::run();
        $userId = (int) ($_POST['user_id'] ?? 0);
        try {
            flash('success', $change($userId, (int) ($_POST['equipment_id'] ?? 0)));
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect('/tech/qualifications?' . http_build_query(
            ['user_id' => $userId, 'category' => (string) ($_POST['category'] ?? '')]));
    }

    private function changeStatus(int $id, callable $change): void
    {
        Auth::requireRole('TECHNICIAN');
        LifecycleSweeper::run();
        $item = Equipment::find($id) ?? not_found();
        try {
            flash('success', $change($item['asset_tag']));
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect('/tech/equipment-status');
    }
}
