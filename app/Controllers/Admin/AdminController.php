<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\HttpContext;
use App\Exceptions\ForbiddenException;
use App\Models\User;

/**
 * Clasa de bază a controllerelor de administrare: refuză orice utilizator care nu este administrator
 * și randează paginile cu layout-ul de administrare.
 */
abstract class AdminController extends Controller
{
    /**
     * @throws ForbiddenException utilizatorul curent nu este administrator
     */
    public function __construct(HttpContext $http)
    {
        parent::__construct($http);

        // Dublează nivelul de acces al rutei: controllerul se apără singur (apărare în adâncime).
        if ($this->currentUser()?->isAdmin() !== true) {
            throw new ForbiddenException();
        }
    }

    protected function layout(): string
    {
        return 'layouts/admin';
    }

    protected function admin(): User
    {
        return $this->currentUser() ?? throw new ForbiddenException();
    }
}
