<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\LersTestCase;

/** The message an Administrator must give when rejecting a Student's request (UC-03 3a.3a). */
final class RejectionReasonTest extends LersTestCase
{
    public static function cases(): array
    {
        $err = ['rejection_reason' => 'Enter a message of 5–255 characters. The Student will see it.'];
        return [
            'UT-48 Reason left empty' => ['', 'reason ""', $err],
            'UT-49 Reason of spaces only' => ['       ', 'reason of 7 spaces', $err],
            'UT-50 Reason of 4 characters' => ['busy', 'reason "busy"', $err],
            'UT-51 Reason of exactly 5 characters' => ['Full.', 'reason "Full."', []],
            'UT-52 Reason of exactly 255 characters' => [str_repeat('r', 255), 'reason "r" × 255', []],
            'UT-53 Reason of 256 characters' => [str_repeat('r', 256), 'reason "r" × 256', $err],
        ];
    }

    #[DataProvider('cases')]
    public function testRejectionReason(string $reason, string $input, array $expected): void
    {
        [$id, $title] = explode(' ', $this->dataName(), 2);
        [, $errors] = Validation::rejectionReason($reason);
        $this->check($id, $title, $input, $expected, $errors);
    }
}
