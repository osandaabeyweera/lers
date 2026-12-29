<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Logger;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\LersTestCase;

/** Format of one line in the event log (NFR-20). */
final class LoggerTest extends LersTestCase
{
    #[TestDox('UT-75 Log line, also with a line break in the text')]
    public function testLine(): void
    {
        $time = strtotime('2030-01-15 10:00:00');
        $this->check('UT-75', 'Log line, also with a line break in the text', 'approval of reservation 12 by user 1; error text "a\r\n[fake] LOGIN"',
            ['[2030-01-15 10:00:00] REQUEST_APPROVED user=1 record=reservation:12', '[2030-01-15 10:00:00] ERROR user=- record=- a [fake] LOGIN'],
            [Logger::line($time, 'REQUEST_APPROVED', 1, 'reservation:12', ''), Logger::line($time, 'ERROR', null, null, "a\r\n[fake] LOGIN")]);
    }
}
