<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\GameRepositoryInterface;
use App\Contracts\TransactionManagerInterface;
use App\Core\UploadedFile;
use App\Exceptions\GameHasPurchasesException;
use App\Exceptions\InvalidUploadException;
use App\Exceptions\NotFoundException;
use App\Models\Game;
use App\Support\GameData;
use App\Support\GameUploads;
use App\Support\Slugger;
use Throwable;

/**
 * Regulile administrării jocurilor: adăugare și editare cu fișiere, publicare, ștergere
 * (doar fără achiziții) și capturi. Fișierele salvate nu rămân orfane dacă salvarea eșuează.
 */
final class GameAdminService
{
    /** Mesajul pentru coperta lipsă, folosit și de controller la validarea formularului. */
    public const MISSING_COVER_MESSAGE = 'Alege o imagine de copertă.';

    private const FALLBACK_SLUG = 'joc';
    private const FIRST_SLUG_SUFFIX = 2;

    public function __construct(
        private readonly TransactionManagerInterface $transactions,
        private readonly GameRepositoryInterface $games,
        private readonly FileUploader $uploader,
    ) {
    }

    /**
     * @return int id-ul jocului nou
     * @throws InvalidUploadException lipsește coperta, sunt prea multe capturi sau un fișier nu este valid
     */
    public function create(GameData $data, GameUploads $uploads): int
    {
        if ($uploads->cover === null) {
            throw new InvalidUploadException('cover', self::MISSING_COVER_MESSAGE);
        }
        $this->ensureScreenshotLimit($uploads);

        $files = $this->storeUploads($uploads);

        try {
            $slug = $this->uniqueSlug($data->title);

            return $this->transactions->run(function () use ($data, $files, $slug): int {
                // Coperta există sigur (verificată la început); (string) doar fixează tipul pentru create().
                $gameId = $this->games->create(
                    $data,
                    $slug,
                    (string) $files['cover'],
                    $files['banner'],
                    $files['soundtrack'],
                );
                $this->games->setGenres($gameId, $data->genreIds);
                $this->addScreenshots($gameId, $files['screenshots']);

                return $gameId;
            });
        } catch (Throwable $exception) {
            $this->deleteFiles(self::storedPaths($files));
            throw $exception;
        }
    }

    /**
     * Câmpurile de fișier lăsate goale păstrează fișierele existente; slug-ul nu se schimbă,
     * ca linkurile existente să rămână valide.
     *
     * @throws NotFoundException jocul nu există
     * @throws InvalidUploadException sunt prea multe capturi sau un fișier nu este valid
     */
    public function update(int $gameId, GameData $data, GameUploads $uploads): void
    {
        $game = $this->games->findById($gameId) ?? throw new NotFoundException();
        $this->ensureScreenshotLimit($uploads);

        $files = $this->storeUploads($uploads);

        try {
            $this->transactions->run(function () use ($game, $data, $files): void {
                $this->games->update($game->id, $data);
                $this->games->updateMedia(
                    $game->id,
                    $files['cover'] ?? $game->coverImage,
                    $files['banner'] ?? $game->bannerImage,
                    $files['soundtrack'] ?? $game->soundtrackFile,
                );
                $this->games->setGenres($game->id, $data->genreIds);
                $this->addScreenshots($game->id, $files['screenshots']);
            });
        } catch (Throwable $exception) {
            $this->deleteFiles(self::storedPaths($files));
            throw $exception;
        }

        // Fișierele vechi se șterg abia după commit: dacă salvarea eșua, jocul le folosea în continuare.
        $this->deleteFiles(self::replacedPaths($game, $files));
    }

    /**
     * @throws NotFoundException jocul nu există
     * @throws GameHasPurchasesException jocul a fost cumpărat (se propune retragerea)
     */
    public function delete(int $gameId): void
    {
        $game = $this->games->findById($gameId) ?? throw new NotFoundException();

        if ($this->games->hasPurchases($gameId)) {
            throw new GameHasPurchasesException();
        }

        $paths = [$game->coverImage, $game->bannerImage, $game->soundtrackFile];
        foreach ($this->games->findScreenshots($gameId) as $screenshot) {
            $paths[] = $screenshot->imagePath;
        }

        // CASCADE din bază curăță genurile, capturile, coșurile, listele de dorințe și recenziile.
        $this->games->delete($gameId);
        $this->deleteFiles(array_values(array_filter($paths, 'is_string')));
    }

    /**
     * @return Game jocul, pentru mesajul cu titlul
     * @throws NotFoundException jocul nu există
     */
    public function setPublished(int $gameId, bool $isPublished): Game
    {
        $game = $this->games->findById($gameId) ?? throw new NotFoundException();
        $this->games->setPublished($gameId, $isPublished);

        return $game;
    }

    /**
     * @return int id-ul jocului căruia îi aparținea captura (pentru redirect)
     * @throws NotFoundException captura nu există
     */
    public function deleteScreenshot(int $screenshotId): int
    {
        $screenshot = $this->games->findScreenshot($screenshotId) ?? throw new NotFoundException();
        $this->games->deleteScreenshot($screenshotId);
        $this->uploader->delete($screenshot->imagePath);

        return $screenshot->gameId;
    }

    public function uniqueSlug(string $title): string
    {
        $base = Slugger::slugify($title);
        if ($base === '') {
            $base = self::FALLBACK_SLUG;
        }

        $slug = $base;
        for ($suffix = self::FIRST_SLUG_SUFFIX; $this->games->slugExists($slug); $suffix++) {
            $slug = $base . '-' . $suffix;
        }

        return $slug;
    }

    /**
     * @throws InvalidUploadException
     */
    private function ensureScreenshotLimit(GameUploads $uploads): void
    {
        if (count($uploads->screenshots) > GameUploads::MAX_SCREENSHOTS) {
            throw new InvalidUploadException(
                'screenshots',
                sprintf('Poți încărca cel mult %d capturi odată.', GameUploads::MAX_SCREENSHOTS),
            );
        }
    }

    /**
     * Salvează fișierele trimise; dacă unul nu trece, le șterge pe cele deja salvate.
     *
     * @return array{cover: ?string, banner: ?string, soundtrack: ?string, screenshots: list<string>}
     * @throws InvalidUploadException
     */
    private function storeUploads(GameUploads $uploads): array
    {
        $files = ['cover' => null, 'banner' => null, 'soundtrack' => null, 'screenshots' => []];

        try {
            $files['cover'] = $this->storeOptionalImage($uploads->cover);
            $files['banner'] = $this->storeOptionalImage($uploads->banner);
            if ($uploads->soundtrack !== null) {
                $files['soundtrack'] = $this->uploader->storeAudio($uploads->soundtrack);
            }
            foreach ($uploads->screenshots as $screenshot) {
                $files['screenshots'][] = $this->uploader->storeImage($screenshot);
            }
        } catch (Throwable $exception) {
            $this->deleteFiles(self::storedPaths($files));
            throw $exception;
        }

        return $files;
    }

    private function storeOptionalImage(?UploadedFile $file): ?string
    {
        return $file === null ? null : $this->uploader->storeImage($file);
    }

    /**
     * @param list<string> $imagePaths
     */
    private function addScreenshots(int $gameId, array $imagePaths): void
    {
        foreach ($imagePaths as $imagePath) {
            $this->games->addScreenshot($gameId, $imagePath);
        }
    }

    /**
     * @param list<string> $paths
     */
    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            $this->uploader->delete($path);
        }
    }

    /**
     * @param array{cover: ?string, banner: ?string, soundtrack: ?string, screenshots: list<string>} $files
     * @return list<string>
     */
    private static function storedPaths(array $files): array
    {
        $paths = array_merge([$files['cover'], $files['banner'], $files['soundtrack']], $files['screenshots']);

        return array_values(array_filter($paths, 'is_string'));
    }

    /**
     * Fișierele vechi ale jocului care au fost înlocuite de fișiere noi.
     *
     * @param array{cover: ?string, banner: ?string, soundtrack: ?string, screenshots: list<string>} $files
     * @return list<string>
     */
    private static function replacedPaths(Game $game, array $files): array
    {
        $replaced = [
            $files['cover'] === null ? null : $game->coverImage,
            $files['banner'] === null ? null : $game->bannerImage,
            $files['soundtrack'] === null ? null : $game->soundtrackFile,
        ];

        return array_values(array_filter($replaced, 'is_string'));
    }
}
