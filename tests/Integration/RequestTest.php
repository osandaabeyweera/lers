<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * Requests for equipment (FR-44 – FR-46, BR-13, BR-14, BR-16). In seed.sql K. Silva (user 5) waits for CF-01 (item 3),
 * and the Technician (user 2) owns every item except OS-01 (item 4).
 */
final class RequestTest extends IntegrationTestCase
{
    private const APPROVED = 'Request approved. The user can book this equipment while it is available.';
    private const DECIDED  = 'This request was already decided or cancelled.';

    private function student(string $email = 'student@lers.test'): HttpClient
    {
        return $this->browser()->login($email)->get('/qualifications');
    }

    private function technician(): HttpClient
    {
        return $this->browser()->login('tech@lers.test')->get('/dashboard');
    }

    /** A second Technician (user id returned) with every category, who owns the given items */
    private static function secondTechnician(array $owns): int
    {
        TestApp::run("INSERT INTO users (role_id, full_name, email, password_hash, must_reset_password) SELECT 2, 'R. Fernando', 'rfernando@lers.test', password_hash, FALSE FROM users WHERE user_id = 2");
        $id = (int) TestApp::db()->lastInsertId();
        TestApp::run('INSERT INTO technician_categories (user_id, category_id) SELECT ?, category_id FROM equipment_categories', [$id]);
        foreach ($owns as $item) {
            TestApp::run('INSERT INTO equipment_owners (equipment_id, user_id, assigned_by) VALUES (?, ?, 1)', [$item, $id]);
        }
        return $id;
    }

    private static function request(int $user, int $item): string
    {
        return TestApp::value('SELECT GROUP_CONCAT(status ORDER BY request_id) FROM qualification_requests WHERE user_id = ? AND equipment_id = ?', [$user, $item]) ?? 'none';
    }

    private static function requestId(int $user, int $item): int
    {
        return (int) TestApp::value('SELECT MAX(request_id) FROM qualification_requests WHERE user_id = ? AND equipment_id = ?', [$user, $item]);
    }

    private static function qualified(int $user, int $item): string
    {
        return TestApp::value('SELECT CONCAT(source, " by ", IFNULL(granted_by, "system")) FROM qualifications WHERE user_id = ? AND equipment_id = ? AND revoked_at IS NULL', [$user, $item]) ?: 'not qualified';
    }

    private static function shows(HttpClient $b, string $text): string
    {
        return (str_contains($b->body, $text) ? 'shows ' : 'does not show ') . $text;
    }

    #[TestDox('IT-111 A Student requests equipment and the owner approves')]
    public function testApprove(): void
    {
        $student = $this->student();
        $sent    = $student->post('/qualification-requests', ['equipment_id' => 3, 'reason' => 'Practical <b>report</b>'])->follow();
        $steps   = [$sent->message('Request sent. You will see the decision on this page.'), self::shows($sent, 'awaiting approval')];
        $tech    = $this->technician();
        $steps[] = self::shows($tech, 'Practical &lt;b&gt;report&lt;/b&gt;');
        $steps[] = self::shows($tech, 'Student · Science · Year 2');
        $steps[] = $tech->post('/qualification-requests/' . self::requestId(4, 3) . '/approve')->follow()->message(self::APPROVED);
        $steps[] = self::qualified(4, 3);
        $steps[] = self::shows($student->get('/qualifications'), 'approved request');
        $student->post('/reservations', ['equipment_id' => 3, 'date' => self::day(1), 'start' => '10:00', 'end' => '11:00', 'purpose' => '']);
        $steps[] = $student->status === 302 ? 'booking accepted' : 'booking refused';
        $this->check('IT-111', 'A Student requests equipment and the owner approves', 'student asks for CF-01; the technician approves on the dashboard; student books CF-01',
            ['Request sent. You will see the decision on this page.', 'shows awaiting approval', 'shows Practical &lt;b&gt;report&lt;/b&gt;', 'shows Student · Science · Year 2',
             self::APPROVED, 'REQUEST by 2', 'shows approved request', 'booking accepted'], $steps);
    }

    #[TestDox('IT-112 The owner rejects, and the user asks again')]
    public function testReject(): void
    {
        $path = '/qualification-requests/' . self::requestId(5, 3) . '/reject';
        $tech = $this->technician();
        $need = 'Enter a message of 5–255 characters. The user will see it.';
        $done = 'Request rejected. The user sees your reason.';
        $steps = [$tech->post($path, ['rejection_reason' => ' no '])->follow()->message($need), self::request(5, 3),
                  $tech->post($path, ['rejection_reason' => 'Training session required first'])->follow()->message($done), self::request(5, 3)];
        $silva   = $this->student('ksilva@lers.test');
        $steps[] = self::shows($silva, 'Training session required first');
        $silva->post('/qualification-requests', ['equipment_id' => 3, 'reason' => ''])->follow();
        $steps[] = self::request(5, 3);
        $steps[] = self::shows($silva, 'Training session required first');
        $this->check('IT-112', 'The owner rejects, and the user asks again', "K. Silva's CF-01 request: reason \"no\", then \"Training session required first\"; K. Silva sends a new request",
            [$need, 'PENDING', $done, 'REJECTED', 'shows Training session required first', 'REJECTED,PENDING', 'does not show Training session required first'], $steps);
    }

    #[TestDox('IT-113 Requests that are refused')]
    public function testRefused(): void
    {
        TestApp::run("UPDATE equipment SET status = 'RETIRED' WHERE equipment_id = 4");
        $silva = $this->student('ksilva@lers.test');
        $cases = [
            [3, '', 'You already asked for this equipment. The request is awaiting approval.'],
            [5, '', 'You are already qualified for this equipment.'],
            [4, '', 'Choose the equipment you want to use.'],
            [99, '', 'Choose the equipment you want to use.'],
            [1, str_repeat('r', 256), 'Keep the reason to 255 characters or fewer.'],
        ];
        $seen = [];
        foreach ($cases as [$item, $reason, $message]) {
            $b = $silva->post('/qualification-requests', ['equipment_id' => $item, 'reason' => $reason]);
            $seen[] = "HTTP {$b->status} " . $b->message($message);
        }
        $seen[] = TestApp::value('SELECT COUNT(*) FROM qualification_requests') . ' request';
        $this->check('IT-113', 'Requests that are refused', 'K. Silva asks for CF-01 (waiting), FM-01 (qualified), OS-01 (retired), item 99, and SP-01 with a 256-character reason',
            [...array_map(fn ($c) => "HTTP 422 {$c[2]}", $cases), '1 request'], $seen);
    }

    #[TestDox('IT-114 Only the sender can cancel a request')]
    public function testCancel(): void
    {
        $path  = '/qualification-requests/' . self::requestId(5, 3) . '/cancel';
        $no    = 'This request is not waiting any more.';
        $yes   = 'Request cancelled.';
        $other = $this->student()->post($path)->follow()->message($no);
        $after = self::request(5, 3);
        $silva = $this->student('ksilva@lers.test')->post($path)->follow();
        $this->check('IT-114', 'Only the sender can cancel a request', "Demo Student cancels K. Silva's request, then K. Silva does",
            [$no, 'PENDING', $yes, 'CANCELLED', 'does not show awaiting approval'],
            [$other, $after, $silva->message($yes), self::request(5, 3), self::shows($silva, 'awaiting approval')]);
    }

    #[TestDox('IT-115 A Technician who does not own the equipment')]
    public function testNotOwner(): void
    {
        self::secondTechnician([1]);
        $id   = self::requestId(5, 3);
        $msg  = 'Only a Technician who owns this equipment can decide the request.';
        $b    = $this->browser()->login('rfernando@lers.test')->get('/dashboard');
        $list = self::shows($b, 'K. Silva');
        $user = $this->student();
        $this->check('IT-115', 'A Technician who does not own the equipment', 'R. Fernando has every category but owns only SP-01, and tries to decide the CF-01 request; so does a student',
            ['does not show K. Silva', $msg, $msg, 'HTTP 403', 'PENDING', 'not qualified'],
            [$list, $b->post("/qualification-requests/$id/approve")->follow()->message($msg),
             $b->post("/qualification-requests/$id/reject", ['rejection_reason' => 'Not today'])->follow()->message($msg),
             'HTTP ' . $user->post("/qualification-requests/$id/approve")->status, self::request(5, 3), self::qualified(5, 3)]);
    }

    #[TestDox('IT-116 Two owners decide at the same moment: the first decision wins')]
    public function testTwoOwners(): void
    {
        $second = self::secondTechnician([3]);
        $id     = self::requestId(5, 3);
        $tech   = $this->technician();

        // R. Fernando's rejection holds the locks and is not saved yet
        $db = TestApp::db();
        $db->beginTransaction();
        $db->query('SELECT equipment_id FROM equipment WHERE equipment_id = 3 FOR UPDATE')->fetchAll();
        $finish = $tech->postInBackground("/qualification-requests/$id/approve", [], $waiting);
        $db->exec("UPDATE qualification_requests SET status = 'REJECTED', decided_by = $second, decided_at = NOW(), rejection_reason = 'Training first' WHERE request_id = $id");
        $db->commit();
        $finish();
        $this->check('IT-116', 'Two owners decide at the same moment: the first decision wins', "the technician approves while R. Fernando's rejection is being saved",
            ['approval waited', self::DECIDED, 'REJECTED', 'not qualified'],
            [$waiting ? 'approval waited' : 'approval did not wait', $tech->follow()->message(self::DECIDED), self::request(5, 3), self::qualified(5, 3)]);
    }

    #[TestDox('IT-117 Waiting requests end when they make no sense any more')]
    public function testSystemCancels(): void
    {
        $why = fn (): string => self::request(5, 3) . ': ' . TestApp::value('SELECT cancel_reason FROM qualification_requests WHERE user_id = 5 AND equipment_id = 3');
        $actions = [
            ['admin@lers.test', '/admin/equipment/3/retire', []],
            ['admin@lers.test', '/admin/users/5/deactivate', []],
            ['admin@lers.test', '/admin/users/5', ['full_name' => 'K. Silva', 'email' => 'ksilva@lers.test', 'role' => 'ADMIN']],
            ['tech@lers.test', '/tech/qualifications/grant', ['user_id' => 5, 'equipment_id' => 3]],
        ];
        $seen = [];
        foreach ($actions as [$email, $path, $fields]) {
            TestApp::resetDatabase();
            $this->browser()->login($email)->post($path, $fields);
            $seen[] = $why();
        }
        $this->check('IT-117', 'Waiting requests end when they make no sense any more', "K. Silva waits for CF-01: retire CF-01; deactivate K. Silva; make K. Silva an administrator; grant CF-01 directly",
            ['CANCELLED: Equipment retired', 'CANCELLED: Account deactivated', 'CANCELLED: Account role changed', 'CANCELLED: Qualification added by a Technician'], $seen);
    }
}
