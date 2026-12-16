<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Afișarea și citirea sumelor de bani; sumele se țin mereu ca întregi în bani,
 * fără float, ca să nu apară erori de rotunjire.
 */
final class Money
{
    public const CENTS_PER_UNIT = 100;

    private const AMOUNT_PATTERN = '/^\d+([.,]\d{1,2})?$/';

    /** 12999 → „129,99 lei”; 123450 → „1.234,50 lei”; -10 → „-0,10 lei”. */
    public static function format(int $cents): string
    {
        $abs = abs($cents);
        $units = number_format(intdiv($abs, self::CENTS_PER_UNIT), 0, ',', '.');

        return self::sign($cents) . $units . ',' . self::decimals($abs) . ' lei';
    }

    /** Prețul unui joc: „Gratuit” pentru 0. */
    public static function formatPrice(int $cents): string
    {
        return $cents === 0 ? 'Gratuit' : self::format($cents);
    }

    /** 12999 → „129,99”: fără monedă și fără separator de mii, pentru câmpurile de formular. */
    public static function formatAmount(int $cents): string
    {
        $abs = abs($cents);

        return self::sign($cents) . intdiv($abs, self::CENTS_PER_UNIT) . ',' . self::decimals($abs);
    }

    /** 25000 → „250”: numai lei întregi, pentru sumele fixe fără bani (depunerile din portofel). */
    public static function formatWholeUnits(int $cents): string
    {
        return (string) intdiv($cents, self::CENTS_PER_UNIT);
    }

    /**
     * „129,99” sau „129.99” → 12999; „129” → 12900; „129,9” → 12990.
     *
     * @throws InvalidArgumentException textul nu este o sumă validă
     */
    public static function parse(string $input): int
    {
        $amount = trim($input);

        if (preg_match(self::AMOUNT_PATTERN, $amount) !== 1) {
            throw new InvalidArgumentException('Suma „' . $input . '” nu este validă.');
        }

        $parts = explode('.', str_replace(',', '.', $amount));
        $decimals = str_pad($parts[1] ?? '', 2, '0', STR_PAD_RIGHT);

        return (int) $parts[0] * self::CENTS_PER_UNIT + (int) $decimals;
    }

    /** Semnul se separă înainte de împărțire: intdiv(-10, 100) ar da 0 și minusul s-ar pierde. */
    private static function sign(int $cents): string
    {
        return $cents < 0 ? '-' : '';
    }

    private static function decimals(int $absoluteCents): string
    {
        return str_pad((string) ($absoluteCents % self::CENTS_PER_UNIT), 2, '0', STR_PAD_LEFT);
    }
}
