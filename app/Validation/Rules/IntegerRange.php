<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;

/**
 * Valoarea trebuie să fie un număr întreg dintr-un interval închis.
 */
final class IntegerRange implements RuleInterface
{
    public function __construct(private readonly int $min, private readonly int $max)
    {
    }

    public function passes(mixed $value): bool
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);

        return $number !== false && $number >= $this->min && $number <= $this->max;
    }

    public function message(string $label): string
    {
        // Fără limită superioară reală (de ex. un id), intervalul nu spune nimic util utilizatorului.
        if ($this->max === PHP_INT_MAX) {
            return "„{$label}” nu este valid.";
        }

        return "„{$label}” trebuie să fie un număr întreg între {$this->min} și {$this->max}.";
    }
}
