<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** The two lookup lists that forms offer. Both are [id => name], in alphabetical order. */
final class Lookup
{
    public static function categories(): array
    {
        return Database::get()->query('SELECT category_id, name FROM equipment_categories ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function faculties(): array
    {
        return Database::get()->query('SELECT faculty_id, name FROM faculties ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
