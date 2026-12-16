<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Game;

/**
 * Coșul unui utilizator; un joc retras rămâne în tabelă, dar nu mai apare și nu se numără.
 */
interface CartRepositoryInterface
{
    /** @return list<Game> doar jocurile publicate, în ordinea adăugării */
    public function gamesInCart(int $userId): array;

    /** Adăugarea repetată nu produce eroare. */
    public function add(int $userId, int $gameId): void;

    public function remove(int $userId, int $gameId): void;

    public function contains(int $userId, int $gameId): bool;

    public function clear(int $userId): void;

    /** Aceeași mulțime de jocuri ca gamesInCart. */
    public function count(int $userId): int;
}
