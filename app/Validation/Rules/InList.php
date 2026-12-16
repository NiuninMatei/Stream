<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;

/**
 * Valoarea trebuie să fie una dintre valorile permise (de ex. opțiunile unui câmp select).
 */
final class InList implements RuleInterface
{
    /**
     * @param list<string> $allowed
     */
    public function __construct(private readonly array $allowed)
    {
    }

    public function passes(mixed $value): bool
    {
        return in_array((string) $value, $this->allowed, true);
    }

    public function message(string $label): string
    {
        return "Valoarea aleasă pentru „{$label}” nu este permisă.";
    }
}
