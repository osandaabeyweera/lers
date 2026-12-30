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
    /** role_name => the label shown to users */
    public const ROLES = ['ADMIN' => 'Administrator', 'TECHNICIAN' => 'Technician', 'RESEARCHER' => 'Researcher', 'STUDENT' => 'Student'];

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

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $stmt = Database::get()->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ?');
        $stmt->execute([$email, $exceptId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    /** Sign-up, or a new account made by the Administrator (temporary password). Only the hash of the password is stored (NFR-01). */
    public static function create(array $d, string $password, bool $mustReset = false, ?int $createdBy = null): int
    {
        $pdo  = Database::get();
        $stmt = $pdo->prepare(
            'INSERT INTO users (role_id, full_name, email, password_hash, must_reset_password, created_by, faculty_id, year_of_study, specialization)
             SELECT role_id, ?, ?, ?, ?, ?, ?, ?, ? FROM roles WHERE role_name = ?'
        );
        $stmt->execute([$d['full_name'], $d['email'], password_hash($password, PASSWORD_DEFAULT), (int) $mustReset, $createdBy,
                        $d['faculty_id'], $d['year_of_study'], $d['specialization'], $d['role']]);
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

    /** READ: the Administrator's list, with search and filters (FR-12). $status: ACTIVE, MUST_RESET or DEACTIVATED. */
    public static function search(string $text = '', string $role = '', string $status = ''): array
    {
        $like = '%' . $text . '%';
        $stmt = Database::get()->prepare(
            "SELECT * FROM (
                SELECT u.user_id, u.full_name, u.email, u.is_active, r.role_name,
                       u.faculty_id, f.name AS faculty, u.year_of_study, u.specialization,
                       (SELECT GROUP_CONCAT(tc.category_id) FROM technician_categories tc WHERE tc.user_id = u.user_id) AS scope_ids,
                       (SELECT GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ') FROM technician_categories tc
                          JOIN equipment_categories c ON c.category_id = tc.category_id WHERE tc.user_id = u.user_id) AS scope_names,
                       (SELECT GROUP_CONCAT(eo.equipment_id) FROM equipment_owners eo WHERE eo.user_id = u.user_id) AS owned_ids,
                       CASE WHEN NOT u.is_active THEN 'DEACTIVATED' WHEN u.must_reset_password THEN 'MUST_RESET' ELSE 'ACTIVE' END AS state,
                       (SELECT COUNT(*) FROM reservations WHERE reservations.user_id = u.user_id AND " . Reservation::UPCOMING . ") AS upcoming_bookings,
                       EXISTS (SELECT 1 FROM reservations WHERE reservations.user_id = u.user_id AND status = 'IN_USE') AS has_equipment
                  FROM users u JOIN roles r ON r.role_id = u.role_id
                  LEFT JOIN faculties f ON f.faculty_id = u.faculty_id) AS list
              WHERE (? = '' OR full_name LIKE ? OR email LIKE ?) AND (? = '' OR role_name = ?) AND (? = '' OR state = ?)
              ORDER BY is_active DESC, full_name, user_id"
        );
        $stmt->execute([$text, $like, $like, $role, $role, $status, $status]);
        return $stmt->fetchAll();
    }

    public static function findWithRole(int $id): ?array
    {
        $stmt = Database::get()->prepare(
            'SELECT u.user_id, u.full_name, u.email, u.is_active, u.must_reset_password, r.role_name,
                    f.name AS faculty, u.year_of_study, u.specialization
               FROM users u JOIN roles r ON r.role_id = u.role_id LEFT JOIN faculties f ON f.faculty_id = u.faculty_id
              WHERE u.user_id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function update(int $id, array $d): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE users SET full_name = ?, email = ?, role_id = (SELECT role_id FROM roles WHERE role_name = ?),
                    faculty_id = ?, year_of_study = ?, specialization = ? WHERE user_id = ?'
        );
        $stmt->execute([$d['full_name'], $d['email'], $d['role'], $d['faculty_id'], $d['year_of_study'], $d['specialization'], $id]);
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::get()->prepare('UPDATE users SET is_active = ? WHERE user_id = ?')->execute([(int) $active, $id]);
    }

    /** Reset by the Administrator (FR-08): must be changed at the next sign-in, and a lock-out ends. */
    public static function setTemporaryPassword(int $id, string $password): void
    {
        Database::get()->prepare(
            'UPDATE users SET password_hash = ?, must_reset_password = TRUE, failed_logins = 0, locked_until = NULL WHERE user_id = ?'
        )->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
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
