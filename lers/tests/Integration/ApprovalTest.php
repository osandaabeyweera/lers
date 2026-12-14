<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\TestApp;

/**
 * The Administrator's approval queue (FR-27, FR-28, UC-03, CR-03).
 * Seed: reservation 1 = Demo Student's pending FM-01 request; reservation 2 = K. Silva's pending
 * FM-01 request (09:00–11:00), which the Researcher's confirmed reservation 3 (10:00–11:00) overlaps.
 */
final class ApprovalTest extends IntegrationTestCase
{
    private static function row(int $id): array
    {
        $stmt = TestApp::db()->prepare('SELECT status, decided_by, rejection_reason FROM reservations WHERE reservation_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    #[TestDox('IT-23 Admin approves a pending request')]
    public function testApprove(): void
    {
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/admin/approvals');
        $b->post('/admin/approvals/1/approve');
        $msg = 'Booking approved. The user now sees it as confirmed.';
        $r = self::row(1);
        $this->check('IT-23', 'Admin approves a pending request', 'admin approves reservation 1',
            [$msg, 'status CONFIRMED', 'decided_by 1'],
            [$b->follow()->message($msg), "status {$r['status']}", 'decided_by ' . var_export($r['decided_by'], true)]);
    }

    #[TestDox('IT-24 Admin tries to approve a request that a confirmed booking overlaps')]
    public function testApproveConflict(): void
    {
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/admin/approvals');
        $b->post('/admin/approvals/2/approve');
        $msg = "A confirmed booking now overlaps this time, so it can't be approved. Reject it and ask the Student to request a different time.";
        $this->check('IT-24', 'Admin approves a request that a confirmed booking overlaps', 'admin approves reservation 2 (09:00–11:00); reservation 3 (10:00–11:00) is confirmed',
            [$msg, 'status stays PENDING_APPROVAL'], [$b->follow()->message($msg), 'status stays ' . self::row(2)['status']]);
    }

    #[TestDox('IT-25 Admin rejects a request with a 4-character reason')]
    public function testRejectShortReason(): void
    {
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/admin/approvals');
        $b->post('/admin/approvals/1/reject', ['rejection_reason' => 'busy']);
        $msg = 'Enter a message of 5–255 characters. The Student will see it.';
        $this->check('IT-25', 'Admin rejects a request with a 4-character reason', 'admin rejects reservation 1, reason "busy"',
            [$msg, 'status stays PENDING_APPROVAL'], [$b->follow()->message($msg), 'status stays ' . self::row(1)['status']]);
    }

    #[TestDox('IT-26 Admin rejects a request with a reason')]
    public function testReject(): void
    {
        $reason = 'The microscope is booked for a class. Please request 14:00–15:00 instead.';
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/admin/approvals');
        $b->post('/admin/approvals/1/reject', ['rejection_reason' => $reason]);
        $msg = 'Booking rejected. The slot is free again and the Student sees your message.';
        $r = self::row(1);
        $this->check('IT-26', 'Admin rejects a request with a reason', "admin rejects reservation 1, reason \"$reason\"",
            [$msg, 'status REJECTED', 'reason saved'],
            [$b->follow()->message($msg), "status {$r['status']}", $r['rejection_reason'] === $reason ? 'reason saved' : 'reason: ' . var_export($r['rejection_reason'], true)]);
    }

    #[TestDox('IT-27 A Student cannot use the approve action')]
    public function testStudentCannotApprove(): void
    {
        $b = $this->browser()->login('student@lers.test');
        $b->get('/reservations');
        $b->post('/admin/approvals/1/approve');
        $this->check('IT-27', 'A Student cannot use the approve action', 'student posts "approve" for their own reservation 1',
            ['HTTP 403', 'status stays PENDING_APPROVAL'], ["HTTP {$b->status}", 'status stays ' . self::row(1)['status']]);
    }
}
