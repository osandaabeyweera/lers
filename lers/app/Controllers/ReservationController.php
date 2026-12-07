<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Reservation;
use App\Services\BookingException;
use App\Services\ReservationService;

/**
 * CRUD 2 – Reservations, for Lab Users (Researchers and Students).
 *   Create → create() + store()     Read → index()
 *   Update → edit() + update()      Delete → cancel()  (soft, BR-10)
 */
final class ReservationController
{
    /** READ: "My reservations" (FR-23). */
    public function index(): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        $all = Reservation::forUser(Auth::id());

        View::render('reservations/index', [
            'title'    => 'My Reservations',
            'upcoming' => array_reverse(array_filter($all, fn ($r) => $r['is_upcoming'])),   // soonest first
            'past'     => array_filter($all, fn ($r) => !$r['is_upcoming']),
        ]);
    }

    /** Booking form. */
    public function create(): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        // Optional pre-fill from a link, e.g. "Request this time" after a rejection with a suggested slot (CR-03).
        // Only values that pass the same checks as the form are used.
        $preselect = (int) ($_GET['equipment'] ?? 0);
        $date  = (string) ($_GET['date'] ?? '');
        $start = (string) ($_GET['start'] ?? '');
        $end   = (string) ($_GET['end'] ?? '');
        $slots = self::slotTimes();
        $d     = \DateTime::createFromFormat('!Y-m-d', $date);
        $validDate = $d && $d->format('Y-m-d') === $date && $date >= date('Y-m-d');

        $this->renderForm(null, [
            'equipment_id' => $preselect ?: '',
            'date'    => $validDate ? $date : date('Y-m-d', strtotime('+1 day')),
            'start'   => in_array($start, $slots, true) ? $start : '09:00',
            'end'     => in_array($end, $slots, true) ? $end : '10:00',
            'purpose' => '',
        ], [], null);
    }

    /** CREATE */
    public function store(): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        [$form, $errors] = $this->validate(true);

        if ($errors === []) {
            try {
                $status = ReservationService::book(
                    Auth::id(), (int) $form['equipment_id'],
                    $form['start_at'], $form['end_at'], $form['purpose'] ?: null
                );
                flash('success', $status === 'CONFIRMED'
                    ? 'Booking confirmed.'
                    : 'Booking sent for approval. The slot is reserved for you while the Administrator decides.');
                redirect('/reservations');
            } catch (BookingException $e) {
                $formError = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->renderForm(null, $form, $errors, $formError ?? null);
    }

    /** Open the form for one of my bookings. */
    public function edit(int $id): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        $r = $this->findOwnChangeable($id);
        $this->renderForm($r, [
            'equipment_id' => $r['equipment_id'],
            'date'    => substr($r['start_time'], 0, 10),
            'start'   => substr($r['start_time'], 11, 5),
            'end'     => substr($r['end_time'], 11, 5),
            'purpose' => (string) $r['purpose'],
        ], [], null);
    }

    /** UPDATE */
    public function update(int $id): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        $r = $this->findOwnChangeable($id);
        [$form, $errors] = $this->validate(false);
        $form['equipment_id'] = $r['equipment_id'];

        if ($errors === []) {
            try {
                $status = ReservationService::reschedule(Auth::id(), $id, $form['start_at'], $form['end_at'], $form['purpose'] ?: null);
                flash('success', $status === 'CONFIRMED'
                    ? 'Booking updated and confirmed.'
                    : 'Booking updated. The new time needs Administrator approval again.');
                redirect('/reservations');
            } catch (BookingException $e) {
                $formError = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->renderForm($r, $form, $errors, $formError ?? null);
    }

    /** DELETE (soft): cancel my booking (FR-24). */
    public function cancel(int $id): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        try {
            ReservationService::cancel(Auth::id(), $id);
            flash('success', 'Reservation cancelled. The slot is free for others again.');
        } catch (BookingException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('/reservations');
    }

    // ------------------------------------------------------------------ helpers

    private function findOwnChangeable(int $id): array
    {
        $r = Reservation::findForUser($id, Auth::id()) ?? not_found();   // someone else's id → 404
        if (!$r['can_change']) {
            flash('warning', 'This reservation has already started or is closed, so it can no longer be changed.');
            redirect('/reservations');
        }
        return $r;
    }

    private function renderForm(?array $reservation, array $form, array $errors, ?string $formError): void
    {
        View::render('reservations/form', [
            'title'       => $reservation ? 'Change reservation' : 'Book equipment',
            'reservation' => $reservation,
            'equipment'   => Equipment::bookableFor(Auth::id()),
            'slots'       => self::slotTimes(),
            'form'        => $form,
            'errors'      => $errors,
            'formError'   => $formError,
        ]);
    }

    /** ['08:00', '08:30', …, '18:00'] built from the lab hours in config.php (BR-01). */
    public static function slotTimes(): array
    {
        $times = [];
        for ($t = strtotime(LAB_OPEN); $t <= strtotime(LAB_CLOSE); $t += SLOT_MINUTES * 60) {
            $times[] = date('H:i', $t);
        }
        return $times;
    }

    /** Server-side validation of the date and time rules (BR-01, BR-02). */
    private function validate(bool $withEquipment): array
    {
        $form = [
            'equipment_id' => (int) ($_POST['equipment_id'] ?? 0),
            'date'    => (string) ($_POST['date'] ?? ''),
            'start'   => (string) ($_POST['start'] ?? ''),
            'end'     => (string) ($_POST['end'] ?? ''),
            'purpose' => trim((string) ($_POST['purpose'] ?? '')),
        ];
        $slots  = self::slotTimes();
        $errors = [];

        if ($withEquipment && $form['equipment_id'] <= 0) {
            $errors['equipment_id'] = 'Choose the equipment you want to book.';
        }
        $d = \DateTime::createFromFormat('!Y-m-d', $form['date']);
        if (!$d || $d->format('Y-m-d') !== $form['date']) {
            $errors['date'] = 'Choose a valid date.';
        }
        if (!in_array($form['start'], array_slice($slots, 0, -1), true)) {
            $errors['start'] = 'Choose a start time between ' . LAB_OPEN . ' and the last slot.';
        }
        if (!in_array($form['end'], array_slice($slots, 1), true)) {
            $errors['end'] = 'Choose an end time up to ' . LAB_CLOSE . '.';
        } elseif (!isset($errors['start']) && $form['end'] <= $form['start']) {
            $errors['end'] = 'The end time must be after the start time.';
        }
        if (mb_strlen($form['purpose']) > 255) {
            $errors['purpose'] = 'Keep the purpose under 255 characters.';
        }

        if ($errors === []) {
            $form['start_at'] = $form['date'] . ' ' . $form['start'] . ':00';
            $form['end_at']   = $form['date'] . ' ' . $form['end'] . ':00';
            if (strtotime($form['start_at']) <= time()) {
                $errors['date'] = 'The booking must start in the future.';
            }
        }
        return [$form, $errors];
    }
}
