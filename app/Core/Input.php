<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Refuses a request whose values are not ordinary text, before any controller runs.
 * Browsers never send these from our forms; a script or an edited request can. Without this
 * check they reached MySQL or DateTime and became an error 500.
 */
final class Input
{
    /** Groups of checkboxes: the only form fields that may be sent as a list. App\Validation reads them with ids(). */
    private const LIST_FIELDS = ['scope' => 1, 'owns' => 1, 'equipment' => 1];

    public static function verify(): void
    {
        if (!self::isText(array_diff_key($_POST, self::LIST_FIELDS), false)
            || !self::isText(array_intersect_key($_POST, self::LIST_FIELDS), true)
            || !self::isText($_GET, true)) {
            http_response_code(400);
            View::render('errors/400', ['title' => 'Request not understood']);
            exit;
        }
    }

    /** Every value is valid UTF-8 without null bytes. Lists (name[]=…) are allowed only where a page uses them. */
    public static function isText(array $values, bool $allowLists): bool
    {
        foreach ($values as $value) {
            if (is_array($value)) {
                if (!$allowLists || !self::isText($value, true)) {
                    return false;
                }
            } elseif (!mb_check_encoding((string) $value, 'UTF-8') || str_contains((string) $value, "\0")) {
                return false;
            }
        }
        return true;
    }
}
