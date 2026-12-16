<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\RefundPolicy;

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
        return sprintf(
            'Rambursarea nu mai este posibilă: au trecut %d zile de la cumpărare sau jocul a fost descărcat.',
            RefundPolicy::REFUND_WINDOW_DAYS,
        );
    }
}
