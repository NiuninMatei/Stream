<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\CartRepositoryInterface;
use App\Models\Game;

/**
 * Accesul la tabela cart_items; fiecare interogare este limitată la utilizatorul dat.
 */
final class PdoCartRepository extends PdoRepository implements CartRepositoryInterface
{
    public function gamesInCart(int $userId): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::GAME_COLUMNS . '
               FROM cart_items ci
               JOIN games g ON g.id = ci.game_id
              WHERE ci.user_id = ? AND g.is_published = 1
              ORDER BY ci.added_at, g.id',
            [$userId],
        );

        return array_map(Game::fromRow(...), $rows);
    }

    public function add(int $userId, int $gameId): void
    {
        // ON DUPLICATE KEY: un dublu clic nu produce eroare de cheie primară.
        $this->execute(
            'INSERT INTO cart_items (user_id, game_id) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE user_id = user_id',
            [$userId, $gameId],
        );
    }

    public function remove(int $userId, int $gameId): void
    {
        $this->execute('DELETE FROM cart_items WHERE user_id = ? AND game_id = ?', [$userId, $gameId]);
    }

    public function contains(int $userId, int $gameId): bool
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM cart_items WHERE user_id = ? AND game_id = ?',
            [$userId, $gameId],
        ) > 0;
    }

    public function clear(int $userId): void
    {
        // Șterge și jocurile retrase rămase în tabelă, care nu mai apar în coș.
        $this->execute('DELETE FROM cart_items WHERE user_id = ?', [$userId]);
    }

    public function count(int $userId): int
    {
        // Aceeași mulțime ca gamesInCart: un joc retras nu se mai numără.
        return (int) $this->fetchValue(
            'SELECT COUNT(*)
               FROM cart_items ci
               JOIN games g ON g.id = ci.game_id
              WHERE ci.user_id = ? AND g.is_published = 1',
            [$userId],
        );
    }
}
