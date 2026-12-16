<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Game;
use App\Models\GameSales;
use App\Models\Screenshot;
use App\Support\GameData;
use App\Support\GameFilter;

/**
 * Accesul la jocuri: catalogul public, administrarea, genurile și capturile unui joc.
 */
interface GameRepositoryInterface
{
    /** Orice stare de publicare. */
    public function findById(int $id): ?Game;

    /** Orice stare de publicare. */
    public function findBySlug(string $slug): ?Game;

    public function findPublishedById(int $id): ?Game;

    /** @return list<Game> doar jocurile publicate care respectă filtrul */
    public function search(GameFilter $filter, int $limit, int $offset): array;

    public function countSearch(GameFilter $filter): int;

    /** @return list<Game> */
    public function findFeatured(int $limit): array;

    /** @return list<Game> */
    public function findOnSale(int $limit): array;

    /** @return list<Game> */
    public function findNewest(int $limit): array;

    /** @return list<Game> toate stările; '' = fără căutare după titlu */
    public function findForAdmin(string $search): array;

    public function slugExists(string $slug): bool;

    public function create(GameData $data, string $slug, string $coverImage, ?string $bannerImage, ?string $soundtrackFile): int;

    /** Toate câmpurile din GameData, fără slug și fișiere. */
    public function update(int $id, GameData $data): void;

    public function updateMedia(int $id, string $coverImage, ?string $bannerImage, ?string $soundtrackFile): void;

    public function setPublished(int $id, bool $isPublished): void;

    public function delete(int $id): void;

    public function hasPurchases(int $id): bool;

    public function count(): int;

    /** @param list<int> $genreIds înlocuiesc legăturile vechi */
    public function setGenres(int $gameId, array $genreIds): void;

    /** @return list<Screenshot> */
    public function findScreenshots(int $gameId): array;

    public function findScreenshot(int $screenshotId): ?Screenshot;

    /** Adaugă captura la sfârșitul galeriei; întoarce id-ul ei. */
    public function addScreenshot(int $gameId, string $imagePath): int;

    public function deleteScreenshot(int $screenshotId): void;

    /** @return list<GameSales> după numărul de linii de comandă nerambursate */
    public function findTopSelling(int $limit): array;
}
