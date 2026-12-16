<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;

/**
 * Prețul în lei, cu virgulă sau punct și cel mult două zecimale, între 0 și 999,99.
 */
final class PriceFormat implements RuleInterface
{
    private const PATTERN = '/^\d{1,3}([.,]\d{1,2})?$/';

    public function passes(mixed $value): bool
    {
        return preg_match(self::PATTERN, (string) $value) === 1;
    }

    public function message(string $label): string
    {
        return "„{$label}” trebuie să fie un preț între 0 și 999,99 lei, de exemplu 129,99.";
    }
}
