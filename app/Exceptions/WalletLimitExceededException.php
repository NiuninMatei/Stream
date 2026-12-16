<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Depunerea ar duce soldul portofelului peste plafonul permis.
 */
final class WalletLimitExceededException extends AppException
{
    public function statusCode(): int
    {
        return 409;
    }

    protected function defaultMessage(): string
    {
        return 'Soldul portofelului nu poate depăși 5.000,00 lei.';
    }
}
