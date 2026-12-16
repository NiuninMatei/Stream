<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\GameRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\NotFoundException;
use App\Exceptions\ReviewNotAllowedException;
use App\Services\ReviewService;
use App\Validation\Rules\InList;
use App\Validation\Rules\MaxLength;
use App\Validation\Rules\MinLength;
use App\Validation\Rules\Required;

/**
 * Recenziile: publicarea sau actualizarea recenziei proprii și ștergerea unei recenzii.
 */
final class ReviewController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly GameRepositoryInterface $games,
        private readonly ReviewService $reviewService,
    ) {
        parent::__construct($http);
    }

    /**
     * @throws NotFoundException jocul nu există
     */
    public function save(string $slug): Response
    {
        $game = $this->games->findBySlug($slug) ?? throw new NotFoundException();
        $data = $this->validate(
            [
                'is_recommended' => [new Required(), new InList(['0', '1'])],
                'body' => [
                    new Required(),
                    new MinLength(ReviewService::MIN_BODY_LENGTH),
                    new MaxLength(ReviewService::MAX_BODY_LENGTH),
                ],
            ],
            ['is_recommended' => 'Recomandarea', 'body' => 'Textul recenziei'],
        );

        try {
            $isNew = $this->reviewService->save(
                $this->requireUser()->id,
                $game->id,
                $data['is_recommended'] === '1',
                $data['body'],
            );
            $this->flashSuccess($isNew ? 'Recenzia ta a fost publicată.' : 'Recenzia ta a fost actualizată.');
        } catch (ReviewNotAllowedException $exception) {
            $this->flashError($exception->getMessage());
        }

        return $this->redirect('/games/' . $game->slug . '#reviews');
    }

    public function delete(int $id): Response
    {
        // ForbiddenException și NotFoundException ajung la ErrorHandler (403, respectiv 404).
        $review = $this->reviewService->delete($this->requireUser(), $id);
        $this->flashSuccess('Recenzia a fost ștearsă.');

        return $this->redirect('/games/' . $review->gameSlug . '#reviews');
    }
}
