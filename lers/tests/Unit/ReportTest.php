<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ReportService;
use App\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\LersTestCase;

/** Report period, utilisation and the CSV file (FR-35 – FR-39, UC-06). */
final class ReportTest extends LersTestCase
{
    public static function periods(): array
    {
        $year = ['to' => 'Choose a period of one year or less.'];
        return [
            'UT-68' => ['UT-68', 'Report period of one day', '2026-09-01', '2026-09-01', []],
            'UT-69' => ['UT-69', 'Report period of exactly one year', '2026-01-01', '2026-12-31', []],
            'UT-70' => ['UT-70', 'Report period of one year and one day', '2026-01-01', '2027-01-01', $year],
            'UT-71' => ['UT-71', 'Report period that ends before it starts', '2026-09-02', '2026-09-01', ['to' => 'The end date must not be before the start date.']],
            'UT-72' => ['UT-72', 'Report period with a missing and an impossible date', '', '2026-02-30', ['from' => 'Choose a valid date.', 'to' => 'Choose a valid date.']],
        ];
    }

    #[DataProvider('periods')]
    #[TestDox('$id $title')]
    public function testPeriod(string $id, string $title, string $from, string $to, array $expected): void
    {
        $this->check($id, $title, "from \"$from\", to \"$to\"", $expected, Validation::reportRange(['from' => $from, 'to' => $to])[1]);
    }

    #[TestDox('UT-73 Utilisation')]
    public function testUtilisation(): void
    {
        $of = fn (int $actual, int $scheduled): ?int => ReportService::utilisation(['actual_seconds' => $actual * 60, 'scheduled_seconds' => $scheduled * 60]);
        $this->check('UT-73', 'Utilisation', 'actual/scheduled minutes: 80/120, 0/60, 66/60, 0/0', [67, 0, 110, null],
            [$of(80, 120), $of(0, 60), $of(66, 60), $of(0, 0)]);
    }

    #[TestDox('UT-74 CSV cells that a spreadsheet would run as a formula')]
    public function testCsvCells(): void
    {
        $csv = ReportService::csv(...ReportService::usageTable([['label' => '=1+1, "test"', 'bookings' => 1, 'scheduled_seconds' => 5400, 'actual_seconds' => 0, 'no_shows' => 1, 'overdue' => 0]], 'Equipment'));
        $this->check('UT-74', 'CSV cells that a spreadsheet would run as a formula', 'equipment named: =1+1, "test"',
            ["'=1+1, \"test\"", '1', '1.50', '0.00', '0', '1', '0'], str_getcsv(explode("\r\n", $csv)[1], ',', '"', ''));
    }
}
