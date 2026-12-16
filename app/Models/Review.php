<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Recenzia unui utilizator la un joc, cu numele autorului și slug-ul jocului
 * (aliasurile username și game_slug din interogare).
 */
final readonly class Review
{
    public function __construct(
        public int $id,
        public int $userId,
        public int $gameId,
        public string $username,
        public string $gameSlug,
        public bool $isRecommended,
        public string $body,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['user_id'],
            (int) $row['game_id'],
            (string) $row['username'],
            (string) $row['game_slug'],
            (bool) (int) $row['is_recommended'],
            (string) $row['body'],
            new DateTimeImmutable((string) $row['created_at']),
            new DateTimeImmutable((string) $row['updated_at']),
        );
    }

    public function isEdited(): bool
    {
        return $this->updatedAt > $this->createdAt;
    }

    /** Recenzia o poate șterge autorul ei sau un administrator. */
    public function canBeDeletedBy(User $user): bool
    {
        return $this->userId === $user->id || $user->isAdmin();
    }
}
