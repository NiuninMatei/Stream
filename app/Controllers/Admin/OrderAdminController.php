<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\OrderRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;

/**
 * Lista tuturor comenzilor din magazin, cu cumpărătorul fiecăreia.
 */
final class OrderAdminController extends AdminController
{
    public function __construct(
        HttpContext $http,
        private readonly OrderRepositoryInterface $orders,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        return $this->view('admin/orders/index', [
            'title' => 'Comenzi',
            'orders' => $this->orders->findAll(),
        ]);
    }
}
