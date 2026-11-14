<?php
declare(strict_types=1);

namespace App\Core;

/**
 * CSRF protection: every form carries a secret token that only our pages know,
 * so another website can't submit forms on a signed-in user's behalf (NFR-03).
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /** Hidden input to put inside every <form method="post">. */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::token() . '">';
    }

    public static function verify(): void
    {
        $sent = $_POST['_csrf'] ?? '';
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) {
            http_response_code(419);
            flash('danger', 'Your form expired. Please try again.');
            redirect(request_path());
        }
    }
}
