<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ReportService;
use App\Services\TimeUse;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\LersTestCase;

/** How lab hours are split for the reports (FR-56, FR-58, BR-22). Lab hours are 08:00 – 18:00. */
final class TimeUseTest extends LersTestCase
{
    /** The hours of each part that is not zero. */
    private static function hours(array $parts): array
    {
        return array_map(fn (int $s): float => $s / 3600, array_filter($parts));
    }

    /** Periods and sessions in short form: '1 10:00' is 1 December 2026, 10:00. */
    private static function at(string $time): int
    {
        return strtotime('2026-12-0' . $time);
    }

    private static function split(array $periods, array $sessions, string $from = '1 00:00', string $to = '3 00:00'): array
    {
        return self::hours(TimeUse::sum(TimeUse::perDay(
            array_map(fn (array $p): array => [self::at($p[0]), self::at($p[1]), $p[2]], $periods),
            array_map(fn (array $s): array => [self::at($s[0]), self::at($s[1])], $sessions), self::at($from), self::at($to))));
    }

    #[TestDox('UT-90 Only lab hours count')]
    public function testLabHours(): void
    {
        $this->check('UT-90', 'Only lab hours count', 'two days; used from 17:00 on day 1 to 09:00 on day 2', ['lab' => 20.0, 'in_use' => 2.0, 'idle' => 18.0],
            self::split([['1 00:00', '3 00:00', 'idle']], [['1 17:00', '2 09:00']]));
    }

    #[TestDox('UT-91 Use during maintenance counts as use')]
    public function testMaintenance(): void
    {
        $this->check('UT-91', 'Use during maintenance counts as use', 'broken from day 1 12:00 to day 2 10:00; the item was still out until 13:00',
            ['lab' => 20.0, 'in_use' => 2.0, 'idle' => 11.0, 'broken' => 7.0],
            self::split([['1 00:00', '1 12:00', 'idle'], ['1 12:00', '2 10:00', 'broken'], ['2 10:00', '3 00:00', 'idle']], [['1 11:00', '1 13:00']]));
    }

    #[TestDox('UT-92 Time outside the periods and the report is left out')]
    public function testLimits(): void
    {
        $this->check('UT-92', 'Time outside the periods and the report is left out', 'item added day 1 10:00, retired day 2 09:00; report ends day 2 12:00',
            ['lab' => 9.0, 'idle' => 9.0], self::split([['1 10:00', '2 09:00', 'idle']], [], '1 00:00', '2 12:00'));
    }

    #[TestDox('UT-93 Status history of one item')]
    public function testHistory(): void
    {
        $row  = fn (string $status, ?string $reason, string $from, ?string $to): array => ['status' => $status, 'reason' => $reason, 'started_at' => "2026-12-0$from", 'ended_at' => $to ? "2026-12-0$to" : null];
        $days = ReportService::timeUse([['equipment_id' => 7, 'created_at' => '2026-12-01 08:00:00']],
            [7 => [$row('AVAILABLE', null, '2 08:00', '2 12:00'), $row('MAINTENANCE', 'PLANNED', '2 12:00', '2 15:00'), $row('MAINTENANCE', null, '2 15:00', '2 16:00'), $row('RETIRED', null, '2 16:00', null)]],
            [7 => [['check_in_at' => '2026-12-02 09:00', 'check_out_at' => '2026-12-02 10:00']]], '2026-12-01', '2026-12-05', self::at('4 00:00'))[7];
        $this->check('UT-93', 'Status history of one item', 'added day 1, history from day 2: available 4 h (used 1 h), planned 3 h, no reason 1 h, then retired',
            ['lab' => 18.0, 'in_use' => 1.0, 'idle' => 3.0, 'planned' => 3.0, 'no_reason' => 1.0, 'not_recorded' => 10.0], self::hours(TimeUse::sum($days)));
    }

    #[TestDox('UT-94 Bookings by week')]
    public function testWeeks(): void
    {
        $day  = fn (string $date): array => ['label' => $date, 'bookings' => 1, 'scheduled_seconds' => 3600, 'actual_seconds' => 0, 'no_shows' => 0, 'overdue' => 0];
        $rows = ReportService::byPeriod([$day('2026-12-06'), $day('2026-12-07'), $day('2027-01-01')], '2026-12-03', '2027-01-02', 'week');
        $this->check('UT-94', 'Bookings by week', '3 December to 2 January; bookings on Sunday 6, Monday 7 December and 1 January',
            ['3 Dec – 6 Dec 2026: 1', '7 Dec – 13 Dec 2026: 1', '14 Dec – 20 Dec 2026: 0', '21 Dec – 27 Dec 2026: 0', '28 Dec – 2 Jan 2027: 1'],
            array_map(fn (array $r): string => "{$r['label']}: {$r['bookings']}", $rows));
    }

    #[TestDox('UT-95 Months')]
    public function testMonths(): void
    {
        $rows = ReportService::byPeriod([], '2026-01-31', '2026-04-01', 'month');
        $this->check('UT-95', 'Months', '31 January to 1 April', ['January 2026', 'February 2026', 'March 2026', 'April 2026'], array_column($rows, 'label'));
    }

    #[TestDox('UT-96 Times borrowed per week')]
    public function testPerWeek(): void
    {
        $this->check('UT-96', 'Times borrowed per week', '3 times in 7 days; 3 times in 14 days; none', [3.0, 1.5, 0.0],
            [ReportService::perWeek(3, '2026-12-01', '2026-12-07'), ReportService::perWeek(3, '2026-12-01', '2026-12-14'), ReportService::perWeek(0, '2026-12-01', '2026-12-01')]);
    }

    #[TestDox('UT-97 Overlapping sessions count once')]
    public function testOverlap(): void
    {
        $this->check('UT-97', 'Overlapping sessions count once', 'one day; sessions 12:00 – 13:00, 09:00 – 11:00 and 10:00 – 12:00', ['lab' => 10.0, 'in_use' => 4.0, 'idle' => 6.0],
            self::split([['1 00:00', '2 00:00', 'idle']], [['1 12:00', '1 13:00'], ['1 09:00', '1 11:00'], ['1 10:00', '1 12:00']]));
    }
}
