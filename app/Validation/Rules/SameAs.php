<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;

/**
 * Valoarea trebuie să fie identică cu alta (de ex. confirmarea parolei).
 */
final class SameAs implements RuleInterface
{
    public function __construct(private readonly string $expected, private readonly string $otherLabel)
    {
    }

    public function passes(mixed $value): bool
    {
        return (string) $value === $this->expected;
    }

    public function message(string $label): string
    {
        return "„{$label}” nu coincide cu „{$this->otherLabel}”.";
    }
}
