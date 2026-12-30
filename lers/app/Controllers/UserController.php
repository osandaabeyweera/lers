<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Equipment;
use App\Models\Lookup;
use App\Models\Qualification;
use App\Models\User;
use App\Services\BookingException;
use App\Services\LifecycleSweeper;
use App\Services\UserService;
use App\Validation;
use PDOException;

/** User accounts, for the Administrator (FR-07, FR-08, FR-12). */
final class UserController
{
    private const EMPTY_FORM = ['full_name' => '', 'email' => '', 'role' => '', 'faculty_id' => null, 'year_of_study' => null,
                                'specialization' => null, 'scope' => [], 'owns' => []];

    public function index(): void
    {
        Auth::requireRole('ADMIN');
        LifecycleSweeper::run();
        $this->renderPage(null, self::EMPTY_FORM, []);
    }

    /** CREATE: the system makes the password, and the user must change it at first sign-in. */
    public function store(): void
    {
        Auth::requireRole('ADMIN');
        [$data, $errors] = $this->validate(null);
        if ($errors === []) {
            try {
                $this->showPasswordOnce($data['full_name'], UserService::create(Auth::id(), $data));
                flash('success', "Account created for {$data['full_name']}.");
                redirect('/admin/users');
            } catch (PDOException $e) {
                $errors = self::takenEmail($e);
            }
        }
        http_response_code(422);
        $this->renderPage(null, $data, $errors);
    }

    /** UPDATE */
    public function update(int $id): void
    {
        Auth::requireRole('ADMIN');
        LifecycleSweeper::run();
        $user = User::findWithRole($id) ?? not_found();
        [$data, $errors] = $this->validate($id, $id === Auth::id() ? $user['role_name'] : null);
        if ($errors === []) {
            try {
                $cancelled = UserService::update(Auth::id(), $id, $data);
                flash('success', "{$data['full_name']} was updated." . cancelled_text($cancelled));
                redirect('/admin/users');
            } catch (BookingException $e) {
                $errors['role'] = $e->getMessage();
            } catch (PDOException $e) {
                $errors = self::takenEmail($e);
            }
        }
        http_response_code(422);
        $this->renderPage($id, $data, $errors);
    }

    public function resetPassword(int $id): void
    {
        $this->act($id, function (string $name) use ($id): string {
            $this->showPasswordOnce($name, UserService::resetPassword(Auth::id(), $id));
            return "The password for $name was reset.";
        });
    }

    /** DELETE (soft) */
    public function deactivate(int $id): void
    {
        $this->act($id, function (string $name) use ($id): string {
            [$cancelled, $hasEquipment] = UserService::deactivate(Auth::id(), $id);
            return "$name was deactivated and can no longer sign in." . cancelled_text($cancelled)
                . ($hasEquipment ? ' They still have equipment: a Technician records its return.' : '');
        });
    }

    public function reactivate(int $id): void
    {
        $this->act($id, function (string $name) use ($id): string {
            UserService::reactivate(Auth::id(), $id);
            return "$name can sign in again.";
        });
    }

    /** A Researcher's or Student's qualifications, to look at only: Technicians change them. */
    public function qualifications(int $id): void
    {
        Auth::requireRole('ADMIN');
        $user = User::findWithRole($id) ?? not_found();
        View::render('admin/user-qualifications', [
            'title' => 'Qualifications', 'user' => $user,
            'qualifications' => Qualification::activeForUser($id), 'history' => Qualification::revokedForUser($id),
        ]);
    }

    // ------------------------------------------------------------------ helpers

    private function act(int $id, callable $action): void
    {
        Auth::requireRole('ADMIN');
        LifecycleSweeper::run();
        $user = User::findWithRole($id) ?? not_found();
        try {
            flash('success', $action($user['full_name']));
        } catch (BookingException $e) {
            flash('warning', $e->getMessage());
        }
        redirect('/admin/users');
    }

    /** Kept in the session only until the next page shows it. It is never saved or logged. */
    private function showPasswordOnce(string $name, string $password): void
    {
        $_SESSION['temp_password'] = ['name' => $name, 'password' => $password];
    }

    /** $ownRole: Administrators can't change their own role, so the form doesn't send it. */
    private function validate(?int $id, ?string $ownRole = null): array
    {
        [$data, $errors] = Validation::user($ownRole === null ? $_POST : ['role' => $ownRole] + $_POST,
            array_keys(Lookup::faculties()), array_keys(Lookup::categories()), array_column(Equipment::active(), 'equipment_id'));
        if (!isset($errors['email']) && User::emailExists($data['email'], $id)) {
            $errors['email'] = 'An account with this email already exists.';
        }
        return [$data, $errors];
    }

    /** Two saves at the same moment: the UNIQUE key on email stops the second one. */
    private static function takenEmail(PDOException $e): array
    {
        if ($e->getCode() !== '23000') {
            throw $e;
        }
        return ['email' => 'An account with this email already exists.'];
    }

    private function renderPage(?int $editingId, array $form, array $errors): void
    {
        $q      = trim((string) ($_GET['q'] ?? ''));
        $role   = (string) ($_GET['role'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $role   = isset(User::ROLES[$role]) ? $role : '';
        $status = in_array($status, ['ACTIVE', 'MUST_RESET', 'DEACTIVATED'], true) ? $status : '';

        $tempPassword = $_SESSION['temp_password'] ?? null;
        unset($_SESSION['temp_password']);

        View::render('admin/users', [
            'title'  => 'Users',
            'users'  => User::search($q, $role, $status),
            'q'      => $q, 'role' => $role, 'status' => $status,
            'tempPassword' => $tempPassword,
            'faculties' => Lookup::faculties(), 'categories' => Lookup::categories(), 'equipment' => Equipment::active(),
            'editingId' => $editingId, 'form' => $form, 'errors' => $errors,
        ]);
    }
}
