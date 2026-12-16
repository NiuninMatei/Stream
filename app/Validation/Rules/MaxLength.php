<?php

declare(strict_types=1);

namespace App\Validation\Rules;

/**
 * Valoarea poate avea cel mult un număr dat de caractere.
 */
final class MaxLength extends LengthRule
{
    public function passes(mixed $value): bool
    {
        return $this->lengthOf($value) <= $this->length;
    }

    public function message(string $label): string
    {
        return "„{$label}” poate avea cel mult {$this->length} caractere.";
    }
}
