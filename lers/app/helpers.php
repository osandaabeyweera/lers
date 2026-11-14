<?php
// Small helper functions used everywhere (controllers and views).
declare(strict_types=1);

/** Escape text before printing it in HTML, so user input can't inject scripts (XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** The folder the site runs from: "" for http://lers.localhost, "/lers/public" for http://localhost/lers/public */
function base_path(): string
{
    return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
}

/** Build a link, e.g. url('/login') */
function url(string $path = '/'): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** The current page path without the base folder, e.g. "/dashboard" */
function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    return '/' . trim($path, '/');
}

/** Send the browser to another page and stop. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Coloured status pill for a reservation status (styles from the Chapter 02 lers.css). */
function reservation_badge(string $status): string
{
    [$class, $icon] = [
        'HELD'             => ['status-held',      'bi-clock-history'],
        'PENDING_APPROVAL' => ['status-pending',   'bi-hourglass-split'],
        'CONFIRMED'        => ['status-confirmed', 'bi-check-circle-fill'],
        'IN_USE'           => ['status-in-use',    'bi-play-circle-fill'],
        'COMPLETED'        => ['status-completed', 'bi-check2-all'],
        'NO_SHOW'          => ['status-no-show',   'bi-person-x-fill'],
        'REJECTED'         => ['status-rejected',  'bi-x-circle-fill'],
        'EXPIRED'          => ['status-cancelled', 'bi-clock'],
        'CANCELLED'        => ['status-cancelled', 'bi-slash-circle'],
    ][$status] ?? ['status-completed', 'bi-question-circle'];

    $label = strtolower(str_replace('_', ' ', $status));
    return '<span class="status ' . $class . '"><i class="bi ' . $icon . '" aria-hidden="true"></i>' . e($label) . '</span>';
}

/** Show the "Page not found" page and stop (e.g. an id that doesn't exist). */
function not_found(): never
{
    http_response_code(404);
    \App\Core\View::render('errors/404', ['title' => 'Page not found']);
    exit;
}

/** Store a one-time message to show on the next page (e.g. "Account created"). */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Read and clear the one-time messages. */
function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}
