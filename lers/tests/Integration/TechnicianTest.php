<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\HttpClient;
use Tests\Integration\Support\TestApp;

/**
 * Technician tools: qualifications (FR-13, FR-14, FR-16, UC-04) and equipment status (FR-15, BR-09).
 * Seed data: CF-01 = 3 (the Student, user 4, is not qualified), FM-01 = 5, OS-01 = 4 (Maintenance).
 * FM-01 has two pending requests (users 4 and 5) and one confirmed booking (user 3).
 */
final class TechnicianTest extends IntegrationTestCase
{
    private function technician(string $page = '/tech/qualifications'): HttpClient
    {
        return $this->browser()->login('tech@lers.test')->get($page);
    }

    private static function active(int $user, int $equipment): string
    {
        return TestApp::value('SELECT COUNT(*) FROM qualifications WHERE user_id = ? AND equipment_id = ? AND revoked_at IS NULL', [$user, $equipment]) . ' active';
    }

    private static function cancelled(string $reason): string
    {
        return TestApp::value("SELECT COUNT(*) FROM reservations WHERE status = 'CANCELLED' AND cancelled_by = 2 AND cancel_reason = ?", [$reason]) . ' cancelled';
    }

    private static function equipment(int $id): string
    {
        return (string) TestApp::value('SELECT status FROM equipment WHERE equipment_id = ?', [$id]);
    }

    private function book(HttpClient $b, int $equipment): string
    {
        $b->post('/reservations', ['equipment_id' => $equipment, 'date' => self::day(1), 'start' => '10:00', 'end' => '11:00', 'purpose' => '']);
        return $b->status === 302 ? 'booking accepted' : 'booking refused';
    }

    #[TestDox('IT-56 Technician grants a qualification')]
    public function testGrant(): void
    {
        $student = $this->browser()->login('student@lers.test')->get('/dashboard');
        $steps   = [$this->book($student, 3)];
        $msg     = 'Qualification granted. The user can book this equipment while it is available.';
        $steps[] = $this->technician()->post('/tech/qualifications/grant', ['user_id' => 4, 'equipment_id' => 3])->follow()->message($msg);
        $steps[] = 'granted by ' . TestApp::value('SELECT granted_by FROM qualifications WHERE user_id = 4 AND equipment_id = 3');
        $steps[] = $this->book($student, 3);
        $this->check('IT-56', 'Technician grants a qualification', 'student books CF-01; technician grants CF-01; student books again',
            ['booking refused', $msg, 'granted by 2', 'booking accepted'], $steps);
    }

    #[TestDox('IT-57 Technician grants a qualification the user already has')]
    public function testGrantTwice(): void
    {
        $msg = 'This user is already qualified for this equipment.';
        $b   = $this->technician()->post('/tech/qualifications/grant', ['user_id' => 4, 'equipment_id' => 5])->follow();
        $this->check('IT-57', 'Technician grants a qualification the user already has', 'student already has FM-01',
            [$msg, '1 active'], [$b->message($msg), self::active(4, 5)]);
    }

    #[TestDox('IT-58 Technician revokes a qualification with an upcoming booking')]
    public function testRevoke(): void
    {
        $msg = 'Qualification revoked. 1 upcoming booking was cancelled.';
        $b   = $this->technician()->post('/tech/qualifications/revoke', ['user_id' => 4, 'equipment_id' => 5])->follow();
        $student = $this->browser()->login('student@lers.test')->get('/dashboard');
        $this->check('IT-58', 'Technician revokes a qualification with an upcoming booking', 'student has FM-01 and one pending FM-01 request; two other users also have FM-01 bookings',
            [$msg, '0 active', '1 cancelled', 'student sees the reason', 'booking refused'],
            [$b->message($msg), self::active(4, 5), self::cancelled('Qualification revoked'),
             str_contains($student->body, 'Qualification revoked') ? 'student sees the reason' : 'reason not shown', $this->book($student, 5)]);
    }

    #[TestDox('IT-59 Revoked qualification is kept and can be granted again')]
    public function testHistory(): void
    {
        $b  = $this->technician();
        $qualification = ['user_id' => 4, 'equipment_id' => 1];
        $b->post('/tech/qualifications/revoke', $qualification)->follow();
        $b->post('/tech/qualifications/grant', $qualification)->follow();
        $rows = TestApp::value('SELECT COUNT(*) FROM qualifications WHERE user_id = 4 AND equipment_id = 1');
        $this->check('IT-59', 'Revoked qualification is kept and can be granted again', "revoke the student's SP-01, then grant it again",
            ['2 rows', '1 active', 'history shown'],
            ["$rows rows", self::active(4, 1), str_contains($b->body, 'Revoked qualifications') ? 'history shown' : 'no history']);
    }

    #[TestDox('IT-60 Qualification for a user or equipment that is not allowed')]
    public function testInvalidTargets(): void
    {
        TestApp::run("UPDATE equipment SET status = 'RETIRED' WHERE equipment_id = 3");
        $b    = $this->technician();
        $user = 'Choose an active Researcher or Student.';
        $item = 'This equipment is not in use any more, so nobody can be qualified for it.';
        $none = 'This user is not qualified for this equipment, so there is nothing to revoke.';
        $this->check('IT-60', 'Qualification for a user or equipment that is not allowed', 'grant to the administrator; grant retired CF-01; revoke one the user does not have',
            [$user, $item, $none, '0 active', '0 active'],
            [$b->post('/tech/qualifications/grant', ['user_id' => 1, 'equipment_id' => 1])->follow()->message($user),
             $b->post('/tech/qualifications/grant', ['user_id' => 4, 'equipment_id' => 3])->follow()->message($item),
             $b->post('/tech/qualifications/revoke', ['user_id' => 4, 'equipment_id' => 3])->follow()->message($none),
             self::active(1, 1), self::active(4, 3)]);
    }

    #[TestDox('IT-61 Technician sets equipment to maintenance')]
    public function testMaintenance(): void
    {
        $msg = 'FM-01 is now under maintenance. 3 upcoming bookings were cancelled.';
        $b   = $this->technician('/tech/equipment-status')->post('/tech/equipment-status/5/maintenance', ['reason' => 'PLANNED'])->follow();
        $this->check('IT-61', 'Technician sets equipment to maintenance', 'FM-01 has 2 pending requests and 1 confirmed booking; CF-01 has 1 pending request',
            [$msg, 'MAINTENANCE', '3 cancelled', 'CF-01 request PENDING_APPROVAL'],
            [$b->message($msg), self::equipment(5), self::cancelled('Equipment under maintenance'),
             'CF-01 request ' . TestApp::value('SELECT status FROM reservations WHERE equipment_id = 3')]);
    }

    #[TestDox('IT-62 Technician sets equipment back to available')]
    public function testAvailable(): void
    {
        TestApp::run('INSERT INTO qualifications (user_id, equipment_id, granted_by) VALUES (3, 4, 2)');
        $user  = $this->browser()->login('researcher@lers.test')->get('/dashboard');
        $steps = [$this->book($user, 4)];
        $msg   = 'OS-01 is available for booking again.';
        $steps[] = $this->technician('/tech/equipment-status')->post('/tech/equipment-status/4/available')->follow()->message($msg);
        $steps[] = $this->book($user, 4);
        $this->check('IT-62', 'Technician sets equipment back to available', 'researcher books OS-01 (maintenance); technician makes it available; researcher books again',
            ['booking refused', $msg, 'booking accepted'], $steps);
    }

    #[TestDox('IT-63 Maintenance while one user is working and another has not collected yet')]
    public function testMaintenanceDuringUse(): void
    {
        $add = function (int $user, int $from, int $to, string $status): int {
            TestApp::run('INSERT INTO reservations (user_id, equipment_id, start_time, end_time, status)
                          VALUES (?, 1, NOW() + INTERVAL ? MINUTE, NOW() + INTERVAL ? MINUTE, ?)', [$user, $from, $to, $status]);
            return (int) TestApp::db()->lastInsertId();
        };
        $inUse = $add(3, -60, -5, 'IN_USE');
        TestApp::run('INSERT INTO usage_sessions (reservation_id, check_in_at) VALUES (?, NOW() - INTERVAL 1 HOUR)', [$inUse]);
        $justStarted = $add(4, -30, 30, 'CONFIRMED');
        $missed      = $add(4, -120, -60, 'CONFIRMED');
        $this->technician('/tech/equipment-status')->post('/tech/equipment-status/1/maintenance', ['reason' => 'PLANNED']);
        $status = fn (int $id) => TestApp::value('SELECT status FROM reservations WHERE reservation_id = ?', [$id]);
        $this->check('IT-63', 'Maintenance while one user is working and another has not collected yet',
            'one booking in use, one started 30 minutes ago and not collected, one missed an hour ago',
            ['IN_USE', 'CANCELLED', 'NO_SHOW'], [$status($inUse), $status($justStarted), $status($missed)]);
    }

    #[TestDox('IT-64 Technician tries to change retired equipment')]
    public function testRetired(): void
    {
        TestApp::run("UPDATE equipment SET status = 'RETIRED' WHERE equipment_id = 1");
        $msg = 'This equipment is retired, so its status can no longer be changed.';
        $b   = $this->technician('/tech/equipment-status')->post('/tech/equipment-status/1/available')->follow();
        $this->check('IT-64', 'Technician tries to change retired equipment', 'SP-01 is retired; technician sends "available"',
            [$msg, 'RETIRED'], [$b->message($msg), self::equipment(1)]);
    }

    #[TestDox('IT-65 Other roles send Technician requests')]
    public function testWrongRole(): void
    {
        $seen = [];
        foreach (['admin@lers.test', 'student@lers.test'] as $email) {
            $b = $this->browser()->login($email)->get('/dashboard');
            foreach (['/tech/qualifications/grant', '/tech/qualifications/revoke', '/tech/equipment-status/1/maintenance', '/tech/equipment-status/4/available'] as $path) {
                $seen[] = $b->post($path, ['user_id' => 4, 'equipment_id' => 3])->status;
            }
        }
        $this->check('IT-65', 'Other roles send Technician requests', 'administrator and student each send all four',
            ['HTTP 403', '0 active', 'AVAILABLE', 'MAINTENANCE'],
            ['HTTP ' . implode('/', array_unique($seen)), self::active(4, 3), self::equipment(1), self::equipment(4)]);
    }
}
