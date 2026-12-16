<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Order;
use App\Models\OrderItem;

/**
 * Comenzile și liniile lor; un utilizator își citește comenzile numai prin id-ul lui.
 */
interface OrderRepositoryInterface
{
    public function create(int $userId, int $totalCents): int;

    public function addItem(int $orderId, int $gameId, int $priceCents): int;

    /** @return list<Order> cu itemCount, cele mai noi primele */
    public function findForUser(int $userId): array;

    /** null și pentru comanda altui utilizator (nu confirmăm că există). */
    public function findByIdForUser(int $orderId, int $userId): ?Order;

    /** @return list<OrderItem> */
    public function itemsFor(int $orderId): array;

    /** Marchează linia ca rambursată o singură dată; false = era deja rambursată. */
    public function markItemRefunded(int $orderItemId): bool;

    /** @return list<Order> toate comenzile, cu username și itemCount */
    public function findAll(): array;

    /** @return list<Order> ca findAll, doar primele $limit */
    public function findRecent(int $limit): array;

    public function count(): int;

    public function countFor(int $userId): int;

    /** Suma liniilor nerambursate. */
    public function revenueCents(): int;
}
