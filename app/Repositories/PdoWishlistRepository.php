<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\WishlistRepositoryInterface;
use App\Models\Game;

/**
 * Accesul la tabela wishlist_items; fiecare interogare este limitată la utilizatorul dat.
 */
final class PdoWishlistRepository extends PdoRepository implements WishlistRepositoryInterface
{
    public function gamesInWishlist(int $userId): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::GAME_COLUMNS . '
               FROM wishlist_items wi
               JOIN games g ON g.id = wi.game_id
              WHERE wi.user_id = ? AND g.is_published = 1
              ORDER BY wi.added_at DESC',
            [$userId],
        );

        return array_map(Game::fromRow(...), $rows);
    }

    public function add(int $userId, int $gameId): void
    {
        // ON DUPLICATE KEY: un dublu clic nu produce eroare de cheie primară.
        $this->execute(
            'INSERT INTO wishlist_items (user_id, game_id) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE user_id = user_id',
            [$userId, $gameId],
        );
    }

    public function remove(int $userId, int $gameId): void
    {
        $this->execute('DELETE FROM wishlist_items WHERE user_id = ? AND game_id = ?', [$userId, $gameId]);
    }

    public function contains(int $userId, int $gameId): bool
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND game_id = ?',
            [$userId, $gameId],
        ) > 0;
    }

    public function removeGames(int $userId, array $gameIds): void
    {
        if ($gameIds === []) {
            return;
        }

        // Câte un „?” pentru fiecare id: în SQL se concatenează doar semnele, valorile rămân legate.
        $placeholders = implode(', ', array_fill(0, count($gameIds), '?'));

        $this->execute(
            'DELETE FROM wishlist_items WHERE user_id = ? AND game_id IN (' . $placeholders . ')',
            [$userId, ...$gameIds],
        );
    }
}
