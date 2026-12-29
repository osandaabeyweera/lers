<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\TestApp;

/** Sign-in, lock-out, forced password change, sign-up and role checks (FR-01 … FR-06, CR-01, NFR-04). */
final class AuthTest extends IntegrationTestCase
{
    #[TestDox('IT-01 Sign in with correct details')]
    public function testSignIn(): void
    {
        $b = $this->browser()->login('student@lers.test');
        $sentTo = $b->location;
        $this->check('IT-01', 'Sign in with correct details', 'student@lers.test, correct password',
            ['Sent to /dashboard', 'Welcome back, Demo Student.'],
            ["Sent to $sentTo", $b->follow()->message('Welcome back, Demo Student.')]);
    }

    #[TestDox('IT-02 Sign in with a wrong password')]
    public function testWrongPassword(): void
    {
        $b = $this->browser()->login('student@lers.test', 'wrong-pass1');
        $this->check('IT-02', 'Sign in with a wrong password', 'student@lers.test, password "wrong-pass1"',
            ['Invalid email or password.', 'failed_logins 1'],
            [$b->message('Invalid email or password.'), 'failed_logins ' . TestApp::value('SELECT failed_logins FROM users WHERE user_id = 4')]);
    }

    #[TestDox('IT-03 Sign in with an email that has no account')]
    public function testUnknownEmail(): void
    {
        $b = $this->browser()->login('nobody@lers.test');
        $this->check('IT-03', 'Sign in with an email that has no account', 'nobody@lers.test, any password',
            'Invalid email or password.', $b->message('Invalid email or password.'));
    }

    #[TestDox('IT-04 Five wrong passwords lock the account')]
    public function testLockOut(): void
    {
        $b = $this->browser();
        for ($i = 0; $i < LOGIN_MAX_ATTEMPTS; $i++) {
            $b->login('student@lers.test', 'wrong-pass1');
        }
        $b->login('student@lers.test');   // now even the right password is refused
        $msg = 'Invalid email or password.';   // the lock itself is not mentioned: see IT-124
        $this->check('IT-04', 'Five wrong passwords lock the account', '5 wrong passwords, then the correct one',
            [$msg, 'locked_until set'],
            [$b->message($msg), TestApp::value('SELECT locked_until > NOW() FROM users WHERE user_id = 4') ? 'locked_until set' : 'not locked']);
    }

    #[TestDox('IT-124 A locked account looks the same as an unknown email')]
    public function testLockedLooksUnknown(): void
    {
        $page = function (string $email): string {
            $b = $this->browser();
            for ($i = 0; $i <= LOGIN_MAX_ATTEMPTS; $i++) {
                $b->login($email, 'wrong-pass1');
            }
            return "HTTP {$b->status}" . str_replace($email, '(email)', preg_replace('/name="_csrf" value="\w+"/', '', $b->body));
        };
        $real    = $page('student@lers.test');
        $unknown = $page('nobody@lers.test');
        $help    = 'After 5 wrong passwords, an account is locked for 15 minutes.';
        $this->check('IT-124', 'A locked account looks the same as an unknown email', '6 wrong passwords for student@lers.test, and 6 for an email without an account',
            ['same page', 'student is locked', $help],
            [$real === $unknown ? 'same page' : 'different pages',
             TestApp::value('SELECT locked_until > NOW() FROM users WHERE user_id = 4') ? 'student is locked' : 'student is not locked',
             str_contains($real, $help) ? $help : 'lock not explained']);
    }

    #[TestDox('IT-05 Sign in to a deactivated account')]
    public function testDeactivated(): void
    {
        TestApp::run('UPDATE users SET is_active = FALSE WHERE user_id = 4');
        $b = $this->browser()->login('student@lers.test');
        $msg = 'This account has been deactivated. Please contact the Lab Administrator.';
        $this->check('IT-05', 'Sign in to a deactivated account', 'student@lers.test (deactivated), correct password',
            $msg, $b->message($msg));
    }

    #[TestDox('IT-06 A signed-out visitor is sent to the sign-in page')]
    public function testSignedOut(): void
    {
        $b = $this->browser()->get('/reservations');
        $sentTo = $b->location;
        $this->check('IT-06', 'A signed-out visitor is sent to the sign-in page', 'signed out, opens /reservations',
            ['Sent to /login', 'Please sign in to continue.'],
            ["Sent to $sentTo", $b->follow()->message('Please sign in to continue.')]);
    }

    #[TestDox('IT-07 A temporary password must be changed before anything else')]
    public function testMustReset(): void
    {
        TestApp::run('UPDATE users SET must_reset_password = TRUE WHERE user_id = 4');
        $b = $this->browser()->login('student@lers.test');
        $b->get('/reservations');
        $this->check('IT-07', 'A temporary password must be changed first', 'student with a temporary password signs in, opens /reservations',
            'Sent to /password', "Sent to {$b->location}");
    }

    #[TestDox('IT-08 Changing the temporary password')]
    public function testChangeTemporaryPassword(): void
    {
        TestApp::run('UPDATE users SET must_reset_password = TRUE WHERE user_id = 4');
        $b = $this->browser()->login('student@lers.test');
        $b->get('/password');
        $b->post('/password', ['current_password' => 'Lers@2026', 'new_password' => 'labbench26', 'confirm_password' => 'labbench26']);
        $sentTo = $b->location;
        $again  = $this->browser()->login('student@lers.test', 'labbench26');
        $this->check('IT-08', 'Changing the temporary password', 'current "Lers@2026", new "labbench26", confirmed',
            ['Sent to /dashboard', 'must_reset_password 0', 'new password signs in'],
            ["Sent to $sentTo", 'must_reset_password ' . TestApp::value('SELECT must_reset_password FROM users WHERE user_id = 4'),
             $again->location === '/dashboard' ? 'new password signs in' : 'new password refused']);
    }

    #[TestDox('IT-09 A Student creates their own account')]
    public function testSignup(): void
    {
        $b = $this->browser();
        $b->get('/signup');
        $b->post('/signup', ['full_name' => 'Nimal Perera', 'email' => 'Nimal@LERS.test', 'role' => 'STUDENT', 'faculty_id' => 1, 'year_of_study' => 1,
                             'password' => 'labbench26', 'password_confirm' => 'labbench26']);
        $sentTo = $b->location;
        $row = TestApp::db()->query("SELECT r.role_name, u.must_reset_password FROM users u JOIN roles r USING (role_id)
                                      WHERE u.email = 'nimal@lers.test'")->fetch();
        $this->check('IT-09', 'A Student creates their own account', 'name "Nimal Perera", email "Nimal@LERS.test", role STUDENT, password "labbench26"',
            ['Sent to /login', 'Account created. You can sign in now.', 'saved as nimal@lers.test, STUDENT, must_reset_password 0'],
            ["Sent to $sentTo", $b->follow()->message('Account created. You can sign in now.'),
             $row ? "saved as nimal@lers.test, {$row['role_name']}, must_reset_password {$row['must_reset_password']}" : 'not saved']);
    }

    #[TestDox('IT-10 Sign-up as Administrator through an edited form')]
    public function testSignupAsAdmin(): void
    {
        $b = $this->browser();
        $b->get('/signup');
        $b->post('/signup', ['full_name' => 'Mallory', 'email' => 'mallory@lers.test', 'role' => 'ADMIN',
                             'password' => 'labbench26', 'password_confirm' => 'labbench26']);
        $this->check('IT-10', 'Sign-up as Administrator through an edited form', 'role "ADMIN" (option added in the browser)',
            ['Choose Researcher or Student.', '6 accounts'],
            [$b->message('Choose Researcher or Student.'), TestApp::value('SELECT COUNT(*) FROM users') . ' accounts']);
    }

    #[TestDox('IT-11 Sign-up with an email that is taken, in capitals')]
    public function testSignupTakenEmail(): void
    {
        $b = $this->browser();
        $b->get('/signup');
        $b->post('/signup', ['full_name' => 'Second Student', 'email' => 'STUDENT@LERS.TEST', 'role' => 'STUDENT', 'faculty_id' => 1, 'year_of_study' => 1,
                             'password' => 'labbench26', 'password_confirm' => 'labbench26']);
        $msg = 'An account with this email already exists.';
        $this->check('IT-11', 'Sign-up with an email that is taken, in capitals', 'email "STUDENT@LERS.TEST" (student@lers.test exists)',
            [$msg, '6 accounts'], [$b->message($msg), TestApp::value('SELECT COUNT(*) FROM users') . ' accounts']);
    }

    #[TestDox('IT-12 A Student cannot open the equipment admin page')]
    public function testStudentForbidden(): void
    {
        $b = $this->browser()->login('student@lers.test');
        $b->get('/admin/equipment');
        $this->check('IT-12', 'A Student cannot open the equipment admin page', 'student signs in, opens /admin/equipment',
            'HTTP 403', "HTTP {$b->status}");
    }
}
