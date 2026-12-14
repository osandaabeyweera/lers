<?php
declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Runner\Version;

/**
 * Collects every case passed to LersTestCase::check() and, when the run ends,
 * writes them to tests/results/test-cases.md. The table in the portfolio is
 * copied from this file, so the results are the run's own, not typed by hand.
 */
final class TestReport
{
    /** @var array<string, array{title: string, input: string, expected: string, actual: string, pass: bool}> */
    private static array $cases = [];

    public static function record(string $id, string $title, string $input, mixed $expected, mixed $actual, bool $pass): void
    {
        self::$cases[$id] = [
            'title'    => $title,
            'input'    => $input,
            'expected' => self::show($expected),
            'actual'   => self::show($actual),
            'pass'     => $pass,
        ];
    }

    /** Turn a value into the text shown in the table. Arrays are listed as "key: value; key: value". */
    public static function show(mixed $value): string
    {
        if ($value === [] ) {
            return 'No errors';
        }
        if (is_array($value)) {
            $parts = [];
            foreach ($value as $k => $v) {
                $parts[] = (is_int($k) ? '' : $k . ': ') . self::show($v);
            }
            return implode('; ', $parts);
        }
        return match (true) {
            $value === null  => 'null',
            is_bool($value)  => $value ? 'true' : 'false',
            is_string($value) => $value,
            default          => var_export($value, true),
        };
    }

    public static function write(): void
    {
        if (self::$cases === []) {
            return;
        }
        ksort(self::$cases, SORT_NATURAL);
        $passed = count(array_filter(self::$cases, fn ($c) => $c['pass']));
        $total  = count(self::$cases);

        $out  = "# LERS test cases\n\n";
        $out .= "Written by the last test run (`php tools/phpunit.phar`). Run the tests again rather than editing this file.\n";
        $out .= "A run of only some tests lists only those.\n\n";
        $out .= '- Run: ' . date('D j M Y, H:i') . ' (' . APP_TIMEZONE . ")\n";
        $out .= '- PHP ' . PHP_VERSION . ', PHPUnit ' . Version::id() . "\n";
        $out .= "- $total cases: $passed passed, " . ($total - $passed) . " failed\n";

        foreach (['UT' => 'Unit tests', 'IT' => 'Integration tests'] as $prefix => $heading) {
            $rows = array_filter(self::$cases, fn ($k) => str_starts_with($k, $prefix), ARRAY_FILTER_USE_KEY);
            if ($rows === []) {
                continue;
            }
            $out .= "\n## $heading\n\n| ID | Test case | Input | Expected result | Actual result | Result |\n|---|---|---|---|---|---|\n";
            foreach ($rows as $id => $c) {
                $cells = array_map(fn ($t) => str_replace(['|', "\n"], ['\\|', ' '], $t),
                    [$id, $c['title'], $c['input'], $c['expected'], $c['actual'], $c['pass'] ? 'Pass' : 'Fail']);
                $out .= '| ' . implode(' | ', $cells) . " |\n";
            }
        }

        @mkdir(APP_ROOT . '/tests/results', 0777, true);
        file_put_contents(APP_ROOT . '/tests/results/test-cases.md', $out);
        // Machine-readable copy, used to build the tables in the portfolio chapter.
        file_put_contents(APP_ROOT . '/tests/results/test-cases.json',
            json_encode(['run' => date('c'), 'php' => PHP_VERSION, 'phpunit' => Version::id(), 'cases' => self::$cases],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
