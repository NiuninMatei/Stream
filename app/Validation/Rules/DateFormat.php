<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;
use DateTimeImmutable;

/**
 * Valoarea trebuie să fie o dată calendaristică reală în formatul dat (2026-02-30 nu trece).
 */
final class DateFormat implements RuleInterface
{
    public function __construct(private readonly string $format = 'Y-m-d')
    {
    }

    public function passes(mixed $value): bool
    {
        $text = (string) $value;
        // "!" pune la zero câmpurile nespecificate; comparația inversă prinde datele mutate (30 februarie → 2 martie).
        $date = DateTimeImmutable::createFromFormat('!' . $this->format, $text);

        return $date !== false && $date->format($this->format) === $text;
    }

    public function message(string $label): string
    {
        return "„{$label}” trebuie să fie o dată validă, în formatul AAAA-LL-ZZ.";
    }
}
