<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Rezumatul recenziilor unui joc: câte sunt, câte recomandă și eticheta potrivită.
 */
final readonly class ReviewSummary
{
    public const VERY_POSITIVE_PERCENT = 80;
    public const POSITIVE_PERCENT = 60;
    public const MIXED_PERCENT = 40;

    public function __construct(public int $total, public int $positive)
    {
    }

    public function hasReviews(): bool
    {
        return $this->total > 0;
    }

    public function percentPositive(): int
    {
        if (!$this->hasReviews()) {
            return 0;
        }

        return (int) round($this->positive * 100 / $this->total);
    }

    public function label(): string
    {
        if (!$this->hasReviews()) {
            return 'Fără recenzii';
        }

        $percent = $this->percentPositive();

        return match (true) {
            $percent >= self::VERY_POSITIVE_PERCENT => 'Foarte pozitive',
            $percent >= self::POSITIVE_PERCENT => 'Majoritar pozitive',
            $percent >= self::MIXED_PERCENT => 'Mixte',
            default => 'Majoritar negative',
        };
    }
}
