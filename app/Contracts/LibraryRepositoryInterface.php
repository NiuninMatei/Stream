<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\LibraryItem;

/**
 * Biblioteca unui utilizator: jocurile deținute, descărcarea și scoaterea la rambursare.
 */
interface LibraryRepositoryInterface
{
    /** @return list<LibraryItem> toate jocurile deținute, inclusiv cele retrase din magazin */
    public function itemsFor(int $userId): array;

    public function find(int $userId, int $gameId): ?LibraryItem;

    public function owns(int $userId, int $gameId): bool;

    public function add(int $userId, int $gameId, int $orderItemId): void;

    /** Scoate jocul doar dacă nu a fost descărcat; false = nu a fost scos. */
    public function removeIfNotDownloaded(int $userId, int $gameId): bool;

    /** Păstrează momentul primei descărcări. */
    public function markDownloaded(int $userId, int $gameId): void;

    public function countFor(int $userId): int;
}
