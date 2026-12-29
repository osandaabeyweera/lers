<?php
declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Integration\Support\TestApp;

/**
 * API tests (Chapter 08): requests sent straight to an address, the way Postman or curl would,
 * including ones the pages never send. Each checks the HTTP status and that no data changed.
 */
final class ApiTest extends IntegrationTestCase
{
    private static function booking(array $change = []): array
    {
        return $change + ['equipment_id' => 1, 'date' => self::day(1), 'start' => '10:00', 'end' => '11:00', 'purpose' => 'API test'];
    }

    private static function saved(): string
    {
        return TestApp::value("SELECT COUNT(*) FROM reservations WHERE purpose = 'API test'") . ' saved';
    }

    #[TestDox('IT-31 Booking sent without signing in')]
    public function testSignedOut(): void
    {
        $b = $this->browser();
        $b->get('/login');   // gives the client a valid CSRF token, but no signed-in user
        $b->post('/reservations', self::booking());
        $this->check('IT-31', 'Booking sent without signing in', 'POST /reservations, signed out',
            ['HTTP 302 to /login', '0 saved'], ["HTTP {$b->status} to {$b->location}", self::saved()]);
    }

    #[TestDox('IT-32 Booking sent by an Administrator')]
    public function testWrongRole(): void
    {
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/dashboard');
        $b->post('/reservations', self::booking());
        $this->check('IT-32', 'Booking sent by an Administrator', 'POST /reservations as admin',
            ['HTTP 403', '0 saved'], ["HTTP {$b->status}", self::saved()]);
    }

    #[TestDox('IT-33 Booking with every field missing')]
    public function testEmptyBody(): void
    {
        $b = $this->browser()->login('researcher@lers.test');
        $b->get('/reservations/new');
        $b->post('/reservations');
        $this->check('IT-33', 'Booking with every field missing', 'POST /reservations with only the token',
            ['HTTP 422', '4 messages'], ["HTTP {$b->status}", count($b->messages()) . ' messages']);
    }

    #[TestDox('IT-34 Booking for equipment that does not exist')]
    public function testUnknownEquipment(): void
    {
        $b = $this->browser()->login('researcher@lers.test');
        $b->get('/reservations/new');
        $b->post('/reservations', self::booking(['equipment_id' => 999]));
        $msg = 'That equipment does not exist.';
        $this->check('IT-34', 'Booking for equipment that does not exist', 'equipment_id 999',
            ['HTTP 422', $msg, '0 saved'], ["HTTP {$b->status}", $b->message($msg), self::saved()]);
    }

    #[TestDox('IT-35 Cancel address opened as a link')]
    public function testCancelByGet(): void
    {
        $b = $this->browser()->login('student@lers.test');
        $b->get('/reservations/1/cancel');
        $this->check('IT-35', 'Cancel address opened as a link', 'GET /reservations/1/cancel as its owner',
            ['HTTP 404', 'status stays PENDING_APPROVAL'],
            ["HTTP {$b->status}", 'status stays ' . TestApp::value('SELECT status FROM reservations WHERE reservation_id = 1')]);
    }

    #[TestDox('IT-36 Opening someone else\'s booking')]
    public function testOthersBooking(): void
    {
        $b = $this->browser()->login('student@lers.test');
        $b->get('/reservations/3/edit');
        $this->check('IT-36', 'Opening someone else\'s booking', 'GET /reservations/3/edit as student (it is the researcher\'s)',
            'HTTP 404', "HTTP {$b->status}");
    }

    #[TestDox('IT-37 Approving the same request twice')]
    public function testApproveTwice(): void
    {
        $b = $this->browser()->login('admin@lers.test');
        $b->get('/admin/approvals');
        $b->post('/admin/approvals/1/approve');
        $b->follow();
        $b->post('/admin/approvals/1/approve');
        $msg = 'This request is no longer pending. It may have been cancelled or already decided.';
        $this->check('IT-37', 'Approving the same request twice', 'POST /admin/approvals/1/approve, two times',
            [$msg, 'status stays CONFIRMED'],
            [$b->follow()->message($msg), 'status stays ' . TestApp::value('SELECT status FROM reservations WHERE reservation_id = 1')]);
    }
}
