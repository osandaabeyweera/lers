<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

/**
 * One shared PDO connection to MySQL (a "singleton").
 * Use it like: Database::get()->prepare('SELECT … WHERE id = ?')
 */
final class Database
{
    private static ?PDO $pdo = null;

    /** @var callable[] see afterCommit() */
    private static array $afterCommit = [];

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            // The integration tests start the app with LERS_DB_NAME=lers_test, so they never touch the real `lers` data.
            $name = getenv('LERS_DB_NAME') ?: DB_NAME;
            $dsn  = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . $name . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors throw exceptions we can log
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as ['column' => value]
                PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements (NFR-02)
            ]);
            // Same clock as PHP (Chapter 03: the 4.5-hour time-zone bug)
            self::$pdo->exec("SET time_zone = '+05:30'");
        }
        return self::$pdo;
    }

    /** Run $work inside BEGIN … COMMIT; ROLLBACK if anything goes wrong. Returns what $work returns. */
    public static function transaction(callable $work): mixed
    {
        $pdo = self::get();
        $pdo->beginTransaction();
        try {
            $result = $work($pdo);
            $pdo->commit();
        } catch (Throwable $e) {
            self::$afterCommit = [];
            $pdo->rollBack();
            throw $e;
        }
        $actions = self::$afterCommit;
        self::$afterCommit = [];
        foreach ($actions as $action) {
            $action();
        }
        return $result;
    }

    /** Inside transaction(): run $action once the changes are saved, e.g. to log them. After a ROLLBACK it does not run. */
    public static function afterCommit(callable $action): void
    {
        self::$afterCommit[] = $action;
    }
}
