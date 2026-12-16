<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\GameRepositoryInterface;
use App\Contracts\GenreRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;
use App\Enums\GameSort;
use App\Support\GameFilter;
use App\Support\Paginator;

/**
 * Catalogul: căutare după titlu, filtrare după gen și reduceri, sortare și paginare.
 */
final class StoreController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly GameRepositoryInterface $games,
        private readonly GenreRepositoryInterface $genres,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        // Valorile invalide din URL nu sunt erori: GameFilter le înlocuiește cu cele implicite.
        $filter = GameFilter::fromQuery($this->request()->queryAll());
        $paginator = new Paginator($this->games->countSearch($filter), $filter->page);
        $games = $this->games->search($filter, $paginator->perPage(), $paginator->offset());

        return $this->view('store/index', [
            'title' => 'Magazin',
            'games' => $games,
            'genres' => $this->genres->findAll(),
            'filter' => $filter,
            'paginator' => $paginator,
            'sortOptions' => GameSort::cases(),
        ]);
    }
}
