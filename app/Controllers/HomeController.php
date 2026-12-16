<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\GameRepositoryInterface;
use App\Contracts\GenreRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;

/**
 * Pagina principală: caruselul cu jocurile recomandate, ofertele, noutățile și genurile.
 */
final class HomeController extends Controller
{
    private const FEATURED_LIMIT = 5;
    private const SECTION_LIMIT = 8;

    public function __construct(
        HttpContext $http,
        private readonly GameRepositoryInterface $games,
        private readonly GenreRepositoryInterface $genres,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        return $this->view('home/index', [
            'title' => 'Magazinul de jocuri',
            'featured' => $this->games->findFeatured(self::FEATURED_LIMIT),
            'onSale' => $this->games->findOnSale(self::SECTION_LIMIT),
            'newest' => $this->games->findNewest(self::SECTION_LIMIT),
            'genres' => $this->genres->findAll(),
        ]);
    }
}
