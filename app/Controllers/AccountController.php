<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Core\HttpContext;
use App\Core\Response;
use App\Services\AuthService;
use App\Validation\Rules\Required;
use App\Validation\Rules\SameAs;
use App\Validation\Rules\StrongPassword;

/**
 * Pagina contului: datele utilizatorului și schimbarea parolei.
 */
final class AccountController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly AuthService $authService,
        private readonly LibraryRepositoryInterface $library,
        private readonly OrderRepositoryInterface $orders,
    ) {
        parent::__construct($http);
    }

    public function show(): Response
    {
        $user = $this->requireUser();

        return $this->view('account/show', [
            'title' => 'Contul meu',
            'user' => $user,
            'libraryCount' => $this->library->countFor($user->id),
            'orderCount' => $this->orders->countFor($user->id),
        ]);
    }

    public function changePassword(): Response
    {
        $data = $this->validate(
            [
                'current_password' => [new Required()],
                'new_password' => [new Required(), new StrongPassword()],
                'new_password_confirmation' => [
                    new Required(),
                    new SameAs($this->request()->rawInput('new_password'), 'Parola nouă'),
                ],
            ],
            [
                'current_password' => 'Parola actuală',
                'new_password' => 'Parola nouă',
                'new_password_confirmation' => 'Confirmarea parolei noi',
            ],
        );

        $user = $this->requireUser();

        // Parola actuală greșită aruncă ValidationException, tratată central.
        $this->authService->changePassword($user, $data['current_password'], $data['new_password']);

        // Identificator de sesiune și token CSRF noi pentru sesiunea curentă: vechiul ei cookie nu mai este valabil.
        // Alte sesiuni deschise ale contului rămân active până la deconectare sau expirare.
        $this->auth()->login($user);
        $this->flashSuccess('Parola a fost schimbată.');

        return $this->redirect('/account');
    }
}
