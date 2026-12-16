<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\GameRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\NotFoundException;
use App\Exceptions\RefundNotAllowedException;
use App\Services\DownloadService;
use App\Services\RefundService;
use App\Support\Money;
use App\Support\RefundPolicy;

/**
 * Biblioteca utilizatorului: jocurile deținute, descărcarea pachetului și rambursarea.
 */
final class LibraryController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly LibraryRepositoryInterface $library,
        private readonly GameRepositoryInterface $games,
        private readonly RefundService $refundService,
        private readonly DownloadService $downloadService,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        $items = $this->library->itemsFor($this->requireUser()->id);

        return $this->view('library/index', [
            'title' => 'Biblioteca mea',
            'items' => $items,
            'refundableGameIds' => $this->refundService->refundableGameIds($items),
            'refundDays' => RefundPolicy::REFUND_WINDOW_DAYS,
        ]);
    }

    public function download(string $slug): Response
    {
        $game = $this->games->findBySlug($slug) ?? throw new NotFoundException();
        $path = $this->downloadService->createPackage($this->requireUser(), $game);

        // Răspunsul este chiar fișierul, deci nu există mesaj flash și nici redirect.
        return Response::download($path, $this->downloadService->packageName($game));
    }

    public function refund(string $slug): Response
    {
        $game = $this->games->findBySlug($slug) ?? throw new NotFoundException();

        try {
            $cents = $this->refundService->refund($this->requireUser()->id, $game->id);
            $this->flashSuccess($this->refundMessage($game->title, $cents));
        } catch (RefundNotAllowedException $exception) {
            $this->flashError($exception->getMessage());
        }

        return $this->redirect('/library');
    }

    private function refundMessage(string $title, int $cents): string
    {
        // Un joc gratuit iese din bibliotecă fără nicio sumă de întors.
        if ($cents === 0) {
            return sprintf('„%s” a fost scos din bibliotecă.', $title);
        }

        return sprintf(
            'Rambursarea pentru „%s” a fost efectuată: %s au revenit în portofel.',
            $title,
            Money::format($cents),
        );
    }
}
