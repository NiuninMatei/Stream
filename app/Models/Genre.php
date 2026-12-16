<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Un gen de joc; gameCount este completat doar de interogările care numără jocurile.
 */
final readonly class Genre
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public int $gameCount,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['slug'],
            (int) ($row['game_count'] ?? 0),
        );
    }
}
