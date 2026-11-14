<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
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
                Equipment::create($data);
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
                Equipment::update($id, $data);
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

        $cancelled = Equipment::retire($id, Auth::id());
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
            'q'         => $q,
            'status'    => $status,
            'editingId' => $editingId,
            'form'      => $form,
            'errors'    => $errors,
        ]);
    }

    /** Server-side validation. Returns [cleaned data, errors]. */
    private function validate(?int $id): array
    {
        $data = [
            'asset_tag'         => strtoupper(trim((string) ($_POST['asset_tag'] ?? ''))),
            'name'              => trim((string) ($_POST['name'] ?? '')),
            'category'          => (string) ($_POST['category'] ?? ''),
            'location'          => trim((string) ($_POST['location'] ?? '')),
            'description'       => trim((string) ($_POST['description'] ?? '')),
            'requires_approval' => isset($_POST['requires_approval']) ? 1 : 0,   // unticked checkboxes aren't sent
        ];

        $errors = [];
        if (!preg_match('/^[A-Z]{2,4}-\d{2,3}$/', $data['asset_tag'])) {
            $errors['asset_tag'] = 'Use 2–4 capital letters, a dash and 2–3 digits, e.g. SP-01.';
        } elseif (Equipment::tagExists($data['asset_tag'], $id)) {
            $errors['asset_tag'] = 'This asset tag is already used.';
        }
        if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
            $errors['name'] = 'Enter a name (up to 100 characters).';
        }
        if (!in_array($data['category'], EQUIPMENT_CATEGORIES, true)) {
            $errors['category'] = 'Choose a category.';
        }
        if ($data['location'] === '' || mb_strlen($data['location']) > 100) {
            $errors['location'] = 'Enter a location (up to 100 characters).';
        }
        if (mb_strlen($data['description']) > 1000) {
            $errors['description'] = 'Keep the description under 1000 characters.';
        }
        $data['description'] = $data['description'] === '' ? null : $data['description'];

        return [$data, $errors];
    }
}
