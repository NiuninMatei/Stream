<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\GameRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\WishlistRepositoryInterface;
use App\Exceptions\GameAlreadyOwnedException;
use App\Exceptions\NotFoundException;
use App\Models\Game;

/**
 * Regulile listei de dorințe: ce joc poate fi adăugat și ce jocuri conține lista unui utilizator.
 */
final class WishlistService
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly WishlistRepositoryInterface $wishlist,
        private readonly LibraryRepositoryInterface $library,
    ) {
    }

    /**
     * @throws NotFoundException jocul nu există sau nu este publicat
     * @throws GameAlreadyOwnedException jocul este deja în bibliotecă
     */
    public function add(int $userId, int $gameId): Game
    {
        $game = $this->games->findPublishedById($gameId) ?? throw new NotFoundException();

        // Un joc deja cumpărat nu mai are ce căuta printre dorințe.
        if ($this->library->owns($userId, $gameId)) {
            throw new GameAlreadyOwnedException();
        }

        // Adăugarea repetată nu este o eroare: al doilea clic nu dublează jocul.
        if (!$this->wishlist->contains($userId, $gameId)) {
            $this->wishlist->add($userId, $gameId);
        }

        return $game;
    }

    public function remove(int $userId, int $gameId): void
    {
        $this->wishlist->remove($userId, $gameId);
    }

    /**
     * @return list<Game>
     */
    public function gamesFor(int $userId): array
    {
        return $this->wishlist->gamesInWishlist($userId);
    }
}
