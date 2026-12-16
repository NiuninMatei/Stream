<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\CartRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Contracts\TransactionManagerInterface;
use App\Contracts\UserRepositoryInterface;
use App\Contracts\WalletTransactionRepositoryInterface;
use App\Contracts\WishlistRepositoryInterface;
use App\Enums\TransactionType;
use App\Exceptions\EmptyCartException;
use App\Exceptions\GameAlreadyOwnedException;
use App\Exceptions\InsufficientFundsException;
use App\Support\Cart;

/**
 * Finalizarea comenzii: plata din portofel și mutarea jocurilor din coș în bibliotecă.
 * Totul rulează într-o singură tranzacție: ori reușesc toți pașii, ori niciunul.
 */
final class CheckoutService
{
    public function __construct(
        private readonly TransactionManagerInterface $transactions,
        private readonly CartRepositoryInterface $carts,
        private readonly LibraryRepositoryInterface $library,
        private readonly OrderRepositoryInterface $orders,
        private readonly UserRepositoryInterface $users,
        private readonly WalletTransactionRepositoryInterface $walletTransactions,
        private readonly WishlistRepositoryInterface $wishlist,
    ) {
    }

    /**
     * @return int id-ul comenzii create
     * @throws EmptyCartException coșul nu conține niciun joc
     * @throws GameAlreadyOwnedException un joc din coș este deja în bibliotecă
     * @throws InsufficientFundsException soldul nu acoperă totalul
     */
    public function placeOrder(int $userId): int
    {
        return $this->transactions->run(function () use ($userId): int {
            // Operațiile cu bani ale aceluiași utilizator se execută pe rând: o a doua finalizare,
            // trimisă în paralel din altă sesiune, așteaptă aici și găsește apoi coșul gol.
            $this->users->lockForUpdate($userId);

            $cart = new Cart($this->carts->gamesInCart($userId));
            $this->assertCanBeOrdered($userId, $cart);

            $totalCents = $cart->totalCents();
            $this->charge($userId, $totalCents);
            $orderId = $this->createOrder($userId, $cart, $totalCents);
            $this->recordPurchase($userId, $orderId, $totalCents);

            $this->carts->clear($userId);
            $this->wishlist->removeGames($userId, $cart->gameIds());

            return $orderId;
        });
    }

    /**
     * @throws EmptyCartException
     * @throws GameAlreadyOwnedException
     */
    private function assertCanBeOrdered(int $userId, Cart $cart): void
    {
        if ($cart->isEmpty()) {
            throw new EmptyCartException();
        }

        foreach ($cart->games() as $game) {
            if ($this->library->owns($userId, $game->id)) {
                throw new GameAlreadyOwnedException(
                    sprintf('Deții deja „%s”. Scoate-l din coș și încearcă din nou.', $game->title),
                );
            }
        }
    }

    /**
     * @throws InsufficientFundsException
     */
    private function charge(int $userId, int $totalCents): void
    {
        // Scădere atomică: soldul se verifică în aceeași instrucțiune care îl scade,
        // nu pe baza valorii afișate în pagină. O comandă gratuită nu atinge soldul.
        if ($totalCents > 0 && !$this->users->deductFromBalance($userId, $totalCents)) {
            throw new InsufficientFundsException();
        }
    }

    private function createOrder(int $userId, Cart $cart, int $totalCents): int
    {
        $orderId = $this->orders->create($userId, $totalCents);

        foreach ($cart->games() as $game) {
            // Prețul plătit rămâne în linia de comandă chiar dacă prețul jocului se schimbă ulterior.
            $itemId = $this->orders->addItem($orderId, $game->id, $game->finalPriceCents());
            $this->library->add($userId, $game->id, $itemId);
        }

        return $orderId;
    }

    private function recordPurchase(int $userId, int $orderId, int $totalCents): void
    {
        // Comenzile gratuite nu mișcă bani, deci nu au tranzacție de portofel.
        if ($totalCents > 0) {
            $this->walletTransactions->record(
                $userId,
                TransactionType::Purchase,
                -$totalCents,
                sprintf('Comanda #%d', $orderId),
            );
        }
    }
}
