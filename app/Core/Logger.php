<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Writes key events and errors to logs/app.log (FR-40, NFR-18, NFR-20), one line each:
 *   [2026-12-29 14:05:10] REQUEST_APPROVED user=1 record=reservation:12
 * Never pass a password, or text typed into the sign-in form: people sometimes type their password as the email.
 */
final class Logger
{
    /**
     * @param ?int    $userId  who caused the event, null when nobody is known
     * @param ?string $record  the affected record, e.g. "reservation:12"
     */
    public static function event(string $type, ?int $userId, ?string $record = null, string $detail = ''): void
    {
        // The integration tests set LERS_DB_NAME (see Database); their events don't belong in the real log.
        $file = getenv('LERS_DB_NAME') ? 'test.log' : 'app.log';
        @file_put_contents(APP_ROOT . '/logs/' . $file, self::line(time(), $type, $userId, $record, $detail) . "\n", FILE_APPEND | LOCK_EX);
    }

    /** An uncaught exception. The user only sees a friendly message. */
    public static function error(Throwable $e): void
    {
        $request = ($_SERVER['REQUEST_METHOD'] ?? '') . ' ' . (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');
        self::event('ERROR', Auth::id(), null,
            "$request " . $e::class . ": {$e->getMessage()} in {$e->getFile()}:{$e->getLine()}");
    }

    public static function line(int $time, string $type, ?int $userId, ?string $record, string $detail): string
    {
        $line = sprintf('[%s] %s user=%s record=%s %s', date('Y-m-d H:i:s', $time), $type, $userId ?? '-', $record ?? '-', $detail);
        // a line break inside a message could be used to fake a second entry
        return rtrim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $line));
    }
}
