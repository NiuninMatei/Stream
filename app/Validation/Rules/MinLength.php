<?php

declare(strict_types=1);

namespace App\Validation\Rules;

/**
 * Valoarea trebuie să aibă cel puțin un număr dat de caractere.
 */
final class MinLength extends LengthRule
{
    public function passes(mixed $value): bool
    {
        return $this->lengthOf($value) >= $this->length;
    }

    public function message(string $label): string
    {
        return "„{$label}” trebuie să aibă cel puțin {$this->length} caractere.";
    }
}
