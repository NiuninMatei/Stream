<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Contracts\TransactionManagerInterface;
use App\Contracts\UserRepositoryInterface;
use App\Contracts\WalletTransactionRepositoryInterface;
use App\Enums\TransactionType;
use App\Exceptions\NotFoundException;
use App\Exceptions\RefundNotAllowedException;
use App\Models\LibraryItem;
use App\Support\RefundPolicy;
use DateTimeImmutable;

/**
 * Rambursarea unui joc: verifică regula, scoate jocul din bibliotecă și întoarce banii în portofel.
 * Totul rulează într-o singură tranzacție, ca aceeași linie de comandă să nu fie plătită de două ori.
 */
final class RefundService
{
    public function __construct(
        private readonly TransactionManagerInterface $transactions,
        private readonly LibraryRepositoryInterface $library,
        private readonly OrderRepositoryInterface $orders,
        private readonly UserRepositoryInterface $users,
        private readonly WalletTransactionRepositoryInterface $walletTransactions,
        private readonly RefundPolicy $policy,
    ) {
    }

    /**
     * @return int suma rambursată, în bani
     * @throws NotFoundException jocul nu este în biblioteca utilizatorului
     * @throws RefundNotAllowedException termenul a trecut, jocul a fost descărcat sau linia este deja rambursată
     */
    public function refund(int $userId, int $gameId, ?DateTimeImmutable $now = null): int
    {
        $now ??= new DateTimeImmutable();

        return $this->transactions->run(function () use ($userId, $gameId, $now): int {
            // Două cereri trimise simultan din două sesiuni ale aceluiași cont se execută pe rând:
            // a doua așteaptă aici, iar după blocare nu mai găsește jocul în bibliotecă.
            $this->users->lockForUpdate($userId);

            $item = $this->library->find($userId, $gameId) ?? throw new NotFoundException();

            if (!$this->policy->isRefundable($item->acquiredAt, $item->firstDownloadedAt, $now)) {
                throw new RefundNotAllowedException();
            }

            $this->withdrawGame($userId, $gameId, $item->orderItemId);
            $this->returnMoney($userId, $item);

            return $item->paidCents;
        });
    }

    /**
     * @param list<LibraryItem> $items
     * @return list<int> id-urile jocurilor rambursabile acum
     */
    public function refundableGameIds(array $items, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable();
        $gameIds = [];

        foreach ($items as $item) {
            if ($this->policy->isRefundable($item->acquiredAt, $item->firstDownloadedAt, $now)) {
                $gameIds[] = $item->game->id;
            }
        }

        return $gameIds;
    }

    /**
     * @throws RefundNotAllowedException
     */
    private function withdrawGame(int $userId, int $gameId, int $orderItemId): void
    {
        // Fiecare modificare trebuie să atingă exact un rând. Dacă jocul a fost descărcat între timp
        // sau linia de comandă este deja rambursată, tranzacția se anulează și nu se plătește nimic.
        $wasRemoved = $this->library->removeIfNotDownloaded($userId, $gameId);

        if (!$wasRemoved || !$this->orders->markItemRefunded($orderItemId)) {
            throw new RefundNotAllowedException();
        }
    }

    private function returnMoney(int $userId, LibraryItem $item): void
    {
        // Un joc gratuit iese din bibliotecă fără nicio mișcare de bani.
        if ($item->paidCents > 0) {
            $this->users->addToBalance($userId, $item->paidCents);
            $this->walletTransactions->record(
                $userId,
                TransactionType::Refund,
                $item->paidCents,
                sprintf('Rambursare: %s', $item->game->title),
            );
        }
    }
}
