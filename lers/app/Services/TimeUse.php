<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Splits the lab hours of equipment into in use, idle, out of use and not recorded (FR-56, FR-58, BR-22).
 * No database or clock here, so it can be unit-tested. All times are Unix times, all results seconds.
 */
final class TimeUse
{
    /** planned, broken and no_reason together are "out of use". not_recorded = before the status history started. */
    public const PARTS = ['lab', 'in_use', 'idle', 'planned', 'broken', 'no_reason', 'not_recorded'];

    /**
     * One item, day by day.
     *
     * @param array<int, array{0: int, 1: int, 2: string}> $periods  its statuses in order, without gaps: [start, end, part].
     *        The part says what the time is when nobody uses the item. Time that is in no period (before the
     *        item was added, or while it is retired) is left out.
     * @param array<int, array{0: int, 1: int}> $sessions  [collected, returned], in any order
     * @return array<string, array<string, int>>  'Y-m-d' => PARTS
     */
    public static function perDay(array $periods, array $sessions, int $from, int $to): array
    {
        $sessions = self::merge($sessions);
        $days     = [];
        foreach ($periods as [$start, $end, $part]) {
            [$start, $end] = [max($start, $from), min($end, $to)];
            foreach (self::labSeconds($start, $end) as $day => $seconds) {
                $days[$day] ??= array_fill_keys(self::PARTS, 0);
                $days[$day]['lab'] += $seconds;
                $days[$day][$part] += $seconds;
            }
            // time in use counts as in use, whatever the status was
            foreach ($sessions as [$out, $in]) {
                foreach (self::labSeconds(max($start, $out), min($end, $in)) as $day => $seconds) {
                    $days[$day]['in_use'] += $seconds;
                    $days[$day][$part]    -= $seconds;
                }
            }
        }
        return $days;
    }

    /** Sessions from before CR-05 can overlap: users checked themselves in. Overlapping time counts once. */
    private static function merge(array $sessions): array
    {
        sort($sessions);
        $merged = [];
        foreach ($sessions as [$out, $in]) {
            $last = array_key_last($merged);
            if ($last !== null && $out <= $merged[$last][1]) {
                $merged[$last][1] = max($merged[$last][1], $in);
            } else {
                $merged[] = [$out, $in];
            }
        }
        return $merged;
    }

    /** @param array<array<string, int>> $rows  @return array<string, int> all rows added up */
    public static function sum(array $rows): array
    {
        $total = array_fill_keys(self::PARTS, 0);
        foreach ($rows as $row) {
            foreach (self::PARTS as $part) {
                $total[$part] += $row[$part];
            }
        }
        return $total;
    }

    public static function outOfUse(array $row): int
    {
        return $row['planned'] + $row['broken'] + $row['no_reason'];
    }

    /** The part of a period that lies inside lab hours (every day, BR-22): 'Y-m-d' => seconds. */
    private static function labSeconds(int $start, int $end): array
    {
        $days = [];
        for ($day = date('Y-m-d', $start); $start < $end && strtotime("$day 00:00") < $end; $day = date('Y-m-d', strtotime("$day +1 day"))) {
            $seconds = min($end, strtotime($day . ' ' . LAB_CLOSE)) - max($start, strtotime($day . ' ' . LAB_OPEN));
            if ($seconds > 0) {
                $days[$day] = $seconds;
            }
        }
        return $days;
    }
}
