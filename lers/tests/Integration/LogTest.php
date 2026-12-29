<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/** Event log (FR-40, NFR-18, NFR-20) and the status code of failed sign-ins and sign-ups. Admin = 1, Technician = 2, Researcher = 3, Student = 4. */
final class LogTest extends IntegrationTestCase
{
    private const FILE = APP_ROOT . '/logs/test.log';

    protected function setUp(): void
    {
        parent::setUp();
        file_put_contents(self::FILE, '');
    }

    /** The events written by this test, without the time, which only has to be there. */
    private static function events(string $type = ''): array
    {
        $events = [];
        foreach (file(self::FILE, FILE_IGNORE_NEW_LINES) as $line) {
            $text = preg_replace('/^\[\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\] /', '', $line, 1, $timed);
            if ($type === '' || str_starts_with($text, "$type ")) {
                $events[] = $timed ? $text : "no time: $line";
            }
        }
        return $events;
    }

    private function user(string $name): HttpClient
    {
        return $this->browser()->login("$name@lers.test")->get('/dashboard');
    }

    #[TestDox('IT-96 Successful and failed sign-ins are logged')]
    public function testLogins(): void
    {
        $b = $this->browser();
        $b->login('student@lers.test');
        $wrong   = $this->browser()->login('student@lers.test', 'Secret-typo-1')->status;
        $unknown = $this->browser()->login('Secret-typed-as-email', 'x')->status;
        TestApp::run('UPDATE users SET is_active = 0 WHERE user_id = 3');
        $this->browser()->login('researcher@lers.test');
        $this->check('IT-96', 'Successful and failed sign-ins are logged', 'correct password; wrong password; a password typed as the email; deactivated account',
            ['HTTP 422, HTTP 422', 'LOGIN user=4 record=-', 'LOGIN_FAILED user=4 record=- wrong password', 'LOGIN_FAILED user=- record=- unknown email',
             'LOGIN_FAILED user=3 record=- account deactivated', 'typed text not in the log'],
            ["HTTP $wrong, HTTP $unknown", ...self::events(), str_contains(file_get_contents(self::FILE), 'Secret') ? 'typed text in the log' : 'typed text not in the log']);
    }

    #[TestDox('IT-97 Locked account is logged')]
    public function testLocked(): void
    {
        TestApp::run('UPDATE users SET locked_until = NOW() + INTERVAL 10 MINUTE WHERE user_id = 4');
        $this->browser()->login('student@lers.test');
        $this->check('IT-97', 'Locked account is logged', 'student signs in while locked out', ['LOGIN_FAILED user=4 record=- account locked'], self::events());
    }

    #[TestDox('IT-98 Booking conflict is logged')]
    public function testConflict(): void
    {
        $day = self::day(1);
        TestApp::run("INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status) VALUES (3, 1, '$day 10:00', '$day 11:00', 'CONFIRMED')");
        $this->user('student')->post('/reservations', ['equipment_id' => 1, 'date' => $day, 'start' => '10:30', 'end' => '11:30', 'purpose' => '']);
        $this->check('IT-98', 'Booking conflict is logged', 'student books SP-01 10:30–11:30 over a 10:00–11:00 booking',
            ["BOOKING_CONFLICT user=4 record=equipment:1 $day 10:30:00 to $day 11:30:00"], self::events('BOOKING_CONFLICT'));
    }

    #[TestDox('IT-99 Approval decisions are logged')]
    public function testDecisions(): void
    {
        $day = self::day(3);
        TestApp::run("INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status) VALUES (4, 5, '$day 08:00', '$day 09:00', 'PENDING_APPROVAL')");
        $second = (int) TestApp::db()->lastInsertId();
        $b = $this->user('admin');
        $b->post('/admin/approvals/1/approve');
        $b->post("/admin/approvals/$second/reject", ['rejection_reason' => 'Please choose another day.']);
        $b->post('/admin/approvals/1/approve');   // already decided: nothing to log
        $this->check('IT-99', 'Approval decisions are logged', 'approve reservation 1, reject a second one, approve the first again',
            ['REQUEST_APPROVED user=1 record=reservation:1', 'REQUEST_REJECTED user=1 record=reservation:(second)'],
            str_replace("reservation:$second", 'reservation:(second)', self::events('REQUEST_APPROVED') + [1 => self::events('REQUEST_REJECTED')[0] ?? 'missing']));
    }

    #[TestDox('IT-100 Bookings cancelled by the system are logged')]
    public function testSystemCancellation(): void
    {
        $day = self::day(1);
        TestApp::run("INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status) VALUES (3, 1, '$day 10:00', '$day 11:00', 'CONFIRMED')");
        $id = (int) TestApp::db()->lastInsertId();
        $this->user('tech')->post('/tech/equipment-status/1/maintenance');
        $this->check('IT-100', 'Bookings cancelled by the system are logged', 'technician sets SP-01 to Maintenance; it has one upcoming booking',
            ['SYSTEM_CANCELLED user=2 record=reservation:(booking) Equipment under maintenance'],
            str_replace("reservation:$id", 'reservation:(booking)', self::events('SYSTEM_CANCELLED')));
    }

    #[TestDox('IT-101 Cancelling your own booking is not a system cancellation')]
    public function testOwnCancellation(): void
    {
        $this->user('student')->post('/reservations/1/cancel');
        $this->check('IT-101', 'Cancelling your own booking is not a system cancellation', 'student cancels reservation 1',
            ['CANCELLED', []], [TestApp::value('SELECT status FROM reservations WHERE reservation_id = 1'), self::events('SYSTEM_CANCELLED')]);
    }

    #[TestDox('IT-102 Application error is logged and the user sees a friendly page')]
    public function testError(): void
    {
        $b = $this->user('researcher');
        TestApp::db()->exec('RENAME TABLE usage_sessions TO usage_sessions_away');
        try {
            $b->get('/reservations?private=1');
        } finally {
            TestApp::db()->exec('RENAME TABLE usage_sessions_away TO usage_sessions');
        }
        $event = self::events('ERROR')[0] ?? 'no entry';
        $this->check('IT-102', 'Application error is logged and the user sees a friendly page', 'the usage_sessions table is missing while the researcher opens /reservations?private=1',
            ['HTTP 500', 'friendly page', 'ERROR user=3 record=- GET /reservations PDOException'],
            ["HTTP {$b->status}", str_contains($b->body, 'Something went wrong') ? 'friendly page' : 'other page', substr($event, 0, strlen('ERROR user=3 record=- GET /reservations PDOException'))]);
    }

    #[TestDox('IT-103 Refused sign-up answers with status 422')]
    public function testSignupStatus(): void
    {
        $b = $this->browser()->get('/signup');
        $b->post('/signup', ['full_name' => 'Second Student', 'email' => 'student@lers.test', 'role' => 'STUDENT', 'faculty_id' => 1, 'year_of_study' => 1, 'password' => 'Lers@2026', 'password_confirm' => 'Lers@2026']);
        $msg = 'An account with this email already exists.';
        $this->check('IT-103', 'Refused sign-up answers with status 422', 'email that is already used', ['HTTP 422', $msg], ["HTTP {$b->status}", $b->message($msg)]);
    }
}
