<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Autentificarea este blocată temporar după prea multe încercări eșuate.
 */
final class TooManyLoginAttemptsException extends AppException
{
    public function statusCode(): int
    {
        return 429;
    }

    protected function defaultMessage(): string
    {
        // 15 = AuthService::LOCKOUT_MINUTES, scris aici ca text: excepțiile nu depind de servicii.
        return 'Prea multe încercări eșuate. Încearcă din nou peste 15 minute.';
    }
}
