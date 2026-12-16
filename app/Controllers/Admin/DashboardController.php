<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\GameRepositoryInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;

/**
 * Panoul de administrare: cifrele magazinului, ultimele comenzi și cele mai vândute jocuri.
 */
final class DashboardController extends AdminController
{
    private const RECENT_LIMIT = 5;
    private const TOP_LIMIT = 5;

    public function __construct(
        HttpContext $http,
        private readonly UserRepositoryInterface $users,
        private readonly GameRepositoryInterface $games,
        private readonly OrderRepositoryInterface $orders,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        return $this->view('admin/dashboard', [
            'title' => 'Panou de administrare',
            'userCount' => $this->users->count(),
            'gameCount' => $this->games->count(),
            'orderCount' => $this->orders->count(),
            'revenueCents' => $this->orders->revenueCents(),
            'recentOrders' => $this->orders->findRecent(self::RECENT_LIMIT),
            'topGames' => $this->games->findTopSelling(self::TOP_LIMIT),
        ]);
    }
}
