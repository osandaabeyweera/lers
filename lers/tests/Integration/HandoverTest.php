<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * Collection, return, no-shows and corrections by a Technician (FR-31 – FR-34, FR-50 – FR-55, BR-07, BR-08, BR-17 – BR-20),
 * status changes over time (BR-06, BR-11) and the decisions shown on the dashboard (FR-30).
 * Bookings are inserted directly, relative to the current time, because the form only accepts future slots.
 * Technician = user 2, Demo Researcher = 3, Demo Student = 4, SP-01 = equipment 1.
 */
final class HandoverTest extends IntegrationTestCase
{
    private const GOOD = ['condition' => 'GOOD'];

    /** A one-hour SP-01 booking that starts $minutes from now (negative = already started). */
    private static function booking(int $minutes, string $status = 'CONFIRMED', int $user = 3): int
    {
        TestApp::run("INSERT INTO reservations (user_id, equipment_id, start_time, end_time, purpose, status)
                      VALUES (?, 1, NOW() + INTERVAL ? MINUTE, NOW() + INTERVAL ? MINUTE, 'Handover test', ?)",
            [$user, $minutes, $minutes + 60, $status]);
        return (int) TestApp::db()->lastInsertId();
    }

    private static function collected(int $startMinutes, int $minutesAgo, int $user = 3): int
    {
        $id = self::booking($startMinutes, 'IN_USE', $user);
        TestApp::run("INSERT INTO usage_sessions (reservation_id, check_in_at, condition_out, collected_by) VALUES (?, NOW() - INTERVAL ? MINUTE, 'GOOD', 2)", [$id, $minutesAgo]);
        return $id;
    }

    /** A booking for 10:00 – 11:00 two days ago, so corrections can use fixed times. */
    private static function past(string $status, ?string $in = null, ?string $out = null, int $user = 3): int
    {
        $day = self::day(-2);
        TestApp::run('INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status) VALUES (?, 1, ?, ?, ?)', [$user, "$day 10:00", "$day 11:00", $status]);
        $id = (int) TestApp::db()->lastInsertId();
        if ($in !== null) {
            TestApp::run("INSERT INTO usage_sessions (reservation_id, check_in_at, check_out_at, condition_out, condition_in) VALUES (?, ?, ?, 'GOOD', 'GOOD')", [$id, "$day $in", "$day $out"]);
        }
        return $id;
    }

    private static function correction(string $in, string $out, array $more = []): array
    {
        $day = self::day(-2);
        return $more + ['check_in_at' => "{$day}T$in", 'check_out_at' => $out === '' ? '' : "{$day}T$out", 'condition_out' => 'GOOD', 'note_out' => '',
                        'condition_in' => $out === '' ? '' : 'GOOD', 'note_in' => '', 'reason' => 'Forgot to record it'];
    }

    private static function statusOf(int $id): string
    {
        return (string) TestApp::value('SELECT status FROM reservations WHERE reservation_id = ?', [$id]);
    }

    private static function state(int $id): string
    {
        $total = TestApp::value('SELECT COUNT(*) FROM usage_sessions WHERE reservation_id = ?', [$id]);
        $open  = TestApp::value('SELECT COUNT(*) FROM usage_sessions WHERE reservation_id = ? AND check_out_at IS NULL', [$id]);
        return self::statusOf($id) . ", $total sessions, $open open";
    }

    private static function session(int $id): string
    {
        return (string) TestApp::value("SELECT CONCAT_WS(', ', TIME_FORMAT(check_in_at, '%H:%i:%s'), IFNULL(TIME_FORMAT(check_out_at, '%H:%i:%s'), 'out'), condition_out, condition_in, note_in, collected_by, returned_by)
                                          FROM usage_sessions WHERE reservation_id = ?", [$id]);
    }

    private function tech(): HttpClient
    {
        return $this->browser()->login('tech@lers.test')->get('/tech/handovers');
    }

    private function user(string $email = 'researcher@lers.test'): HttpClient
    {
        return $this->browser()->login($email)->get('/dashboard');
    }

    private static function button(HttpClient $b, int $id, string $action): string
    {
        return str_contains($b->body, "/tech/handovers/$id/$action\"") ? "$action offered" : "$action not offered";
    }

    #[TestDox('IT-45 Technician records a collection')]
    public function testCollect(): void
    {
        $id = self::booking(5);
        $b  = $this->tech();
        $before = self::button($b, $id, 'collect');
        $msg = 'Collection recorded.';
        $b->post("/tech/handovers/$id/collect", ['condition' => 'MINOR_ISSUE', 'note' => 'Scratch on the lid'])->follow();
        $this->check('IT-45', 'Technician records a collection', 'booking starts in 5 minutes; condition Minor issue with a note',
            ['collect offered', $msg, 'IN_USE, 1 sessions, 1 open', 'MINOR_ISSUE, Scratch on the lid, by 2', 'return offered'],
            [$before, $b->message($msg), self::state($id), TestApp::value("SELECT CONCAT(condition_out, ', ', note_out, ', by ', collected_by) FROM usage_sessions WHERE reservation_id = ?", [$id]), self::button($b, $id, 'return')]);
    }

    #[TestDox('IT-46 Collection more than 10 minutes before the start')]
    public function testTooEarly(): void
    {
        $id    = self::booking(30);
        $opens = strtotime((string) TestApp::value('SELECT start_time FROM reservations WHERE reservation_id = ?', [$id])) - 600;
        $b     = $this->tech();
        $msg   = 'This booking can be collected from ' . date('H:i', $opens) . ' on ' . date('j M', $opens) . '.';
        $form  = self::button($b, $id, 'collect');
        $b->post("/tech/handovers/$id/collect", self::GOOD)->follow();
        $this->check('IT-46', 'Collection more than 10 minutes before the start', 'booking starts in 30 minutes; request sent anyway',
            ['collect not offered', 'opening time shown', 'CONFIRMED, 0 sessions, 0 open'],
            [$form, $b->message($msg) === $msg ? 'opening time shown' : $b->message($msg), self::state($id)]);
    }

    #[TestDox('IT-47 A booking becomes a no-show when it ends')]
    public function testNoShow(): void
    {
        $ended   = self::booking(-61);
        $running = self::booking(-50, 'CONFIRMED', 4);
        $b   = $this->tech();
        $msg = 'This booking was marked as a no-show. If the equipment was collected, correct the record.';
        $states = [self::state($ended), self::state($running)];
        $b->post("/tech/handovers/$ended/collect", self::GOOD)->follow();
        $first = $b->message($msg);
        $b->post("/tech/handovers/$running/collect", self::GOOD)->follow();
        $this->check('IT-47', 'A booking becomes a no-show when it ends', 'one booking ended a minute ago, one has 10 minutes left; nobody collected; then record both',
            ['NO_SHOW, 0 sessions, 0 open', 'CONFIRMED, 0 sessions, 0 open', $msg, 'IN_USE, 1 sessions, 1 open'],
            [...$states, $first, self::state($running)]);
    }

    #[TestDox('IT-48 Lab Users can no longer record their own use')]
    public function testLabUser(): void
    {
        $id  = self::booking(5);
        $out = self::collected(-20, 20, 4);
        $b   = $this->user();
        $shown = str_contains($b->body, 'Collect it from a Technician between') ? 'told where to go' : 'not told';
        $codes = array_map(fn (string $path) => $b->post($path, self::GOOD)->status,
            ["/reservations/$id/check-in", "/tech/handovers/$id/collect", "/tech/handovers/$out/return", "/tech/handovers/$id/no-show", "/tech/handovers/$id/correct"]);
        $this->check('IT-48', 'Lab Users can no longer record their own use', 'researcher sends the old check-in address and every handover address',
            ['told where to go', [404, 403, 403, 403, 403], 'CONFIRMED, 0 sessions, 0 open', 'IN_USE, 1 sessions, 1 open'], [$shown, $codes, self::state($id), self::state($out)]);
    }

    #[TestDox('IT-49 Two Technicians record the same collection at the same moment')]
    public function testTwice(): void
    {
        $id = self::booking(0);
        $b  = $this->tech();
        // the other Technician's collection has locked SP-01 but is not saved yet
        $db = TestApp::db();
        $db->beginTransaction();
        $db->query('SELECT equipment_id FROM equipment WHERE equipment_id = 1 FOR UPDATE')->fetchAll();
        $finish = $b->postInBackground("/tech/handovers/$id/collect", self::GOOD, $waiting);
        $db->exec("INSERT INTO usage_sessions (reservation_id, check_in_at, condition_out, collected_by) VALUES ($id, NOW(), 'GOOD', 2)");
        $db->exec("UPDATE reservations SET status = 'IN_USE' WHERE reservation_id = $id");
        $db->commit();
        $finish();
        $msg = 'This collection is already recorded.';
        $this->check('IT-49', 'Two Technicians record the same collection at the same moment', 'a second collection is sent while the first is being saved',
            ['second request waited', $msg, 'IN_USE, 1 sessions, 1 open'], [$waiting ? 'second request waited' : 'did not wait', $b->follow()->message($msg), self::state($id)]);
    }

    #[TestDox('IT-50 Early return, then again')]
    public function testReturn(): void
    {
        $id  = self::collected(-40, 35);
        $msg = 'Return recorded. Used for 35 min, booked for 1 h.';
        $b   = $this->tech();
        $first  = $b->post("/tech/handovers/$id/return", self::GOOD)->follow()->message($msg);
        $again  = 'This return is already recorded.';
        $second = $b->post("/tech/handovers/$id/return", self::GOOD)->follow()->message($again);
        $this->check('IT-50', 'Early return, then again', 'one-hour booking, collected 35 minutes ago',
            [$msg, $again, 'COMPLETED, 1 sessions, 0 open'], [$first, $second, self::state($id)]);
    }

    #[TestDox('IT-51 Equipment out since two days ago')]
    public function testForgotten(): void
    {
        $id = self::collected(-2880, 2880);
        self::collected(-70, 70, 4);   // ended 10 minutes ago: not overdue yet
        $user = str_contains($this->user()->body, 'Your booked time has ended. Please return it to a Technician.') ? 'user is reminded' : 'no reminder';
        $b     = $this->tech();
        $count = substr_count($b->body, '</i>overdue</span>') . ' overdue';
        $card  = str_contains($b->get('/dashboard')->body, '1 overdue') ? 'shown on the dashboard' : 'not on the dashboard';
        $msg   = 'Return recorded. Used for 48 h, booked for 1 h.';
        $b->post("/tech/handovers/$id/return", self::GOOD)->follow();
        $this->check('IT-51', 'Equipment out since two days ago', 'one item out since two days ago, one whose booking ended 10 minutes ago',
            ['user is reminded', '1 overdue', 'shown on the dashboard', $msg, 'COMPLETED, 1 sessions, 0 open'], [$user, $count, $card, $b->message($msg), self::state($id)]);
    }

    #[TestDox('IT-52 Collection for a booking that is waiting for approval')]
    public function testPending(): void
    {
        $id  = self::booking(5, 'PENDING_APPROVAL');
        $b   = $this->tech();
        $msg = 'Only a confirmed booking can be collected.';
        $b->post("/tech/handovers/$id/collect", self::GOOD)->follow();
        $this->check('IT-52', 'Collection for a booking that is waiting for approval', 'pending booking starts in 5 minutes',
            [$msg, 'PENDING_APPROVAL, 0 sessions, 0 open'], [$b->message($msg), self::state($id)]);
    }

    #[TestDox('IT-53 Overdue bookings are updated before a new booking is saved')]
    public function testSweepOnBooking(): void
    {
        $noShow  = self::booking(-70);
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

    #[TestDox('IT-54 Administrator opens and sends handover requests')]
    public function testWrongRole(): void
    {
        $id = self::booking(5);
        $b  = $this->user('admin@lers.test');
        $codes = [$b->get('/tech/handovers')->status, $b->post("/tech/handovers/$id/collect", self::GOOD)->status];
        $this->check('IT-54', 'Administrator opens and sends handover requests', 'admin opens Handovers and records a collection',
            [[403, 403], 'CONFIRMED, 0 sessions, 0 open'], [$codes, self::state($id)]);
    }

    #[TestDox('IT-131 Condition missing or without a note')]
    public function testCondition(): void
    {
        $id = self::booking(0);
        $b  = $this->tech();
        $choose = 'Choose the condition of the equipment.';
        $note   = 'Describe the condition in the note.';
        $this->check('IT-131', 'Condition missing or without a note', 'collection without a condition; Damaged without a note',
            [$choose, $note, 'CONFIRMED, 0 sessions, 0 open'],
            [$b->post("/tech/handovers/$id/collect")->follow()->message($choose), $b->post("/tech/handovers/$id/collect", ['condition' => 'DAMAGED', 'note' => ' '])->follow()->message($note), self::state($id)]);
    }

    #[TestDox('IT-132 Next collection while the item is still out')]
    public function testStillOut(): void
    {
        $out  = self::collected(-60, 60, 4);
        $next = self::booking(-20);
        $b    = $this->tech();
        $msg  = 'Demo Student still has this equipment. Record its return first.';
        $why  = 'Demo Student still has this equipment, so this is not a no-show. Record its return first.';
        $form = self::button($b, $next, 'collect');
        $first  = $b->post("/tech/handovers/$next/collect", self::GOOD)->follow()->message($msg);
        $noShow = $b->post("/tech/handovers/$next/no-show")->follow()->message($why);
        $b->post("/tech/handovers/$out/return", self::GOOD)->follow();
        $b->post("/tech/handovers/$next/collect", self::GOOD)->follow();
        $this->check('IT-132', 'Next collection while the item is still out', "the student is late; collection and no-show for the researcher's booking; then the return and the collection",
            ['collect not offered', $msg, $why, 'IN_USE, 1 sessions, 1 open'], [$form, $first, $noShow, self::state($next)]);
    }

    #[TestDox('IT-133 Equipment not returned in time is not a no-show of the next user')]
    public function testNotReturnedInTime(): void
    {
        self::collected(-130, 130, 4);
        $next = self::booking(-61);
        $b    = $this->user();
        $told = str_contains($b->body, 'Equipment was not returned in time') ? 'user sees the reason' : 'no reason shown';
        $this->check('IT-133', 'Equipment not returned in time is not a no-show of the next user', 'the student still has SP-01 when the booking of the researcher ends',
            ['CANCELLED, 0 sessions, 0 open', 'user sees the reason'], [self::state($next), $told]);
    }

    #[TestDox('IT-134 Damaged equipment goes to maintenance')]
    public function testDamaged(): void
    {
        $id     = self::collected(-30, 30);
        $future = self::booking(600, 'CONFIRMED', 4);
        $b      = $this->tech();
        $state  = ['condition' => 'NOT_WORKING', 'note' => 'Lamp does not switch on'];
        $ask    = 'Choose whether to set the equipment to maintenance.';
        $asked  = $b->post("/tech/handovers/$id/return", $state)->follow()->message($ask);
        $msg    = 'Return recorded. Used for 30 min, booked for 1 h. 1 upcoming booking was cancelled.';
        $b->post("/tech/handovers/$id/return", $state + ['maintenance' => 'yes'])->follow();
        $history = TestApp::value("SELECT GROUP_CONCAT(CONCAT_WS(' ', status, reason, note, IF(ended_at IS NULL, 'now', 'ended')) ORDER BY history_id SEPARATOR '; ') FROM equipment_status_history WHERE equipment_id = 1");
        $this->check('IT-134', 'Damaged equipment goes to maintenance', 'returned Not working; first without an answer, then with yes; one upcoming booking',
            [$ask, $msg, 'COMPLETED', 'CANCELLED', 'MAINTENANCE', 'AVAILABLE ended; MAINTENANCE BROKEN Lamp does not switch on now'],
            [$asked, $b->message($msg), self::statusOf($id), self::statusOf($future), TestApp::value('SELECT status FROM equipment WHERE equipment_id = 1'), $history]);
    }

    #[TestDox('IT-135 Damaged equipment stays in use when the Technician says no')]
    public function testDamagedKept(): void
    {
        $id     = self::collected(-30, 30);
        $future = self::booking(600, 'CONFIRMED', 4);
        $this->tech()->post("/tech/handovers/$id/return", ['condition' => 'DAMAGED', 'note' => 'Cracked cover', 'maintenance' => 'no']);
        $this->check('IT-135', 'Damaged equipment stays in use when the Technician says no', 'returned Damaged, maintenance: no',
            ['COMPLETED', 'CONFIRMED', 'AVAILABLE'], [self::statusOf($id), self::statusOf($future), TestApp::value('SELECT status FROM equipment WHERE equipment_id = 1')]);
    }

    #[TestDox('IT-136 Mark as no-show before the end')]
    public function testMarkNoShow(): void
    {
        $early = self::booking(-10);
        $late  = self::booking(-20, 'CONFIRMED', 4);
        $b     = $this->tech();
        $form  = [self::button($b, $early, 'no-show'), self::button($b, $late, 'no-show')];
        $b->post("/tech/handovers/$early/no-show")->follow();
        $refused = str_contains(implode(' ', $b->messages()), 'This booking can be marked as a no-show from') ? 'refused' : 'not refused';
        $msg = 'Marked as a no-show. The rest of the time is free for others.';
        $b->post("/tech/handovers/$late/no-show")->follow();
        $this->check('IT-136', 'Mark as no-show before the end', 'one booking started 10 minutes ago, one 20 minutes ago',
            [['no-show not offered', 'no-show offered'], 'refused', 'CONFIRMED', $msg, 'NO_SHOW'], [$form, $refused, self::statusOf($early), $b->message($msg), self::statusOf($late)]);
    }

    #[TestDox('IT-137 A no-show is corrected to used')]
    public function testCorrectNoShow(): void
    {
        $id  = self::past('NO_SHOW');
        $msg = 'Record corrected. The booking is shown as used.';
        $b   = $this->tech();
        $b->get("/tech/handovers/$id/correct")->post("/tech/handovers/$id/correct", self::correction('10:05', '10:50', ['condition_in' => 'DAMAGED', 'note_in' => 'Broken clip']))->follow();
        $kept = TestApp::value("SELECT CONCAT_WS(', ', old_status, new_status, IFNULL(old_check_in_at, 'no times'), reason, corrected_by) FROM usage_corrections WHERE reservation_id = ?", [$id]);
        $this->check('IT-137', 'A no-show is corrected to used', 'collected 10:05, returned 10:50, damaged at return',
            [$msg, 'COMPLETED', '10:05:00, 10:50:00, GOOD, DAMAGED, Broken clip, 2, 2', 'NO_SHOW, COMPLETED, no times, Forgot to record it, 2'], [$b->message($msg), self::statusOf($id), self::session($id), $kept]);
    }

    #[TestDox('IT-138 A no-show is corrected while the equipment is still out')]
    public function testCorrectStillOut(): void
    {
        $id = self::past('NO_SHOW');
        $b  = $this->tech();
        $b->post("/tech/handovers/$id/correct", self::correction('10:05', ''))->follow();
        $this->check('IT-138', 'A no-show is corrected while the equipment is still out', 'only the collection time is filled in',
            ['IN_USE', '10:05:00, out, GOOD, 2', 'return offered'], [self::statusOf($id), self::session($id), self::button($b, $id, 'return')]);
    }

    #[TestDox('IT-139 Corrections that can not be right')]
    public function testCorrectRefused(): void
    {
        self::past('COMPLETED', '10:20:30', '10:40:30', 4);   // the student had it for a part of that hour
        $id  = self::past('NO_SHOW');
        $b   = $this->tech();
        $try = fn (array $form, string $msg): string => $b->post("/tech/handovers/$id/correct", $form)->message($msg);
        $day = self::day(-2);
        $on  = date('j M', strtotime($day));
        $expected = [
            "Demo Student had this equipment from $on 10:20 to $on 10:40, so these times overlap.",
            'The collection must be between 09:50 and 11:00 on ' . date('j M Y', strtotime($day)) . '.',
            'The return must be after the collection.', "The times can't be in the future.", 'Say why you are correcting the record (5–255 characters).',
        ];
        $forms = [self::correction('10:30', '10:50'), self::correction('11:00', '11:30'), self::correction('10:50', '10:45'),
                  self::correction('10:45', '10:50', ['check_out_at' => self::day(1) . 'T10:00']), self::correction('10:45', '10:50', ['reason' => ' '])];
        $seen = array_map($try, $forms, $expected);
        $b->post("/tech/handovers/$id/correct", self::correction('10:40', '10:55'));   // the minute the student returned it
        $this->check('IT-139', 'Corrections that can not be right', 'overlap; collection at the end; return before collection; return tomorrow; no reason; then valid times',
            [$expected, 'COMPLETED', '10:40:00, 10:55:00, GOOD, GOOD, 2, 2'], [$seen, self::statusOf($id), self::session($id)]);
    }

    #[TestDox('IT-140 A used booking is corrected')]
    public function testCorrectUsed(): void
    {
        $id  = self::past('COMPLETED', '10:02:33', '10:58:10');
        $b   = $this->tech();
        $msg = 'Enter when the equipment was returned.';
        $refused = $b->post("/tech/handovers/$id/correct", self::correction('10:02', ''))->message($msg);
        $b->post("/tech/handovers/$id/correct", self::correction('10:02', '10:30'));
        $page = $b->get("/tech/handovers/$id/correct")->body;
        $this->check('IT-140', 'A used booking is corrected', 'return time removed; then changed from 10:58 to 10:30, collection not changed',
            [$msg, '10:02:33, 10:30:00, GOOD, GOOD', 'old times shown'], [$refused, self::session($id), str_contains($page, '10:58 (Good)') && str_contains($page, 'Forgot to record it') ? 'old times shown' : 'not shown']);
    }

    #[TestDox('IT-141 Handovers outside the scope')]
    public function testScope(): void
    {
        [$due, $out, $missed] = [self::booking(-20), self::collected(-90, 90, 4), self::past('NO_SHOW')];
        TestApp::run('DELETE FROM technician_categories WHERE user_id = 2 AND category_id = 6');   // SP-01 is Spectroscopy
        $b    = $this->tech();
        $list = str_contains($b->body, 'SP-01') ? 'listed' : 'not listed';
        $msg  = 'This equipment is outside your scope. The Administrator sets which categories you look after.';
        $seen = array_map(fn (string $path) => $b->post($path, self::GOOD)->follow()->message($msg), ["/tech/handovers/$due/collect", "/tech/handovers/$out/return", "/tech/handovers/$due/no-show"]);
        $this->check('IT-141', 'Handovers outside the scope', 'Spectroscopy is removed from the scope; list, collect, return, no-show and correct SP-01',
            ['not listed', [$msg, $msg, $msg], 404, ['CONFIRMED', 'IN_USE', 'NO_SHOW']],
            [$list, $seen, $b->post("/tech/handovers/$missed/correct", self::correction('10:05', '10:50'))->status, array_map(self::statusOf(...), [$due, $out, $missed])]);
    }

    #[TestDox('IT-142 Early collection while another booking still runs')]
    public function testEarlyDuringOther(): void
    {
        $running = self::booking(-55, 'CONFIRMED', 4);   // ends in 5 minutes
        $next    = self::booking(5);
        $b   = $this->tech();
        $end = substr((string) TestApp::value('SELECT end_time FROM reservations WHERE reservation_id = ?', [$running]), 11, 5);
        $msg = "Another user has booked this equipment until $end. If they are not coming, mark their booking as a no-show first.";
        $refused = $b->post("/tech/handovers/$next/collect", self::GOOD)->follow()->message($msg);
        $b->post("/tech/handovers/$running/no-show");
        $b->post("/tech/handovers/$next/collect", self::GOOD);
        $this->check('IT-142', 'Early collection while another booking still runs', "the student's booking ends in 5 minutes and is not collected; the researcher's starts then",
            [$msg, 'NO_SHOW', 'IN_USE'], [$refused, self::statusOf($running), self::statusOf($next)]);
    }

    #[TestDox('IT-143 Maintenance needs a reason, and new equipment starts a history')]
    public function testStatusHistory(): void
    {
        $b   = $this->tech();
        $msg = 'Choose why the equipment goes to maintenance.';
        $refused = $b->post('/tech/equipment-status/2/maintenance')->follow()->message($msg);
        $b->post('/tech/equipment-status/2/maintenance', ['reason' => 'PLANNED', 'note' => 'Yearly service']);
        $b->post('/tech/equipment-status/2/available');
        $this->user('admin@lers.test')->post('/admin/equipment', ['asset_tag' => 'NW-01', 'name' => 'New item', 'category' => 'Imaging', 'location' => 'Lab A']);
        $history = fn (string $tag): string => (string) TestApp::value("SELECT GROUP_CONCAT(CONCAT_WS(' ', h.status, reason, note, changed_by, IF(ended_at IS NULL, 'now', 'ended')) ORDER BY history_id SEPARATOR '; ')
            FROM equipment_status_history h JOIN equipment e USING (equipment_id) WHERE asset_tag = ?", [$tag]);
        $this->check('IT-143', 'Maintenance needs a reason, and new equipment starts a history', 'MC-01 to maintenance without and with a reason, then available; admin adds NW-01',
            [$msg, 'AVAILABLE ended; MAINTENANCE PLANNED Yearly service 2 ended; AVAILABLE 2 now', 'AVAILABLE 1 now'], [$refused, $history('MC-01'), $history('NW-01')]);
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
