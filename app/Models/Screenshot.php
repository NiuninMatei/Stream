<?php

declare(strict_types=1);

namespace App\Models;

/**
 * O captură din galeria unui joc; calea imaginii este relativă la public/.
 */
final readonly class Screenshot
{
    public function __construct(
        public int $id,
        public int $gameId,
        public string $imagePath,
        public int $sortOrder,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['game_id'],
            (string) $row['image_path'],
            (int) $row['sort_order'],
        );
    }
}
