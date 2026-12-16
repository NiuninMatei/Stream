<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ReviewRepositoryInterface;
use App\Models\Review;
use App\Support\ReviewSummary;

/**
 * Accesul la tabela reviews: recenziile jocurilor și rezumatul lor.
 */
final class PdoReviewRepository extends PdoRepository implements ReviewRepositoryInterface
{
    private const REVIEW_SELECT = 'SELECT r.id, r.user_id, r.game_id, u.username, g.slug AS game_slug, '
        . 'r.is_recommended, r.body, r.created_at, r.updated_at '
        . 'FROM reviews r JOIN users u ON u.id = r.user_id JOIN games g ON g.id = r.game_id';

    public function findForGame(int $gameId): array
    {
        $rows = $this->fetchAll(
            self::REVIEW_SELECT . ' WHERE r.game_id = ? ORDER BY r.updated_at DESC, r.id DESC',
            [$gameId],
        );

        return array_map(Review::fromRow(...), $rows);
    }

    public function findById(int $reviewId): ?Review
    {
        $row = $this->fetchOne(self::REVIEW_SELECT . ' WHERE r.id = ?', [$reviewId]);

        return $row === null ? null : Review::fromRow($row);
    }

    public function findByUserAndGame(int $userId, int $gameId): ?Review
    {
        $row = $this->fetchOne(
            self::REVIEW_SELECT . ' WHERE r.user_id = ? AND r.game_id = ?',
            [$userId, $gameId],
        );

        return $row === null ? null : Review::fromRow($row);
    }

    public function create(int $userId, int $gameId, bool $isRecommended, string $body): int
    {
        return $this->insert(
            'INSERT INTO reviews (user_id, game_id, is_recommended, body) VALUES (?, ?, ?, ?)',
            [$userId, $gameId, $isRecommended, $body],
        );
    }

    public function update(int $reviewId, int $userId, bool $isRecommended, string $body): void
    {
        // „AND user_id = ?”: un utilizator poate modifica doar propria recenzie.
        $this->execute(
            'UPDATE reviews SET is_recommended = ?, body = ? WHERE id = ? AND user_id = ?',
            [$isRecommended, $body, $reviewId, $userId],
        );
    }

    public function delete(int $reviewId): void
    {
        // Autorul sau administratorul a fost verificat înainte, în ReviewService::delete.
        $this->execute('DELETE FROM reviews WHERE id = ?', [$reviewId]);
    }

    public function summaryForGame(int $gameId): ReviewSummary
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total, COALESCE(SUM(is_recommended), 0) AS positive FROM reviews WHERE game_id = ?',
            [$gameId],
        );

        return new ReviewSummary((int) ($row['total'] ?? 0), (int) ($row['positive'] ?? 0));
    }
}
