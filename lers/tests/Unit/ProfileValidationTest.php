<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\LersTestCase;

/** Academic profile (FR-41), Technician scope (FR-47), default access rules (FR-42) and the request form (FR-44). */
final class ProfileValidationTest extends LersTestCase
{
    private const PERSON = ['full_name' => 'Nimal Perera', 'email' => 'nimal@lers.test'];
    private const RULE   = ['faculty_id' => '1', 'role' => 'STUDENT', 'year_of_study' => '3', 'specialization' => ' Biochemistry ', 'equipment' => ['1', '3']];

    /** Faculties 1–4, categories 1–6, equipment 1–5 */
    private static function user(array $in): array
    {
        return Validation::user($in + self::PERSON, range(1, 4), range(1, 6), range(1, 5));
    }

    public static function users(): array
    {
        $none = ['faculty_id' => null, 'year_of_study' => null, 'specialization' => null, 'scope' => [], 'owns' => []];
        return [
            'UT-76' => ['UT-76', 'Student without faculty and year', ['role' => 'STUDENT'], $none, ['faculty_id' => 'Choose a faculty.', 'year_of_study' => 'Choose a year of study.']],
            'UT-77' => ['UT-77', 'Year sent for a Researcher is ignored', ['role' => 'RESEARCHER', 'faculty_id' => '2', 'year_of_study' => '3', 'specialization' => ' Optics '],
                ['faculty_id' => 2, 'specialization' => 'Optics'] + $none, []],
            'UT-78' => ['UT-78', 'Year 5 and an unknown faculty', ['role' => 'STUDENT', 'faculty_id' => '9', 'year_of_study' => '5'], $none,
                ['faculty_id' => 'Choose a faculty.', 'year_of_study' => 'Choose a year of study.']],
            'UT-79' => ['UT-79', 'Technician without a category', ['role' => 'TECHNICIAN'], $none, ['scope' => 'Choose at least one category.']],
            'UT-80' => ['UT-80', 'Technician: unknown and repeated numbers are left out', ['role' => 'TECHNICIAN', 'scope' => ['1', '1', '99', 'x'], 'owns' => ['2', '-1']],
                ['scope' => [1], 'owns' => [2]] + $none, []],
            'UT-81' => ['UT-81', 'Scope sent for a Student is ignored', ['role' => 'STUDENT', 'faculty_id' => '1', 'year_of_study' => '1', 'scope' => ['1'], 'owns' => ['1']],
                ['faculty_id' => 1, 'year_of_study' => 1] + $none, []],
        ];
    }

    #[DataProvider('users')]
    #[TestDox('$id $title')]
    public function testUser(string $id, string $title, array $in, array $expected, array $messages): void
    {
        [$data, $errors] = self::user($in);
        ksort($expected);
        $actual = array_intersect_key($data, $expected);
        ksort($actual);
        $this->check($id, $title, json_encode($in), [$expected, $messages], [$actual, $errors]);
    }

    #[TestDox('UT-82 Specialization of 100 and 101 characters')]
    public function testSpecialization(): void
    {
        $try = fn (int $n) => self::user(['role' => 'RESEARCHER', 'faculty_id' => '1', 'specialization' => str_repeat('s', $n)])[1];
        $this->check('UT-82', 'Specialization of 100 and 101 characters', '"s" × 100, then × 101',
            [[], ['specialization' => 'Keep the specialization to 100 characters or fewer.']], [$try(100), $try(101)]);
    }

    public static function rules(): array
    {
        $valid = ['faculty_id' => 1, 'role' => 'STUDENT', 'year_of_study' => 3, 'specialization' => 'Biochemistry', 'equipment' => [1, 3]];
        return [
            'UT-83' => ['UT-83', 'Default access rule: all conditions', [], $valid, []],
            'UT-84' => ['UT-84', 'Rule for Researchers has no year', ['role' => 'RESEARCHER'], ['role' => 'RESEARCHER', 'year_of_study' => null] + $valid, []],
            'UT-85' => ['UT-85', 'Empty conditions mean everyone', ['role' => '', 'year_of_study' => '', 'specialization' => ' '],
                ['role' => null, 'year_of_study' => null, 'specialization' => null] + $valid, []],
            'UT-86' => ['UT-86', 'Rule without a faculty or equipment', ['faculty_id' => '', 'equipment' => []], ['faculty_id' => null, 'equipment' => []] + $valid,
                ['faculty_id' => 'Choose a faculty.', 'equipment' => 'Choose at least one item.']],
        ];
    }

    #[DataProvider('rules')]
    #[TestDox('$id $title')]
    public function testRule(string $id, string $title, array $change, array $expected, array $messages): void
    {
        [$data, $errors] = Validation::accessRule($change + self::RULE, range(1, 4), range(1, 5));
        ksort($expected);
        ksort($data);
        $this->check($id, $title, $change === [] ? 'valid rule' : 'valid rule with ' . json_encode($change), [$expected, $messages], [$data, $errors]);
    }

    #[TestDox('UT-87 Request reason of 255 and 256 characters')]
    public function testRequestReason(): void
    {
        $this->check('UT-87', 'Request reason of 255 and 256 characters', '"r" × 255, then × 256',
            [[], ['reason' => 'Keep the reason to 255 characters or fewer.']],
            [Validation::requestReason(str_repeat('r', 255))[1], Validation::requestReason(str_repeat('r', 256))[1]]);
    }
}
