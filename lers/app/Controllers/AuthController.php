<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\User;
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

        $user = $email === '' ? null : User::findByEmail($email);

        if ($user && $user['is_locked']) {
            $error = 'This account is locked for ' . LOGIN_LOCK_MINUTES . ' minutes after too many failed attempts.';
        } elseif (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                User::recordFailedLogin((int) $user['user_id']);
            }
            // Same message whether the email or the password was wrong,
            // so nobody can use the form to find out which emails exist.
            $error = 'Invalid email or password.';
        } elseif (!$user['is_active']) {
            $error = 'This account has been deactivated. Please contact the Lab Administrator.';
        }

        if ($error !== null) {
            View::render('auth/login', ['title' => 'Sign in', 'email' => $email, 'error' => $error], 'auth');
            return;
        }

        User::recordSuccessfulLogin((int) $user['user_id']);
        Auth::login($user);
        flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        redirect('/dashboard');
    }

    // ---------------------------------------------------------------- sign-up

    public function showSignup(): void
    {
        if (Auth::check()) {
            redirect('/dashboard');
        }
        View::render('auth/signup', ['title' => 'Create account', 'old' => [], 'errors' => []], 'auth');
    }

    public function signup(): void
    {
        // ---- server-side validation (never trust the browser alone); format rules in App\Validation ----
        [$old, $errors] = Validation::signup($_POST);
        $password = (string) ($_POST['password'] ?? '');
        if (!isset($errors['email']) && User::emailExists($old['email'])) {
            $errors['email'] = 'An account with this email already exists.';
        }
        if ($errors === []) {
            try {
                User::create($old['full_name'], $old['email'], $password, $old['role']);
                flash('success', 'Account created. You can sign in now.');
                redirect('/login');
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {    // 23000 = duplicate email (UNIQUE key)
                    throw $e;
                }
                $errors['email'] = 'An account with this email already exists.';
            }
        }

        View::render('auth/signup', ['title' => 'Create account', 'old' => $old, 'errors' => $errors], 'auth');
    }

    // ----------------------------------------------------------------- logout

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'You have been signed out.');
        redirect('/login');
    }
}
