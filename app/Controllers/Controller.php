<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\RuleInterface;
use App\Core\Auth;
use App\Core\HttpContext;
use App\Core\RedirectGuard;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ValidationException;
use App\Models\User;
use App\Validation\Rules\IntegerRange;
use App\Validation\Rules\Required;

/**
 * Clasa de bază a controllerelor: codul comun pentru randare, redirect, mesaje flash și validare.
 */
abstract class Controller
{
    /** Valorile unui câmp da/nu din formulare (bifă, buton radio, câmp ascuns). */
    protected const BOOLEAN_VALUES = ['0', '1'];

    public function __construct(protected readonly HttpContext $http)
    {
    }

    protected function request(): Request
    {
        return $this->http->request;
    }

    protected function session(): Session
    {
        return $this->http->session;
    }

    protected function auth(): Auth
    {
        return $this->http->auth;
    }

    protected function currentUser(): ?User
    {
        return $this->http->auth->user();
    }

    /**
     * @throws UnauthorizedException nu există un utilizator autentificat
     */
    protected function requireUser(): User
    {
        return $this->currentUser() ?? throw new UnauthorizedException();
    }

    protected function layout(): string
    {
        return 'layouts/main';
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        return Response::html($this->http->view->render($template, $data, $this->layout()), $status);
    }

    /**
     * @param array<string, int|string> $query
     */
    protected function redirect(string $path, array $query = []): Response
    {
        return Response::redirect(url($path, $query));
    }

    protected function redirectBack(string $fallbackPath): Response
    {
        return $this->redirect(RedirectGuard::safePath($this->request()->refererPath(), $fallbackPath));
    }

    protected function flashSuccess(string $message): void
    {
        $this->session()->flash(Session::FLASH_SUCCESS, $message);
    }

    protected function flashError(string $message): void
    {
        $this->session()->flash(Session::FLASH_ERROR, $message);
    }

    protected function flashInfo(string $message): void
    {
        $this->session()->flash(Session::FLASH_INFO, $message);
    }

    /**
     * @param array<string, list<RuleInterface>> $rules
     * @param array<string, string> $labels
     * @return array<string, string>
     * @throws ValidationException
     */
    protected function validate(array $rules, array $labels): array
    {
        return $this->http->validator->validate($this->request()->postAll(), $rules, $labels);
    }

    /**
     * Câmpul ascuns game_id al formularelor de adăugare și eliminare (coș și listă de dorințe).
     *
     * @throws ValidationException
     */
    protected function validatedGameId(): int
    {
        $data = $this->validate(
            ['game_id' => [new Required(), new IntegerRange(1, PHP_INT_MAX)]],
            ['game_id' => 'Jocul'],
        );

        return (int) $data['game_id'];
    }
}
