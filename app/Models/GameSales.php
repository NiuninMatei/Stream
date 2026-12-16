<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Vânzările unui joc pentru panoul de administrare (doar liniile nerambursate).
 */
final readonly class GameSales
{
    public function __construct(
        public int $gameId,
        public string $title,
        public string $slug,
        public int $salesCount,
        public int $revenueCents,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['title'],
            (string) $row['slug'],
            (int) $row['sales_count'],
            (int) $row['revenue_cents'],
        );
    }
}
