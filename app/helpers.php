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

/**
 * One "Actions ▾" button with a dropdown menu for a table row.
 * $items: ['label' => 'Edit', 'icon' => 'bi-pencil', 'attrs' => [...], 'danger' => false]
 *         'href' makes it a link; 'form' (a form's id) makes it submit that form;
 *         or the string 'divider' for a separator line (put it before red, destructive items).
 */
function action_menu(array $items, string $ariaLabel = 'Actions'): string
{
    $html = '<div class="dropdown lers-actions">'
          . '<button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button"'
          . ' data-bs-toggle="dropdown" aria-expanded="false" aria-label="' . e($ariaLabel) . '"'
          . " data-bs-popper-config='{\"strategy\":\"fixed\"}'>Actions</button>"   // "fixed" = not clipped by the table
          . '<ul class="dropdown-menu dropdown-menu-end">';

    foreach ($items as $item) {
        if ($item === 'divider') {
            $html .= '<li><hr class="dropdown-divider"></li>';
            continue;
        }
        $attrs = '';
        foreach ($item['attrs'] ?? [] as $name => $value) {
            $attrs .= ' ' . $name . '="' . e((string) $value) . '"';
        }
        $class = 'dropdown-item' . (!empty($item['danger']) ? ' text-danger' : '');
        $inner = '<i class="bi ' . $item['icon'] . '" aria-hidden="true"></i>' . e($item['label']);
        $html .= isset($item['href'])
            ? '<li><a class="' . $class . '" href="' . e($item['href']) . '"' . $attrs . '>' . $inner . '</a></li>'
            : '<li><button ' . (isset($item['form']) ? 'type="submit" form="' . e($item['form']) . '"' : 'type="button"') . ' class="' . $class . '"' . $attrs . '>' . $inner . '</button></li>';
    }
    return $html . '</ul></div>';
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

    $label = $status === 'COMPLETED' ? 'used' : strtolower(str_replace('_', ' ', $status));   // CR-05
    return '<span class="status ' . $class . '"><i class="bi ' . $icon . '" aria-hidden="true"></i>' . e($label) . '</span>';
}

/** The condition of equipment as text (FR-51); a session from before CR-05 has none. */
function condition_text(?string $condition): string
{
    return \App\Validation::CONDITIONS[$condition ?? ''] ?? 'Not recorded';
}

/** Minutes as text: 45 → "45 min", 60 → "1 h", 95 → "1 h 35 min" */
function duration_text(int $minutes): string
{
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return trim(($h ? "$h h" : '') . ($m || !$h ? " $m min" : ''));
}

/** Academic profile (FR-41): "Science · Year 3 · Biochemistry", with only the parts that are filled in. */
function profile_text(array $user): string
{
    return implode(' · ', array_filter([$user['faculty'], $user['year_of_study'] ? 'Year ' . $user['year_of_study'] : null, $user['specialization']]));
}

/** " 2 upcoming bookings were cancelled." to add to a message, or nothing when there were none. */
function cancelled_text(int $count): string
{
    return match ($count) {
        0       => '',
        1       => ' 1 upcoming booking was cancelled.',
        default => " $count upcoming bookings were cancelled.",
    };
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
