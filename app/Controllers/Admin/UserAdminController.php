<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\UserRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;
use App\Enums\UserRole;
use App\Exceptions\DomainRuleException;
use App\Services\UserAdminService;
use App\Validation\Rules\InList;
use App\Validation\Rules\Required;

/**
 * Administrarea conturilor: lista utilizatorilor, schimbarea rolului și activarea sau dezactivarea.
 */
final class UserAdminController extends AdminController
{
    public function __construct(
        HttpContext $http,
        private readonly UserAdminService $userAdminService,
        private readonly UserRepositoryInterface $users,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        return $this->view('admin/users/index', [
            'title' => 'Utilizatori',
            'users' => $this->users->findAll(),
            'roles' => UserRole::cases(),
            'currentAdminId' => $this->admin()->id,
        ]);
    }

    public function changeRole(int $id): Response
    {
        $data = $this->validate(
            ['role' => [new Required(), new InList([UserRole::User->value, UserRole::Admin->value])]],
            ['role' => 'Rolul'],
        );
        $role = UserRole::from($data['role']);

        try {
            $target = $this->userAdminService->changeRole($this->admin(), $id, $role);
            // Rolul nou vine din $role: $target este starea de dinainte de modificare.
            $this->flashSuccess(sprintf('Rolul utilizatorului „%s” este acum „%s”.', $target->username, $role->label()));
        } catch (DomainRuleException $exception) {
            $this->flashError($exception->getMessage());
        }

        return $this->redirect('/admin/users');
    }

    public function changeStatus(int $id): Response
    {
        $data = $this->validate(
            ['is_active' => [new Required(), new InList(self::BOOLEAN_VALUES)]],
            ['is_active' => 'Starea'],
        );
        $isActive = $data['is_active'] === '1';

        try {
            $target = $this->userAdminService->setActive($this->admin(), $id, $isActive);
            $message = $isActive ? 'Contul utilizatorului „%s” a fost activat.' : 'Contul utilizatorului „%s” a fost dezactivat.';
            $this->flashSuccess(sprintf($message, $target->username));
        } catch (DomainRuleException $exception) {
            $this->flashError($exception->getMessage());
        }

        return $this->redirect('/admin/users');
    }
}
