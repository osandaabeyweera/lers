<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\LersTestCase;

/** Sign-up form rules (FR-02 as amended by CR-01). */
final class SignupValidationTest extends LersTestCase
{
    private const VALID = [
        'full_name' => 'Nimal Perera', 'email' => 'nimal@lers.test', 'role' => 'STUDENT', 'faculty_id' => '1', 'year_of_study' => '2',
        'password' => 'labbench26', 'password_confirm' => 'labbench26',
    ];

    public static function cases(): array
    {
        $pw = fn (string $p) => ['password' => $p, 'password_confirm' => $p];
        $badPw = ['password' => 'Use at least 8 characters, with letters and numbers.'];
        return [
            'UT-01 Valid Student sign-up' => [[], 'name "Nimal Perera", email "nimal@lers.test", role STUDENT, password "labbench26" (10 characters), confirmed', []],
            'UT-02 Full name of 1 character' => [['full_name' => 'N'], 'full name "N"', ['full_name' => 'Enter your full name (2–100 characters).']],
            'UT-03 Full name of exactly 100 characters' => [['full_name' => str_repeat('n', 100)], 'full name "n" × 100', []],
            'UT-04 Full name of 101 characters' => [['full_name' => str_repeat('n', 101)], 'full name "n" × 101', ['full_name' => 'Enter your full name (2–100 characters).']],
            'UT-05 Email without an @ sign' => [['email' => 'nimal.lers.test'], 'email "nimal.lers.test"', ['email' => 'Enter a valid email address.']],
            'UT-06 Role ADMIN sent from an edited form' => [['role' => 'ADMIN'], 'role "ADMIN"', ['role' => 'Choose Researcher or Student.']],
            'UT-07 Password of 7 characters' => [$pw('abcd123'), 'password "abcd123"', $badPw],
            'UT-08 Password of exactly 8 characters' => [$pw('abcd1234'), 'password "abcd1234"', []],
            'UT-09 Password with letters only' => [$pw('labbench'), 'password "labbench"', $badPw],
            'UT-10 Password of 73 characters' => [$pw(str_repeat('a', 72) . '1'), 'password "a" × 72 + "1"', $badPw],
            'UT-11 Confirmation does not match' => [['password_confirm' => 'labbench27'], 'password "labbench26", confirm "labbench27"', ['password_confirm' => 'The two passwords do not match.']],
        ];
    }

    #[DataProvider('cases')]
    public function testSignupRules(array $change, string $input, array $expected): void
    {
        [$id, $title] = explode(' ', $this->dataName(), 2);
        [, $errors] = Validation::signup($change + self::VALID, [1, 2]);
        $this->check($id, $title, $input, $expected, $errors);
    }

    public function testEmailIsTrimmedAndLowerCased(): void
    {
        [$data] = Validation::signup(['email' => '  Nimal@LERS.test '] + self::VALID, [1, 2]);
        $this->check('UT-12', 'Email is trimmed and lower-cased', 'email "  Nimal@LERS.test "', 'nimal@lers.test', $data['email']);
    }
}
