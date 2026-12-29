<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Who is signed in, and are they allowed to see this page?
 * The signed-in user is kept in $_SESSION['user'].
 */
final class Auth
{
    public const LAB_USER_ROLES = ['RESEARCHER', 'STUDENT'];

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return $_SESSION['user']['id'] ?? null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function isLabUser(): bool
    {
        return in_array(self::role(), self::LAB_USER_ROLES, true);
    }

    /** Called after the password is verified. */
    public static function login(array $user): void
    {
        session_regenerate_id(true);       // new session ID → stops session fixation (NFR-05)
        $_SESSION['user'] = [
            'id'    => (int) $user['user_id'],
            'name'  => $user['full_name'],
            'email' => $user['email'],
            'role'  => $user['role_name'],
        ];
        $_SESSION['last_seen']  = time();
        $_SESSION['must_reset'] = (bool) $user['must_reset_password'];   // temporary password → must change it
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    /** Put at the top of every controller method that needs a signed-in user. */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('warning', 'Please sign in to continue.');
            redirect('/login');
        }
        // FR-03: someone with a temporary password can only open the Change Password page
        if (!empty($_SESSION['must_reset']) && request_path() !== '/password') {
            redirect('/password');
        }
    }

    /** Server-side role check (FR-04, NFR-04). Hiding a menu item is never enough. */
    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (!in_array(self::role(), $roles, true)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Access denied']);
            exit;
        }
    }

    /**
     * Runs on every request: read the account again, so a deactivation, a new role or a password
     * reset by the Administrator applies at once, not at the user's next sign-in (FR-05, FR-08).
     */
    public static function refresh(): void
    {
        if (!self::check()) {
            return;
        }
        $user = User::findWithRole(self::id());
        if (!$user || !$user['is_active']) {
            self::logout();
            flash('warning', 'This account has been deactivated. Please contact the Lab Administrator.');
            redirect('/login');
        }
        $_SESSION['user'] = ['id' => (int) $user['user_id'], 'name' => $user['full_name'], 'email' => $user['email'], 'role' => $user['role_name']];
        $_SESSION['must_reset'] = (bool) $user['must_reset_password'];
    }

    /** FR-06: sign the user out after 30 minutes without any request. */
    public static function enforceIdleTimeout(): void
    {
        if (!self::check()) {
            return;
        }
        if (time() - ($_SESSION['last_seen'] ?? 0) > SESSION_IDLE_SECONDS) {
            self::logout();
            flash('warning', 'You were signed out after 30 minutes of inactivity.');
            redirect('/login');
        }
        $_SESSION['last_seen'] = time();
    }
}
