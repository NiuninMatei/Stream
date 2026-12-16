<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\Money;
use App\Support\WalletPolicy;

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
        return sprintf('Soldul portofelului nu poate depăși %s.', Money::format(WalletPolicy::MAX_BALANCE_CENTS));
    }
}
