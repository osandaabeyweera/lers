<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\LersTestCase;

/** Change Password rules (FR-03 forced reset, FR-06). */
final class PasswordValidationTest extends LersTestCase
{
    public static function cases(): array
    {
        return [
            'UT-13 Valid new password, confirmed' => ['Lers@2026', 'labbench26', 'labbench26', 'current "Lers@2026", new "labbench26", confirm "labbench26"', []],
            'UT-14 New password same as current' => ['labbench26', 'labbench26', 'labbench26', 'current "labbench26", new "labbench26", confirm "labbench26"', ['new_password' => 'The new password must be different from the current one.']],
            'UT-15 New password with digits only' => ['Lers@2026', '12345678', '12345678', 'current "Lers@2026", new "12345678", confirm "12345678"', ['new_password' => 'Use 8–72 characters, with letters and numbers.']],
            'UT-16 Confirmation does not match' => ['Lers@2026', 'labbench26', 'labbench62', 'current "Lers@2026", new "labbench26", confirm "labbench62"', ['confirm_password' => 'The two new passwords do not match.']],
        ];
    }

    #[DataProvider('cases')]
    public function testNewPasswordRules(string $current, string $new, string $confirm, string $input, array $expected): void
    {
        [$id, $title] = explode(' ', $this->dataName(), 2);
        $this->check($id, $title, $input, $expected, Validation::newPassword($current, $new, $confirm));
    }
}
