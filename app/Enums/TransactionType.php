<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tipul unei tranzacții din portofel; valorile sunt cele din coloana wallet_transactions.type.
 */
enum TransactionType: string
{
    case Deposit = 'deposit';
    case Purchase = 'purchase';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Depunere',
            self::Purchase => 'Cumpărare',
            self::Refund => 'Rambursare',
        };
    }
}
