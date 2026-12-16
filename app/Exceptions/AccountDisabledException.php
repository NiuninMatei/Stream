<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Contul există, dar a fost dezactivat de un administrator.
 */
final class AccountDisabledException extends AppException
{
    public function statusCode(): int
    {
        return 403;
    }

    protected function defaultMessage(): string
    {
        return 'Contul tău a fost dezactivat. Contactează un administrator.';
    }
}
