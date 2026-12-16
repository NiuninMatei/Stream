<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\ReviewRepositoryInterface;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ReviewNotAllowedException;
use App\Models\Review;
use App\Models\User;

/**
 * Regulile recenziilor: doar jocurile din bibliotecă se pot recenza, câte o recenzie pe joc,
 * iar ștergerea o poate face autorul sau un administrator.
 */
final class ReviewService
{
    public const MIN_BODY_LENGTH = 10;
    public const MAX_BODY_LENGTH = 2000;

    public function __construct(
        private readonly ReviewRepositoryInterface $reviews,
        private readonly LibraryRepositoryInterface $library,
    ) {
    }

    /**
     * @return bool true = recenzie nouă, false = recenzie actualizată
     * @throws ReviewNotAllowedException jocul nu este în biblioteca utilizatorului
     */
    public function save(int $userId, int $gameId, bool $isRecommended, string $body): bool
    {
        if (!$this->library->owns($userId, $gameId)) {
            throw new ReviewNotAllowedException();
        }

        // O singură recenzie pe joc: a doua trimitere o editează pe prima.
        $existing = $this->reviews->findByUserAndGame($userId, $gameId);
        if ($existing !== null) {
            $this->reviews->update($existing->id, $userId, $isRecommended, $body);

            return false;
        }

        $this->reviews->create($userId, $gameId, $isRecommended, $body);

        return true;
    }

    /**
     * Întoarce recenzia ștearsă, ca controllerul să poată reveni la pagina jocului.
     *
     * @throws NotFoundException recenzia nu există
     * @throws ForbiddenException utilizatorul nu este nici autorul, nici administrator
     */
    public function delete(User $actor, int $reviewId): Review
    {
        $review = $this->reviews->findById($reviewId) ?? throw new NotFoundException();

        if ($review->userId !== $actor->id && !$actor->isAdmin()) {
            throw new ForbiddenException();
        }

        $this->reviews->delete($reviewId);

        return $review;
    }
}
