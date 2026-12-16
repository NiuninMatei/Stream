<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Game;

/**
 * Lista de dorințe a unui utilizator.
 */
interface WishlistRepositoryInterface
{
    /** @return list<Game> doar jocurile publicate, cele adăugate recent primele */
    public function gamesInWishlist(int $userId): array;

    /** Adăugarea repetată nu produce eroare. */
    public function add(int $userId, int $gameId): void;

    public function remove(int $userId, int $gameId): void;

    public function contains(int $userId, int $gameId): bool;

    /** @param list<int> $gameIds listă goală = nu face nimic */
    public function removeGames(int $userId, array $gameIds): void;
}
