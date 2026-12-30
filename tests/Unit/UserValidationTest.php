<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\UserService;
use App\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\LersTestCase;

/** The Administrator's New / Edit user form and the temporary password (FR-07). */
final class UserValidationTest extends LersTestCase
{
    private const VALID = ['full_name' => 'Ruwan Fernando', 'email' => 'ruwan@lers.test', 'role' => 'TECHNICIAN', 'scope' => ['1']];

    public static function forms(): array
    {
        return [
            'UT-58' => ['UT-58', 'New user: valid Technician', [], []],
            'UT-59' => ['UT-59', 'New user: valid Administrator', ['role' => 'ADMIN'], []],
            'UT-60' => ['UT-60', 'New user: unknown role', ['role' => 'OWNER'], ['role' => 'Choose a role.']],
            'UT-61' => ['UT-61', 'New user: one-letter name', ['full_name' => ' R '], ['full_name' => 'Enter the full name (2–100 characters).']],
        ];
    }

    #[DataProvider('forms')]
    #[TestDox('$id $title')]
    public function testForm(string $id, string $title, array $change, array $expected): void
    {
        [, $errors] = Validation::user($change + self::VALID, [1], [1], [1]);
        $this->check($id, $title, $change === [] ? 'valid form' : 'valid form with ' . json_encode($change), $expected, $errors);
    }

    #[TestDox('UT-62 Temporary passwords follow the password rules')]
    public function testTemporaryPassword(): void
    {
        $made   = array_map(fn () => UserService::temporaryPassword(), range(1, 500));
        $strong = count(array_filter($made, fn ($p) => Validation::strongPassword($p) && strlen($p) === 12));
        $clear  = count(array_filter($made, fn ($p) => !preg_match('/[0O1lIi]/', $p)));
        $this->check('UT-62', 'Temporary passwords follow the password rules', '500 generated passwords',
            ['500 valid', '500 without look-alike characters', '500 different'],
            ["$strong valid", "$clear without look-alike characters", count(array_unique($made)) . ' different']);
    }
}
