<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;

/**
 * Valoarea trebuie să respecte o expresie regulată; mesajul este dat de apelant.
 */
final class Matches implements RuleInterface
{
    /**
     * @param string $messageTemplate conține %s în locul etichetei
     */
    public function __construct(private readonly string $pattern, private readonly string $messageTemplate)
    {
    }

    public function passes(mixed $value): bool
    {
        return preg_match($this->pattern, (string) $value) === 1;
    }

    public function message(string $label): string
    {
        return sprintf($this->messageTemplate, $label);
    }
}
