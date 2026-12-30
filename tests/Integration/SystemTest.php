<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/** System tests (Chapter 08): a whole job from start to finish, with each person in their own browser session. */
final class SystemTest extends IntegrationTestCase
{
    private function book(HttpClient $b, string $start, string $end): string
    {
        $b->get('/reservations/new');
        $b->post('/reservations', ['equipment_id' => 5, 'date' => self::day(1), 'start' => $start, 'end' => $end, 'purpose' => 'System test']);
        $status = $b->status;
        $b->follow();
        return $status === 302 ? implode(' ', array_slice($b->messages(), -1)) : 'refused';
    }

    private static function lastId(): int
    {
        return (int) TestApp::value("SELECT MAX(reservation_id) FROM reservations WHERE purpose = 'System test'");
    }

    #[TestDox('ST-01 Request, approve, cancel, book again')]
    public function testApprovedJourney(): void
    {
        $student = $this->browser()->login('student@lers.test');
        $admin   = $this->browser()->login('admin@lers.test');
        $other   = $this->browser()->login('researcher@lers.test');

        $steps = [$this->book($student, '14:00', '15:00')];
        $id = self::lastId();
        $admin->get('/admin/approvals');
        $steps[] = $admin->post("/admin/approvals/$id/approve")->follow()->message('Booking approved. The user now sees it as confirmed.');
        $steps[] = $this->book($other, '14:00', '15:00');
        $student->get('/reservations');
        $steps[] = $student->post("/reservations/$id/cancel")->follow()->message('Reservation cancelled. The slot is free for others again.');
        $steps[] = $this->book($other, '14:00', '15:00');

        $this->check('ST-01', 'Request, approve, cancel, book again',
            'student requests FM-01; admin approves; researcher tries the same time; student cancels; researcher tries again',
            ['Booking sent for approval. While you wait, other Students can\'t book this time, but a Researcher still can.',
             'Booking approved. The user now sees it as confirmed.', 'refused',
             'Reservation cancelled. The slot is free for others again.', 'Booking confirmed.'], $steps);
    }

    #[TestDox('ST-02 Request, reject with a reason, request another time')]
    public function testRejectedJourney(): void
    {
        $student = $this->browser()->login('student@lers.test');
        $admin   = $this->browser()->login('admin@lers.test');

        $steps  = [$this->book($student, '14:00', '15:00')];
        $id     = self::lastId();
        $reason = 'Please request 16:00 instead.';
        $admin->get('/admin/approvals');
        $steps[] = $admin->post("/admin/approvals/$id/reject", ['rejection_reason' => $reason])->follow()
                         ->message('Booking rejected. The slot is free again and the Student sees your message.');
        $steps[] = str_contains($student->get('/reservations')->body, $reason) ? 'student sees the reason' : 'reason not shown';
        $steps[] = $this->book($student, '16:00', '17:00');

        $sent = 'Booking sent for approval. While you wait, other Students can\'t book this time, but a Researcher still can.';
        $this->check('ST-02', 'Request, reject with a reason, request another time',
            'student requests FM-01; admin rejects with a reason; student reads it and requests 16:00',
            [$sent, 'Booking rejected. The slot is free again and the Student sees your message.', 'student sees the reason', $sent], $steps);
    }

    #[TestDox('ST-03 Book, collect, return')]
    public function testUsageJourney(): void
    {
        $user = $this->browser()->login('researcher@lers.test');
        $tech = $this->browser()->login('tech@lers.test');
        $steps = [$this->book($user, '14:00', '15:00')];
        $id = self::lastId();
        // move tomorrow's booking to now, instead of waiting for it
        TestApp::run('UPDATE reservations SET start_time = NOW(), end_time = NOW() + INTERVAL 1 HOUR WHERE reservation_id = ?', [$id]);
        $steps[] = $tech->post("/tech/handovers/$id/collect", ['condition' => 'GOOD'])->follow()->message('Collection recorded.');
        $steps[] = str_contains($user->get('/dashboard')->body, 'Collected at') ? 'user sees the collection' : 'collection not shown';
        $steps[] = $tech->post("/tech/handovers/$id/return", ['condition' => 'GOOD'])->follow()->message('Return recorded. Used for 0 min, booked for 1 h.');
        $steps[] = str_contains($user->get('/reservations')->body, '</i>used</span>') ? 'listed as used' : 'not used';

        $this->check('ST-03', 'Book, collect, return', 'researcher books FM-01; the technician records the collection when it starts, then the return',
            ['Booking confirmed.', 'Collection recorded.', 'user sees the collection', 'Return recorded. Used for 0 min, booked for 1 h.', 'listed as used'], $steps);
    }
}
