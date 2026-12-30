<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Models\TechnicianScope;
use App\Models\User;
use PDO;

/** What the Administrator does with accounts (FR-07, FR-08). Nothing is deleted (BR-10). */
final class UserService
{
    /** Letters and digits that are hard to mix up when read out or typed: no 0/O, 1/l/I. */
    private const TEMP_LETTERS = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    private const TEMP_DIGITS  = '23456789';

    /** @return string the temporary password, to show to the Administrator once (only its hash is saved) */
    public static function create(int $adminId, array $data): string
    {
        $password = self::temporaryPassword();
        Database::transaction(function (PDO $pdo) use ($adminId, $data, $password): void {
            foreach (self::sorted($data['owns']) as $equipmentId) {
                QualificationService::lockEquipment($pdo, $equipmentId);
            }
            $userId = User::create($data, $password, true, $adminId);
            TechnicianScope::save($userId, $data['scope'], $data['owns'], $adminId);
        });
        return $password;
    }

    /**
     * Save name, email and role. A Lab User who becomes staff can't use bookings any more, so their
     * upcoming ones are cancelled. Moving between Researcher and Student keeps them.
     * @return int how many reservations were cancelled
     */
    public static function update(int $adminId, int $userId, array $data): int
    {
        return self::change($adminId, $userId, function (PDO $pdo, array $user) use ($adminId, $userId, $data): int {
            $leavesLab = in_array($user['role_name'], Auth::LAB_USER_ROLES, true) && !in_array($data['role'], Auth::LAB_USER_ROLES, true);

            if ($userId === $adminId && $data['role'] !== $user['role_name']) {
                throw new BookingException('You can\'t change your own role. Ask another Administrator.');
            }
            if ($leavesLab && self::isUsingEquipment($pdo, $userId)) {
                throw new BookingException('This user has equipment now. Change the role after its return is recorded.');
            }

            User::update($userId, $data);
            if ($data['role'] !== $user['role_name']) {
                self::log('ROLE_CHANGED', $adminId, $userId, "{$user['role_name']} to {$data['role']}");
            }
            TechnicianScope::save($userId, $data['scope'], $data['owns'], $adminId);
            if (!$leavesLab) {
                return 0;
            }
            RequestService::cancelPending($pdo, $adminId, 'Account role changed', null, $userId);
            return ReservationService::cancelUpcoming($pdo, $adminId, 'Account role changed', null, $userId);
        }, $data['owns']);
    }

    /** New temporary password; also ends a lock-out. @return string the password, to show once */
    public static function resetPassword(int $adminId, int $userId): string
    {
        return self::change($adminId, $userId, function () use ($adminId, $userId): string {
            if ($userId === $adminId) {
                throw new BookingException('To change your own password, use Change Password.');
            }
            $password = self::temporaryPassword();
            User::setTemporaryPassword($userId, $password);
            self::log('PASSWORD_RESET', $adminId, $userId);
            return $password;
        });
    }

    /**
     * Equipment the user still has stays "in use" until a Technician records its return (BR-08).
     * @return array{0: int, 1: bool} how many reservations were cancelled (BR-09), and whether they still have equipment
     */
    public static function deactivate(int $adminId, int $userId): array
    {
        return self::change($adminId, $userId, function (PDO $pdo, array $user) use ($adminId, $userId): array {
            if ($userId === $adminId) {
                throw new BookingException('You can\'t deactivate your own account.');
            }
            if (!$user['is_active']) {
                throw new BookingException('This account is already deactivated.');
            }
            User::setActive($userId, false);
            self::log('ACCOUNT_DEACTIVATED', $adminId, $userId);
            RequestService::cancelPending($pdo, $adminId, 'Account deactivated', null, $userId);   // BR-16
            return [
                ReservationService::cancelUpcoming($pdo, $adminId, 'Account deactivated', null, $userId),
                self::isUsingEquipment($pdo, $userId),
            ];
        });
    }

    /** The user can sign in again. Bookings cancelled earlier are not brought back. */
    public static function reactivate(int $adminId, int $userId): void
    {
        self::change($adminId, $userId, function (PDO $pdo, array $user) use ($adminId, $userId): void {
            if ($user['is_active']) {
                throw new BookingException('This account is already active.');
            }
            User::setActive($userId, true);
            self::log('ACCOUNT_REACTIVATED', $adminId, $userId);
        });
    }

    /** 12 random characters with at least two digits, so it always passes the password rules. */
    public static function temporaryPassword(): string
    {
        $chars = [];
        for ($i = 0; $i < 12; $i++) {
            $from    = $i < 2 ? self::TEMP_DIGITS : self::TEMP_LETTERS;
            $chars[] = $from[random_int(0, strlen($from) - 1)];
        }
        for ($i = 11; $i > 0; $i--) {   // mix them with random_int; shuffle() is not meant for passwords
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }

    /**
     * Run $work in a transaction with the needed rows locked.
     *
     * Equipment first, then users: booking takes its locks in that order, so the other way round
     * could deadlock. Holding the equipment this user can book means they can't add a booking
     * between the change and the cancellations.
     *
     * The acting Administrator is locked and checked too. Without that, two Administrators
     * deactivating each other at the same moment would leave the system with none.
     *
     * @param int[] $equipmentIds items this change also uses
     */
    private static function change(int $adminId, int $userId, callable $work, array $equipmentIds = []): mixed
    {
        return Database::transaction(function (PDO $pdo) use ($adminId, $userId, $work, $equipmentIds): mixed {
            $marks = implode(', ', array_fill(0, count($equipmentIds) + 1, '?'));   // 0 matches no item, so the list is never empty
            $pdo->prepare("SELECT equipment_id FROM equipment
                            WHERE equipment_id IN (SELECT equipment_id FROM qualifications WHERE user_id = ? AND revoked_at IS NULL)
                               OR equipment_id IN ($marks)
                            ORDER BY equipment_id FOR UPDATE")->execute([$userId, 0, ...$equipmentIds]);

            $stmt = $pdo->prepare('SELECT u.user_id, u.is_active, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id
                                    WHERE u.user_id IN (?, ?) ORDER BY u.user_id FOR UPDATE OF u');
            $stmt->execute([$adminId, $userId]);
            $users = array_column($stmt->fetchAll(), null, 'user_id');

            if (!isset($users[$userId])) {
                throw new BookingException('That user does not exist.');
            }
            $admin = $users[$adminId] ?? null;
            if (!$admin || !$admin['is_active'] || $admin['role_name'] !== 'ADMIN') {
                throw new BookingException('Your account can no longer make this change.');
            }
            return $work($pdo, $users[$userId]);
        });
    }

    /** Who changed which account, and when (NFR-08). Written only once the change is saved. */
    private static function log(string $event, int $adminId, int $userId, string $detail = ''): void
    {
        Database::afterCommit(fn () => Logger::event($event, $adminId, "user:$userId", $detail));
    }

    private static function sorted(array $ids): array
    {
        sort($ids);
        return $ids;
    }

    private static function isUsingEquipment(PDO $pdo, int $userId): bool
    {
        $stmt = $pdo->prepare("SELECT 1 FROM reservations WHERE user_id = ? AND status = 'IN_USE' LIMIT 1");
        $stmt->execute([$userId]);
        return (bool) $stmt->fetchColumn();
    }
}
