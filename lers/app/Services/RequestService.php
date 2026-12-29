<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\TechnicianScope;
use App\Models\User;
use PDO;

/**
 * Lab Users ask for equipment, and the Technician who owns it decides (FR-44 – FR-46, UC-16, UC-17).
 * Lock order as everywhere: equipment, then users, then the request.
 */
final class RequestService
{
    public static function create(int $userId, int $equipmentId, ?string $reason): void
    {
        Database::transaction(function (PDO $pdo) use ($userId, $equipmentId, $reason): void {
            $status = QualificationService::lockEquipment($pdo, $equipmentId);
            self::lockLabUser($pdo, $userId);
            if ($status === null || $status === 'RETIRED') {
                throw new BookingException('Choose the equipment you want to use.');
            }
            if (QualificationService::activeId($pdo, $userId, $equipmentId) !== null) {
                throw new BookingException('You are already qualified for this equipment.');
            }
            $stmt = $pdo->prepare("SELECT 1 FROM qualification_requests WHERE user_id = ? AND equipment_id = ? AND status = 'PENDING'");
            $stmt->execute([$userId, $equipmentId]);
            if ($stmt->fetchColumn()) {
                throw new BookingException('You already asked for this equipment. The request is awaiting approval.');
            }
            $pdo->prepare('INSERT INTO qualification_requests (user_id, equipment_id, reason) VALUES (?, ?, ?)')
                ->execute([$userId, $equipmentId, $reason]);
        });
    }

    /** The user takes their own waiting request back. */
    public static function cancel(int $userId, int $requestId): void
    {
        $stmt = Database::get()->prepare("UPDATE qualification_requests SET status = 'CANCELLED', decided_at = NOW(), cancel_reason = 'Cancelled by the user'
                                           WHERE request_id = ? AND user_id = ? AND status = 'PENDING'");
        $stmt->execute([$requestId, $userId]);
        if ($stmt->rowCount() === 0) {
            throw new BookingException('This request is not waiting any more.');
        }
    }

    public static function approve(int $technicianId, int $requestId): void
    {
        self::decide($technicianId, $requestId, null);
    }

    public static function reject(int $technicianId, int $requestId, string $reason): void
    {
        self::decide($technicianId, $requestId, $reason);
    }

    /**
     * BR-16: end waiting requests that make no sense any more, for one item, one user or both.
     * Call it inside a transaction that holds the locks for that item or user.
     */
    public static function cancelPending(PDO $pdo, int $byUserId, string $reason, ?int $equipmentId, ?int $userId = null): void
    {
        if ($equipmentId === null && $userId === null) {
            throw new \InvalidArgumentException('Give an equipment id, a user id or both.');
        }
        $stmt = $pdo->prepare("SELECT request_id FROM qualification_requests
                                WHERE status = 'PENDING' AND (? IS NULL OR equipment_id = ?) AND (? IS NULL OR user_id = ?)");
        $stmt->execute([$equipmentId, $equipmentId, $userId, $userId]);
        $cancel = $pdo->prepare("UPDATE qualification_requests SET status = 'CANCELLED', decided_at = NOW(), cancel_reason = ?
                                  WHERE request_id = ? AND status = 'PENDING'");
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $cancel->execute([$reason, $id]);
            if ($cancel->rowCount() > 0) {
                Database::afterCommit(fn () => Logger::event('SYSTEM_CANCELLED', $byUserId, "qualification_request:$id", $reason));
            }
        }
    }

    /** @param ?string $rejection the reason, or null to approve */
    private static function decide(int $technicianId, int $requestId, ?string $rejection): void
    {
        $stmt = Database::get()->prepare('SELECT user_id, equipment_id FROM qualification_requests WHERE request_id = ?');
        $stmt->execute([$requestId]);
        [$userId, $equipmentId] = $stmt->fetch(PDO::FETCH_NUM) ?: throw new BookingException('This request does not exist.');

        Database::transaction(function (PDO $pdo) use ($technicianId, $requestId, $rejection, $userId, $equipmentId): void {
            QualificationService::lockEquipment($pdo, $equipmentId);
            if ($rejection === null) {
                self::lockLabUser($pdo, $userId);
            }
            $stmt = $pdo->prepare('SELECT status FROM qualification_requests WHERE request_id = ? FOR UPDATE');
            $stmt->execute([$requestId]);
            $status = $stmt->fetchColumn();

            if (!TechnicianScope::owns($technicianId, $equipmentId)) {
                throw new BookingException('Only a Technician who owns this equipment can decide the request.');
            }
            if ($status !== 'PENDING') {
                throw new BookingException('This request was already decided or cancelled.');   // the first decision wins
            }
            $pdo->prepare('UPDATE qualification_requests SET status = ?, decided_by = ?, decided_at = NOW(), rejection_reason = ? WHERE request_id = ?')
                ->execute([$rejection === null ? 'APPROVED' : 'REJECTED', $technicianId, $rejection, $requestId]);
            if ($rejection === null) {
                $pdo->prepare("INSERT INTO qualifications (user_id, equipment_id, granted_by, source, request_id) VALUES (?, ?, ?, 'REQUEST', ?)")
                    ->execute([$userId, $equipmentId, $technicianId, $requestId]);
            }
        });
        Logger::event($rejection === null ? 'QUALIFICATION_APPROVED' : 'QUALIFICATION_REJECTED', $technicianId, "qualification_request:$requestId");
    }

    /** Waits for an Administrator who is deactivating this user or changing their role, then checks the result. */
    private static function lockLabUser(PDO $pdo, int $userId): void
    {
        $pdo->prepare('SELECT user_id FROM users WHERE user_id = ? FOR SHARE')->execute([$userId]);
        if (User::findLabUser($userId) === null) {
            throw new BookingException('This account can no longer use laboratory equipment.');
        }
    }
}
