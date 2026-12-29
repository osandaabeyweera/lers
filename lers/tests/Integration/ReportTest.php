<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * Usage reports (FR-35 – FR-39, UC-06). Researcher = 3, Student = 4; SP-01 = 1, MC-01 = 2.
 * The bookings are in the past, so they are inserted directly.
 */
final class ReportTest extends IntegrationTestCase
{
    /** Two hours on SP-01 (one completed after 90 min, one no-show) and two on MC-01 (one completed, one still open). */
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
        $this->check('IT-88', 'Report by equipment', 'SP-01: 1 h no-show, 2 h booked and 1.5 h used; MC-01: 1 h booked and 1.1 h used, 1 h not checked out; one cancelled and one older booking',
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

    #[TestDox('IT-90 List of sessions not checked out')]
    public function testNotCheckedOut(): void
    {
        $this->history();
        $day = date('D j M Y', strtotime(self::day(-2)));
        $this->check('IT-90', 'List of sessions not checked out', 'one MC-01 session of the student has no check-out',
            ["Compound Microscope MC-01 | Demo Student student@lers.test | $day 15:00 – 16:00 | 15:05"],
            self::table($this->admin('/admin/reports' . self::query())->body, 'notCheckedOut'));
    }

    #[TestDox('IT-91 Missed booking is counted as soon as the report is opened')]
    public function testSweep(): void
    {
        self::add(3, 1, -2, '10:00', '11:00', 'CONFIRMED');
        $rows = self::table($this->admin('/admin/reports' . self::query(group: 'role'))->body, 'report');
        $this->check('IT-91', 'Missed booking is counted as soon as the report is opened', 'confirmed booking 2 days ago, nobody checked in or opened the app since',
            ['Researcher | 1 | 1.0 | 0.0 | 0% | 1 | 0', 'NO_SHOW'],
            [$rows[0] ?? 'no rows', TestApp::value('SELECT status FROM reservations ORDER BY reservation_id DESC LIMIT 1')]);
    }

    #[TestDox('IT-92 CSV export of the displayed report')]
    public function testCsv(): void
    {
        $this->history();
        $b = $this->admin('/admin/reports/csv' . self::query(group: 'role'));
        $this->check('IT-92', 'CSV export of the displayed report', 'the report by role, exported',
            ['HTTP 200', "\u{FEFF}Role,Bookings,\"Scheduled hours\",\"Actual hours\",\"Utilisation %\",No-shows,\"Not checked out\"", 'Researcher,2,3.00,1.50,50,1,0', 'Student,2,2.00,1.10,55,0,1'],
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
            $seen[] = $b->get('/admin/reports')->status . ' and ' . $b->get('/admin/reports/csv')->status;
        }
        $this->check('IT-95', 'Reports are for the Administrator only', 'technician and researcher open the page and the CSV address',
            ['403 and 403', '403 and 403'], $seen);
    }
}
