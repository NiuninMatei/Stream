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
        return 'Prea multe încercări eșuate. Încearcă din nou peste 15 minute.';
    }
}
