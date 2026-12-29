<?php
// =====================================================================
// Front controller: EVERY request comes through this file.
// 1. load config and helpers   2. start the session
// 3. find the route for the URL   4. call the controller method
// =====================================================================
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Router;
use App\Core\View;

define('APP_ROOT', dirname(__DIR__));

// When running with PHP's built-in test server, let it serve CSS/JS files directly.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

require APP_ROOT . '/config/config.php';
require APP_ROOT . '/app/helpers.php';

// Autoloader: "App\Core\Router" → app/Core/Router.php
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

// Session security (Chapter 03, section 3.5)
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

try {
    Auth::enforceIdleTimeout();
    Auth::refresh();

    $router = new Router();
    require APP_ROOT . '/app/routes.php';
    $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (Throwable $e) {
    Logger::error($e);
    http_response_code(500);
    View::render('errors/500', [
        'title'  => 'Something went wrong',
        'detail' => APP_DEBUG ? $e->getMessage() : null,
    ]);
}
