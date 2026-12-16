<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Review;
use App\Support\ReviewSummary;

/**
 * Recenziile jocurilor; un utilizator are cel mult o recenzie pe joc.
 */
interface ReviewRepositoryInterface
{
    /** @return list<Review> cele mai recent actualizate primele */
    public function findForGame(int $gameId): array;

    public function findById(int $reviewId): ?Review;

    public function findByUserAndGame(int $userId, int $gameId): ?Review;

    public function create(int $userId, int $gameId, bool $isRecommended, string $body): int;

    /** Modifică doar recenzia autorului dat. */
    public function update(int $reviewId, int $userId, bool $isRecommended, string $body): void;

    public function delete(int $reviewId): void;

    public function summaryForGame(int $gameId): ReviewSummary;
}
