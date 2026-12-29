<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Qualification;
use App\Models\QualificationRequest;
use App\Models\User;
use App\Services\BookingException;
use App\Services\RequestService;
use App\Validation;

/** "My Qualifications" for Researchers and Students (FR-25, FR-44, UC-16), and the owner's decisions (FR-46, UC-17). */
final class QualificationController
{
    public function index(): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        $this->renderPage(['equipment_id' => null, 'reason' => ''], []);
    }

    /** Send a request for equipment. */
    public function request(): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        $equipmentId = (int) ($_POST['equipment_id'] ?? 0);
        [$reason, $errors] = Validation::requestReason((string) ($_POST['reason'] ?? ''));
        if ($errors === []) {
            try {
                RequestService::create(Auth::id(), $equipmentId, $reason === '' ? null : $reason);
                flash('success', 'Request sent. You will see the decision on this page.');
                redirect('/qualifications');
            } catch (BookingException $e) {
                $errors['equipment_id'] = $e->getMessage();
            }
        }
        http_response_code(422);
        $this->renderPage(['equipment_id' => $equipmentId, 'reason' => $reason], $errors);
    }

    public function cancelRequest(int $id): void
    {
        Auth::requireRole(...Auth::LAB_USER_ROLES);
        $this->act(fn () => RequestService::cancel(Auth::id(), $id), 'Request cancelled.', '/qualifications');
    }

    public function approve(int $id): void
    {
        Auth::requireRole('TECHNICIAN');
        $this->act(fn () => RequestService::approve(Auth::id(), $id), 'Request approved. The user can book this equipment while it is available.', '/dashboard');
    }

    public function reject(int $id): void
    {
        Auth::requireRole('TECHNICIAN');
        [$reason, $errors] = Validation::rejectionReason((string) ($_POST['rejection_reason'] ?? ''), 'The user');
        if ($errors !== []) {
            flash('warning', $errors['rejection_reason']);
            redirect('/dashboard');
        }
        $this->act(fn () => RequestService::reject(Auth::id(), $id, $reason), 'Request rejected. The user sees your reason.', '/dashboard');
    }

    // ------------------------------------------------------------------ helpers

    private function act(callable $action, string $done, string $page): void
    {
        try {
            $action();
            flash('success', $done);
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect($page);
    }

    private function renderPage(array $form, array $errors): void
    {
        $requests = QualificationRequest::openForUser(Auth::id());
        $waiting  = array_column(array_filter($requests, fn ($r) => $r['status'] === 'PENDING'), 'equipment_id');

        View::render('qualifications/index', [
            'title'          => 'My Qualifications',
            'user'           => User::findWithRole(Auth::id()),
            'qualifications' => Qualification::activeForUser(Auth::id()),
            'requests'       => $requests,
            // not retired, not yet qualified and not already asked for (BR-14)
            'requestable'    => array_filter(Equipment::bookableFor(Auth::id()),
                fn ($e) => !$e['qualified'] && !in_array($e['equipment_id'], $waiting, true)),
            'form' => $form, 'errors' => $errors,
        ]);
    }
}
