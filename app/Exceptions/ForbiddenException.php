<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Utilizatorul autentificat nu are dreptul să facă operația cerută.
 */
final class ForbiddenException extends AppException
{
    public function statusCode(): int
    {
        return 403;
    }

    protected function defaultMessage(): string
    {
        return 'Nu ai permisiunea să accesezi această pagină.';
    }
}
