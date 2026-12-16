<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * O comandă; itemCount și username sunt completate doar de interogările care le selectează.
 */
final readonly class Order
{
    public function __construct(
        public int $id,
        public int $userId,
        public int $totalCents,
        public DateTimeImmutable $createdAt,
        public int $itemCount,
        public ?string $username,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['user_id'],
            (int) $row['total_cents'],
            new DateTimeImmutable((string) $row['created_at']),
            (int) ($row['item_count'] ?? 0),
            isset($row['username']) ? (string) $row['username'] : null,
        );
    }
}
