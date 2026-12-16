<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Un joc din biblioteca unui utilizator, cu linia de comandă care l-a adus,
 * prețul plătit și momentul primei descărcări (de care depinde rambursarea).
 */
final readonly class LibraryItem
{
    public function __construct(
        public Game $game,
        public int $orderItemId,
        public DateTimeImmutable $acquiredAt,
        public ?DateTimeImmutable $firstDownloadedAt,
        public int $paidCents,
    ) {
    }

    /** @param array<string, mixed> $row coloanele jocului + order_item_id, acquired_at, first_downloaded_at, paid_cents */
    public static function fromRow(array $row): self
    {
        return new self(
            Game::fromRow($row),
            (int) $row['order_item_id'],
            new DateTimeImmutable((string) $row['acquired_at']),
            $row['first_downloaded_at'] === null ? null : new DateTimeImmutable((string) $row['first_downloaded_at']),
            (int) $row['paid_cents'],
        );
    }

    public function wasDownloaded(): bool
    {
        return $this->firstDownloadedAt !== null;
    }
}
