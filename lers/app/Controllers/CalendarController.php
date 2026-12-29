<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Lookup;
use App\Models\Reservation;
use App\Services\Availability;
use App\Services\LifecycleSweeper;
use App\Services\BookingException;
use App\Services\ReservationService;
use App\Validation;

/**
 * Availability calendar (FR-17, FR-18, UC-09) and booking with a hold (FR-20, FR-21, UC-02):
 * pick slots → hold() keeps them for 5 minutes → confirm() makes the booking.
 * Administrators and Technicians can look at the calendar but not book.
 */
final class CalendarController
{
    public function index(): void
    {
        Auth::requireLogin();
        LifecycleSweeper::run();

        $category = (string) ($_GET['category'] ?? '');
        $category = in_array($category, Lookup::categories(), true) ? $category : '';
        $q        = trim((string) ($_GET['q'] ?? ''));
        $date     = self::date((string) ($_GET['date'] ?? ''));
        $labUser  = Auth::isLabUser();

        $blocking = [];
        foreach (Reservation::blockingOn($date) as $r) {
            $blocking[$r['equipment_id']][] = $r;
        }
        $rows = [];
        foreach (Equipment::bookableFor(Auth::id(), $q, $category) as $eq) {
            // shown but disabled, with the reason (FR-18)
            $eq['blocked'] = match (true) {
                $eq['status'] === 'MAINTENANCE' => 'Under maintenance',
                $labUser && !$eq['qualified']   => 'Qualification required. Request it in My Qualifications.',
                default                         => null,
            };
            $eq['slots'] = Availability::slots($blocking[$eq['equipment_id']] ?? [], $date, time(), Auth::id(),
                $eq['requires_approval'] && Auth::role() === 'RESEARCHER');
            $rows[] = $eq;
        }

        View::render('calendar/index', [
            'title' => 'Availability', 'date' => $date, 'category' => $category, 'categories' => Lookup::categories(), 'q' => $q,
            'rows'  => $rows, 'canBook' => $labUser,
            'hold'  => $labUser ? Reservation::liveHold(Auth::id()) : null,
        ]);
    }

    /** Step 1: hold the selected slots. */
    public function hold(): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        LifecycleSweeper::run();
        [$form, $errors] = Validation::booking($_POST, true, time());
        $error = $errors === [] ? null : reset($errors);
        if ($error === null) {
            try {
                $id = ReservationService::hold(Auth::id(), $form['equipment_id'], $form['start_at'], $form['end_at']);
                redirect("/reservations/$id/confirm");
            } catch (BookingException $e) {
                $error = $e->getMessage();
            }
        }
        flash('warning', $error);
        redirect('/calendar?' . http_build_query(['date' => self::date($form['date'])]));   // shows what is free now
    }

    /** Step 2: the booking page with the countdown. */
    public function showConfirm(int $id): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        LifecycleSweeper::run();
        $hold = Reservation::liveHold(Auth::id(), $id);
        if ($hold === null) {
            flash('warning', 'This slot is not held for you any more. Please choose a time again.');
            redirect('/calendar');
        }
        $this->renderConfirm($hold, '', []);
    }

    /** Step 3: turn the hold into a booking. */
    public function confirm(int $id): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        [$purpose, $errors] = Validation::purpose((string) ($_POST['purpose'] ?? ''));
        $hold = $errors === [] ? null : Reservation::liveHold(Auth::id(), $id);
        if ($hold !== null) {
            http_response_code(422);
            $this->renderConfirm($hold, $purpose, $errors);
            return;
        }
        try {
            $status = ReservationService::confirmHold(Auth::id(), $id, $purpose ?: null);
            flash('success', $status === 'CONFIRMED'
                ? 'Booking confirmed.'
                : 'Booking sent for approval. The slot is reserved for you while the Administrator decides.');
            redirect('/reservations');
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
            redirect('/calendar');
        }
    }

    public function release(int $id): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        try {
            ReservationService::releaseHold(Auth::id(), $id);
            flash('success', 'The slot was released.');
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect('/calendar');
    }

    // ------------------------------------------------------------------ helpers

    private function renderConfirm(array $hold, string $purpose, array $errors): void
    {
        View::render('calendar/confirm', [
            'title' => 'Confirm booking', 'hold' => $hold, 'purpose' => $purpose, 'errors' => $errors,
            'needsApproval' => $hold['requires_approval'] && Auth::role() === 'STUDENT',
        ]);
    }

    /** The date asked for if it is valid and not in the past, else today, or tomorrow once the last slot has started. */
    private static function date(string $date): string
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $date);
        if ($d && $d->format('Y-m-d') === $date && $date >= date('Y-m-d')) {
            return $date;
        }
        return date('Y-m-d', time() < strtotime(LAB_CLOSE) - SLOT_MINUTES * 60 ? time() : strtotime('+1 day'));
    }
}
