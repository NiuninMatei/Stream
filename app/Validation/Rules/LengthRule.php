<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;

/**
 * Baza regulilor de lungime: numără caracterele, nu octeții (o literă cu diacritic este un caracter).
 */
abstract class LengthRule implements RuleInterface
{
    public function __construct(protected readonly int $length)
    {
    }

    protected function lengthOf(mixed $value): int
    {
        return mb_strlen((string) $value);
    }
}
