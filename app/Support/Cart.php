<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Game;

/**
 * Conținutul coșului la un moment dat: jocurile și totalul de plată.
 */
final readonly class Cart
{
    /** @param list<Game> $games */
    public function __construct(private array $games)
    {
    }

    /** @return list<Game> */
    public function games(): array
    {
        return $this->games;
    }

    /** Suma prețurilor finale, după reduceri. */
    public function totalCents(): int
    {
        return array_sum(array_map(static fn (Game $game): int => $game->finalPriceCents(), $this->games));
    }

    public function isEmpty(): bool
    {
        return $this->games === [];
    }

    public function count(): int
    {
        return count($this->games);
    }

    /** @return list<int> */
    public function gameIds(): array
    {
        return array_map(static fn (Game $game): int => $game->id, $this->games);
    }
}
