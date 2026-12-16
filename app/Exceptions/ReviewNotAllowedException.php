<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Utilizatorul vrea să recenzeze un joc pe care nu îl deține.
 */
final class ReviewNotAllowedException extends AppException
{
    public function statusCode(): int
    {
        return 403;
    }

    protected function defaultMessage(): string
    {
        return 'Poți scrie o recenzie doar pentru jocurile din biblioteca ta.';
    }
}
