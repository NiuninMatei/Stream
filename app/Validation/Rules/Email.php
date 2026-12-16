<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;

/**
 * Valoarea trebuie să fie o adresă de e-mail validă.
 */
final class Email implements RuleInterface
{
    public function passes(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function message(string $label): string
    {
        return "„{$label}” trebuie să fie o adresă de e-mail validă.";
    }
}
