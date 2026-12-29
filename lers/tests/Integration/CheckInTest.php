<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * Check-in, check-out, no-shows and dashboard outcomes (FR-30 – FR-34, BR-06 – BR-08, BR-11).
 * Bookings are inserted directly, relative to the current time, because the form only accepts future slots.
 * Demo Researcher = user 3, Demo Student = user 4, SP-01 = equipment 1.
 */
final class CheckInTest extends IntegrationTestCase
{
    /** A one-hour SP-01 booking for the Researcher that starts $minutes from now (negative = already started). */
    private static function booking(int $minutes, string $status = 'CONFIRMED'): int
    {
        TestApp::run("INSERT INTO reservations (user_id, equipment_id, start_time, end_time, purpose, status)
                      VALUES (3, 1, NOW() + INTERVAL ? MINUTE, NOW() + INTERVAL ? MINUTE, 'Check-in test', ?)",
            [$minutes, $minutes + 60, $status]);
        return (int) TestApp::db()->lastInsertId();
    }

    private static function checkedIn(int $startMinutes, int $checkedInMinutesAgo): int
    {
        $id = self::booking($startMinutes, 'IN_USE');
        TestApp::run('INSERT INTO usage_sessions (reservation_id, check_in_at) VALUES (?, NOW() - INTERVAL ? MINUTE)', [$id, $checkedInMinutesAgo]);
        return $id;
    }

    private static function state(int $id): string
    {
        $status  = TestApp::value('SELECT status FROM reservations WHERE reservation_id = ?', [$id]);
        $total   = TestApp::value('SELECT COUNT(*) FROM usage_sessions WHERE reservation_id = ?', [$id]);
        $open    = TestApp::value('SELECT COUNT(*) FROM usage_sessions WHERE reservation_id = ? AND check_out_at IS NULL', [$id]);
        return "$status, $total sessions, $open open";
    }

    private function user(string $email = 'researcher@lers.test'): HttpClient
    {
        $b = $this->browser()->login($email);
        return $b->get('/dashboard');
    }

    #[TestDox('IT-45 Check in inside the window')]
    public function testCheckIn(): void
    {
        $id = self::booking(5);
        $b  = $this->user();
        $button = str_contains($b->body, "/reservations/$id/check-in") ? 'button shown' : 'no button';
        $msg = 'You are checked in. Remember to check out when you finish.';
        $b->post("/reservations/$id/check-in")->follow();
        $this->check('IT-45', 'Check in inside the window', 'booking starts in 5 minutes',
            ['button shown', $msg, 'IN_USE, 1 sessions, 1 open', 'check-out button shown'],
            [$button, $b->message($msg), self::state($id), str_contains($b->body, "/reservations/$id/check-out") ? 'check-out button shown' : 'no check-out button']);
    }

    #[TestDox('IT-46 Check in before the window opens')]
    public function testTooEarly(): void
    {
        $id    = self::booking(30);
        $opens = strtotime((string) TestApp::value('SELECT start_time FROM reservations WHERE reservation_id = ?', [$id])) - 600;
        $b     = $this->user();
        $msg   = 'Check-in opens at ' . date('H:i', $opens) . ' on ' . date('j M', $opens + 600) . '.';
        $form  = str_contains($b->body, "/reservations/$id/check-in") ? 'button active' : 'button disabled';
        $b->post("/reservations/$id/check-in")->follow();
        $this->check('IT-46', 'Check in before the window opens', 'booking starts in 30 minutes; request sent anyway',
            ['button disabled', 'opening time shown', 'CONFIRMED, 0 sessions, 0 open'],
            [$form, $b->message($msg) === $msg ? 'opening time shown' : $b->message($msg), self::state($id)]);
    }

    #[TestDox('IT-47 No check-in by 15 minutes after the start')]
    public function testNoShow(): void
    {
        $late   = self::booking(-16);
        $inTime = self::booking(-14);
        $b = $this->user();
        $states = [self::state($late), self::state($inTime)];
        $b->post("/reservations/$late/check-in")->follow();
        $this->check('IT-47', 'No check-in by 15 minutes after the start', 'one booking started 16 minutes ago, one 14 minutes ago; open the dashboard, then check in to the first',
            ['NO_SHOW, 0 sessions, 0 open', 'CONFIRMED, 0 sessions, 0 open', 'refused as a no-show', 'NO_SHOW, 0 sessions, 0 open'],
            [...$states, str_contains(implode(' ', $b->messages()), 'marked as a no-show') ? 'refused as a no-show' : 'not refused', self::state($late)]);
    }

    #[TestDox("IT-48 Check in to and out of another user's booking")]
    public function testOtherUser(): void
    {
        $confirmed = self::booking(5);
        $inUse     = self::checkedIn(-20, 20);
        $b   = $this->user('student@lers.test');
        $msg = 'Reservation not found.';
        $in  = $b->post("/reservations/$confirmed/check-in")->follow()->message($msg);
        $out = $b->post("/reservations/$inUse/check-out")->follow()->message($msg);
        $this->check('IT-48', "Check in to and out of another user's booking", "student sends the researcher's reservation ids",
            [$msg, $msg, 'CONFIRMED, 0 sessions, 0 open', 'IN_USE, 1 sessions, 1 open'],
            [$in, $out, self::state($confirmed), self::state($inUse)]);
    }

    #[TestDox('IT-49 Check in twice')]
    public function testTwice(): void
    {
        $id = self::booking(0);
        $b  = $this->user();
        $b->post("/reservations/$id/check-in")->follow();
        $msg = 'You are already checked in to this booking.';
        $b->post("/reservations/$id/check-in")->follow();
        $this->check('IT-49', 'Check in twice', 'the same check-in request sent two times',
            [$msg, 'IN_USE, 1 sessions, 1 open'], [$b->message($msg), self::state($id)]);
    }

    #[TestDox('IT-50 Check out early')]
    public function testCheckOut(): void
    {
        $id  = self::checkedIn(-40, 35);
        $msg = 'Checked out. Used for 35 min, booked for 1 h.';
        $b   = $this->user();
        $first  = $b->post("/reservations/$id/check-out")->follow()->message($msg);
        $again  = 'You have already checked out of this booking.';
        $second = $b->post("/reservations/$id/check-out")->follow()->message($again);
        $this->check('IT-50', 'Check out early, then again', 'one-hour booking, checked in 35 minutes ago',
            [$msg, $again, 'COMPLETED, 1 sessions, 0 open'], [$first, $second, self::state($id)]);
    }

    #[TestDox('IT-51 Forgotten check-out from two days ago')]
    public function testForgotten(): void
    {
        $id = self::checkedIn(-2880, 2880);
        $b  = $this->user();
        $shown = str_contains($b->body, "/reservations/$id/check-out") && str_contains($b->body, 'Your booked time has ended.')
            ? 'still listed with a reminder' : 'not listed';
        $msg = 'Checked out. Used for 48 h, booked for 1 h.';
        $b->post("/reservations/$id/check-out")->follow();
        $this->check('IT-51', 'Forgotten check-out from two days ago', 'session open since two days ago',
            ['still listed with a reminder', $msg, 'COMPLETED, 1 sessions, 0 open'], [$shown, $b->message($msg), self::state($id)]);
    }

    #[TestDox('IT-52 Check in to a booking that is waiting for approval')]
    public function testPending(): void
    {
        $id  = self::booking(5, 'PENDING_APPROVAL');
        $b   = $this->user();
        $msg = 'Only a confirmed booking can be checked in.';
        $b->post("/reservations/$id/check-in")->follow();
        $this->check('IT-52', 'Check in to a booking that is waiting for approval', 'pending booking starts in 5 minutes',
            [$msg, 'PENDING_APPROVAL, 0 sessions, 0 open'], [$b->message($msg), self::state($id)]);
    }

    #[TestDox('IT-53 Overdue bookings are updated before a new booking is saved')]
    public function testSweepOnBooking(): void
    {
        $noShow  = self::booking(-30);
        $pending = self::booking(-1, 'PENDING_APPROVAL');
        $hold    = self::booking(120, 'HELD');
        TestApp::run('UPDATE reservations SET hold_expires_at = NOW() - INTERVAL 1 MINUTE WHERE reservation_id = ?', [$hold]);
        $b = $this->browser()->login('student@lers.test');
        $b->post('/reservations', ['equipment_id' => 2, 'date' => self::day(1), 'start' => '10:00', 'end' => '11:00', 'purpose' => '']);
        $status = fn (int $id) => TestApp::value('SELECT status FROM reservations WHERE reservation_id = ?', [$id]);
        $this->check('IT-53', 'Overdue bookings are updated before a new booking is saved',
            'missed booking, undecided request and expired hold exist; another user books something else',
            ['NO_SHOW', 'EXPIRED', 'EXPIRED'], [$status($noShow), $status($pending), $status($hold)]);
    }

    #[TestDox('IT-54 Administrator sends a check-in request')]
    public function testWrongRole(): void
    {
        $id = self::booking(5);
        $b  = $this->user('admin@lers.test')->post("/reservations/$id/check-in");
        $this->check('IT-54', 'Administrator sends a check-in request', 'admin sends check-in for a confirmed booking',
            ['HTTP 403', 'CONFIRMED, 0 sessions, 0 open'], ["HTTP $b->status", self::state($id)]);
    }

    #[TestDox('IT-55 Dashboard shows decisions made by others')]
    public function testOutcomes(): void
    {
        $admin = $this->user('admin@lers.test');
        $admin->post('/admin/approvals/1/reject', ['rejection_reason' => 'Calibration that morning']);
        $student = $this->user('student@lers.test')->body;
        $admin->post('/admin/equipment/5/retire');
        $researcher = $this->user()->body;
        $own = $this->user('ksilva@lers.test')->body;
        $has = fn (string $html, string ...$t) => array_filter($t, fn ($x) => !str_contains($html, $x)) === [] ? 'shown' : 'missing';
        $this->check('IT-55', 'Dashboard shows decisions made by others', "admin rejects the student's request, then retires FM-01",
            ['rejection shown', 'researcher cancellation shown', 'student cancellation shown'],
            ['rejection ' . $has($student, 'was not approved', 'Calibration that morning'),
             'researcher cancellation ' . $has($researcher, 'was cancelled', 'Equipment retired'),
             'student cancellation ' . $has($own, 'was cancelled', 'Equipment retired')]);
    }
}
