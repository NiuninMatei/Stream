<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\TransactionType;
use App\Models\WalletTransaction;

/**
 * Istoricul mișcărilor din portofel.
 */
interface WalletTransactionRepositoryInterface
{
    public function record(int $userId, TransactionType $type, int $amountCents, string $description): int;

    /** @return list<WalletTransaction> cele mai noi primele */
    public function findForUser(int $userId, int $limit): array;
}
