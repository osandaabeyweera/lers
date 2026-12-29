<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ReservationService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\LersTestCase;

/** The check-in window (BR-07): from 10 minutes before the start until 15 minutes after it. */
final class CheckInWindowTest extends LersTestCase
{
    public static function moments(): array
    {
        return [
            'UT-54' => ['UT-54', '09:49:59', 'EARLY'],
            'UT-55' => ['UT-55', '09:50:00', 'OPEN'],
            'UT-56' => ['UT-56', '10:15:00', 'OPEN'],
            'UT-57' => ['UT-57', '10:15:01', 'CLOSED'],
        ];
    }

    #[DataProvider('moments')]
    #[TestDox('$id Check-in window at $time is $expected')]
    public function testWindow(string $id, string $time, string $expected): void
    {
        $this->check($id, "Check-in window at $time", "booking starts 10:00, now $time",
            $expected, ReservationService::checkInWindow('2030-01-15 10:00:00', strtotime("2030-01-15 $time")));
    }
}
