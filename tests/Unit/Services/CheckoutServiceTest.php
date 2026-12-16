<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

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
use App\Services\CheckoutService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class CheckoutServiceTest extends TestCase
{
    private const USER_ID = 1;

    private TransactionManagerInterface&Stub $transactions;
    private CartRepositoryInterface&Stub $carts;
    private LibraryRepositoryInterface&Stub $library;
    private OrderRepositoryInterface&Stub $orders;
    private UserRepositoryInterface&Stub $users;
    private WalletTransactionRepositoryInterface&Stub $walletTransactions;
    private WishlistRepositoryInterface&Stub $wishlist;

    protected function setUp(): void
    {
        // Managerul de tranzacții doar rulează funcția primită: testele nu au nevoie de baza de date.
        $this->transactions = $this->createStub(TransactionManagerInterface::class);
        $this->transactions->method('run')->willReturnCallback(static fn (callable $callback): mixed => $callback());

        // Toate depozitele pornesc ca stuburi; fiecare test înlocuiește cu un mock doar ce verifică.
        $this->carts = $this->createStub(CartRepositoryInterface::class);
        $this->library = $this->createStub(LibraryRepositoryInterface::class);
        $this->orders = $this->createStub(OrderRepositoryInterface::class);
        $this->users = $this->createStub(UserRepositoryInterface::class);
        $this->walletTransactions = $this->createStub(WalletTransactionRepositoryInterface::class);
        $this->wishlist = $this->createStub(WishlistRepositoryInterface::class);
    }

    #[TestDox('Refuză comanda cu coșul gol')]
    public function testPlaceOrderRejectsEmptyCart(): void
    {
        // Arrange
        $this->carts->method('gamesInCart')->willReturn([]);
        $orders = $this->createMock(OrderRepositoryInterface::class);
        $orders->expects($this->never())->method('create');
        $this->orders = $orders;
        $service = $this->createService();

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(EmptyCartException::class);

        // Act
        $service->placeOrder(self::USER_ID);
    }

    #[TestDox('Refuză comanda când soldul nu ajunge')]
    public function testPlaceOrderRejectsInsufficientFunds(): void
    {
        // Arrange: scăderea atomică din sold nu reușește
        $this->carts->method('gamesInCart')->willReturn([Fixtures::game(['price_cents' => 5999])]);
        $this->library->method('owns')->willReturn(false);
        $this->users->method('deductFromBalance')->willReturn(false);
        $orders = $this->createMock(OrderRepositoryInterface::class);
        $orders->expects($this->never())->method('create');
        $this->orders = $orders;
        $service = $this->createService();

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(InsufficientFundsException::class);

        // Act
        $service->placeOrder(self::USER_ID);
    }

    #[TestDox('Creează comanda, adaugă jocurile în bibliotecă și golește coșul')]
    public function testPlaceOrderCreatesOrderAddsGamesAndClearsCart(): void
    {
        // Arrange: un joc de 100,00 lei cu reducere de 25% → preț final 7500 de bani
        $game = Fixtures::game(['id' => 7, 'price_cents' => 10000, 'discount_percent' => 25]);
        $carts = $this->createMock(CartRepositoryInterface::class);
        $carts->method('gamesInCart')->willReturn([$game]);
        $carts->expects($this->once())->method('clear')->with(self::USER_ID);
        $this->carts = $carts;

        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->once())->method('lockForUpdate')->with(self::USER_ID);
        $users->expects($this->once())->method('deductFromBalance')->with(self::USER_ID, 7500)->willReturn(true);
        $this->users = $users;

        $orders = $this->createMock(OrderRepositoryInterface::class);
        $orders->expects($this->once())->method('create')->with(self::USER_ID, 7500)->willReturn(31);
        $orders->expects($this->once())->method('addItem')->with(31, 7, 7500)->willReturn(55);
        $this->orders = $orders;

        $library = $this->createMock(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(false);
        $library->expects($this->once())->method('add')->with(self::USER_ID, 7, 55);
        $this->library = $library;

        $walletTransactions = $this->createMock(WalletTransactionRepositoryInterface::class);
        $walletTransactions->expects($this->once())->method('record')
            ->with(self::USER_ID, TransactionType::Purchase, -7500, 'Comanda #31');
        $this->walletTransactions = $walletTransactions;

        $wishlist = $this->createMock(WishlistRepositoryInterface::class);
        $wishlist->expects($this->once())->method('removeGames')->with(self::USER_ID, [7]);
        $this->wishlist = $wishlist;
        $service = $this->createService();

        // Act
        $orderId = $service->placeOrder(self::USER_ID);

        // Assert: restul verificărilor sunt așteptările declarate pe mockuri
        $this->assertSame(31, $orderId);
    }

    #[TestDox('O comandă gratuită nu scade soldul și nu înregistrează tranzacție')]
    public function testFreeOrderDoesNotTouchBalanceOrWallet(): void
    {
        // Arrange
        $this->carts->method('gamesInCart')->willReturn([Fixtures::game(['id' => 7, 'price_cents' => 0])]);
        $this->library->method('owns')->willReturn(false);
        $this->orders->method('create')->willReturn(31);
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->never())->method('deductFromBalance');
        $this->users = $users;
        $walletTransactions = $this->createMock(WalletTransactionRepositoryInterface::class);
        $walletTransactions->expects($this->never())->method('record');
        $this->walletTransactions = $walletTransactions;
        $service = $this->createService();

        // Act
        $orderId = $service->placeOrder(self::USER_ID);

        // Assert
        $this->assertSame(31, $orderId);
    }

    #[TestDox('Refuză comanda dacă un joc din coș este deja deținut')]
    public function testPlaceOrderRejectsOwnedGame(): void
    {
        // Arrange
        $this->carts->method('gamesInCart')->willReturn([Fixtures::game(['id' => 7, 'title' => 'Ecouri din Adânc'])]);
        $this->library->method('owns')->willReturn(true);
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->never())->method('deductFromBalance');
        $this->users = $users;
        $service = $this->createService();

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(GameAlreadyOwnedException::class);
        $this->expectExceptionMessage('Deții deja „Ecouri din Adânc”. Scoate-l din coș și încearcă din nou.');

        // Act
        $service->placeOrder(self::USER_ID);
    }

    private function createService(): CheckoutService
    {
        return new CheckoutService(
            $this->transactions,
            $this->carts,
            $this->library,
            $this->orders,
            $this->users,
            $this->walletTransactions,
            $this->wishlist,
        );
    }
}
