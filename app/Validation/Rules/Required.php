<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;

/**
 * Câmpul trebuie completat (spațiile singure nu contează ca valoare).
 */
final class Required implements RuleInterface
{
    public function passes(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }

    public function message(string $label): string
    {
        return "Câmpul „{$label}” este obligatoriu.";
    }
}
