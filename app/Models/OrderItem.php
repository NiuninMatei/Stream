<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * O linie de comandă: jocul cumpărat și prețul plătit atunci, eventual rambursat.
 */
final readonly class OrderItem
{
    public function __construct(
        public int $id,
        public int $orderId,
        public int $gameId,
        public string $gameTitle,
        public string $gameSlug,
        public int $priceCents,
        public ?DateTimeImmutable $refundedAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['order_id'],
            (int) $row['game_id'],
            (string) $row['game_title'],
            (string) $row['game_slug'],
            (int) $row['price_cents'],
            $row['refunded_at'] === null ? null : new DateTimeImmutable((string) $row['refunded_at']),
        );
    }

    public function isRefunded(): bool
    {
        return $this->refundedAt !== null;
    }
}
