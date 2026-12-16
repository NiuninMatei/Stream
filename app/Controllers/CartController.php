<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\EmptyCartException;
use App\Exceptions\GameAlreadyOwnedException;
use App\Exceptions\InsufficientFundsException;
use App\Services\CartService;
use App\Services\CheckoutService;

/**
 * Coșul utilizatorului: afișare, adăugare, eliminare și finalizarea comenzii.
 */
final class CartController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        $user = $this->requireUser();
        $cart = $this->cartService->cartFor($user->id);

        return $this->view('cart/index', [
            'title' => 'Coșul meu',
            'cart' => $cart,
            'balanceCents' => $user->walletBalanceCents,
            // Doar pentru avertismentul din pagină; soldul se verifică din nou la finalizare.
            'canAfford' => $cart->totalCents() <= $user->walletBalanceCents,
        ]);
    }

    public function add(): Response
    {
        $gameId = $this->validatedGameId();

        try {
            $game = $this->cartService->add($this->requireUser()->id, $gameId);
            $this->flashSuccess(sprintf('„%s” a fost adăugat în coș.', $game->title));
        } catch (GameAlreadyOwnedException $exception) {
            $this->flashError($exception->getMessage());
        }

        return $this->redirectBack('/cart');
    }

    public function remove(): Response
    {
        $gameId = $this->validatedGameId();

        $this->cartService->remove($this->requireUser()->id, $gameId);
        $this->flashInfo('Jocul a fost scos din coș.');

        return $this->redirect('/cart');
    }

    public function checkout(): Response
    {
        try {
            $orderId = $this->checkoutService->placeOrder($this->requireUser()->id);
        } catch (EmptyCartException | InsufficientFundsException | GameAlreadyOwnedException $exception) {
            $this->flashError($exception->getMessage());

            return $this->redirect('/cart');
        }

        $this->flashSuccess(sprintf('Comanda #%d a fost plasată. Jocurile te așteaptă în bibliotecă.', $orderId));

        return $this->redirect('/library');
    }
}
