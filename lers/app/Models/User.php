<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Model = the only place that writes SQL for the `users` table.
 * Every query uses ? placeholders (prepared statements) → no SQL injection.
 */
final class User
{
    private const LAB_USERS = "SELECT u.user_id, u.full_name, u.email, r.role_name
                                 FROM users u JOIN roles r ON r.role_id = u.role_id
                                WHERE u.is_active AND r.role_name IN ('RESEARCHER','STUDENT')";

    /** Find a user by email, with their role name and whether they are locked right now. */
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::get()->prepare(
            'SELECT u.*, r.role_name,
                    (u.locked_until IS NOT NULL AND u.locked_until > NOW()) AS is_locked
               FROM users u
               JOIN roles r ON r.role_id = u.role_id
              WHERE u.email = ?'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public static function emailExists(string $email): bool
    {
        $stmt = Database::get()->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        return (bool) $stmt->fetchColumn();
    }

    /** Sign-up: create a Lab User. Only the hash of the password is stored (NFR-01). */
    public static function create(string $fullName, string $email, string $password, string $roleName): int
    {
        $pdo  = Database::get();
        $stmt = $pdo->prepare(
            'INSERT INTO users (role_id, full_name, email, password_hash, must_reset_password)
             SELECT role_id, ?, ?, ?, FALSE FROM roles WHERE role_name = ?'
        );
        $stmt->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT), $roleName]);
        return (int) $pdo->lastInsertId();
    }

    /** Active Researchers and Students, for the Technician's list. */
    public static function labUsers(): array
    {
        return Database::get()->query(self::LAB_USERS . ' ORDER BY u.full_name')->fetchAll();
    }

    /** One of them, or null when the id is someone else's (staff, deactivated or unknown). */
    public static function findLabUser(int $id): ?array
    {
        $stmt = Database::get()->prepare(self::LAB_USERS . ' AND u.user_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::get()->prepare('SELECT * FROM users WHERE user_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Change Password: store the new hash and clear the "must reset" flag. */
    public static function updatePassword(int $userId, string $newPassword): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE users SET password_hash = ?, must_reset_password = FALSE WHERE user_id = ?'
        );
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    }

    /** Wrong password: count it, and lock the account once the limit is reached. */
    public static function recordFailedLogin(int $userId): void
    {
        // MySQL applies SET assignments left to right, so locked_until is
        // calculated from the OLD failed_logins value, then the counter is updated.
        $stmt = Database::get()->prepare(
            'UPDATE users
                SET locked_until  = IF(failed_logins + 1 >= ?, NOW() + INTERVAL ' . (int) LOGIN_LOCK_MINUTES . ' MINUTE, locked_until),
                    failed_logins = IF(failed_logins + 1 >= ?, 0, failed_logins + 1)
              WHERE user_id = ?'
        );
        $stmt->execute([LOGIN_MAX_ATTEMPTS, LOGIN_MAX_ATTEMPTS, $userId]);
    }

    /** Correct password: clear the counter and remember when they last signed in. */
    public static function recordSuccessfulLogin(int $userId): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
    }
}
