<?php
declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase;

/**
 * Base class for every LERS test.
 *
 * check() compares the expected and the actual result STRICTLY (value and type,
 * assertSame) and records the case, so TestReport can write the table of
 * test cases (ID, input, expected, actual, Pass/Fail) after the run.
 */
abstract class LersTestCase extends TestCase
{
    protected function check(string $id, string $title, string $input, mixed $expected, mixed $actual): void
    {
        TestReport::record($id, $title, $input, $expected, $actual, $expected === $actual);
        $this->assertSame($expected, $actual, "$id $title");
    }
}
