<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/** Writes errors to logs/app.log (NFR-18), so the user only sees a friendly message. */
final class Logger
{
    public static function error(Throwable $e): void
    {
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n",
            date('Y-m-d H:i:s'),
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        @file_put_contents(APP_ROOT . '/logs/app.log', $line, FILE_APPEND);
    }
}
