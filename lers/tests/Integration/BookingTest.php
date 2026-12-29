<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * Booking, qualification gating, overlap and cancelling (FR-20 … FR-24, BR-02, BR-04, BR-05, CR-03).
 * Seed data: SP-01 = 1, CF-01 = 3 (needs approval), OS-01 = 4 (Maintenance), FM-01 = 5 (needs approval).
 * Demo Researcher = user 3, Demo Student = user 4. Reservation 1 is the Student's pending FM-01 request
 * (in 2 days, 10:00–11:00); reservation 3 is the Researcher's confirmed FM-01 booking (in 3 days).
 */
final class BookingTest extends IntegrationTestCase
{
    private function book(HttpClient $b, int $equipment, string $date, string $start, string $end): HttpClient
    {
        $b->get('/reservations/new');
        return $b->post('/reservations', ['equipment_id' => $equipment, 'date' => $date, 'start' => $start, 'end' => $end,
                                          'purpose' => 'Integration test']);
    }

    private static function statusOf(int $id): string
    {
        return (string) TestApp::value('SELECT status FROM reservations WHERE reservation_id = ?', [$id]);
    }

    private static function countFor(int $user): int
    {
        return (int) TestApp::value("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND purpose = 'Integration test'", [$user]);
    }

    #[TestDox('IT-13 Researcher books a free slot')]
    public function testBookFreeSlot(): void
    {
        $b = $this->book($this->browser()->login('researcher@lers.test'), 1, self::day(1), '10:00', '11:00');
        $this->check('IT-13', 'Researcher books a free slot', 'researcher books SP-01, tomorrow 10:00–11:00',
            ['Booking confirmed.', 'saved as CONFIRMED'],
            [$b->follow()->message('Booking confirmed.'), 'saved as ' . TestApp::value("SELECT status FROM reservations WHERE user_id = 3 AND purpose = 'Integration test'")]);
    }

    #[TestDox('IT-14 Student books equipment that needs approval')]
    public function testStudentNeedsApproval(): void
    {
        $b = $this->book($this->browser()->login('student@lers.test'), 5, self::day(1), '14:00', '15:00');
        $msg = 'Booking sent for approval. While you wait, other Students can\'t book this time, but a Researcher still can.';
        $this->check('IT-14', 'Student books equipment that needs approval', 'student books FM-01, tomorrow 14:00–15:00',
            [$msg, 'saved as PENDING_APPROVAL'],
            [$b->follow()->message($msg), 'saved as ' . TestApp::value("SELECT status FROM reservations WHERE user_id = 4 AND purpose = 'Integration test'")]);
    }

    #[TestDox('IT-15 Booking a time that overlaps a confirmed booking')]
    public function testOverlap(): void
    {
        $this->book($this->browser()->login('researcher@lers.test'), 1, self::day(1), '10:00', '11:00');
        $b = $this->book($this->browser()->login('student@lers.test'), 1, self::day(1), '10:30', '11:30');
        $msg = 'This time overlaps another booking for this equipment. Please choose a different time.';
        $this->check('IT-15', 'Booking a time that overlaps a confirmed booking', 'researcher has SP-01 10:00–11:00; student books 10:30–11:30',
            [$msg, '0 bookings saved for the student'], [$b->message($msg), self::countFor(4) . ' bookings saved for the student']);
    }

    #[TestDox('IT-16 Booking that starts exactly when another ends')]
    public function testTouchingSlots(): void
    {
        $this->book($this->browser()->login('researcher@lers.test'), 1, self::day(1), '10:00', '11:00');
        $b = $this->book($this->browser()->login('student@lers.test'), 1, self::day(1), '11:00', '12:00');
        $this->check('IT-16', 'Booking that starts exactly when another ends', 'researcher has SP-01 10:00–11:00; student books 11:00–12:00',
            ['Booking confirmed.', '1 booking saved for the student'],
            [$b->follow()->message('Booking confirmed.'), self::countFor(4) . ' booking saved for the student']);
    }

    #[TestDox('IT-17 Student books equipment they are not qualified for')]
    public function testNotQualified(): void
    {
        $b = $this->book($this->browser()->login('student@lers.test'), 3, self::day(1), '10:00', '11:00');
        $msg = 'You are not qualified to use this equipment. A Technician grants qualifications after training.';
        $this->check('IT-17', 'Student books equipment they are not qualified for', 'student (no CF-01 qualification) books CF-01',
            [$msg, '0 bookings saved'], [$b->message($msg), self::countFor(4) . ' bookings saved']);
    }

    #[TestDox('IT-18 Booking equipment that is under maintenance')]
    public function testMaintenance(): void
    {
        $b = $this->book($this->browser()->login('researcher@lers.test'), 4, self::day(1), '10:00', '11:00');
        $msg = 'This equipment is not available for booking (maintenance).';
        $this->check('IT-18', 'Booking equipment that is under maintenance', 'researcher books OS-01 (Maintenance)',
            [$msg, '0 bookings saved'], [$b->message($msg), self::countFor(3) . ' bookings saved']);
    }

    #[TestDox('IT-19 Researcher books over a Student\'s pending request')]
    public function testResearcherPriority(): void
    {
        $b = $this->book($this->browser()->login('researcher@lers.test'), 5, self::day(2), '10:00', '11:00');
        $this->check('IT-19', 'Researcher books over a Student\'s pending request', 'student\'s FM-01 request is pending (in 2 days, 10:00–11:00); researcher books the same time',
            ['Booking confirmed.', 'student request still PENDING_APPROVAL'],
            [$b->follow()->message('Booking confirmed.'), 'student request still ' . self::statusOf(1)]);
    }

    #[TestDox('IT-20 Booking form sent with a forged CSRF token')]
    public function testForgedCsrf(): void
    {
        $b = $this->browser()->login('researcher@lers.test');
        $b->post('/reservations', ['equipment_id' => 1, 'date' => self::day(1), 'start' => '10:00', 'end' => '11:00',
                                   'purpose' => 'Integration test', '_csrf' => 'forged-token']);
        $msg = 'Your form expired. Please try again.';
        $this->check('IT-20', 'Booking form sent with a forged CSRF token', 'valid booking with _csrf "forged-token"',
            [$msg, '0 bookings saved'], [$b->follow()->message($msg), self::countFor(3) . ' bookings saved']);
    }

    #[TestDox('IT-21 Student cancels their own booking')]
    public function testCancelOwn(): void
    {
        $b = $this->browser()->login('student@lers.test');
        $b->get('/reservations');
        $b->post('/reservations/1/cancel');
        $msg = 'Reservation cancelled. The slot is free for others again.';
        $this->check('IT-21', 'Student cancels their own booking', 'student cancels reservation 1 (their own, pending)',
            [$msg, 'status CANCELLED'], [$b->follow()->message($msg), 'status ' . self::statusOf(1)]);
    }

    #[TestDox('IT-22 Student tries to cancel someone else\'s booking')]
    public function testCancelOthers(): void
    {
        $b = $this->browser()->login('student@lers.test');
        $b->get('/reservations');
        $b->post('/reservations/3/cancel');
        $this->check('IT-22', 'Student tries to cancel someone else\'s booking', 'student cancels reservation 3 (the researcher\'s)',
            ['Reservation not found.', 'status stays CONFIRMED'],
            [$b->follow()->message('Reservation not found.'), 'status stays ' . self::statusOf(3)]);
    }
}
