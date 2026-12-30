<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * Calendar and booking with a 5-minute hold (FR-17 – FR-21, BR-03, UC-02).
 * SP-01 = 1, MC-01 = 2 (both users qualified), CF-01 = 3 (Student not qualified), OS-01 = 4 (Maintenance), FM-01 = 5 (high demand).
 */
final class HoldTest extends IntegrationTestCase
{
    private function user(string $name): HttpClient
    {
        return $this->browser()->login("$name@lers.test")->get('/calendar');
    }

    private static function slot(int $equipment, string $start = '10:00', string $end = '11:00'): array
    {
        return ['equipment_id' => $equipment, 'date' => self::day(1), 'start' => $start, 'end' => $end];
    }

    /** Hold a slot and return the reservation id from the page the user is sent to (0 = refused). */
    private function hold(HttpClient $b, int $equipment, string $start = '10:00', string $end = '11:00'): int
    {
        $b->post('/reservations/hold', self::slot($equipment, $start, $end));
        return preg_match('#^/reservations/(\d+)/confirm$#', (string) $b->location, $m) ? (int) $m[1] : 0;
    }

    private static function holdState(int $id): string
    {
        return (string) TestApp::value('SELECT status FROM reservations WHERE reservation_id = ?', [$id]);
    }

    private const TAKEN = 'This time overlaps another booking for this equipment. Please choose a different time.';
    private const ENDED = 'Your hold has ended, so the slot was released. Please choose a time again.';

    #[TestDox('IT-77 Hold a slot, then confirm it')]
    public function testHoldAndConfirm(): void
    {
        $b    = $this->user('researcher');
        $id   = $this->hold($b, 1);
        $held = self::holdState($id) . ' for ' . TestApp::value('SELECT ROUND(TIMESTAMPDIFF(SECOND, NOW(), hold_expires_at) / 60) FROM reservations WHERE reservation_id = ?', [$id]) . ' minutes';
        $b->follow();
        $page = str_contains($b->body, 'Slot held for') ? 'countdown shown' : 'no countdown';
        $b->post("/reservations/$id/confirm", ['purpose' => 'Absorbance run'])->follow();
        $this->check('IT-77', 'Hold a slot, then confirm it', 'researcher holds SP-01 tomorrow 10:00–11:00, purpose "Absorbance run"',
            ['HELD for 5 minutes', 'countdown shown', 'Booking confirmed.', 'CONFIRMED, Absorbance run'],
            [$held, $page, $b->message('Booking confirmed.'),
             self::holdState($id) . ', ' . TestApp::value('SELECT purpose FROM reservations WHERE reservation_id = ?', [$id])]);
    }

    #[TestDox('IT-78 A held slot is closed to other users until it is released')]
    public function testHoldBlocks(): void
    {
        $first  = $this->user('researcher');
        $second = $this->user('student');
        $id     = $this->hold($first, 1);
        $tried  = $this->hold($second, 1, '10:30', '11:30') === 0 ? $second->follow()->message(self::TAKEN) : 'held';
        $shown  = str_contains($second->get('/calendar?date=' . self::day(1))->body, '10:00 held by another user') ? 'shown as held' : 'not shown as held';
        $msg    = 'The slot was released.';
        $first->follow()->post("/reservations/$id/release")->follow();
        $again  = $this->hold($second, 1, '10:30', '11:30') > 0 ? 'student can hold it' : 'still refused';
        $this->check('IT-78', 'A held slot is closed to other users until it is released', 'researcher holds SP-01 10:00–11:00; student tries 10:30–11:30, researcher releases, student tries again',
            [self::TAKEN, 'shown as held', $msg, 'EXPIRED', 'student can hold it'], [$tried, $shown, $first->message($msg), self::holdState($id), $again]);
    }

    #[TestDox('IT-79 Confirming after the hold has ended')]
    public function testExpired(): void
    {
        $b  = $this->user('researcher');
        $id = $this->hold($b, 1);
        TestApp::run('UPDATE reservations SET hold_expires_at = NOW() - INTERVAL 1 SECOND WHERE reservation_id = ?', [$id]);
        $other = $this->hold($this->user('student'), 1) > 0 ? 'other user can hold it' : 'other user refused';
        $late  = $b->post("/reservations/$id/confirm", ['purpose' => ''])->follow()->message(self::ENDED);
        $list  = str_contains($b->get('/reservations')->body, 'expired') ? 'listed' : 'not listed in My Reservations';
        $this->check('IT-79', 'Confirming after the hold has ended', 'hold ended 1 second ago; another user holds the slot; then the first user confirms',
            ['other user can hold it', self::ENDED, 'EXPIRED', 'not listed in My Reservations'], [$other, $late, self::holdState($id), $list]);
    }

    #[TestDox('IT-80 Student holds and confirms high-demand equipment')]
    public function testApproval(): void
    {
        $b   = $this->user('student');
        $id  = $this->hold($b, 5);
        $msg = 'Booking sent for approval. While you wait, other Students can\'t book this time, but a Researcher still can.';
        $b->follow()->post("/reservations/$id/confirm", ['purpose' => ''])->follow();
        $this->check('IT-80', 'Student holds and confirms high-demand equipment', 'student holds FM-01 tomorrow 10:00–11:00 and confirms',
            [$msg, 'PENDING_APPROVAL'], [$b->message($msg), self::holdState($id)]);
    }

    #[TestDox('IT-81 Qualification revoked while the slot is held')]
    public function testRevokedMeanwhile(): void
    {
        $b  = $this->user('student');
        $id = $this->hold($b, 1);
        TestApp::run('UPDATE qualifications SET revoked_at = NOW(), revoked_by = 2 WHERE user_id = 4 AND equipment_id = 1');
        $msg = 'You are not qualified to use this equipment. A Technician grants qualifications after training.';
        $b->follow()->post("/reservations/$id/confirm", ['purpose' => ''])->follow();
        $this->check('IT-81', 'Qualification revoked while the slot is held', 'student holds SP-01; the qualification is revoked in the database; student confirms',
            [$msg, 'EXPIRED'], [$b->message($msg), self::holdState($id)]);
    }

    #[TestDox('IT-82 A new hold replaces the old one')]
    public function testOneHold(): void
    {
        $b      = $this->user('researcher');
        $first  = $this->hold($b, 1);
        $second = $this->hold($b, 1, '10:30', '12:00');
        $third  = $this->hold($b, 2);
        $this->check('IT-82', 'A new hold replaces the old one', 'SP-01 10:00–11:00, then SP-01 10:30–12:00, then MC-01 10:00–11:00',
            ['EXPIRED', 'EXPIRED', 'HELD'], [self::holdState($first), self::holdState($second), self::holdState($third)]);
    }

    #[TestDox('IT-83 Confirm or release another user\'s hold')]
    public function testOtherUser(): void
    {
        $id = $this->hold($this->user('researcher'), 1);
        $b  = $this->user('student');
        $in = $b->post("/reservations/$id/confirm", ['purpose' => ''])->follow()->message('Reservation not found.');
        $out = $b->post("/reservations/$id/release")->follow()->message('This slot is not held for you any more.');
        $b->get("/reservations/$id/confirm");
        $this->check('IT-83', "Confirm or release another user's hold", "student sends the researcher's reservation id",
            ['Reservation not found.', 'This slot is not held for you any more.', 'sent to /calendar', 'HELD'], [$in, $out, "sent to {$b->location}", self::holdState($id)]);
    }

    #[TestDox('IT-84 Two users hold the same slot at the same moment')]
    public function testRace(): void
    {
        $b  = $this->user('student');
        // the Researcher's hold has locked SP-01 but is not saved yet
        $db = TestApp::db();
        $db->beginTransaction();
        $db->query('SELECT equipment_id FROM equipment WHERE equipment_id = 1 FOR UPDATE')->fetchAll();
        $finish = $b->postInBackground('/reservations/hold', self::slot(1), $waiting);
        $db->prepare("INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status, hold_expires_at)
                      VALUES (3, 1, ?, ?, 'HELD', NOW() + INTERVAL 5 MINUTE)")->execute([self::day(1) . ' 10:00', self::day(1) . ' 11:00']);
        $db->commit();
        $finish();
        $this->check('IT-84', 'Two users hold the same slot at the same moment', "student holds SP-01 while the researcher's hold for that time is being saved",
            ['second request waited', self::TAKEN, '1 hold'],
            [$waiting ? 'second request waited' : 'did not wait', $b->follow()->message(self::TAKEN), TestApp::value("SELECT COUNT(*) FROM reservations WHERE status = 'HELD'") . ' hold']);
    }

    #[TestDox('IT-85 Calendar shows why equipment can\'t be booked')]
    public function testCalendarRows(): void
    {
        $html = $this->user('student')->get('/calendar?date=' . self::day(1))->body;
        $row  = function (int $id) use ($html): string {
            $row = preg_match('#<tr data-equipment="' . $id . '".*?</tr>#s', $html, $m) ? $m[0] : '';
            return substr_count($row, 'type="checkbox"') . ' slots' . (preg_match('#cal-blocked[^>]*>([^<]+)<#', $row, $m) ? ', ' . $m[1] : '');
        };
        $this->check('IT-85', "Calendar shows why equipment can't be booked", 'student opens tomorrow: SP-01, CF-01 (not qualified), OS-01 (maintenance)',
            ['20 slots', '0 slots, Qualification required. Request it in My Qualifications.', '0 slots, Under maintenance'], [$row(1), $row(3), $row(4)]);
    }

    #[TestDox('IT-86 Staff can look at the calendar but not hold a slot')]
    public function testStaff(): void
    {
        $seen = [];
        foreach (['admin', 'tech'] as $name) {
            $b = $this->user($name);
            $seen[] = "calendar HTTP {$b->status}, " . substr_count($b->body, 'type="checkbox"') . ' selectable, hold HTTP ' . $b->post('/reservations/hold', self::slot(1))->status;
        }
        $expected = 'calendar HTTP 200, 0 selectable, hold HTTP 403';
        $this->check('IT-86', 'Staff can look at the calendar but not hold a slot', 'administrator and technician', [$expected, $expected], $seen);
    }

    #[TestDox('IT-87 Purpose that is too long keeps the hold')]
    public function testLongPurpose(): void
    {
        $b   = $this->user('researcher');
        $id  = $this->hold($b, 1);
        $msg = 'Keep the purpose to 255 characters or fewer.';
        $b->follow()->post("/reservations/$id/confirm", ['purpose' => str_repeat('p', 256)]);
        $this->check('IT-87', 'Purpose that is too long keeps the hold', 'purpose of 256 characters',
            ['HTTP 422', $msg, 'HELD'], ["HTTP {$b->status}", $b->message($msg), self::holdState($id)]);
    }

    #[TestDox('IT-130 The countdown uses the hold time from config.php')]
    public function testCountdownLength(): void
    {
        $b = $this->browser()->login('researcher@lers.test')->get('/calendar');
        $b->post('/reservations/hold', ['equipment_id' => 1, 'date' => self::day(4), 'start' => '09:00', 'end' => '10:00'])->follow();
        preg_match('/--hold-seconds:(\d+);/', $b->body, $m);
        $css = file_get_contents(APP_ROOT . '/public/assets/css/lers.css');
        $this->check('IT-130', 'The countdown uses the hold time from config.php', 'HOLD_MINUTES is ' . HOLD_MINUTES . '; the confirm page is opened',
            [HOLD_MINUTES * 60 . ' seconds on the page', 'no time of its own in lers.css'],
            [($m[1] ?? 'no') . ' seconds on the page', preg_match('/hold-(tick|bar) \d+s/', $css) ? 'a fixed time in lers.css' : 'no time of its own in lers.css']);
    }
}
