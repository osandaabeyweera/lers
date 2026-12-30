<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Lookup;
use App\Services\BookingException;
use App\Services\EquipmentService;
use App\Services\LifecycleSweeper;
use App\Validation;
use PDOException;

/**
 * CRUD 1 – Equipment, for the Administrator.
 * One page: the list on the left, the Add / Edit form on the right.
 */
final class EquipmentController
{
    private const EMPTY_FORM = [
        'asset_tag' => '', 'name' => '', 'category' => '', 'location' => '',
        'description' => '', 'requires_approval' => 0,
    ];

    /** READ: list + empty "Add equipment" form. */
    public function index(): void
    {
        Auth::requireRole('ADMIN');
        $this->renderPage(null, self::EMPTY_FORM, []);
    }

    /** Open the form filled with one item's current values. */
    public function edit(int $id): void
    {
        Auth::requireRole('ADMIN');
        $item = Equipment::find($id) ?? not_found();
        if ($item['status'] === 'RETIRED') {
            flash('warning', 'Retired equipment can no longer be edited.');
            redirect('/admin/equipment');
        }
        $this->renderPage($id, $item, []);
    }

    /** CREATE */
    public function store(): void
    {
        Auth::requireRole('ADMIN');
        [$data, $errors] = $this->validate(null);

        if ($errors === []) {
            try {
                EquipmentService::create(Auth::id(), $data);
                flash('success', "Equipment {$data['asset_tag']} was added.");
                redirect('/admin/equipment');
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['asset_tag'] = 'This asset tag is already used.';   // UNIQUE key caught it
            }
        }
        http_response_code(422);
        $this->renderPage(null, $data, $errors);
    }

    /** UPDATE */
    public function update(int $id): void
    {
        Auth::requireRole('ADMIN');
        $item = Equipment::find($id) ?? not_found();
        if ($item['status'] === 'RETIRED') {
            flash('warning', 'Retired equipment can no longer be edited.');
            redirect('/admin/equipment');
        }

        [$data, $errors] = $this->validate($id);
        if ($errors === []) {
            try {
                EquipmentService::update($id, $data);
                flash('success', "Equipment {$data['asset_tag']} was updated.");
                redirect('/admin/equipment');
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['asset_tag'] = 'This asset tag is already used.';
            }
        }
        http_response_code(422);
        $this->renderPage($id, $data + $item, $errors);
    }

    /** DELETE (soft): retire the item and cancel its future bookings. */
    public function retire(int $id): void
    {
        Auth::requireRole('ADMIN');
        $item = Equipment::find($id) ?? not_found();
        if ($item['status'] === 'RETIRED') {
            flash('info', "{$item['asset_tag']} is already retired.");
            redirect('/admin/equipment');
        }

        LifecycleSweeper::run();
        try {
            $cancelled = EquipmentService::retire($id, Auth::id());
        } catch (BookingException $e) {   // someone else retired it a moment ago
            flash('info', $e->getMessage());
            redirect('/admin/equipment');
        }
        $msg = "Equipment {$item['asset_tag']} was retired.";
        if ($cancelled > 0) {
            $msg .= " {$cancelled} future reservation(s) were cancelled.";
        }
        flash('success', $msg);
        redirect('/admin/equipment');
    }

    // ------------------------------------------------------------------ helpers

    private function renderPage(?int $editingId, array $form, array $errors): void
    {
        $q      = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        if (!in_array($status, ['', 'AVAILABLE', 'MAINTENANCE', 'RETIRED'], true)) {
            $status = '';
        }

        View::render('admin/equipment', [
            'title'     => 'Equipment',
            'items'     => Equipment::search($q, $status),
            'categories' => Lookup::categories(),
            'q'         => $q,
            'status'    => $status,
            'editingId' => $editingId,
            'form'      => $form,
            'errors'    => $errors,
        ]);
    }

    /** Server-side validation. Returns [cleaned data, errors]. The format rules are in App\Validation. */
    private function validate(?int $id): array
    {
        [$data, $errors] = Validation::equipment($_POST, Lookup::categories());
        if (!isset($errors['asset_tag']) && Equipment::tagExists($data['asset_tag'], $id)) {
            $errors['asset_tag'] = 'This asset tag is already used.';
        }
        return [$data, $errors];
    }
}
