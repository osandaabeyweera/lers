<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * One shared PDO connection to MySQL (a "singleton").
 * Use it like: Database::get()->prepare('SELECT … WHERE id = ?')
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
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
}
