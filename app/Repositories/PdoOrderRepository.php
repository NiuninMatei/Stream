<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\OrderRepositoryInterface;
use App\Models\Order;
use App\Models\OrderItem;

/**
 * Accesul la tabelele orders și order_items: comenzile, liniile lor și cifrele pentru panoul de administrare.
 */
final class PdoOrderRepository extends PdoRepository implements OrderRepositoryInterface
{
    /** Numărul de jocuri al comenzii „o”, ca subinterogare corelată. */
    private const ITEM_COUNT = '(SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count';

    /** Coloanele unei comenzi (tabela orders cu aliasul „o”), comune tuturor metodelor care întorc Order. */
    private const ORDER_COLUMNS = 'o.id, o.user_id, o.total_cents, o.created_at, ' . self::ITEM_COUNT;

    /** Toate comenzile, cu autorul lor (doar pentru administrare). */
    private const ADMIN_SELECT = 'SELECT ' . self::ORDER_COLUMNS . ', u.username
           FROM orders o
           JOIN users u ON u.id = o.user_id
          ORDER BY o.created_at DESC, o.id DESC';

    public function create(int $userId, int $totalCents): int
    {
        return $this->insert('INSERT INTO orders (user_id, total_cents) VALUES (?, ?)', [$userId, $totalCents]);
    }

    public function addItem(int $orderId, int $gameId, int $priceCents): int
    {
        // Prețul plătit se copiază în linie: rămâne corect chiar dacă prețul jocului se schimbă ulterior.
        return $this->insert(
            'INSERT INTO order_items (order_id, game_id, price_cents) VALUES (?, ?, ?)',
            [$orderId, $gameId, $priceCents],
        );
    }

    public function findForUser(int $userId): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::ORDER_COLUMNS . '
               FROM orders o
              WHERE o.user_id = ?
              ORDER BY o.created_at DESC, o.id DESC',
            [$userId],
        );

        return array_map(Order::fromRow(...), $rows);
    }

    public function findByIdForUser(int $orderId, int $userId): ?Order
    {
        // Condiția pe user_id: comanda altcuiva nu se găsește (404), deci nu îi confirmăm existența.
        $row = $this->fetchOne(
            'SELECT ' . self::ORDER_COLUMNS . '
               FROM orders o
              WHERE o.id = ? AND o.user_id = ?',
            [$orderId, $userId],
        );

        return $row === null ? null : Order::fromRow($row);
    }

    public function itemsFor(int $orderId): array
    {
        $rows = $this->fetchAll(
            'SELECT oi.id, oi.order_id, oi.game_id, g.title AS game_title, g.slug AS game_slug,
                    oi.price_cents, oi.refunded_at
               FROM order_items oi
               JOIN games g ON g.id = oi.game_id
              WHERE oi.order_id = ?
              ORDER BY oi.id',
            [$orderId],
        );

        return array_map(OrderItem::fromRow(...), $rows);
    }

    public function markItemRefunded(int $orderItemId): bool
    {
        // „refunded_at IS NULL”: aceeași linie nu poate fi rambursată de două ori.
        $affected = $this->execute(
            'UPDATE order_items SET refunded_at = NOW() WHERE id = ? AND refunded_at IS NULL',
            [$orderItemId],
        );

        return $affected === 1;
    }

    public function findAll(): array
    {
        return array_map(Order::fromRow(...), $this->fetchAll(self::ADMIN_SELECT));
    }

    public function findRecent(int $limit): array
    {
        return array_map(Order::fromRow(...), $this->fetchAll(self::ADMIN_SELECT . ' LIMIT ?', [$limit]));
    }

    public function count(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM orders');
    }

    public function countFor(int $userId): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$userId]);
    }

    public function revenueCents(): int
    {
        // Liniile rambursate nu mai sunt venit.
        return (int) $this->fetchValue(
            'SELECT COALESCE(SUM(price_cents), 0) FROM order_items WHERE refunded_at IS NULL',
        );
    }
}
