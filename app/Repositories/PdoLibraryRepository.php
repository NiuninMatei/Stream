<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\LibraryRepositoryInterface;
use App\Models\LibraryItem;

/**
 * Accesul la tabela library_items (jocurile deținute); fiecare interogare este limitată la utilizatorul dat.
 */
final class PdoLibraryRepository extends PdoRepository implements LibraryRepositoryInterface
{
    private const LIBRARY_SELECT = 'SELECT ' . self::GAME_COLUMNS . ',
                li.order_item_id, li.acquired_at, li.first_downloaded_at, oi.price_cents AS paid_cents
           FROM library_items li
           JOIN games g ON g.id = li.game_id
           JOIN order_items oi ON oi.id = li.order_item_id';

    public function itemsFor(int $userId): array
    {
        // Fără condiție pe is_published: un joc retras din magazin rămâne al celui care l-a cumpărat.
        $rows = $this->fetchAll(
            self::LIBRARY_SELECT . ' WHERE li.user_id = ? ORDER BY li.acquired_at DESC',
            [$userId],
        );

        return array_map(LibraryItem::fromRow(...), $rows);
    }

    public function find(int $userId, int $gameId): ?LibraryItem
    {
        $row = $this->fetchOne(
            self::LIBRARY_SELECT . ' WHERE li.user_id = ? AND li.game_id = ?',
            [$userId, $gameId],
        );

        return $row === null ? null : LibraryItem::fromRow($row);
    }

    public function owns(int $userId, int $gameId): bool
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM library_items WHERE user_id = ? AND game_id = ?',
            [$userId, $gameId],
        ) > 0;
    }

    public function add(int $userId, int $gameId, int $orderItemId): void
    {
        $this->execute(
            'INSERT INTO library_items (user_id, game_id, order_item_id) VALUES (?, ?, ?)',
            [$userId, $gameId, $orderItemId],
        );
    }

    public function removeIfNotDownloaded(int $userId, int $gameId): bool
    {
        // Condiția din WHERE prinde și o descărcare făcută chiar înainte de rambursare.
        $affected = $this->execute(
            'DELETE FROM library_items WHERE user_id = ? AND game_id = ? AND first_downloaded_at IS NULL',
            [$userId, $gameId],
        );

        return $affected === 1;
    }

    public function markDownloaded(int $userId, int $gameId): void
    {
        // COALESCE păstrează data primei descărcări; descărcările următoare nu o schimbă.
        $this->execute(
            'UPDATE library_items SET first_downloaded_at = COALESCE(first_downloaded_at, NOW())
              WHERE user_id = ? AND game_id = ?',
            [$userId, $gameId],
        );
    }

    public function countFor(int $userId): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM library_items WHERE user_id = ?', [$userId]);
    }
}
