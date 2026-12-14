<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\TestApp;

/** Equipment management by the Administrator (FR-09 … FR-12, BR-09, BR-10). */
final class EquipmentTest extends IntegrationTestCase
{
    private const NEW_ITEM = ['name' => 'Benchtop pH Meter', 'category' => 'Analytical', 'location' => 'Lab B – Room 204', 'description' => ''];

    #[TestDox('IT-28 Admin adds equipment, with the asset tag typed in lower case')]
    public function testAdd(): void
    {
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/admin/equipment');
        $b->post('/admin/equipment', ['asset_tag' => ' sp-02 '] + self::NEW_ITEM);
        $this->check('IT-28', 'Admin adds equipment, with the tag in lower case', 'tag " sp-02 ", name "Benchtop pH Meter", category Analytical',
            ['Equipment SP-02 was added.', 'saved as SP-02, AVAILABLE'],
            [$b->follow()->message('Equipment SP-02 was added.'),
             'saved as ' . implode(', ', TestApp::db()->query("SELECT asset_tag, status FROM equipment WHERE name = 'Benchtop pH Meter'")->fetch() ?: ['nothing'])]);
    }

    #[TestDox('IT-29 Admin adds equipment with an asset tag that is taken')]
    public function testDuplicateTag(): void
    {
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/admin/equipment');
        $b->post('/admin/equipment', ['asset_tag' => 'sp-01'] + self::NEW_ITEM);
        $msg = 'This asset tag is already used.';
        $this->check('IT-29', 'Admin adds equipment with a tag that is taken', 'tag "sp-01" (SP-01 is the UV-Vis Spectrophotometer)',
            [$msg, '5 items'], [$b->message($msg), TestApp::value('SELECT COUNT(*) FROM equipment') . ' items']);
    }

    #[TestDox('IT-30 Admin retires equipment that has future bookings')]
    public function testRetire(): void
    {
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/admin/equipment');
        $b->post('/admin/equipment/5/retire');
        $msg = 'Equipment FM-01 was retired. 3 future reservation(s) were cancelled.';
        $this->check('IT-30', 'Admin retires equipment that has future bookings', 'admin retires FM-01 (2 pending requests, 1 confirmed booking)',
            [$msg, 'FM-01 RETIRED', '3 reservations CANCELLED'],
            [$b->follow()->message($msg), 'FM-01 ' . TestApp::value('SELECT status FROM equipment WHERE equipment_id = 5'),
             TestApp::value("SELECT COUNT(*) FROM reservations WHERE equipment_id = 5 AND status = 'CANCELLED'") . ' reservations CANCELLED']);
    }
}
