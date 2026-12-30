<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/** Technician scope, equipment ownership and academic profiles (FR-41, FR-47 – FR-49, BR-12, BR-13). */
final class ScopeTest extends IntegrationTestCase
{
    private const TECH = ['full_name' => 'Lab Technician', 'email' => 'tech@lers.test', 'role' => 'TECHNICIAN'];

    private function admin(string $page = '/admin/users'): HttpClient
    {
        return $this->browser()->login('admin@lers.test')->get($page);
    }

    /** "5,6 owns 1,3": category ids and owned equipment ids */
    private static function scope(int $user = 2): string
    {
        return TestApp::value("SELECT CONCAT(IFNULL((SELECT GROUP_CONCAT(category_id ORDER BY category_id) FROM technician_categories WHERE user_id = ?), 'none'), ' owns ',
                                      IFNULL((SELECT GROUP_CONCAT(equipment_id ORDER BY equipment_id) FROM equipment_owners WHERE user_id = ?), 'none'))", [$user, $user]);
    }

    #[TestDox('IT-118 New Technician with a scope and owned equipment')]
    public function testCreate(): void
    {
        $form = ['full_name' => 'R. Fernando', 'email' => 'rfernando@lers.test', 'role' => 'TECHNICIAN'];
        $b    = $this->admin();
        $none = $b->post('/admin/users', $form);
        $msg  = 'Choose at least one category.';
        $steps = ["HTTP {$none->status} " . $none->message($msg)];
        $b->post('/admin/users', $form + ['scope' => [5, 6], 'owns' => [1, 3, 5]])->follow();   // item 5 is Imaging, outside the scope
        $steps[] = self::scope((int) TestApp::value("SELECT user_id FROM users WHERE email = 'rfernando@lers.test'"));
        $steps[] = str_contains($b->body, 'Separation, Spectroscopy · owns 2') ? 'list shows the scope' : 'scope not in the list';
        $this->check('IT-118', 'New Technician with a scope and owned equipment', 'no category; then Separation + Spectroscopy, owning SP-01, CF-01 and FM-01 (Imaging)',
            ["HTTP 422 $msg", '5,6 owns 1,3', 'list shows the scope'], $steps);
    }

    #[TestDox('IT-119 A Technician can act only inside the scope')]
    public function testOutsideScope(): void
    {
        TestApp::run('DELETE FROM technician_categories WHERE user_id = 2 AND category_id <> 6');   // only Spectroscopy (SP-01)
        $b    = $this->browser()->login('tech@lers.test');
        $tags = function (string $page) use ($b): string {
            preg_match_all('/\b(?:SP|MC|CF|OS|FM)-01\b/', $b->get($page)->body, $m);
            return implode(', ', array_unique($m[0]));
        };
        $seen = [$tags('/tech/equipment-status'), $tags('/tech/qualifications?user_id=4')];
        $msg  = 'This equipment is outside your scope. The Administrator sets which categories you look after.';
        foreach ([['/tech/equipment-status/5/maintenance', ['reason' => 'PLANNED']], ['/tech/equipment-status/4/available', []], ['/tech/qualifications/grant', ['user_id' => 4, 'equipment_id' => 3]],
                  ['/tech/qualifications/revoke', ['user_id' => 4, 'equipment_id' => 5]]] as [$path, $fields]) {
            $seen[] = $b->post($path, $fields)->follow()->message($msg);
        }
        $seen[] = TestApp::value('SELECT GROUP_CONCAT(status ORDER BY equipment_id) FROM equipment WHERE equipment_id IN (4, 5)');
        $seen[] = TestApp::value('SELECT GROUP_CONCAT(equipment_id ORDER BY equipment_id) FROM qualifications WHERE user_id = 4 AND revoked_at IS NULL');
        $this->check('IT-119', 'A Technician can act only inside the scope', 'scope is Spectroscopy; both pages, then maintenance FM-01, available OS-01, grant CF-01, revoke FM-01',
            ['SP-01', 'SP-01', $msg, $msg, $msg, $msg, 'MAINTENANCE,AVAILABLE', '1,2,5'], $seen);
    }

    #[TestDox('IT-120 Ownership ends when the category leaves the scope')]
    public function testOwnershipFollowsScope(): void
    {
        $this->admin()->post('/admin/users/2', self::TECH + ['scope' => [5, 6], 'owns' => [1, 2, 3, 5]]);
        $scope = self::scope();
        $this->admin('/admin/equipment')->post('/admin/equipment/3', ['asset_tag' => 'CF-01', 'name' => 'High-Speed Centrifuge', 'category' => 'Analytical', 'location' => 'Lab B – Room 201']);
        $moved = self::scope();
        $this->admin()->post('/admin/users/2', ['role' => 'ADMIN'] + self::TECH);
        $this->check('IT-120', 'Ownership ends when the category leaves the scope', 'scope cut to Separation + Spectroscopy; CF-01 moved to Analytical; the technician becomes an administrator',
            ['5,6 owns 1,3', '5,6 owns 1', 'none owns none'], [$scope, $moved, self::scope()]);
    }

    #[TestDox('IT-121 Equipment list shows owners and warns when there is none')]
    public function testOwnersInList(): void
    {
        TestApp::run('INSERT INTO qualification_requests (user_id, equipment_id) VALUES (4, 4)');
        $row = function (HttpClient $b, string $tag): string {
            preg_match("#<td class=\"fw-semibold text-nowrap\">$tag</td>.*?</tr>#s", $b->body, $m);
            preg_match('#<div class="[^"]*owners">(.*?)</div>#s', $m[0] ?? '', $cell);
            return trim(preg_replace('/\s+/', ' ', strip_tags($cell[1] ?? 'row not found')));
        };
        $b    = $this->admin('/admin/equipment');
        $seen = [$row($b, 'SP-01'), $row($b, 'OS-01')];
        TestApp::run('UPDATE users SET is_active = FALSE WHERE user_id = 2');
        $seen[] = $row($b->get('/admin/equipment'), 'SP-01');
        $this->check('IT-121', 'Equipment list shows owners and warns when there is none', 'OS-01 has no owner and one waiting request; then the only owner is deactivated',
            ['Owner: Lab Technician', 'No owner · waiting requests: 1', 'No owner'], $seen);
    }

    #[TestDox('IT-122 Academic profile is saved and shown')]
    public function testProfile(): void
    {
        $form = ['full_name' => 'Demo Student', 'email' => 'student@lers.test', 'role' => 'STUDENT'];
        $b    = $this->admin();
        $bad  = $b->post('/admin/users/4', $form);
        $msg  = 'Choose a year of study.';
        $seen = ["HTTP {$bad->status} " . $bad->message($msg)];
        $b->post('/admin/users/4', $form + ['faculty_id' => 4, 'year_of_study' => 4, 'specialization' => 'Data science'])->follow();
        $text   = 'Computing · Year 4 · Data science';
        $seen[] = str_contains($b->body, $text) ? 'administrator sees it' : 'not in the list';
        $seen[] = str_contains($this->browser()->login('student@lers.test')->get('/qualifications')->body, $text) ? 'student sees it' : 'student does not see it';
        $this->check('IT-122', 'Academic profile is saved and shown', "Demo Student: no faculty or year; then $text", ["HTTP 422 $msg", 'administrator sees it', 'student sees it'], $seen);
    }

    #[TestDox("IT-123 Administrator views a user's qualifications")]
    public function testViewQualifications(): void
    {
        TestApp::run('UPDATE qualifications SET revoked_at = NOW(), revoked_by = 2 WHERE user_id = 4 AND equipment_id = 1');
        $b    = $this->admin('/admin/users/4/qualifications');
        $seen = [];
        foreach (['Science · Year 2', 'Compound Microscope MC-01', 'Added by technician', 'Revoked qualifications', 'UV-Vis Spectrophotometer SP-01'] as $text) {
            $seen[] = str_contains($b->body, $text) ? 'shown' : "$text is missing";
        }
        $seen[] = 'HTTP ' . $b->get('/admin/users/999/qualifications')->status;
        $seen[] = 'HTTP ' . $this->browser()->login('student@lers.test')->get('/admin/users/4/qualifications')->status;
        $this->check('IT-123', "Administrator views a user's qualifications", 'Demo Student, whose SP-01 was revoked; then user 999; then a student opens the page',
            ['shown', 'shown', 'shown', 'shown', 'shown', 'HTTP 404', 'HTTP 403'], $seen);
    }
}
