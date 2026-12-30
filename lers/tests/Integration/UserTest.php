<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * User accounts (FR-05, FR-07, FR-08, FR-12, BR-09). Administrator = user 1, Technician = 2,
 * Demo Researcher = 3 (one confirmed booking), Demo Student = 4 (one pending request).
 */
final class UserTest extends IntegrationTestCase
{
    private function admin(): HttpClient
    {
        return $this->browser()->login('admin@lers.test')->get('/admin/users');
    }

    private static function form(string $name, string $email, string $role): array
    {
        return ['full_name' => $name, 'email' => $email, 'role' => $role, 'faculty_id' => 1, 'year_of_study' => 1, 'scope' => [1]];
    }

    private static function user(int $id): string
    {
        $s = TestApp::db()->prepare('SELECT u.full_name, u.email, r.role_name, IF(u.is_active, "active", "deactivated") FROM users u JOIN roles r USING (role_id) WHERE user_id = ?');
        $s->execute([$id]);
        return implode(', ', $s->fetch());
    }

    private static function shownPassword(HttpClient $b): string
    {
        return preg_match('#<code[^>]*>([^<]+)</code>#', $b->body, $m) ? html_entity_decode($m[1]) : '(none shown)';
    }

    private static function cancelled(string $reason): string
    {
        return TestApp::value("SELECT COUNT(*) FROM reservations WHERE status = 'CANCELLED' AND cancel_reason = ?", [$reason]) . ' cancelled';
    }

    #[TestDox('IT-66 Admin creates a Technician, who signs in and sets a password')]
    public function testCreate(): void
    {
        $b   = $this->admin();
        $msg = 'Account created for Ruwan Fernando.';
        $b->post('/admin/users', self::form('Ruwan Fernando', 'Ruwan@LERS.test', 'TECHNICIAN'))->follow();
        $first    = $b->message($msg);
        $password = self::shownPassword($b);
        $again    = self::shownPassword($b->get('/admin/users'));
        $row = TestApp::db()->query("SELECT must_reset_password, created_by FROM users WHERE email = 'ruwan@lers.test'")->fetch();

        $new  = $this->browser()->login('ruwan@lers.test', $password)->get('/dashboard');
        $sent = "sent to {$new->location}";
        $new->get('/password')->post('/password', ['current_password' => $password, 'new_password' => 'labbench26', 'confirm_password' => 'labbench26']);
        $this->check('IT-66', 'Admin creates a Technician, who signs in and sets a password', 'name "Ruwan Fernando", email "Ruwan@LERS.test", role Technician',
            [$msg, '(none shown)', 'must reset 1, created by 1', 'sent to /password', 'Technician page HTTP 200'],
            [$first, $again, "must reset {$row['must_reset_password']}, created by {$row['created_by']}", $sent,
             'Technician page HTTP ' . $new->get('/tech/qualifications')->status]);
    }

    #[TestDox('IT-67 Admin uses an email that is taken')]
    public function testTakenEmail(): void
    {
        $b   = $this->admin();
        $msg = 'An account with this email already exists.';
        $create = $b->post('/admin/users', self::form('Second Student', 'STUDENT@lers.test', 'STUDENT'));
        $first  = "HTTP {$create->status} " . $create->message($msg);
        $edit   = $b->post('/admin/users/3', self::form('Demo Researcher', 'student@lers.test', 'RESEARCHER'));
        $this->check('IT-67', 'Admin uses an email that is taken', "new user, then an edit, both with the student's email",
            ["HTTP 422 $msg", "HTTP 422 $msg", '6 accounts', 'Demo Researcher, researcher@lers.test, RESEARCHER, active'],
            [$first, "HTTP {$edit->status} " . $edit->message($msg), TestApp::value('SELECT COUNT(*) FROM users') . ' accounts', self::user(3)]);
    }

    #[TestDox('IT-68 Admin edits a user')]
    public function testEdit(): void
    {
        $msg = 'Nimali Perera was updated.';
        $b   = $this->admin()->post('/admin/users/4', self::form('Nimali Perera', 'nimali@lers.test', 'RESEARCHER'))->follow();
        $this->check('IT-68', 'Admin edits a user', 'Demo Student: new name, email and role Researcher; one pending request',
            [$msg, 'Nimali Perera, nimali@lers.test, RESEARCHER, active', 'request PENDING_APPROVAL'],
            [$b->message($msg), self::user(4), 'request ' . TestApp::value('SELECT status FROM reservations WHERE reservation_id = 1')]);
    }

    #[TestDox('IT-69 Admin makes a signed-in Student a Technician')]
    public function testRoleChange(): void
    {
        $student = $this->browser()->login('student@lers.test')->get('/reservations');
        $before  = "HTTP {$student->status}";
        $msg = 'Demo Student was updated. 1 upcoming booking was cancelled.';
        $b   = $this->admin()->post('/admin/users/4', self::form('Demo Student', 'student@lers.test', 'TECHNICIAN'))->follow();
        $this->check('IT-69', 'Admin makes a signed-in Student a Technician', 'the student stays signed in and opens My Reservations, then Qualifications',
            ['HTTP 200', $msg, 'HTTP 403', 'HTTP 200', '1 cancelled'],
            [$before, $b->message($msg), 'HTTP ' . $student->get('/reservations')->status, 'HTTP ' . $student->get('/tech/qualifications')->status,
             self::cancelled('Account role changed')]);
    }

    #[TestDox('IT-70 Role change while the user has equipment')]
    public function testRoleChangeInUse(): void
    {
        TestApp::run("INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status) VALUES (4, 1, NOW(), NOW() + INTERVAL 1 HOUR, 'IN_USE')");
        $msg = 'This user has equipment now. Change the role after its return is recorded.';
        $b   = $this->admin()->post('/admin/users/4', self::form('Demo Student', 'student@lers.test', 'ADMIN'));
        $this->check('IT-70', 'Role change while the user has equipment', 'Demo Student is using SP-01; new role Administrator',
            [$msg, 'Demo Student, student@lers.test, STUDENT, active', '0 cancelled'], [$b->message($msg), self::user(4), self::cancelled('Account role changed')]);
    }

    #[TestDox('IT-71 Admin resets the password of a locked account')]
    public function testReset(): void
    {
        $open = $this->browser()->login('student@lers.test');
        TestApp::run('UPDATE users SET locked_until = NOW() + INTERVAL 10 MINUTE WHERE user_id = 4');
        $msg  = 'The password for Demo Student was reset.';
        $b    = $this->admin()->post('/admin/users/4/reset')->follow();
        $open->get('/reservations');
        $old  = $this->browser()->login('student@lers.test');
        $new  = $this->browser()->login('student@lers.test', self::shownPassword($b));
        $sent = $new->location;
        $new->get('/dashboard');
        $this->check('IT-71', 'Admin resets the password of a locked account', 'student is locked out and also signed in elsewhere; then signs in with the old and the new password',
            [$msg, 'open session sent to /password', 'Invalid email or password.', 'new password accepted', 'then sent to /password'],
            [$b->message($msg), "open session sent to {$open->location}", $old->message('Invalid email or password.'),
             $sent === '/dashboard' ? 'new password accepted' : 'new password refused', "then sent to {$new->location}"]);
    }

    #[TestDox('IT-72 Admin deactivates a signed-in user')]
    public function testDeactivate(): void
    {
        $student = $this->browser()->login('student@lers.test')->get('/dashboard');
        $msg = 'Demo Student was deactivated and can no longer sign in. 1 upcoming booking was cancelled.';
        $b   = $this->admin()->post('/admin/users/4/deactivate')->follow();
        $out = 'This account has been deactivated. Please contact the Lab Administrator.';
        $student->get('/reservations');
        $sent = "open session sent to {$student->location}";
        $this->check('IT-72', 'Admin deactivates a signed-in user', 'Demo Student has one pending request and is signed in',
            [$msg, 'open session sent to /login', $out, $out, '1 cancelled', '2 other requests still pending'],
            [$b->message($msg), $sent, $student->follow()->message($out), $this->browser()->login('student@lers.test')->message($out),
             self::cancelled('Account deactivated'), TestApp::value("SELECT COUNT(*) FROM reservations WHERE status = 'PENDING_APPROVAL'") . ' other requests still pending']);
    }

    #[TestDox('IT-125 Admin deactivates a user who has equipment')]
    public function testDeactivateCheckedIn(): void
    {
        TestApp::run("INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status) VALUES (4, 1, NOW() - INTERVAL 20 MINUTE, NOW() + INTERVAL 40 MINUTE, 'IN_USE')");
        $id = (int) TestApp::db()->lastInsertId();
        TestApp::run('INSERT INTO usage_sessions (reservation_id, check_in_at) VALUES (?, NOW() - INTERVAL 20 MINUTE)', [$id]);
        $msg = 'Demo Student was deactivated and can no longer sign in. 1 upcoming booking was cancelled. They still have equipment: a Technician records its return.';
        $b   = $this->admin();
        $b->post('/admin/users/4/deactivate')->follow();
        $before = TestApp::value('SELECT status FROM reservations WHERE reservation_id = ?', [$id]);
        $this->browser()->login('tech@lers.test')->post("/tech/handovers/$id/return", ['condition' => 'GOOD']);
        $this->check('IT-125', 'Admin deactivates a user who has equipment', 'Demo Student collected SP-01 20 minutes ago and has one pending request; the technician records the return afterwards',
            [$msg, 'IN_USE', 'COMPLETED', 'used for 20 minutes'],
            [$b->message($msg), $before, TestApp::value('SELECT status FROM reservations WHERE reservation_id = ?', [$id]),
             'used for ' . TestApp::value('SELECT TIMESTAMPDIFF(MINUTE, check_in_at, check_out_at) FROM usage_sessions WHERE reservation_id = ?', [$id]) . ' minutes']);
    }

    #[TestDox('IT-73 Admin reactivates a user')]
    public function testReactivate(): void
    {
        $b = $this->admin();
        $b->post('/admin/users/4/deactivate')->follow();
        $msg = 'Demo Student can sign in again.';
        $b->post('/admin/users/4/reactivate')->follow();
        $this->check('IT-73', 'Admin reactivates a user', 'deactivate Demo Student, reactivate, then the student signs in',
            [$msg, 'sent to /dashboard', '1 cancelled'],
            [$b->message($msg), 'sent to ' . $this->browser()->login('student@lers.test')->location, self::cancelled('Account deactivated')]);
    }

    #[TestDox('IT-74 Admin tries to deactivate, reset or demote their own account')]
    public function testOwnAccount(): void
    {
        $b = $this->admin();
        $deactivate = 'You can\'t deactivate your own account.';
        $reset      = 'To change your own password, use Change Password.';
        $this->check('IT-74', 'Admin tries to deactivate, reset or demote their own account', 'requests sent for user 1 by user 1; role Student',
            [$deactivate, $reset, 'Lab Administrator, admin@lers.test, ADMIN, active'],
            [$b->post('/admin/users/1/deactivate')->follow()->message($deactivate), $b->post('/admin/users/1/reset')->follow()->message($reset),
             $b->post('/admin/users/1', self::form('Lab Administrator', 'admin@lers.test', 'STUDENT'))->status === 302 ? self::user(1) : 'not saved']);
    }

    #[TestDox('IT-75 Search and filters in the user list')]
    public function testSearch(): void
    {
        TestApp::run('UPDATE users SET is_active = FALSE WHERE user_id = 6');
        TestApp::run('UPDATE users SET must_reset_password = TRUE WHERE user_id = 5');
        $b    = $this->admin();
        $list = function (string $query) use ($b): string {
            preg_match_all('#aria-label="Actions for ([^"]+)"#', $b->get('/admin/users?' . $query)->body, $m);
            return implode(', ', $m[1]) ?: 'none';
        };
        $this->check('IT-75', 'Search and filters in the user list', 'M. Fernando is deactivated, K. Silva must reset; q=silva, role=TECHNICIAN, status=DEACTIVATED, status=MUST_RESET, STUDENT + ACTIVE',
            ['K. Silva', 'Lab Technician', 'M. Fernando', 'K. Silva', 'Demo Student'],
            [$list('q=silva'), $list('role=TECHNICIAN'), $list('status=DEACTIVATED'), $list('status=MUST_RESET'), $list('role=STUDENT&status=ACTIVE')]);
    }

    #[TestDox('IT-76 Other roles send user management requests')]
    public function testWrongRole(): void
    {
        $seen = [];
        foreach (['tech@lers.test', 'researcher@lers.test'] as $email) {
            $b = $this->browser()->login($email)->get('/dashboard');
            foreach (['/admin/users', '/admin/users/4', '/admin/users/4/reset', '/admin/users/4/deactivate', '/admin/users/4/reactivate'] as $path) {
                $seen[] = $b->post($path, self::form('Mallory', 'mallory@lers.test', 'ADMIN'))->status;
            }
            $seen[] = $b->get('/admin/users')->status;
        }
        $this->check('IT-76', 'Other roles send user management requests', 'technician and researcher each send all six',
            ['HTTP 403', '6 accounts', 'Demo Student, student@lers.test, STUDENT, active'],
            ['HTTP ' . implode('/', array_unique($seen)), TestApp::value('SELECT COUNT(*) FROM users') . ' accounts', self::user(4)]);
    }
}
