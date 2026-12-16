<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Regulile portofelului simulat: sumele care se pot adăuga și soldul maxim.
 * Le citesc atât WalletService, cât și pagina „Despre”.
 */
final class WalletPolicy
{
    public const ALLOWED_DEPOSITS_CENTS = [2000, 5000, 10000, 25000];   // 20, 50, 100, 250 lei
    public const MAX_BALANCE_CENTS = 500000;                           // 5.000 lei

    public static function isAllowedDeposit(int $amountCents): bool
    {
        return in_array($amountCents, self::ALLOWED_DEPOSITS_CENTS, true);
    }
}
