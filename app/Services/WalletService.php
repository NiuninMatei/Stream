<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Contracts\UserRepositoryInterface;
use App\Contracts\WalletTransactionRepositoryInterface;
use App\Enums\TransactionType;
use App\Exceptions\DomainRuleException;
use App\Exceptions\WalletLimitExceededException;
use App\Models\WalletTransaction;
use App\Support\WalletPolicy;

/**
 * Portofelul simulat: adăugarea de fonduri (fără plată reală) și istoricul tranzacțiilor.
 */
final class WalletService
{
    public const HISTORY_LIMIT = 50;

    private const DEPOSIT_DESCRIPTION = 'Adăugare de fonduri (simulare)';

    public function __construct(
        private readonly TransactionManagerInterface $transactions,
        private readonly UserRepositoryInterface $users,
        private readonly WalletTransactionRepositoryInterface $walletTransactions,
    ) {
    }

    /**
     * @throws DomainRuleException suma nu este una dintre sumele permise
     * @throws WalletLimitExceededException soldul ar depăși plafonul
     */
    public function deposit(int $userId, int $amountCents): void
    {
        // A doua verificare, după validarea din controller: serviciul nu se bazează pe formular.
        if (!WalletPolicy::isAllowedDeposit($amountCents)) {
            throw new DomainRuleException('Suma aleasă nu este permisă.');
        }

        // Soldul și istoricul se modifică împreună: ori amândouă, ori niciunul.
        $this->transactions->run(function () use ($userId, $amountCents): void {
            if (!$this->users->addToBalanceWithinLimit($userId, $amountCents, WalletPolicy::MAX_BALANCE_CENTS)) {
                throw new WalletLimitExceededException();
            }

            $this->walletTransactions->record($userId, TransactionType::Deposit, $amountCents, self::DEPOSIT_DESCRIPTION);
        });
    }

    /**
     * @return list<WalletTransaction>
     */
    public function history(int $userId): array
    {
        return $this->walletTransactions->findForUser($userId, self::HISTORY_LIMIT);
    }
}
