<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\WalletTransactionRepositoryInterface;
use App\Enums\TransactionType;
use App\Models\WalletTransaction;

/**
 * Accesul la tabela wallet_transactions: istoricul mișcărilor din portofelul fiecărui utilizator.
 */
final class PdoWalletTransactionRepository extends PdoRepository implements WalletTransactionRepositoryInterface
{
    public function record(int $userId, TransactionType $type, int $amountCents, string $description): int
    {
        return $this->insert(
            'INSERT INTO wallet_transactions (user_id, type, amount_cents, description) VALUES (?, ?, ?, ?)',
            [$userId, $type->value, $amountCents, $description],
        );
    }

    public function findForUser(int $userId, int $limit): array
    {
        $rows = $this->fetchAll(
            'SELECT id, user_id, type, amount_cents, description, created_at
               FROM wallet_transactions
              WHERE user_id = ?
              ORDER BY created_at DESC, id DESC
              LIMIT ?',
            [$userId, $limit],
        );

        return array_map(WalletTransaction::fromRow(...), $rows);
    }
}
