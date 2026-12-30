<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * Default access rules and the first sign-in (FR-42, FR-43, BR-15). Rules in seed.sql:
 * 1 Science Students → SP-01, MC-01; 2 Science, Student, year 3, Biochemistry → CF-01; 3 Engineering, everyone → OS-01.
 */
final class DefaultAccessTest extends IntegrationTestCase
{
    /** Sign up through the form, then sign in. */
    private function newUser(string $role, int $faculty, string $year = '', string $specialization = ''): HttpClient
    {
        $this->browser()->post('/signup', ['full_name' => 'New User', 'email' => 'new@lers.test', 'role' => $role, 'faculty_id' => $faculty,
            'year_of_study' => $year, 'specialization' => $specialization, 'password' => 'labbench26', 'password_confirm' => 'labbench26']);
        return $this->browser()->login('new@lers.test', 'labbench26');
    }

    /** "CF-01, MC-01": what the new user is qualified for by default access */
    private static function granted(): string
    {
        return TestApp::value("SELECT GROUP_CONCAT(e.asset_tag ORDER BY e.asset_tag SEPARATOR ', ') FROM qualifications q
                                 JOIN equipment e USING (equipment_id) JOIN users u ON u.user_id = q.user_id
                                WHERE u.email = 'new@lers.test' AND q.source = 'DEFAULT_RULE' AND q.granted_by IS NULL AND q.revoked_at IS NULL") ?? 'nothing';
    }

    private static function notice(HttpClient $b): string
    {
        return str_contains($b->get('/dashboard')->body, 'id="defaultAccess"') ? 'notice shown' : 'no notice';
    }

    #[TestDox('IT-104 First sign-in grants the equipment of every matching rule')]
    public function testFirstSignIn(): void
    {
        $b = $this->newUser('STUDENT', 1, '3', 'biochemistry');
        $first = self::notice($b);
        $list  = $b->get('/qualifications')->body;
        $this->check('IT-104', 'First sign-in grants the equipment of every matching rule', 'new Science Student, year 3, "biochemistry"',
            ['CF-01, MC-01, SP-01', 'notice shown', 'no notice', '3 × default access'],
            [self::granted(), $first, self::notice($b), substr_count($list, '>default access</span>') . ' × default access']);
    }

    #[TestDox('IT-105 Default access is given only once')]
    public function testOnlyOnce(): void
    {
        $this->newUser('RESEARCHER', 2);
        $first = self::granted();
        TestApp::run('INSERT INTO default_access_rule_equipment (rule_id, equipment_id) VALUES (3, 1)');
        $b = $this->browser()->login('new@lers.test', 'labbench26');
        $this->check('IT-105', 'Default access is given only once', 'Engineering Researcher signs in; SP-01 is added to the rule; signs in again',
            ['OS-01', 'OS-01', 'no notice'], [$first, self::granted(), self::notice($b)]);
    }

    #[TestDox('IT-106 Every filled-in condition must match')]
    public function testConditions(): void
    {
        $seen = [];
        foreach ([['RESEARCHER', 1, '', 'Biochemistry'], ['STUDENT', 1, '2', 'Biochemistry'], ['STUDENT', 3, '3', 'Biochemistry']] as $profile) {
            TestApp::resetDatabase();
            $b = $this->newUser(...$profile);
            $seen[] = self::granted() . ', ' . self::notice($b);
        }
        $this->check('IT-106', 'Every filled-in condition must match', 'Science Researcher; Science Student in year 2; Medicine Student',
            ['nothing, no notice', 'MC-01, SP-01, notice shown', 'nothing, no notice'], $seen);
    }

    #[TestDox('IT-107 Inactive rules and retired equipment are left out')]
    public function testInactive(): void
    {
        TestApp::run('UPDATE default_access_rules SET is_active = FALSE WHERE rule_id = 2');
        TestApp::run("UPDATE equipment SET status = 'RETIRED' WHERE equipment_id = 1");
        $this->newUser('STUDENT', 1, '3', 'Biochemistry');
        $this->check('IT-107', 'Inactive rules and retired equipment are left out', 'rule 2 is inactive, SP-01 is retired; new Science Student, year 3, Biochemistry',
            'MC-01', self::granted());
    }

    #[TestDox('IT-108 Account made by the Administrator')]
    public function testTemporaryPassword(): void
    {
        $admin = $this->browser()->login('admin@lers.test')->get('/admin/users');
        $admin->post('/admin/users', ['full_name' => 'New User', 'email' => 'new@lers.test', 'role' => 'STUDENT', 'faculty_id' => 1, 'year_of_study' => 1])->follow();
        preg_match('#<code[^>]*>([^<]+)</code>#', $admin->body, $m);
        $password = html_entity_decode($m[1] ?? '');
        $b = $this->browser()->login('new@lers.test', $password)->get('/password');
        $b->post('/password', ['current_password' => $password, 'new_password' => 'labbench26', 'confirm_password' => 'labbench26']);
        $this->check('IT-108', 'Account made by the Administrator', 'Science Student, year 1, signs in with the temporary password and changes it',
            ['MC-01, SP-01', 'notice shown'], [self::granted(), self::notice($b)]);
    }

    #[TestDox('IT-109 Administrator adds, edits and deactivates a rule')]
    public function testManageRules(): void
    {
        $rule = fn (string $where): string => (string) TestApp::value("SELECT CONCAT_WS(' | ', d.faculty_id, IFNULL(r.role_name, 'both'), IFNULL(d.year_of_study, 'any'), IFNULL(d.specialization, 'any'),
                   (SELECT GROUP_CONCAT(equipment_id ORDER BY equipment_id) FROM default_access_rule_equipment x WHERE x.rule_id = d.rule_id), d.is_active)
              FROM default_access_rules d LEFT JOIN roles r USING (role_id) WHERE $where");
        $b = $this->browser()->login('admin@lers.test')->get('/admin/default-access');
        $b->post('/admin/default-access', ['faculty_id' => 4, 'role' => '', 'year_of_study' => '', 'specialization' => '', 'equipment' => [1, 4]])->follow();
        $added = $rule('d.faculty_id = 4');
        $b->post('/admin/default-access/1', ['faculty_id' => 1, 'role' => 'STUDENT', 'year_of_study' => 2, 'specialization' => 'Physics', 'equipment' => [2, 5]])->follow();
        $edited = $rule('d.rule_id = 1');
        $b->post('/admin/default-access/1/deactivate')->follow();
        $off = $b->message('The rule is inactive. Equipment it already granted is kept.');
        $b->post('/admin/default-access/3/deactivate')->follow();
        $b->post('/admin/default-access/3/reactivate')->follow();
        $this->check('IT-109', 'Administrator adds, edits and deactivates a rule', 'new Computing rule; edit rule 1, then deactivate it; deactivate and reactivate rule 3',
            ['4 | both | any | any | 1,4 | 1', '1 | STUDENT | 2 | Physics | 2,5 | 1', 'The rule is inactive. Equipment it already granted is kept.', '1 | STUDENT | 2 | Physics | 2,5 | 0', '2 | both | any | any | 4 | 1'],
            [$added, $edited, $off, $rule('d.rule_id = 1'), $rule('d.rule_id = 3')]);
    }

    #[TestDox('IT-110 Invalid rule, unknown rule and other roles')]
    public function testRefused(): void
    {
        $b     = $this->browser()->login('admin@lers.test')->get('/admin/default-access');
        $empty = $b->post('/admin/default-access', ['role' => 'STUDENT']);
        $seen  = ["HTTP {$empty->status}", $empty->message('Choose a faculty.'), $empty->message('Choose at least one item.'),
                  'HTTP ' . $b->post('/admin/default-access/99', [])->status];
        foreach (['tech@lers.test', 'student@lers.test'] as $email) {
            $other  = $this->browser()->login($email);
            $seen[] = 'HTTP ' . $other->get('/admin/default-access')->status . ', ' . $other->post('/admin/default-access/1/deactivate')->status;
        }
        $seen[] = TestApp::value('SELECT COUNT(*) FROM default_access_rules WHERE is_active') . ' active rules';
        $this->check('IT-110', 'Invalid rule, unknown rule and other roles', 'admin: empty form, then rule 99; technician and student: open the page, deactivate rule 1',
            ['HTTP 422', 'Choose a faculty.', 'Choose at least one item.', 'HTTP 404', 'HTTP 403, 403', 'HTTP 403, 403', '3 active rules'], $seen);
    }
}
