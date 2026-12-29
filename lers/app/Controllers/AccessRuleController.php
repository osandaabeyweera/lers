<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\AccessRule;
use App\Models\Equipment;
use App\Models\Lookup;
use App\Validation;

/** Default access rules, for the Administrator (FR-42, UC-18). */
final class AccessRuleController
{
    private const EMPTY_FORM = ['faculty_id' => null, 'role' => 'STUDENT', 'year_of_study' => null, 'specialization' => null, 'equipment' => []];

    public function index(): void
    {
        Auth::requireRole('ADMIN');
        $this->renderPage(null, self::EMPTY_FORM, []);
    }

    public function store(): void
    {
        $this->save(null, 'The rule was added. It applies to users who sign in for the first time from now on.');
    }

    public function update(int $id): void
    {
        $this->save($id, 'The rule was updated. Equipment it already granted is kept.');
    }

    public function deactivate(int $id): void
    {
        $this->setActive($id, false, 'The rule is inactive. Equipment it already granted is kept.');
    }

    public function reactivate(int $id): void
    {
        $this->setActive($id, true, 'The rule is active again.');
    }

    // ------------------------------------------------------------------ helpers

    private function save(?int $id, string $message): void
    {
        Auth::requireRole('ADMIN');
        if ($id !== null && !AccessRule::exists($id)) {
            not_found();
        }
        [$data, $errors] = Validation::accessRule($_POST, array_keys(Lookup::faculties()), array_column(Equipment::active(), 'equipment_id'));
        if ($errors === []) {
            AccessRule::save($id, $data, Auth::id());
            flash('success', $message);
            redirect('/admin/default-access');
        }
        http_response_code(422);
        $this->renderPage($id, $data, $errors);
    }

    private function setActive(int $id, bool $active, string $message): void
    {
        Auth::requireRole('ADMIN');
        if (!AccessRule::exists($id)) {
            not_found();
        }
        AccessRule::setActive($id, $active);
        flash('success', $message);
        redirect('/admin/default-access');
    }

    private function renderPage(?int $editingId, array $form, array $errors): void
    {
        View::render('admin/default-access', [
            'title' => 'Default Access', 'rules' => AccessRule::all(),
            'faculties' => Lookup::faculties(), 'equipment' => Equipment::active(),
            'editingId' => $editingId, 'form' => $form, 'errors' => $errors,
        ]);
    }
}
