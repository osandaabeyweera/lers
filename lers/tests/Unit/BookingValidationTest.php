<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\LersTestCase;

/**
 * Booking form rules (BR-01 lab hours and 30-minute slots, BR-02 future start).
 * "Now" is fixed at Mon 14 Dec 2026, 12:00, so the results never depend on the day the tests run.
 */
final class BookingValidationTest extends LersTestCase
{
    private const NOW = '2026-12-14 12:00:00';
    private const VALID = ['equipment_id' => '1', 'date' => '2026-12-15', 'start' => '09:00', 'end' => '10:00', 'purpose' => 'Absorbance readings'];

    public static function cases(): array
    {
        $startErr = ['start' => 'Choose a start time between 08:00 and the last slot.'];
        $endAfter = ['end' => 'The end time must be after the start time.'];
        $past     = ['date' => 'The booking must start in the future.'];
        return [
            'UT-29 Valid booking for tomorrow' => [[], 'SP-01, 2026-12-15, 09:00–10:00', []],
            'UT-30 No equipment chosen' => [['equipment_id' => ''], 'equipment not chosen', ['equipment_id' => 'Choose the equipment you want to book.']],
            'UT-31 Date that does not exist (30 Feb)' => [['date' => '2027-02-30'], 'date "2027-02-30"', ['date' => 'Choose a valid date.']],
            'UT-32 Date in a different format' => [['date' => '15/12/2026'], 'date "15/12/2026"', ['date' => 'Choose a valid date.']],
            'UT-33 Start before the lab opens' => [['start' => '07:30'], 'start "07:30"', $startErr],
            'UT-34 Start at closing time' => [['start' => '18:00', 'end' => '18:00'], 'start "18:00", end "18:00"', $startErr],
            'UT-35 Start not on a 30-minute slot' => [['start' => '09:15'], 'start "09:15"', $startErr],
            'UT-36 End after the lab closes' => [['end' => '18:30'], 'end "18:30"', ['end' => 'Choose an end time up to 18:00.']],
            'UT-37 End time equal to start time' => [['end' => '09:00'], '09:00–09:00', $endAfter],
            'UT-38 End time before start time' => [['start' => '11:00', 'end' => '10:00'], '11:00–10:00', $endAfter],
            'UT-39 Whole lab day 08:00–18:00' => [['start' => '08:00', 'end' => '18:00'], '08:00–18:00', []],
            'UT-40 Start time in the past' => [['date' => '2026-12-14', 'start' => '11:30', 'end' => '12:30'], '2026-12-14 11:30–12:30 (now 12:00)', $past],
            'UT-41 Start time exactly now' => [['date' => '2026-12-14', 'start' => '12:00', 'end' => '13:00'], '2026-12-14 12:00–13:00 (now 12:00)', $past],
            'UT-42 Start 30 minutes from now' => [['date' => '2026-12-14', 'start' => '12:30', 'end' => '13:00'], '2026-12-14 12:30–13:00 (now 12:00)', []],
            'UT-43 Purpose of exactly 255 characters' => [['purpose' => str_repeat('p', 255)], 'purpose "p" × 255', []],
            'UT-44 Purpose of 256 characters' => [['purpose' => str_repeat('p', 256)], 'purpose "p" × 256', ['purpose' => 'Keep the purpose to 255 characters or fewer.']],
            'UT-45 Purpose of 255 accented characters (510 bytes)' => [['purpose' => str_repeat('é', 255)], 'purpose "é" × 255', []],
        ];
    }

    #[DataProvider('cases')]
    public function testBookingRules(array $change, string $input, array $expected): void
    {
        [$id, $title] = explode(' ', $this->dataName(), 2);
        [, $errors] = Validation::booking($change + self::VALID, true, strtotime(self::NOW));
        $this->check($id, $title, $input, $expected, $errors);
    }

    public function testValidBookingGivesDatabaseTimes(): void
    {
        [$form] = Validation::booking(self::VALID, true, strtotime(self::NOW));
        $this->check('UT-46', 'Valid booking gives the times to save', '2026-12-15, 09:00–10:00',
            ['2026-12-15 09:00:00', '2026-12-15 10:00:00'], [$form['start_at'], $form['end_at']]);
    }

    public function testSlotTimes(): void
    {
        $slots = Validation::slotTimes();
        $this->check('UT-47', 'Time slots from the lab hours', 'LAB_OPEN 08:00, LAB_CLOSE 18:00, SLOT_MINUTES 30',
            '21 slots, 08:00 to 18:00', count($slots) . ' slots, ' . $slots[0] . ' to ' . end($slots));
    }
}
