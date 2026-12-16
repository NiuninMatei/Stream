<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Rambursarea cerută nu respectă regulile: termenul a trecut sau jocul a fost descărcat.
 */
final class RefundNotAllowedException extends AppException
{
    public function statusCode(): int
    {
        return 409;
    }

    protected function defaultMessage(): string
    {
        return 'Rambursarea nu mai este posibilă: au trecut 14 zile de la cumpărare sau jocul a fost descărcat.';
    }
}
