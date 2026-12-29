<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Availability;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\LersTestCase;

/** Slot states on the calendar (FR-17, BR-04, CR-03). The viewer is user 3; the day is 2030-01-15, seen at 09:10. */
final class AvailabilityTest extends LersTestCase
{
    public static function days(): array
    {
        $r = fn (string $from, string $to, string $status, int $user = 9): array =>
            ['start_time' => "2030-01-15 $from:00", 'end_time' => "2030-01-15 $to:00", 'status' => $status, 'user_id' => $user];
        return [
            'UT-63' => ['UT-63', 'Free day: started slots are past', [], false, ['08:00' => 'PAST', '09:00' => 'PAST', '09:30' => 'FREE', '17:30' => 'FREE']],
            'UT-64' => ['UT-64', 'Booking blocks only its own slots', [$r('10:00', '11:00', 'CONFIRMED')], false, ['09:30' => 'FREE', '10:00' => 'BOOKED', '10:30' => 'BOOKED', '11:00' => 'FREE']],
            'UT-65' => ['UT-65', 'Own booking, own hold and another user\'s hold', [$r('10:00', '10:30', 'CONFIRMED', 3), $r('11:00', '11:30', 'HELD', 3), $r('12:00', '12:30', 'HELD')], false,
                ['10:00' => 'MINE', '11:00' => 'FREE', '12:00' => 'HELD']],
            'UT-66' => ['UT-66', 'Waiting request blocks another Student', [$r('10:00', '11:00', 'PENDING_APPROVAL')], false, ['10:00' => 'BOOKED']],
            'UT-67' => ['UT-67', 'Researcher priority over a request, but not over a booking', [$r('10:00', '11:00', 'PENDING_APPROVAL'), $r('10:30', '11:00', 'CONFIRMED')], true,
                ['10:00' => 'REQUESTED', '10:30' => 'BOOKED']],
        ];
    }

    #[DataProvider('days')]
    #[TestDox('$id $title')]
    public function testSlots(string $id, string $title, array $blocking, bool $priority, array $expected): void
    {
        $slots = Availability::slots($blocking, '2030-01-15', strtotime('2030-01-15 09:10'), 3, $priority);
        $input = $blocking === [] ? 'no bookings' : implode('; ', array_map(
            fn ($b) => "user {$b['user_id']} {$b['status']} " . substr($b['start_time'], 11, 5) . '–' . substr($b['end_time'], 11, 5), $blocking));
        $this->check($id, $title, $input . '; now 09:10', $expected, array_intersect_key($slots, $expected));
    }
}
