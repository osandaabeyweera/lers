<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Handover;
use App\Models\TechnicianScope;
use App\Services\BookingException;
use App\Services\HandoverService;
use App\Services\LifecycleSweeper;
use App\Validation;

/** The Technician's Handovers page: collection, return, early no-shows and corrections (FR-31, FR-32, FR-50 – FR-54, UC-05, UC-20, UC-21). */
final class HandoverController
{
    /** The periods the list of past bookings can show, in days. */
    private const PERIODS = [7, 30, 365];

    public function index(): void
    {
        Auth::requireRole('TECHNICIAN');
        LifecycleSweeper::run();
        $days = (int) ($_GET['days'] ?? 0);
        $days = in_array($days, self::PERIODS, true) ? $days : self::PERIODS[0];
        View::render('tech/handovers', [
            'title' => 'Handovers', 'categories' => TechnicianScope::categories(Auth::id()),
            'out' => Handover::out(Auth::id()), 'toCollect' => Handover::toCollect(Auth::id()), 'past' => Handover::past(Auth::id(), $days),
            'days' => $days, 'periods' => self::PERIODS,
            'upcoming' => array_column(Equipment::active(), 'future_bookings', 'equipment_id'),
        ]);
    }

    public function collect(int $id): void
    {
        $this->act(function () use ($id): string {
            HandoverService::collect(Auth::id(), $id, self::state());
            return 'Collection recorded.';
        });
    }

    public function returned(int $id): void
    {
        $this->act(function () use ($id): string {
            $broken = ['yes' => true, 'no' => false][(string) ($_POST['maintenance'] ?? '')] ?? null;   // asked only when it came back damaged
            $r = HandoverService::returned(Auth::id(), $id, self::state(), $broken);
            return 'Return recorded. Used for ' . duration_text($r['used']) . ', booked for ' . duration_text($r['booked']) . '.' . cancelled_text($r['cancelled']);
        });
    }

    public function noShow(int $id): void
    {
        $this->act(function () use ($id): string {
            HandoverService::markNoShow(Auth::id(), $id);
            return 'Marked as a no-show. The rest of the time is free for others.';
        });
    }

    public function showCorrect(int $id): void
    {
        Auth::requireRole('TECHNICIAN');
        LifecycleSweeper::run();
        $r = Handover::findCorrectable(Auth::id(), $id) ?? not_found();
        $form = ['reason' => ''];
        foreach (['check_in_at', 'check_out_at'] as $field) {
            $form[$field] = $r[$field] ? date('Y-m-d\TH:i', strtotime($r[$field])) : '';
        }
        foreach (['condition_out', 'note_out', 'condition_in', 'note_in'] as $field) {
            $form[$field] = (string) $r[$field];
        }
        $this->renderCorrect($r, $form, []);
    }

    public function correct(int $id): void
    {
        Auth::requireRole('TECHNICIAN');
        LifecycleSweeper::run();
        $r = Handover::findCorrectable(Auth::id(), $id) ?? not_found();
        [$data, $errors] = Validation::correction($_POST);
        if ($errors === []) {
            try {
                $status = HandoverService::correct(Auth::id(), $id, $data);
                flash('success', $status === 'IN_USE' ? 'Record corrected. The equipment is shown as in use until its return is recorded.' : 'Record corrected. The booking is shown as used.');
                redirect('/tech/handovers');
            } catch (BookingException $e) {
                $errors['form'] = $e->getMessage();
            }
        }
        http_response_code(422);
        $form = [];
        foreach (['check_in_at', 'check_out_at', 'condition_out', 'note_out', 'condition_in', 'note_in', 'reason'] as $field) {
            $form[$field] = (string) ($_POST[$field] ?? '');
        }
        $this->renderCorrect($r, $form, $errors);
    }

    // ------------------------------------------------------------------ helpers

    private function renderCorrect(array $r, array $form, array $errors): void
    {
        View::render('tech/correct', ['title' => 'Correct a usage record', 'r' => $r, 'form' => $form, 'errors' => $errors,
                                      'corrections' => Handover::corrections((int) $r['reservation_id'])]);
    }

    /** The posted condition and note, checked. */
    private static function state(): array
    {
        [$state, $errors] = Validation::condition((string) ($_POST['condition'] ?? ''), (string) ($_POST['note'] ?? ''));
        if ($errors !== []) {
            throw new BookingException(implode(' ', $errors));
        }
        return $state;
    }

    private function act(callable $action): void
    {
        Auth::requireRole('TECHNICIAN');
        LifecycleSweeper::run();
        try {
            flash('success', $action());
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect('/tech/handovers');
    }
}
