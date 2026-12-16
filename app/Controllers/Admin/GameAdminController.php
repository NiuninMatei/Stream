<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\GameRepositoryInterface;
use App\Contracts\GenreRepositoryInterface;
use App\Contracts\RuleInterface;
use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\GameHasPurchasesException;
use App\Exceptions\InvalidUploadException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Game;
use App\Models\Genre;
use App\Services\GameAdminService;
use App\Support\GameData;
use App\Support\GameFilter;
use App\Support\GameUploads;
use App\Validation\Rules\DateFormat;
use App\Validation\Rules\InList;
use App\Validation\Rules\IntegerRange;
use App\Validation\Rules\MaxLength;
use App\Validation\Rules\PriceFormat;
use App\Validation\Rules\Required;

/**
 * Administrarea jocurilor: lista, formularul de adăugare și editare (cu fișiere),
 * publicarea sau retragerea, ștergerea și ștergerea capturilor.
 */
final class GameAdminController extends AdminController
{
    private const MAX_TITLE_LENGTH = 120;
    private const MAX_SHORT_DESCRIPTION_LENGTH = 300;
    private const MAX_DESCRIPTION_LENGTH = 10000;
    private const MAX_COMPANY_LENGTH = 100;
    private const MAX_OS_LENGTH = 100;
    private const MAX_HARDWARE_LENGTH = 150;
    private const MAX_SIZE_LENGTH = 50;

    public function __construct(
        HttpContext $http,
        private readonly GameAdminService $gameAdminService,
        private readonly GameRepositoryInterface $games,
        private readonly GenreRepositoryInterface $genres,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        $search = mb_substr($this->request()->query('q'), 0, GameFilter::MAX_SEARCH_LENGTH);

        return $this->view('admin/games/index', [
            'title' => 'Jocuri',
            'games' => $this->games->findForAdmin($search),
            'search' => $search,
        ]);
    }

    public function create(): Response
    {
        return $this->view('admin/games/form', [
            'title' => 'Adaugă un joc',
            'game' => null,
            'genres' => $this->genres->findAll(),
            'selectedGenreIds' => [],
            'screenshots' => [],
            'formAction' => '/admin/games',
        ]);
    }

    public function store(): Response
    {
        $uploads = $this->uploads();
        $data = $this->validatedGameData($uploads->cover === null);

        try {
            $id = $this->gameAdminService->create($data, $uploads);
        } catch (InvalidUploadException $exception) {
            throw $this->uploadError($exception);
        }

        $this->flashSuccess(sprintf('Jocul „%s” a fost adăugat.', $data->title));

        return $this->redirect('/admin/games/' . $id . '/edit');
    }

    public function edit(int $id): Response
    {
        $game = $this->findGame($id);
        $selectedGenreIds = array_map(
            static fn (Genre $genre): int => $genre->id,
            $this->genres->findByGame($id),
        );

        return $this->view('admin/games/form', [
            'title' => sprintf('Editează: %s', $game->title),
            'game' => $game,
            'genres' => $this->genres->findAll(),
            'selectedGenreIds' => $selectedGenreIds,
            'screenshots' => $this->games->findScreenshots($id),
            'formAction' => '/admin/games/' . $id,
        ]);
    }

    public function update(int $id): Response
    {
        $data = $this->validatedGameData(false);

        try {
            $this->gameAdminService->update($id, $data, $this->uploads());
        } catch (InvalidUploadException $exception) {
            throw $this->uploadError($exception);
        }

        $this->flashSuccess('Modificările au fost salvate.');

        return $this->redirect('/admin/games/' . $id . '/edit');
    }

    public function delete(int $id): Response
    {
        try {
            $this->gameAdminService->delete($id);
        } catch (GameHasPurchasesException $exception) {
            $this->flashError($exception->getMessage());

            return $this->redirect('/admin/games/' . $id . '/edit');
        }

        $this->flashSuccess('Jocul a fost șters.');

        return $this->redirect('/admin/games');
    }

    public function publish(int $id): Response
    {
        $data = $this->validate(
            ['is_published' => [new Required(), new InList(self::BOOLEAN_VALUES)]],
            ['is_published' => 'Starea'],
        );
        $isPublished = $data['is_published'] === '1';

        $game = $this->gameAdminService->setPublished($id, $isPublished);

        $message = $isPublished
            ? '„%s” este din nou în magazin.'
            : '„%s” a fost retras din magazin. Rămâne în bibliotecile cumpărătorilor.';
        $this->flashSuccess(sprintf($message, $game->title));

        return $this->redirectBack('/admin/games');
    }

    public function deleteScreenshot(int $id): Response
    {
        $gameId = $this->gameAdminService->deleteScreenshot($id);
        $this->flashSuccess('Captura a fost ștearsă.');

        return $this->redirect('/admin/games/' . $gameId . '/edit');
    }

    /**
     * @throws NotFoundException
     */
    private function findGame(int $id): Game
    {
        return $this->games->findById($id) ?? throw new NotFoundException();
    }

    /**
     * Câmpurile text, genurile și lipsa copertei (la adăugare) se validează împreună, ca toate erorile
     * să apară la prima trimitere. Conținutul fișierelor (tip, mărime) îl verifică serviciul, abia după ce
     * restul formularului este corect, ca să nu salvăm fișiere pentru un joc care nu se creează.
     *
     * @throws ValidationException
     */
    private function validatedGameData(bool $isCoverMissing): GameData
    {
        $data = [];
        $errors = [];
        try {
            $data = $this->validate($this->gameRules(), $this->gameLabels());
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
        }

        $genreIds = $this->selectedGenreIds();
        if ($genreIds === []) {
            $errors['genre_ids'] = 'Alege cel puțin un gen.';
        }

        if ($isCoverMissing) {
            $errors['cover'] = GameAdminService::MISSING_COVER_MESSAGE;
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return GameData::fromValidated($data, $genreIds);
    }

    /** Eroarea de fișier devine eroare de formular, ca valorile completate să nu se piardă. */
    private function uploadError(InvalidUploadException $exception): ValidationException
    {
        return new ValidationException([$exception->field() => $exception->getMessage()]);
    }

    /**
     * @return array<string, list<RuleInterface>>
     */
    private function gameRules(): array
    {
        return [
            'title' => [new Required(), new MaxLength(self::MAX_TITLE_LENGTH)],
            'short_description' => [new Required(), new MaxLength(self::MAX_SHORT_DESCRIPTION_LENGTH)],
            'description' => [new Required(), new MaxLength(self::MAX_DESCRIPTION_LENGTH)],
            'price' => [new Required(), new PriceFormat()],
            'discount_percent' => [new Required(), new IntegerRange(0, Game::MAX_DISCOUNT_PERCENT)],
            'developer' => [new Required(), new MaxLength(self::MAX_COMPANY_LENGTH)],
            'publisher' => [new Required(), new MaxLength(self::MAX_COMPANY_LENGTH)],
            'release_date' => [new Required(), new DateFormat()],
            'min_os' => [new Required(), new MaxLength(self::MAX_OS_LENGTH)],
            'min_processor' => [new Required(), new MaxLength(self::MAX_HARDWARE_LENGTH)],
            'min_memory' => [new Required(), new MaxLength(self::MAX_SIZE_LENGTH)],
            'min_graphics' => [new Required(), new MaxLength(self::MAX_HARDWARE_LENGTH)],
            'min_storage' => [new Required(), new MaxLength(self::MAX_SIZE_LENGTH)],
            'is_featured' => [new Required(), new InList(self::BOOLEAN_VALUES)],
            'is_published' => [new Required(), new InList(self::BOOLEAN_VALUES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function gameLabels(): array
    {
        return [
            'title' => 'Titlul',
            'short_description' => 'Descrierea scurtă',
            'description' => 'Descrierea',
            'price' => 'Prețul',
            'discount_percent' => 'Reducerea (%)',
            'developer' => 'Dezvoltatorul',
            'publisher' => 'Editorul',
            'release_date' => 'Data lansării',
            'min_os' => 'Sistemul de operare',
            'min_processor' => 'Procesorul',
            'min_memory' => 'Memoria',
            'min_graphics' => 'Placa video',
            'min_storage' => 'Spațiul de stocare',
            'is_featured' => 'Recomandat',
            'is_published' => 'Publicat',
        ];
    }

    /**
     * Genurile bifate, păstrate doar dacă există cu adevărat (un id inventat în formular se ignoră).
     *
     * @return list<int> gol dacă niciun gen valid nu a fost ales
     */
    private function selectedGenreIds(): array
    {
        $submitted = array_map('intval', $this->request()->inputArray('genre_ids'));
        $existing = array_map(static fn (Genre $genre): int => $genre->id, $this->genres->findAll());

        return array_values(array_unique(array_intersect($submitted, $existing)));
    }

    private function uploads(): GameUploads
    {
        $request = $this->request();

        return new GameUploads(
            $request->file('cover'),
            $request->file('banner'),
            $request->file('soundtrack'),
            $request->files('screenshots'),
        );
    }
}
