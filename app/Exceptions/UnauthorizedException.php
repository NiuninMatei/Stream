<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Operația cere un utilizator autentificat; ErrorHandler redirecționează
 * la pagina de autentificare.
 */
final class UnauthorizedException extends AppException
{
    public function statusCode(): int
    {
        return 401;
    }

    protected function defaultMessage(): string
    {
        return 'Trebuie să te autentifici pentru a continua.';
    }
}
