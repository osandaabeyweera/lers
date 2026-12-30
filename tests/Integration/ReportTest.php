<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * Reports (FR-35 – FR-39, FR-56 – FR-58, BR-21, BR-22, UC-06). Researcher = 3, Student = 4; SP-01 = 1, MC-01 = 2.
 * The bookings are in the past, so they are inserted directly.
 */
final class ReportTest extends IntegrationTestCase
{
    /** Two bookings on SP-01 (one completed after 90 min, one no-show) and two on MC-01 (one completed, one still open). */
    private function history(): void
    {
        self::add(3, 1, -3, '10:00', '11:00', 'NO_SHOW');
        self::add(3, 1, -3, '12:00', '14:00', 'COMPLETED', '12:00', '13:30');
        self::add(4, 2, -2, '10:00', '11:00', 'COMPLETED', '09:55', '11:01');
        self::add(4, 2, -2, '15:00', '16:00', 'IN_USE', '15:05');
        // these must not count: never used, or outside the period
        self::add(3, 1, -2, '10:00', '11:00', 'CANCELLED');
        self::add(3, 1, -9, '10:00', '11:00', 'NO_SHOW');
    }

    private static function add(int $user, int $equipment, int $day, string $from, string $to, string $status, ?string $in = null, ?string $out = null): void
    {
        $date = self::day($day);
        TestApp::run('INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status) VALUES (?, ?, ?, ?, ?)',
            [$user, $equipment, "$date $from", "$date $to", $status]);
        if ($in !== null) {
            TestApp::run('INSERT INTO usage_sessions (reservation_id, check_in_at, check_out_at) VALUES (?, ?, ?)',
                [(int) TestApp::db()->lastInsertId(), "$date $in", $out === null ? null : "$date $out"]);
        }
    }

    private static function query(int $from = -5, int $to = -1, string $group = 'equipment'): string
    {
        return '?' . http_build_query(['from' => self::day($from), 'to' => self::day($to), 'group' => $group]);
    }

    private function admin(string $path): HttpClient
    {
        return $this->browser()->login('admin@lers.test')->get($path);
    }

    /** The rows of one table on the page, as "cell | cell | …". */
    private static function table(string $html, string $id): array
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $rows = [];
        foreach ((new \DOMXPath($dom))->query("//table[@id='$id']/tbody/tr") as $tr) {
            $cells = [];
            foreach ($tr->getElementsByTagName('td') as $td) {
                $cells[] = trim(preg_replace('/\s+/u', ' ', $td->textContent));
            }
            $rows[] = implode(' | ', $cells);
        }
        return $rows;
    }

    #[TestDox('IT-88 Report by equipment')]
    public function testByEquipment(): void
    {
        $this->history();
        $html = $this->admin('/admin/reports' . self::query())->body;
        preg_match_all('#stat-value">([^<]*)<#', $html, $tiles);
        $rows = array_values(array_filter(self::table($html, 'report'), fn ($r) => preg_match('/SP-01|MC-01|CF-01/', $r)));
        $this->check('IT-88', 'Report by equipment', 'SP-01: 1 h no-show, 2 h booked and 1.5 h used; MC-01: 1 h booked and 1.1 h used, 1 h not returned; one cancelled and one older booking',
            ['5.0, 2.6, 52%, 1, 1', 'Compound Microscope MC-01 | 2 | 2.0 | 1.1 | 55% | 0 | 1',
             'High-Speed Centrifuge CF-01 | 0 | 0.0 | 0.0 | – | 0 | 0', 'UV-Vis Spectrophotometer SP-01 | 2 | 3.0 | 1.5 | 50% | 1 | 0'],
            [implode(', ', $tiles[1]), ...$rows]);
    }

    #[TestDox('IT-89 Report by role')]
    public function testByRole(): void
    {
        $this->history();
        $this->check('IT-89', 'Report by role', 'the same bookings, grouped by role',
            ['Researcher | 2 | 3.0 | 1.5 | 50% | 1 | 0', 'Student | 2 | 2.0 | 1.1 | 55% | 0 | 1'],
            self::table($this->admin('/admin/reports' . self::query(group: 'role'))->body, 'report'));
    }

    #[TestDox('IT-90 List of overdue equipment')]
    public function testOverdue(): void
    {
        $this->history();
        $day = date('D j M Y', strtotime(self::day(-2)));
        $this->check('IT-90', 'List of overdue equipment', 'one MC-01 session of the student has no return',
            ["Compound Microscope MC-01 | Demo Student student@lers.test | $day 15:00 – 16:00 | 15:05"],
            self::table($this->admin('/admin/reports' . self::query())->body, 'overdueNow'));
    }

    #[TestDox('IT-91 Missed booking is counted as soon as the report is opened')]
    public function testSweep(): void
    {
        self::add(3, 1, -2, '10:00', '11:00', 'CONFIRMED');
        $rows = self::table($this->admin('/admin/reports' . self::query(group: 'role'))->body, 'report');
        $this->check('IT-91', 'Missed booking is counted as soon as the report is opened', 'confirmed booking 2 days ago, nobody collected or opened the app since',
            ['Researcher | 1 | 1.0 | 0.0 | 0% | 1 | 0', 'NO_SHOW'],
            [$rows[0] ?? 'no rows', TestApp::value('SELECT status FROM reservations ORDER BY reservation_id DESC LIMIT 1')]);
    }

    #[TestDox('IT-92 CSV export of the displayed report')]
    public function testCsv(): void
    {
        $this->history();
        $b = $this->admin('/admin/reports/csv' . self::query(group: 'role'));
        $this->check('IT-92', 'CSV export of the displayed report', 'the report by role, exported',
            ['HTTP 200', "\u{FEFF}Role,Bookings,\"Scheduled hours\",\"Actual hours\",\"Utilisation %\",No-shows,Overdue", 'Researcher,2,3.00,1.50,50,1,0', 'Student,2,2.00,1.10,55,0,1'],
            ["HTTP {$b->status}", ...explode("\r\n", trim($b->body, "\r\n"))]);
    }

    #[TestDox('IT-93 Period that ends before it starts')]
    public function testInvalidPeriod(): void
    {
        $this->history();
        $msg = 'The end date must not be before the start date.';
        $b   = $this->admin('/admin/reports' . self::query(-1, -5));
        $page = ["HTTP {$b->status}", $b->message($msg), count(self::table($b->body, 'report')) . ' rows'];
        $csv  = $b->get('/admin/reports/csv' . self::query(-1, -5))->follow()->message($msg);
        $this->check('IT-93', 'Period that ends before it starts', 'from yesterday to 5 days ago, on the page and as CSV',
            ['HTTP 422', $msg, '0 rows', $msg], [...$page, $csv]);
    }

    #[TestDox('IT-94 Period without reservations')]
    public function testNoData(): void
    {
        $html = $this->admin('/admin/reports' . self::query())->body;
        $this->check('IT-94', 'Period without reservations', 'no bookings in the last 5 days', ['message shown', 'no export button'],
            [str_contains($html, 'No reservations in the selected period.') ? 'message shown' : 'no message', str_contains($html, 'Export CSV') ? 'export button' : 'no export button']);
    }

    #[TestDox('IT-95 Reports are for the Administrator only')]
    public function testOtherRoles(): void
    {
        $seen = [];
        foreach (['tech', 'researcher'] as $name) {
            $b = $this->browser()->login("$name@lers.test");
            $seen[] = implode(' ', array_map(fn (string $path) => $b->get('/admin/reports' . $path)->status,
                ['', '/csv', '/equipment', '/equipment/csv', '/users', '/users/csv', '/users/3', '/users/3/csv']));
        }
        $this->check('IT-95', 'Reports are for the Administrator only', 'technician and researcher open every report page and CSV address',
            array_fill(0, 2, implode(' ', array_fill(0, 8, 403))), $seen);
    }

    /** The items exist and have a history since 10 days ago; MC-01 was in maintenance for a part of the period. */
    private static function statusHistory(): void
    {
        $since = self::day(-10) . ' 00:00';
        TestApp::run('UPDATE equipment SET created_at = ?', [$since]);
        TestApp::run('UPDATE equipment_status_history SET started_at = ?', [$since]);
        TestApp::run("UPDATE equipment_status_history SET ended_at = ? WHERE equipment_id = 2", [self::day(-4) . ' 13:00']);
        foreach ([['MAINTENANCE', 'PLANNED', -4, -3], ['MAINTENANCE', 'BROKEN', -3, -2], ['AVAILABLE', null, -2, null]] as [$status, $reason, $from, $to]) {
            TestApp::run('INSERT INTO equipment_status_history (equipment_id, status, reason, started_at, ended_at) VALUES (2, ?, ?, ?, ?)',
                [$status, $reason, self::day($from) . ($from === -4 ? ' 13:00' : ' 08:00'), $to === null ? null : self::day($to) . ' 08:00']);
        }
    }

    #[TestDox('IT-144 Equipment report')]
    public function testEquipmentReport(): void
    {
        $this->history();
        self::statusHistory();
        // MC-01 was not returned at 16:00: it counts as in use until now. Give it back at 17:00, so the hours are fixed.
        TestApp::run('UPDATE usage_sessions SET check_out_at = ? WHERE check_out_at IS NULL', [self::day(-2) . ' 17:00']);
        TestApp::run("UPDATE reservations SET status = 'COMPLETED' WHERE status = 'IN_USE'");
        $rows = self::table($this->admin('/admin/reports/equipment' . self::query())->body, 'equipmentReport');
        $find = fn (string $tag): string => array_values(array_filter($rows, fn ($r) => str_contains($r, $tag)))[0] ?? 'missing';
        $one  = self::table($this->admin('/admin/reports/equipment' . self::query() . '&category=4')->body, 'equipmentReport');
        $this->check('IT-144', 'Equipment report', '5 days = 50 lab hours per item; SP-01 used 1.5 h; MC-01 used 1.1 h and 1.9 h, 5 h planned maintenance and 10 h broken; then only Microscopy',
            ['UV-Vis Spectrophotometer SP-01 | available | 1 | 1.53% | 48.597% | 0.00%', 'Compound Microscope MC-01 | available | 2 | 3.06% | 32.064% | 15.030%',
             'Digital Oscilloscope OS-01 | maintenance | 0 | 0.00% | 0.00% | 50.0100%', ['2 | 3.0 | 32.0 | 15.0', 'Compound Microscope MC-01 | available | 2 | 3.06% | 32.064% | 15.030%']],
            [$find('SP-01'), $find('MC-01'), $find('OS-01'), $one]);
    }

    #[TestDox('IT-145 Time from before the status history')]
    public function testNotRecorded(): void
    {
        TestApp::run('UPDATE equipment SET created_at = ?', [self::day(-10) . ' 00:00']);
        TestApp::run('UPDATE equipment_status_history SET started_at = ?', [self::day(-2) . ' 08:00']);
        $rows = self::table($this->admin('/admin/reports/equipment' . self::query())->body, 'equipmentReport');
        $this->check('IT-145', 'Time from before the status history', 'history starts 2 days ago; report over the last 5 days',
            'High-Speed Centrifuge CF-01 | available | 0 | 0.00% | 20.040% | 0.00% | 30.060%', array_values(array_filter($rows, fn ($r) => str_contains($r, 'CF-01')))[0] ?? 'missing');
    }

    /** The student: one return worse than the collection, one as bad as before, one late. */
    private static function damages(): void
    {
        self::add(4, 1, -4, '10:00', '11:00', 'COMPLETED', '10:00', '11:00');
        self::add(4, 1, -3, '10:00', '11:00', 'COMPLETED', '10:00', '11:15');
        self::add(4, 1, -2, '10:00', '11:00', 'COMPLETED', '10:00', '11:16');
        self::add(4, 1, -1, '10:00', '11:00', 'NO_SHOW');
        foreach ([[-4, 'GOOD', 'DAMAGED'], [-3, 'DAMAGED', 'DAMAGED'], [-2, 'GOOD', 'MINOR_ISSUE']] as [$day, $out, $in]) {
            TestApp::run('UPDATE usage_sessions SET condition_out = ?, condition_in = ? WHERE check_in_at = ?', [$out, $in, self::day($day) . ' 10:00']);
        }
    }

    #[TestDox('IT-146 User report')]
    public function testUserReport(): void
    {
        self::damages();
        $rows = self::table($this->admin('/admin/reports/users' . self::query(-7, -1))->body, 'userReport');
        $this->check('IT-146', 'User report', '7 days; student: 3 borrowed, one came back worse, one was damaged before, one returned 16 minutes late, one 15; one no-show',
            ['Demo Student student@lers.test | Student | 3 | 3.0 | 3.5 | 1 | 1 | 1', 'Demo Researcher researcher@lers.test | Researcher | 0 | 0.0 | 0.0 | 0 | 0 | 0'], array_slice($rows, 0, 2));
    }

    #[TestDox('IT-147 Everything one user borrowed')]
    public function testOneUser(): void
    {
        self::damages();
        $b    = $this->admin('/admin/reports/users/4' . self::query(-7, -1));
        $day  = fn (int $d): string => date('D j M Y', strtotime(self::day($d)));
        $this->check('IT-147', 'Everything one user borrowed', 'the same bookings, the page of the student; a user who does not exist',
            ["UV-Vis Spectrophotometer SP-01 | {$day(-1)}, 10:00 – 11:00 | no show | – | –", "UV-Vis Spectrophotometer SP-01 | {$day(-2)}, 10:00 – 11:00 | used overdue | 10:00 · Good | 11:16 · Minor issue",
             "UV-Vis Spectrophotometer SP-01 | {$day(-3)}, 10:00 – 11:00 | used | 10:00 · Damaged | 11:15 · Damaged", "UV-Vis Spectrophotometer SP-01 | {$day(-4)}, 10:00 – 11:00 | used damage | 10:00 · Good | 11:00 · Damaged", 404],
            [...self::table($b->body, 'borrowed'), $b->get('/admin/reports/users/999')->status]);
    }

    #[TestDox('IT-148 Comparison by month')]
    public function testByMonth(): void
    {
        $this->history();
        self::statusHistory();
        TestApp::run('UPDATE usage_sessions SET check_out_at = ? WHERE check_out_at IS NULL', [self::day(-2) . ' 17:00']);
        $html  = $this->admin('/admin/reports' . self::query(group: 'month'))->body;
        $cells = fn (string $id): array => array_map(fn ($r) => array_map('floatval', array_slice(explode(' | ', $r), 1)), self::table($html, $id));
        $sum   = fn (array $rows, int $i): float => round(array_sum(array_column($rows, $i)), 1);
        [$usage, $time] = [$cells('report'), $cells('timeUse')];
        $this->check('IT-148', 'Comparison by month', 'the last 5 days, which can be in one or two months: all lines added up',
            ['4 bookings, 5 h booked, 4.5 h used', '4.5 h in use, 65 h out of use, 55 h planned, 10 h broken'],
            ["{$sum($usage, 0)} bookings, {$sum($usage, 1)} h booked, {$sum($usage, 2)} h used", "{$sum($time, 0)} h in use, {$sum($time, 1)} h out of use, {$sum($time, 2)} h planned, {$sum($time, 3)} h broken"]);
    }

    #[TestDox('IT-149 CSV export of the new reports')]
    public function testNewCsv(): void
    {
        self::damages();
        $b     = $this->browser()->login('admin@lers.test');
        $lines = fn (string $path): array => explode("\r\n", trim($b->get("/admin/reports$path" . self::query(-7, -1))->body, "\r\n"));
        [$items, $users, $one, $all] = [$lines('/equipment/csv'), $lines('/users/csv'), $lines('/users/4/csv'), $lines('/csv')];
        $this->check('IT-149', 'CSV export of the new reports', 'equipment, users, one user and the comparison by equipment',
            [6, '"Demo Student",student@lers.test,Student,3,3.0,3.52,1,1,1', 5, 14, 14],
            [count($items), $users[1], count($one),
             count(str_getcsv($all[0], ',', '"', '')), count(str_getcsv($all[1], ',', '"', ''))]);
    }
}
