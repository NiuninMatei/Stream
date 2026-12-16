<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\RefundPolicy;

/**
 * Rambursarea cerută nu respectă regulile: jocul a fost primit gratuit, termenul a trecut sau jocul a fost descărcat.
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
            'Rambursarea nu este posibilă: se rambursează numai jocurile plătite și nedescărcate, în %d zile de la cumpărare.',
            RefundPolicy::REFUND_WINDOW_DAYS,
        );
    }
}
