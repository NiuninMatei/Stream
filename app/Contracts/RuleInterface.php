<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * O regulă de validare a unui câmp de formular; Validator le aplică pe toate la fel, polimorfic.
 */
interface RuleInterface
{
    public function passes(mixed $value): bool;

    public function message(string $label): string;
}
