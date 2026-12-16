<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\CartRepositoryInterface;
use App\Contracts\GameRepositoryInterface;
use App\Contracts\GenreRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\ReviewRepositoryInterface;
use App\Contracts\WishlistRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\NotFoundException;
use App\Models\Game;
use App\Models\User;

/**
 * Pagina unui joc: galeria, descrierea, cerințele, coloana sonoră, caseta de cumpărare și recenziile.
 */
final class GameController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly GameRepositoryInterface $games,
        private readonly GenreRepositoryInterface $genres,
        private readonly ReviewRepositoryInterface $reviews,
        private readonly LibraryRepositoryInterface $library,
        private readonly CartRepositoryInterface $carts,
        private readonly WishlistRepositoryInterface $wishlists,
    ) {
        parent::__construct($http);
    }

    /**
     * @throws NotFoundException jocul nu există sau este retras și vizitatorul nu are voie să-l vadă
     */
    public function show(string $slug): Response
    {
        $game = $this->games->findBySlug($slug) ?? throw new NotFoundException();
        $user = $this->currentUser();
        $owns = $user !== null && $this->library->owns($user->id, $game->id);

        // Regula „jocul retras se vede doar de deținători și administratori” stă în model.
        if (!$game->isVisibleTo($owns, $user?->isAdmin() ?? false)) {
            throw new NotFoundException();
        }

        return $this->view('games/show', [
            'title' => $game->title,
            'game' => $game,
            'genres' => $this->genres->findByGame($game->id),
            'screenshots' => $this->games->findScreenshots($game->id),
            'reviews' => $this->reviews->findForGame($game->id),
            'summary' => $this->reviews->summaryForGame($game->id),
            'purchaseState' => $this->purchaseState($user, $game, $owns),
            'inWishlist' => $user !== null && $this->wishlists->contains($user->id, $game->id),
            'userReview' => $user === null ? null : $this->reviews->findByUserAndGame($user->id, $game->id),
            'canReview' => $owns,
        ]);
    }

    /** Starea casetei de cumpărare: 'guest' | 'owned' | 'unavailable' | 'in_cart' | 'available'. */
    private function purchaseState(?User $user, Game $game, bool $owns): string
    {
        if ($user === null) {
            return 'guest';
        }

        if ($owns) {
            return 'owned';
        }

        // Un joc retras (vizibil aici doar administratorului) nu mai poate fi pus în coș.
        if (!$game->isPublished) {
            return 'unavailable';
        }

        return $this->carts->contains($user->id, $game->id) ? 'in_cart' : 'available';
    }
}
