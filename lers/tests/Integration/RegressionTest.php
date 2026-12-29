<?php
declare(strict_types=1);

namespace Tests\Integration;

use PDOException;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\TestApp;

/**
 * One test for each fault found in Chapter 08. Every test here failed before its fix,
 * and stays in the suite so the fault can't come back unnoticed.
 *
 * The two "same moment" tests use the test's own database connection as the second user:
 * it holds a lock, the app's request has to wait, and the test then finishes the other user's work.
 */
final class RegressionTest extends IntegrationTestCase
{
    #[TestDox('IT-38 Approving while a Researcher is booking the same time')]
    public function testApproveDuringBooking(): void
    {
        $admin = $this->browser()->login('admin@lers.test');
        $admin->get('/admin/approvals');

        // the Researcher's booking has locked FM-01 but is not saved yet
        $db = TestApp::db();
        $db->beginTransaction();
        $db->query('SELECT equipment_id FROM equipment WHERE equipment_id = 5 FOR UPDATE')->fetchAll();
        $finish = $admin->postInBackground('/admin/approvals/1/approve', [], $waiting);
        $db->exec("INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status)
                   SELECT 3, 5, start_time, end_time, 'CONFIRMED' FROM reservations WHERE reservation_id = 1");
        $db->commit();
        $finish();

        $msg = "A confirmed booking now overlaps this time, so it can't be approved. Reject it and ask the Student to request a different time.";
        $confirmed = TestApp::value("SELECT COUNT(*) FROM reservations a JOIN reservations b ON b.reservation_id = 1
                                      WHERE a.equipment_id = b.equipment_id AND a.status = 'CONFIRMED'
                                        AND a.start_time < b.end_time AND a.end_time > b.start_time");
        $this->check('IT-38', 'Approving while a Researcher is booking the same time', 'admin approves reservation 1 while the researcher\'s booking for that time is being saved',
            ['approval waited', $msg, '1 confirmed booking for that time'],
            [$waiting ? 'approval waited' : 'approval did not wait', $admin->follow()->message($msg), "$confirmed confirmed booking for that time"]);
    }

    #[TestDox('IT-39 Changing a booking while it is being approved')]
    public function testRescheduleDuringApproval(): void
    {
        $student = $this->browser()->login('student@lers.test');
        $student->get('/reservations/1/edit');

        // the approval takes its locks in the order decide() uses: equipment, then the reservation
        $db = TestApp::db();
        $db->beginTransaction();
        $db->query('SELECT equipment_id FROM equipment WHERE equipment_id = 5 FOR UPDATE')->fetchAll();
        $finish = $student->postInBackground('/reservations/1', ['date' => self::day(2), 'start' => '12:00', 'end' => '13:00', 'purpose' => 'Moved']);
        try {
            $db->query('SELECT status FROM reservations WHERE reservation_id = 1 FOR UPDATE')->fetchAll();
            $db->exec("UPDATE reservations SET status = 'CONFIRMED', decided_by = 1, decided_at = NOW() WHERE reservation_id = 1");
            $db->commit();
            $approval = 'approval saved';
        } catch (PDOException $e) {
            $db->rollBack();
            $approval = 'approval failed: MySQL error ' . $e->errorInfo[1];
        }
        $finish();

        $msg = 'Booking updated. The new time needs Administrator approval again.';
        $this->check('IT-39', 'Changing a booking while it is being approved', 'student moves reservation 1 while the admin\'s approval of it is being saved',
            ['approval saved', $msg], [$approval, $student->follow()->message($msg)]);
    }

    #[TestDox('IT-40 Approve button on a page that has expired')]
    public function testExpiredApprove(): void
    {
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/admin/approvals');
        $b->post('/admin/approvals/1/approve', ['_csrf' => 'expired']);
        $to  = $b->location;
        $msg = 'Your form expired. Please try again.';
        $b->follow();
        $this->check('IT-40', 'Approve button on a page that has expired', 'POST /admin/approvals/1/approve with an old token',
            ['Sent to /admin/approvals', 'HTTP 200', $msg, 'status PENDING_APPROVAL'],
            ["Sent to $to", "HTTP {$b->status}", $b->message($msg), 'status ' . TestApp::value('SELECT status FROM reservations WHERE reservation_id = 1')]);
    }

    #[TestDox('IT-41 Sign-out button on a page that has expired')]
    public function testExpiredSignOut(): void
    {
        $b = $this->browser()->login('student@lers.test');
        $b->get('/dashboard');
        $b->post('/logout', ['_csrf' => 'expired']);
        $first = $b->location;
        $b->follow();
        while ($b->location !== null) {   // "/" sends a signed-in user on to the dashboard
            $b->follow();
        }
        $msg = 'Your form expired. Please try again.';
        $this->check('IT-41', 'Sign-out button on a page that has expired', 'POST /logout with an old token',
            ['Sent to /', 'HTTP 200', $msg], ["Sent to $first", "HTTP {$b->status}", $b->message($msg)]);
    }

    #[TestDox('IT-42 Booking purpose that is not valid UTF-8')]
    public function testBadEncoding(): void
    {
        $this->checkRefused('IT-42', 'Booking purpose that is not valid UTF-8', 'purpose "9:00" + byte 0x96 + "10:00"', ['purpose' => "9:00\x9610:00"]);
    }

    #[TestDox('IT-43 Booking date with a hidden null byte')]
    public function testNullByte(): void
    {
        $this->checkRefused('IT-43', 'Booking date with a hidden null byte', 'date tomorrow + byte 0x00', ['date' => self::day(1) . "\0"]);
    }

    #[TestDox('IT-44 Booking purpose sent as a list')]
    public function testListInsteadOfText(): void
    {
        $this->checkRefused('IT-44', 'Booking purpose sent as a list', 'purpose[]=a', ['purpose' => ['a']]);
    }

    private function checkRefused(string $id, string $title, string $input, array $change): void
    {
        $b = $this->browser()->login('researcher@lers.test');
        $b->get('/reservations/new');
        $before = TestApp::value('SELECT COUNT(*) FROM reservations');
        $b->post('/reservations', $change + ['equipment_id' => 1, 'date' => self::day(1), 'start' => '10:00', 'end' => '11:00', 'purpose' => 'x']);
        $this->check($id, $title, $input, ['HTTP 400', '0 saved'],
            ["HTTP {$b->status}", (TestApp::value('SELECT COUNT(*) FROM reservations') - $before) . ' saved']);
    }
}
