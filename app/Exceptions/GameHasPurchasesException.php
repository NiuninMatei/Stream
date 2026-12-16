<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Jocul are achiziții, deci nu poate fi șters, ci doar retras din magazin.
 */
final class GameHasPurchasesException extends AppException
{
    public function statusCode(): int
    {
        return 409;
    }

    protected function defaultMessage(): string
    {
        return 'Jocul a fost cumpărat de utilizatori și nu poate fi șters. Retrage-l din magazin.';
    }
}
