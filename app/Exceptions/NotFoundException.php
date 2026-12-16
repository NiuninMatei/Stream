<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Resursa cerută nu există sau nu este vizibilă pentru utilizatorul curent.
 */
final class NotFoundException extends AppException
{
    public function statusCode(): int
    {
        return 404;
    }

    protected function defaultMessage(): string
    {
        return 'Pagina căutată nu există.';
    }
}
