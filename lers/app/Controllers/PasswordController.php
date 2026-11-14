<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\User;

/** Change Password, for every role. Also the forced reset after a temporary password (FR-03). */
final class PasswordController
{
    public function show(): void
    {
        Auth::requireLogin();
        View::render('auth/password', ['title' => 'Change password', 'errors' => []]);
    }

    public function update(): void
    {
        Auth::requireLogin();
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $user    = User::findById(Auth::id());

        $errors = [];
        if (!$user || !password_verify($current, $user['password_hash'])) {
            $errors['current_password'] = 'Your current password is not correct.';
        }
        if (strlen($new) < 8 || strlen($new) > 72 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            $errors['new_password'] = 'Use 8–72 characters, with letters and numbers.';
        } elseif ($new === $current) {
            $errors['new_password'] = 'The new password must be different from the current one.';
        }
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'The two new passwords do not match.';
        }

        if ($errors !== []) {
            http_response_code(422);
            View::render('auth/password', ['title' => 'Change password', 'errors' => $errors]);
            return;
        }

        User::updatePassword(Auth::id(), $new);
        unset($_SESSION['must_reset']);
        flash('success', 'Your password was changed.');
        redirect('/dashboard');
    }
}
