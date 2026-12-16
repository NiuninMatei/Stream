<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\CartRepositoryInterface;
use App\Contracts\GameRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Exceptions\GameAlreadyOwnedException;
use App\Exceptions\NotFoundException;
use App\Models\Game;
use App\Support\Cart;

/**
 * Regulile coșului: ce joc poate intra în coș și cum se calculează conținutul lui.
 */
final class CartService
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly CartRepositoryInterface $carts,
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

        if ($this->library->owns($userId, $gameId)) {
            throw new GameAlreadyOwnedException();
        }

        // Adăugarea repetată nu este o eroare: al doilea clic nu dublează jocul.
        if (!$this->carts->contains($userId, $gameId)) {
            $this->carts->add($userId, $gameId);
        }

        return $game;
    }

    public function remove(int $userId, int $gameId): void
    {
        $this->carts->remove($userId, $gameId);
    }

    public function cartFor(int $userId): Cart
    {
        return new Cart($this->carts->gamesInCart($userId));
    }
}
