<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Maps a URL to a controller method.
 * Routes can contain a number placeholder, e.g. '/admin/equipment/{id}/edit'.
 */
final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = request_path();

        foreach ($this->routes[$method] ?? [] as $pattern => [$class, $action]) {
            // turn '/admin/equipment/{id}/edit' into the regex '#^/admin/equipment/(\d+)/edit$#'
            $regex = '#^' . preg_replace('#\{\w+\}#', '(\d+)', $pattern) . '$#';
            if (preg_match($regex, $path, $matches)) {
                array_shift($matches);              // drop the full match, keep the {id} values
                if ($method === 'POST') {
                    Csrf::verify();                 // every form must carry the CSRF token
                }
                (new $class())->$action(...array_map('intval', $matches));
                return;
            }
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
    }
}
