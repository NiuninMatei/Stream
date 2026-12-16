<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\OrderRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\NotFoundException;

/**
 * Istoricul comenzilor utilizatorului: lista comenzilor și detaliile uneia.
 */
final class OrderController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly OrderRepositoryInterface $orders,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        return $this->view('orders/index', [
            'title' => 'Comenzile mele',
            'orders' => $this->orders->findForUser($this->requireUser()->id),
        ]);
    }

    public function show(int $id): Response
    {
        // Comanda altui utilizator răspunde tot cu „pagină inexistentă”: nu confirmăm că există.
        $order = $this->orders->findByIdForUser($id, $this->requireUser()->id) ?? throw new NotFoundException();

        return $this->view('orders/show', [
            'title' => sprintf('Comanda #%d', $order->id),
            'order' => $order,
            'items' => $this->orders->itemsFor($order->id),
        ]);
    }
}
