<?php
// Loaded once by PHPUnit before any test (phpunit.xml → bootstrap).
// Gives the tests the same constants and classes the app uses, without a web server.
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require APP_ROOT . '/config/config.php';
require APP_ROOT . '/app/helpers.php';

spl_autoload_register(function (string $class): void {
    $map = ['App\\' => APP_ROOT . '/app/', 'Tests\\' => APP_ROOT . '/tests/'];
    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    }
});

// After the last test, write tests/results/test-cases.md from the recorded cases.
register_shutdown_function([Tests\Support\TestReport::class, 'write']);
