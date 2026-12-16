<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Tokenul CSRF al formularului lipsește sau nu corespunde celui din sesiune.
 */
final class CsrfTokenException extends AppException
{
    public function statusCode(): int
    {
        return 403;
    }

    protected function defaultMessage(): string
    {
        return 'Formularul a expirat sau nu este valid. Reîncarcă pagina și încearcă din nou.';
    }
}
