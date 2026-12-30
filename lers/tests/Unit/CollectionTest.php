<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\HandoverService;
use App\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\LersTestCase;

/** When equipment can be collected (BR-07), and the handover forms (FR-51, FR-54, FR-55). */
final class CollectionTest extends LersTestCase
{
    public static function moments(): array
    {
        return [
            'UT-54' => ['UT-54', '09:49:59', 'EARLY'],
            'UT-55' => ['UT-55', '09:50:00', 'OPEN'],
            'UT-56' => ['UT-56', '10:59:59', 'OPEN'],
            'UT-57' => ['UT-57', '11:00:00', 'CLOSED'],
        ];
    }

    #[DataProvider('moments')]
    #[TestDox('$id Collection at $time is $expected')]
    public function testWindow(string $id, string $time, string $expected): void
    {
        $this->check($id, "Collection at $time", "booking 10:00 – 11:00, now $time",
            $expected, HandoverService::collectionWindow('2030-01-15 10:00:00', '2030-01-15 11:00:00', strtotime("2030-01-15 $time")));
    }

    #[TestDox('UT-88 Condition and note')]
    public function testCondition(): void
    {
        $errors = fn (string $condition, string $note): array => array_keys(Validation::condition($condition, $note)[1]);
        $this->check('UT-88', 'Condition and note', 'Good without a note; Minor issue without and with one; unknown condition; note of 256 characters',
            [[], ['note'], [], ['condition'], ['note']],
            [$errors('GOOD', ''), $errors('MINOR_ISSUE', ' '), $errors('MINOR_ISSUE', 'Scratch'), $errors('PERFECT', ''), $errors('GOOD', str_repeat('a', 256))]);
    }

    #[TestDox('UT-89 Correction form')]
    public function testCorrection(): void
    {
        $good = ['check_in_at' => '2026-12-01T10:05', 'check_out_at' => '2026-12-01T10:50', 'condition_out' => 'GOOD', 'condition_in' => 'GOOD', 'reason' => 'Forgotten'];
        $errors = fn (array $change): array => array_keys(Validation::correction($change + $good)[1]);
        $this->check('UT-89', 'Correction form', 'complete; still out; impossible date; no collection; damaged without a note; no condition at return; short reason',
            [[], [], ['check_out_at'], ['check_in_at'], ['note_in'], ['condition_in'], ['reason']],
            [$errors([]), $errors(['check_out_at' => '', 'condition_in' => '']), $errors(['check_out_at' => '2026-02-30T10:00']), $errors(['check_in_at' => '']),
             $errors(['condition_in' => 'DAMAGED']), $errors(['condition_in' => '']), $errors(['reason' => 'abc'])]);
    }
}
