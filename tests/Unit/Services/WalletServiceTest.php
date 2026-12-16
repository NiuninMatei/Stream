<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\TransactionManagerInterface;
use App\Contracts\UserRepositoryInterface;
use App\Contracts\WalletTransactionRepositoryInterface;
use App\Enums\TransactionType;
use App\Exceptions\DomainRuleException;
use App\Exceptions\WalletLimitExceededException;
use App\Services\WalletService;
use App\Support\WalletPolicy;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class WalletServiceTest extends TestCase
{
    private const USER_ID = 1;
    private const ALLOWED_AMOUNT_CENTS = 5000;

    #[TestDox('Depunerea unei sume permise înregistrează tranzacția')]
    public function testDepositRecordsTransaction(): void
    {
        // Arrange
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->once())
            ->method('addToBalanceWithinLimit')
            ->with(self::USER_ID, self::ALLOWED_AMOUNT_CENTS, WalletPolicy::MAX_BALANCE_CENTS)
            ->willReturn(true);
        $walletTransactions = $this->createMock(WalletTransactionRepositoryInterface::class);
        $walletTransactions->expects($this->once())
            ->method('record')
            ->with(self::USER_ID, TransactionType::Deposit, self::ALLOWED_AMOUNT_CENTS, 'Adăugare de fonduri (simulare)');
        $service = new WalletService($this->transactionManager(), $users, $walletTransactions);

        // Act
        $service->deposit(self::USER_ID, self::ALLOWED_AMOUNT_CENTS);

        // Assert: dublurile verifică singure că soldul și istoricul au fost modificate câte o dată
    }

    #[TestDox('Refuză o sumă care nu este în listă')]
    public function testDepositRejectsAmountNotInList(): void
    {
        // Arrange
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->never())->method('addToBalanceWithinLimit');
        $service = new WalletService(
            $this->transactionManager(),
            $users,
            $this->createStub(WalletTransactionRepositoryInterface::class),
        );

        // Assert
        $this->expectException(DomainRuleException::class);

        // Act: 30 de lei nu este una dintre sumele 20, 50, 100, 250
        $service->deposit(self::USER_ID, 3000);
    }

    #[TestDox('Refuză depunerea care ar depăși plafonul')]
    public function testDepositRejectsAmountOverLimit(): void
    {
        // Arrange: depozitul refuză adăugarea, pentru că soldul ar trece de plafon
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('addToBalanceWithinLimit')->willReturn(false);
        $walletTransactions = $this->createMock(WalletTransactionRepositoryInterface::class);
        $walletTransactions->expects($this->never())->method('record');
        $service = new WalletService($this->transactionManager(), $users, $walletTransactions);

        // Assert
        $this->expectException(WalletLimitExceededException::class);

        // Act
        $service->deposit(self::USER_ID, self::ALLOWED_AMOUNT_CENTS);
    }

    // Tranzacția din teste doar rulează operațiile, fără bază de date.
    private function transactionManager(): TransactionManagerInterface
    {
        $transactions = $this->createStub(TransactionManagerInterface::class);
        $transactions->method('run')->willReturnCallback(static fn (callable $callback): mixed => $callback());

        return $transactions;
    }
}
