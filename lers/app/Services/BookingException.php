<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** A booking rule was broken (overlap, not qualified, …). The message is safe to show the user. */
final class BookingException extends RuntimeException
{
}
