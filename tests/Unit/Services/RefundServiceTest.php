<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Contracts\TransactionManagerInterface;
use App\Contracts\UserRepositoryInterface;
use App\Contracts\WalletTransactionRepositoryInterface;
use App\Enums\TransactionType;
use App\Exceptions\RefundNotAllowedException;
use App\Services\RefundService;
use App\Support\RefundPolicy;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class RefundServiceTest extends TestCase
{
    private const USER_ID = 1;
    private const GAME_ID = 1;
    // Jocul din Fixtures este cumpărat pe 2026-12-01 10:00:00, deci termenul expiră pe 2026-12-15 10:00:00.
    private const WITHIN_WINDOW = '2026-12-05 10:00:00';
    private const AFTER_WINDOW = '2026-12-15 10:00:00';

    private TransactionManagerInterface&Stub $transactions;
    private LibraryRepositoryInterface&Stub $library;
    private OrderRepositoryInterface&Stub $orders;
    private UserRepositoryInterface&Stub $users;
    private WalletTransactionRepositoryInterface&Stub $walletTransactions;

    protected function setUp(): void
    {
        // Managerul de tranzacții doar rulează funcția primită: testele nu au nevoie de baza de date.
        $this->transactions = $this->createStub(TransactionManagerInterface::class);
        $this->transactions->method('run')->willReturnCallback(static fn (callable $callback): mixed => $callback());

        // Toate depozitele pornesc ca stuburi; fiecare test înlocuiește cu un mock doar ce verifică.
        $this->library = $this->createStub(LibraryRepositoryInterface::class);
        $this->orders = $this->createStub(OrderRepositoryInterface::class);
        $this->users = $this->createStub(UserRepositoryInterface::class);
        $this->walletTransactions = $this->createStub(WalletTransactionRepositoryInterface::class);
    }

    #[TestDox('Rambursarea întoarce banii și scoate jocul din bibliotecă')]
    public function testRefundReturnsMoneyAndRemovesGame(): void
    {
        // Arrange: un stub întoarce implicit false, deci ambele modificări trebuie configurate cu true
        $library = $this->createMock(LibraryRepositoryInterface::class);
        $library->method('find')->willReturn(Fixtures::libraryItem(['order_item_id' => 9, 'paid_cents' => 5999]));
        $library->expects($this->once())->method('removeIfNotDownloaded')
            ->with(self::USER_ID, self::GAME_ID)->willReturn(true);
        $this->library = $library;
        $this->orders->method('markItemRefunded')->willReturn(true);

        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->once())->method('addToBalance')->with(self::USER_ID, 5999);
        $this->users = $users;

        $walletTransactions = $this->createMock(WalletTransactionRepositoryInterface::class);
        $walletTransactions->expects($this->once())->method('record')
            ->with(self::USER_ID, TransactionType::Refund, 5999, 'Rambursare: Ecouri din Adânc');
        $this->walletTransactions = $walletTransactions;
        $service = $this->createService();

        // Act
        $refundedCents = $service->refund(self::USER_ID, self::GAME_ID, new DateTimeImmutable(self::WITHIN_WINDOW));

        // Assert: restul verificărilor sunt așteptările declarate pe mockuri
        $this->assertSame(5999, $refundedCents);
    }

    #[TestDox('Refuză rambursarea după termen')]
    public function testRefundRejectsAfterDeadline(): void
    {
        // Arrange: momentul cererii este exact sfârșitul celor 14 zile
        $library = $this->createMock(LibraryRepositoryInterface::class);
        $library->method('find')->willReturn(Fixtures::libraryItem());
        $library->expects($this->never())->method('removeIfNotDownloaded');
        $this->library = $library;
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->never())->method('addToBalance');
        $this->users = $users;
        $service = $this->createService();

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(RefundNotAllowedException::class);

        // Act
        $service->refund(self::USER_ID, self::GAME_ID, new DateTimeImmutable(self::AFTER_WINDOW));
    }

    #[TestDox('Refuză a doua rambursare când linia de comandă este deja rambursată')]
    public function testRefundRejectsAlreadyRefundedOrderItem(): void
    {
        // Arrange: jocul iese din bibliotecă, dar linia de comandă era deja marcată ca rambursată
        $this->library->method('find')->willReturn(Fixtures::libraryItem());
        $this->library->method('removeIfNotDownloaded')->willReturn(true);
        $this->orders->method('markItemRefunded')->willReturn(false);
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->never())->method('addToBalance');
        $this->users = $users;
        $walletTransactions = $this->createMock(WalletTransactionRepositoryInterface::class);
        $walletTransactions->expects($this->never())->method('record');
        $this->walletTransactions = $walletTransactions;
        $service = $this->createService();

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(RefundNotAllowedException::class);

        // Act
        $service->refund(self::USER_ID, self::GAME_ID, new DateTimeImmutable(self::WITHIN_WINDOW));
    }

    private function createService(): RefundService
    {
        // Regula rambursării este o clasă simplă, fără dependențe: se folosește cea reală.
        return new RefundService(
            $this->transactions,
            $this->library,
            $this->orders,
            $this->users,
            $this->walletTransactions,
            new RefundPolicy(),
        );
    }
}
