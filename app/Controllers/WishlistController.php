<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\GameAlreadyOwnedException;
use App\Exceptions\ValidationException;
use App\Services\CartService;
use App\Services\WishlistService;
use App\Validation\Rules\IntegerRange;
use App\Validation\Rules\Required;

/**
 * Lista de dorințe a utilizatorului: afișare, adăugare și eliminare.
 */
final class WishlistController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly WishlistService $wishlistService,
        private readonly CartService $cartService,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        $userId = $this->requireUser()->id;

        return $this->view('wishlist/index', [
            'title' => 'Lista de dorințe',
            'games' => $this->wishlistService->gamesFor($userId),
            // Jocurile aflate deja în coș primesc legătura „În coș” în locul butonului de adăugare.
            'cartGameIds' => $this->cartService->cartFor($userId)->gameIds(),
        ]);
    }

    public function add(): Response
    {
        $gameId = $this->validatedGameId();

        try {
            $game = $this->wishlistService->add($this->requireUser()->id, $gameId);
            $this->flashSuccess(sprintf('„%s” a fost adăugat în lista de dorințe.', $game->title));
        } catch (GameAlreadyOwnedException $exception) {
            $this->flashInfo($exception->getMessage());
        }

        return $this->redirectBack('/wishlist');
    }

    public function remove(): Response
    {
        $gameId = $this->validatedGameId();

        $this->wishlistService->remove($this->requireUser()->id, $gameId);
        $this->flashInfo('Jocul a fost scos din lista de dorințe.');

        return $this->redirectBack('/wishlist');
    }

    /**
     * Câmpul ascuns game_id al formularelor de adăugare și eliminare.
     *
     * @throws ValidationException
     */
    private function validatedGameId(): int
    {
        $data = $this->validate(
            ['game_id' => [new Required(), new IntegerRange(1, PHP_INT_MAX)]],
            ['game_id' => 'Jocul'],
        );

        return (int) $data['game_id'];
    }
}
