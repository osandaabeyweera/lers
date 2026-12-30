<?php
declare(strict_types=1);

namespace App\Services;

/** Turns the report rows into what the page and the CSV file show. No database here, so it can be unit-tested. */
final class ReportService
{
    private const FIGURES = ['bookings', 'scheduled_seconds', 'actual_seconds', 'no_shows', 'overdue'];

    /** The figures of all rows added up. */
    public static function totals(array $rows): array
    {
        $totals = [];
        foreach (self::FIGURES as $figure) {
            $totals[$figure] = array_sum(array_column($rows, $figure));
        }
        return $totals;
    }

    /** Actual ÷ scheduled in whole percent (FR-37), or null when nothing was scheduled. Can pass 100 after a late return. */
    public static function utilisation(array $row): ?int
    {
        return $row['scheduled_seconds'] > 0
            ? (int) round(100 * $row['actual_seconds'] / $row['scheduled_seconds'])
            : null;
    }

    /**
     * The rows of UsageReport::byDay() added up by week (from Monday) or month (FR-58). Weeks and months
     * without bookings are included, so that a quiet period is visible.
     * @param 'week'|'month' $group
     */
    public static function byPeriod(array $days, string $from, string $to, string $group): array
    {
        $rows = [];
        foreach (self::periods($from, $to, $group) as $key => $label) {
            $rows[$key] = ['label' => $label] + array_fill_keys(self::FIGURES, 0);
        }
        foreach ($days as $day) {
            $key = self::periodOf($day['label'], $group);
            foreach (self::FIGURES as $figure) {
                $rows[$key][$figure] += $day[$figure];
            }
        }
        return array_values($rows);
    }

    /**
     * How the lab hours of each item were spent, for the equipment report and the comparison (FR-56, FR-58).
     *
     * @param array $items     UsageReport::equipment()
     * @param array $history   UsageReport::statusHistory()
     * @param array $sessions  UsageReport::sessions()
     * @param int   $now       time that has not come yet is not counted
     * @return array<int, array<string, array<string, int>>>  equipment id => 'Y-m-d' => TimeUse::PARTS
     */
    public static function timeUse(array $items, array $history, array $sessions, string $from, string $to, int $now): array
    {
        $end    = min($now, strtotime("$to +1 day"));
        $result = [];
        foreach ($items as $item) {
            $id     = $item['equipment_id'];
            $used   = array_map(fn (array $s): array => [strtotime($s['check_in_at']), $s['check_out_at'] === null ? $now : strtotime($s['check_out_at'])], $sessions[$id] ?? []);
            $exists = min(strtotime($item['created_at']), ...array_column($used, 0), ...[PHP_INT_MAX]);
            $known  = isset($history[$id]) ? strtotime($history[$id][0]['started_at']) : $now;
            $periods = [[$exists, $known, 'not_recorded']];
            foreach ($history[$id] ?? [] as $h) {
                if ($h['status'] !== 'RETIRED') {
                    $periods[] = [strtotime($h['started_at']), $h['ended_at'] === null ? $now : strtotime($h['ended_at']),
                                  $h['status'] === 'AVAILABLE' ? 'idle' : strtolower($h['reason'] ?? 'no_reason')];
                }
            }
            $result[$id] = TimeUse::perDay($periods, $used, strtotime($from), $end);
        }
        return $result;
    }

    /** timeUse() of all items added up by week or month: label and TimeUse::PARTS. */
    public static function timeUseByPeriod(array $timeUse, string $from, string $to, string $group): array
    {
        $rows = [];
        foreach (self::periods($from, $to, $group) as $key => $label) {
            $rows[$key] = ['label' => $label] + TimeUse::sum([]);
        }
        foreach ($timeUse as $days) {
            foreach ($days as $day => $parts) {
                $key = self::periodOf($day, $group);
                $rows[$key] = ['label' => $rows[$key]['label']] + TimeUse::sum([$rows[$key], $parts]);
            }
        }
        return array_values($rows);
    }

    /** First day of each week or month => its label. The first and last one are cut to the chosen dates. */
    private static function periods(string $from, string $to, string $group): array
    {
        $periods = [];
        for ($day = self::periodOf($from, $group); $day <= $to; $day = $next) {
            $next  = date('Y-m-d', strtotime("$day +1 $group"));
            $first = strtotime(max($day, $from));
            $last  = strtotime(min(date('Y-m-d', strtotime("$next -1 day")), $to));
            $periods[$day] = $group === 'month' ? date('F Y', $first) : date('j M', $first) . ' – ' . date('j M Y', $last);
        }
        return $periods;
    }

    private static function periodOf(string $day, string $group): string
    {
        return $group === 'month' ? substr($day, 0, 7) . '-01' : date('Y-m-d', strtotime($day . ' -' . (date('N', strtotime($day)) - 1) . ' days'));
    }

    /** @return array{0: string, 1: string, 2: string} an item's status now: text, badge class and icon (FR-56) */
    public static function statusNow(array $item): array
    {
        return match (true) {
            (bool) $item['in_use_now']          => ['In use', 'status-in-use', 'bi-play-circle-fill'],
            $item['status'] === 'AVAILABLE'     => ['Available', 'status-available', 'bi-check-circle-fill'],
            $item['status'] === 'RETIRED'       => ['Retired', 'status-retired', 'bi-archive'],
            $item['status_reason'] === 'BROKEN' => ['Broken', 'status-no-show', 'bi-wrench-adjustable'],
            default                             => ['Maintenance', 'status-maintenance', 'bi-wrench-adjustable'],
        };
    }

    /** Times borrowed per week of the period (FR-57). */
    public static function perWeek(int $times, string $from, string $to): float
    {
        return $times / (((int) round((strtotime($to) - strtotime($from)) / 86400) + 1) / 7);
    }

    /** The heading and rows of the booked and actual hours (FR-35 – FR-37) for csv(). */
    public static function usageTable(array $rows, string $labelHeading): array
    {
        return [[$labelHeading, 'Bookings', 'Scheduled hours', 'Actual hours', 'Utilisation %', 'No-shows', 'Overdue'],
            array_map(fn (array $row): array => [$row['label'], $row['bookings'], self::hours($row['scheduled_seconds']), self::hours($row['actual_seconds']),
                self::utilisation($row) ?? '', $row['no_shows'], $row['overdue']], $rows)];
    }

    /** Heading and cells of a TimeUse row, for csv(). */
    public const TIME_HEADINGS = ['In use (h)', 'Idle (h)', 'Out of use (h)', 'Planned maintenance (h)', 'Broken (h)', 'Not recorded (h)', 'Lab hours'];

    public static function timeCells(array $row): array
    {
        return array_map(self::hours(...), [$row['in_use'], $row['idle'], TimeUse::outOfUse($row), $row['planned'], $row['broken'], $row['not_recorded'], $row['lab']]);
    }

    private static function hours(int|string $seconds): string
    {
        return number_format($seconds / 3600, 2, '.', '');
    }

    /** A table as a CSV file (FR-39). It starts with a BOM so that Excel reads it as UTF-8. */
    public static function csv(array $headings, array $rows): string
    {
        $file = fopen('php://temp', 'r+');
        foreach ([$headings, ...$rows] as $row) {
            fputcsv($file, array_map(fn ($cell) => is_string($cell) ? self::safeCell($cell) : $cell, $row), ',', '"', '', "\r\n");
        }
        rewind($file);
        return "\u{FEFF}" . stream_get_contents($file);
    }

    /** A spreadsheet runs text that starts with one of these characters as a formula; the quote mark prevents that. */
    public static function safeCell(string $text): string
    {
        return $text !== '' && str_contains("=+-@\t\r", $text[0]) ? "'" . $text : $text;
    }
}
