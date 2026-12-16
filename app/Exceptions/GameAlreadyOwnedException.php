<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Jocul se află deja în biblioteca utilizatorului.
 */
final class GameAlreadyOwnedException extends AppException
{
    public function statusCode(): int
    {
        return 409;
    }

    protected function defaultMessage(): string
    {
        return 'Deții deja acest joc.';
    }
}
