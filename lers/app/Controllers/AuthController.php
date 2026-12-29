<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\View;
use App\Models\Lookup;
use App\Models\User;
use App\Services\DefaultAccessService;
use App\Validation;
use PDOException;

/**
 * Sign-up, login and logout.
 * A controller reads the request ($_POST), asks a Model for data, and picks a View.
 */
final class AuthController
{
    public function home(): void
    {
        redirect(Auth::check() ? '/dashboard' : '/login');
    }

    // ------------------------------------------------------------------ login

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/dashboard');
        }
        View::render('auth/login', ['title' => 'Sign in', 'email' => '', 'error' => null], 'auth');
    }

    public function login(): void
    {
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $error    = null;
        $reason   = '';   // for the event log only; the user must not learn whether the email exists

        $user = $email === '' ? null : User::findByEmail($email);

        if ($user && $user['is_locked']) {
            $reason = 'account locked';
            $error  = 'This account is locked for ' . LOGIN_LOCK_MINUTES . ' minutes after too many failed attempts.';
        } elseif (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                User::recordFailedLogin((int) $user['user_id']);
            }
            $reason = $user ? 'wrong password' : 'unknown email';
            // Same message whether the email or the password was wrong,
            // so nobody can use the form to find out which emails exist.
            $error = 'Invalid email or password.';
        } elseif (!$user['is_active']) {
            $reason = 'account deactivated';
            $error  = 'This account has been deactivated. Please contact the Lab Administrator.';
        }

        $userId = $user ? (int) $user['user_id'] : null;
        if ($error !== null) {
            Logger::event('LOGIN_FAILED', $userId, null, $reason);
            http_response_code(422);
            View::render('auth/login', ['title' => 'Sign in', 'email' => $email, 'error' => $error], 'auth');
            return;
        }

        User::recordSuccessfulLogin($userId);
        Auth::login($user);
        Logger::event('LOGIN', $userId);
        if (Auth::isLabUser() && $user['defaults_applied_at'] === null) {
            $this->giveDefaultAccess($userId);
        }
        flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        redirect('/dashboard');
    }

    /** First sign-in (FR-43). A database problem must not stop the sign-in: it is tried again next time. */
    private function giveDefaultAccess(int $userId): void
    {
        try {
            $_SESSION['default_access'] = DefaultAccessService::applyAtSignIn($userId);   // shown once on the dashboard
        } catch (PDOException $e) {
            Logger::error($e);
        }
    }

    // ---------------------------------------------------------------- sign-up

    public function showSignup(): void
    {
        if (Auth::check()) {
            redirect('/dashboard');
        }
        View::render('auth/signup', ['title' => 'Create account', 'form' => [], 'errors' => [], 'faculties' => Lookup::faculties()], 'auth');
    }

    public function signup(): void
    {
        // ---- server-side validation (never trust the browser alone); format rules in App\Validation ----
        [$old, $errors] = Validation::signup($_POST, array_keys($faculties = Lookup::faculties()));
        $password = (string) ($_POST['password'] ?? '');
        if (!isset($errors['email']) && User::emailExists($old['email'])) {
            $errors['email'] = 'An account with this email already exists.';
        }
        if ($errors === []) {
            try {
                User::create($old, $password);
                flash('success', 'Account created. You can sign in now.');
                redirect('/login');
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {    // 23000 = duplicate email (UNIQUE key)
                    throw $e;
                }
                $errors['email'] = 'An account with this email already exists.';
            }
        }

        http_response_code(422);
        View::render('auth/signup', ['title' => 'Create account', 'form' => $old, 'errors' => $errors, 'faculties' => $faculties], 'auth');
    }

    // ----------------------------------------------------------------- logout

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'You have been signed out.');
        redirect('/login');
    }
}
