<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\LersTestCase;

/** Add / Edit Equipment rules (FR-09, FR-10). */
final class EquipmentValidationTest extends LersTestCase
{
    private const CATEGORIES = ['Analytical', 'Electronics', 'Imaging', 'Microscopy', 'Separation', 'Spectroscopy'];
    private const VALID = [
        'asset_tag' => 'SP-02', 'name' => 'Benchtop pH Meter', 'category' => 'Analytical',
        'location' => 'Lab B – Room 204', 'description' => '',
    ];

    public static function cases(): array
    {
        $tagError = ['asset_tag' => 'Use 2–4 capital letters, a dash and 2–3 digits, e.g. SP-01.'];
        return [
            'UT-17 Valid equipment record' => [[], 'tag "SP-02", name "Benchtop pH Meter", category "Analytical", location "Lab B – Room 204"', []],
            'UT-18 Asset tag without a dash' => [['asset_tag' => 'SP02'], 'tag "SP02"', $tagError],
            'UT-19 Asset tag with 5 letters' => [['asset_tag' => 'SPECT-01'], 'tag "SPECT-01"', $tagError],
            'UT-20 Asset tag with 4 digits' => [['asset_tag' => 'SP-0001'], 'tag "SP-0001"', $tagError],
            'UT-21 Name left empty' => [['name' => '   '], 'name "   " (spaces only)', ['name' => 'Enter a name (up to 100 characters).']],
            'UT-22 Name of 101 characters' => [['name' => str_repeat('n', 101)], 'name "n" × 101', ['name' => 'Enter a name (up to 100 characters).']],
            'UT-23 Category not in the list' => [['category' => 'Chemistry'], 'category "Chemistry"', ['category' => 'Choose a category.']],
            'UT-24 Location left empty' => [['location' => ''], 'location ""', ['location' => 'Enter a location (up to 100 characters).']],
            'UT-25 Description of exactly 1000 characters' => [['description' => str_repeat('d', 1000)], 'description "d" × 1000', []],
            'UT-26 Description of 1001 characters' => [['description' => str_repeat('d', 1001)], 'description "d" × 1001', ['description' => 'Keep the description to 1000 characters or fewer.']],
        ];
    }

    #[DataProvider('cases')]
    public function testEquipmentRules(array $change, string $input, array $expected): void
    {
        [$id, $title] = explode(' ', $this->dataName(), 2);
        [, $errors] = Validation::equipment($change + self::VALID, self::CATEGORIES);
        $this->check($id, $title, $input, $expected, $errors);
    }

    public function testAssetTagIsTrimmedAndUpperCased(): void
    {
        [$data, $errors] = Validation::equipment(['asset_tag' => ' sp-02 '] + self::VALID, self::CATEGORIES);
        $this->check('UT-27', 'Asset tag is trimmed and upper-cased', 'tag " sp-02 "', ['SP-02', []], [$data['asset_tag'], $errors]);
    }

    public function testUntickedApprovalBoxMeansNoApproval(): void
    {
        [$data] = Validation::equipment(self::VALID, self::CATEGORIES);   // browsers don't send unticked boxes
        $this->check('UT-28', 'Unticked "needs approval" box', 'requires_approval not sent', 0, $data['requires_approval']);
    }
}
