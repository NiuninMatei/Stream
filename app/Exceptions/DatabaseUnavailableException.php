<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Serverul MySQL nu poate fi contactat (de exemplu, modulul MySQL din XAMPP este oprit).
 */
final class DatabaseUnavailableException extends AppException
{
    public function statusCode(): int
    {
        return 503;
    }

    protected function defaultMessage(): string
    {
        return 'Baza de date nu este disponibilă momentan.';
    }
}
