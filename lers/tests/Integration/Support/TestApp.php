<?php
declare(strict_types=1);

namespace Tests\Integration\Support;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Runs the real application for the integration tests.
 *
 * - The database is a separate one, `lers_test`, built from database/schema.sql and
 *   database/seed.sql, and reset before EVERY test, so each test starts from the same data.
 *   The real `lers` database is never touched.
 * - The app is served by PHP's built-in web server on 127.0.0.1:8765, started once
 *   per run with LERS_DB_NAME=lers_test, and stopped when the run ends.
 */
final class TestApp
{
    public const DB   = 'lers_test';
    public const HOST = '127.0.0.1';
    public const PORT = 8765;

    private static mixed $server = null;
    private static ?PDO $pdo = null;

    /** The rows of schema.sql + seed.sql: table => rows. */
    private static ?array $seed = null;

    public static function baseUrl(): string
    {
        return 'http://' . self::HOST . ':' . self::PORT;
    }

    /** Connection to lers_test for the tests' own checks (what was saved?). */
    public static function db(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . self::DB . ';charset=utf8mb4',
                    DB_USER, DB_PASS,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,   // same as the app (App\Core\Database)
                    ]
                );
            } catch (PDOException $e) {
                throw new RuntimeException(
                    "Can't open the test database `" . self::DB . "` as " . DB_USER . ' (' . $e->getMessage() . ').'
                    . ' Run tests/setup-test-db.sql once as root, see tests/README.md.'
                );
            }
            self::$pdo->exec("SET time_zone = '+05:30'");
        }
        return self::$pdo;
    }

    /**
     * Put lers_test back to the data in seed.sql. The first call builds the tables from
     * schema.sql and seed.sql and remembers the rows. Later calls empty the tables and insert
     * those rows again, which is much faster than creating the tables before every test.
     * (New rows get higher ids than in a new database, so tests look ids up.)
     */
    public static function resetDatabase(): void
    {
        $pdo = self::db();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        if (self::$seed === null) {
            self::buildDatabase($pdo);
        }
        $pdo->beginTransaction();
        foreach (self::$seed as $table => $rows) {
            $pdo->exec("DELETE FROM `$table`");
            if ($rows !== []) {
                $columns = '`' . implode('`, `', array_keys($rows[0])) . '`';
                $one     = '(' . implode(', ', array_fill(0, count($rows[0]), '?')) . ')';
                $pdo->prepare("INSERT INTO `$table` ($columns) VALUES " . implode(', ', array_fill(0, count($rows), $one)))
                    ->execute(array_merge(...array_map('array_values', $rows)));
            }
        }
        $pdo->commit();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    /** Drop every table, load schema.sql + seed.sql, and remember the rows. */
    private static function buildDatabase(PDO $pdo): void
    {
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $pdo->exec("DROP TABLE `$table`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        foreach (['schema.sql', 'seed.sql'] as $file) {
            foreach (self::statements(APP_ROOT . '/database/' . $file) as $sql) {
                $pdo->exec($sql);
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        // Same password for the demo accounts, stored with bcrypt's lowest cost. The app checks it with
        // the same code, but each sign-in takes milliseconds instead of about 0.4 seconds. Accounts the
        // tests create through the app still get the app's normal hash.
        $pdo->prepare('UPDATE users SET password_hash = ?')
            ->execute([password_hash('Lers@2026', PASSWORD_BCRYPT, ['cost' => 4])]);

        self::$seed = [];
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            // generated columns (qualifications.active_key) can't be inserted
            $columns = array_column(array_filter($pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(),
                fn ($col) => !str_contains($col['Extra'], 'STORED GENERATED')), 'Field');
            self::$seed[$table] = $pdo->query('SELECT `' . implode('`, `', $columns) . "` FROM `$table`")->fetchAll();
        }
    }

    /**
     * Split an SQL script into statements, leaving out the lines that pick the
     * real database (DROP DATABASE / CREATE DATABASE / USE lers).
     */
    private static function statements(string $file): array
    {
        $lines = [];
        foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
            $trim = ltrim($line);
            if (str_starts_with($trim, '--') || preg_match('/^(DROP DATABASE|CREATE DATABASE|USE)\b/i', $trim)) {
                continue;
            }
            $lines[] = preg_replace('/\s+--\s.*$/', '', $line);   // comment at the end of a line
        }
        return array_values(array_filter(array_map('trim', explode(";\n", implode("\n", $lines) . "\n"))));
    }

    /** Start the built-in web server once; it is stopped when PHPUnit exits. */
    public static function startServer(): void
    {
        if (self::$server !== null) {
            return;
        }
        $cmd = [PHP_BINARY, '-S', self::HOST . ':' . self::PORT, '-t', APP_ROOT . '/public', APP_ROOT . '/public/index.php'];
        $env = getenv() + ['LERS_DB_NAME' => self::DB];
        $env['LERS_DB_NAME'] = self::DB;
        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        self::$server = proc_open($cmd, [['pipe', 'r'], ['file', $null, 'w'], ['file', $null, 'w']], $pipes, APP_ROOT, $env);
        if (!is_resource(self::$server)) {
            throw new RuntimeException('Could not start the PHP built-in web server.');
        }

        // wait until it answers (up to 5 seconds)
        for ($i = 0; $i < 50; $i++) {
            $socket = @fsockopen(self::HOST, self::PORT, $errno, $errstr, 0.1);
            if ($socket) {
                fclose($socket);
                register_shutdown_function([self::class, 'stopServer']);
                return;
            }
            usleep(100_000);
        }
        throw new RuntimeException('The PHP built-in web server did not start on port ' . self::PORT . '.');
    }

    public static function stopServer(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        self::$server = null;
    }

    /** One value from the test database, e.g. TestApp::value('SELECT status FROM reservations WHERE reservation_id = ?', [1]) */
    public static function value(string $sql, array $params = []): mixed
    {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public static function run(string $sql, array $params = []): void
    {
        self::db()->prepare($sql)->execute($params);
    }
}
