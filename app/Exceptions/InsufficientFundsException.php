<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Soldul portofelului nu acoperă totalul comenzii.
 */
final class InsufficientFundsException extends AppException
{
    public function statusCode(): int
    {
        return 409;
    }

    protected function defaultMessage(): string
    {
        return 'Fonduri insuficiente în portofel. Adaugă fonduri pentru a finaliza comanda.';
    }
}
