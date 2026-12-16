<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransactionType;
use DateTimeImmutable;

/**
 * O mișcare în portofel: depunerile și rambursările sunt pozitive, cumpărările negative.
 */
final readonly class WalletTransaction
{
    public function __construct(
        public int $id,
        public int $userId,
        public TransactionType $type,
        public int $amountCents,
        public string $description,
        public DateTimeImmutable $createdAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['user_id'],
            TransactionType::from((string) $row['type']),
            (int) $row['amount_cents'],
            (string) $row['description'],
            new DateTimeImmutable((string) $row['created_at']),
        );
    }

    public function isCredit(): bool
    {
        return $this->amountCents > 0;
    }
}
