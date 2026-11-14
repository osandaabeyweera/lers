<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Renders a page: first the view (the page body), then wraps it in a layout
 * (the shared navbar + sidebar, or the centred sign-in card).
 */
final class View
{
    public static function render(string $view, array $data = [], ?string $layout = null): void
    {
        $layout ??= Auth::check() ? 'app' : 'auth';

        extract($data, EXTR_SKIP);        // ['title' => 'x'] becomes $title inside the view
        ob_start();
        require APP_ROOT . '/app/Views/' . $view . '.php';
        $content = ob_get_clean();        // the page body, printed inside the layout

        require APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
    }
}
