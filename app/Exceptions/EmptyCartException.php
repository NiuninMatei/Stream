<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Comanda nu poate fi finalizată cu un coș gol.
 */
final class EmptyCartException extends AppException
{
    public function statusCode(): int
    {
        return 409;
    }

    protected function defaultMessage(): string
    {
        return 'Coșul tău este gol.';
    }
}
