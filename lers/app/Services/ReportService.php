<?php
declare(strict_types=1);

namespace App\Services;

/** Turns the report rows into what the page and the CSV file show. No database here, so it can be unit-tested. */
final class ReportService
{
    private const FIGURES = ['bookings', 'scheduled_seconds', 'actual_seconds', 'no_shows', 'not_checked_out'];

    /** The figures of all rows added up. */
    public static function totals(array $rows): array
    {
        $totals = [];
        foreach (self::FIGURES as $figure) {
            $totals[$figure] = array_sum(array_column($rows, $figure));
        }
        return $totals;
    }

    /** Actual ÷ scheduled in whole percent (FR-37), or null when nothing was scheduled. Can pass 100 after a late check-out. */
    public static function utilisation(array $row): ?int
    {
        return $row['scheduled_seconds'] > 0
            ? (int) round(100 * $row['actual_seconds'] / $row['scheduled_seconds'])
            : null;
    }

    /** The same rows as a CSV file (FR-39). It starts with a BOM so that Excel reads it as UTF-8. */
    public static function csv(array $rows, string $labelHeading): string
    {
        $file = fopen('php://temp', 'r+');
        $put  = fn (array $line) => fputcsv($file, $line, ',', '"', '', "\r\n");
        $put([$labelHeading, 'Bookings', 'Scheduled hours', 'Actual hours', 'Utilisation %', 'No-shows', 'Not checked out']);
        foreach ($rows as $row) {
            $put([
                self::safeCell($row['label']), $row['bookings'],
                number_format($row['scheduled_seconds'] / 3600, 2, '.', ''), number_format($row['actual_seconds'] / 3600, 2, '.', ''),
                self::utilisation($row) ?? '', $row['no_shows'], $row['not_checked_out'],
            ]);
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
