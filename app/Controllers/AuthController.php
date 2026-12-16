<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\RuleInterface;
use App\Core\HttpContext;
use App\Core\RedirectGuard;
use App\Core\Response;
use App\Exceptions\AccountDisabledException;
use App\Exceptions\TooManyLoginAttemptsException;
use App\Services\AuthService;
use App\Validation\Rules\Email;
use App\Validation\Rules\Matches;
use App\Validation\Rules\MaxLength;
use App\Validation\Rules\MinLength;
use App\Validation\Rules\Required;
use App\Validation\Rules\SameAs;
use App\Validation\Rules\StrongPassword;

/**
 * Înregistrarea, autentificarea și deconectarea; sesiunea se schimbă prin Auth.
 */
final class AuthController extends Controller
{
    private const USERNAME_MIN_LENGTH = 3;
    private const USERNAME_MAX_LENGTH = 30;
    private const USERNAME_PATTERN = '/^[A-Za-z0-9_.-]+$/';
    // Aceeași limită ca la coloanele users.email și login_attempts.email.
    private const EMAIL_MAX_LENGTH = 190;

    public function __construct(
        HttpContext $http,
        private readonly AuthService $authService,
    ) {
        parent::__construct($http);
    }

    public function showRegister(): Response
    {
        return $this->view('auth/register', ['title' => 'Creează un cont']);
    }

    public function register(): Response
    {
        $data = $this->validate(
            [
                'username' => [
                    new Required(),
                    new MinLength(self::USERNAME_MIN_LENGTH),
                    new MaxLength(self::USERNAME_MAX_LENGTH),
                    new Matches(
                        self::USERNAME_PATTERN,
                        '„%s” poate conține doar litere fără diacritice, cifre și caracterele „_”, „.” și „-”.',
                    ),
                ],
                'email' => $this->emailRules(),
                'password' => [new Required(), new StrongPassword()],
                'password_confirmation' => [
                    new Required(),
                    new SameAs($this->request()->rawInput('password'), 'Parola'),
                ],
            ],
            [
                'username' => 'Nume de utilizator',
                'email' => 'E-mail',
                'password' => 'Parola',
                'password_confirmation' => 'Confirmarea parolei',
            ],
        );

        // Un nume sau un e-mail deja folosit aruncă ValidationException, tratată central.
        $user = $this->authService->register($data['username'], $data['email'], $data['password']);
        $this->auth()->login($user);
        $this->flashSuccess(sprintf('Bun venit pe Stream, %s! Contul tău a fost creat.', $user->username));

        return $this->redirect('/');
    }

    public function showLogin(): Response
    {
        return $this->view('auth/login', [
            'title' => 'Autentificare',
            'next' => RedirectGuard::safePath($this->request()->query('next'), '/'),
        ]);
    }

    public function login(): Response
    {
        $data = $this->validate(
            [
                'email' => $this->emailRules(),
                'password' => [new Required()],
            ],
            ['email' => 'E-mail', 'password' => 'Parola'],
        );
        $next = RedirectGuard::safePath($this->request()->input('next'), '/');

        try {
            $user = $this->authService->attempt($data['email'], $data['password'], $this->request()->ip());
        } catch (TooManyLoginAttemptsException | AccountDisabledException $exception) {
            $this->flashError($exception->getMessage());

            return $this->redirectToLogin($next);
        }

        if ($user === null) {
            // Un singur mesaj generic: nu spunem dacă e-mailul sau parola a fost greșită.
            $this->session()->flashOld(['email' => $data['email']]);
            $this->flashError('E-mail sau parolă incorectă.');

            return $this->redirectToLogin($next);
        }

        $this->auth()->login($user);
        $this->flashSuccess(sprintf('Bine ai revenit, %s!', $user->username));

        return $this->redirect($next);
    }

    public function logout(): Response
    {
        $this->auth()->logout();
        $this->flashInfo('Te-ai deconectat. Pe curând!');

        return $this->redirect('/');
    }

    /**
     * @return list<RuleInterface>
     */
    private function emailRules(): array
    {
        return [new Required(), new Email(), new MaxLength(self::EMAIL_MAX_LENGTH)];
    }

    /** Pagina de autentificare păstrează adresa de întoarcere, dacă există una. */
    private function redirectToLogin(string $next): Response
    {
        return $next === '/' ? $this->redirect('/login') : $this->redirect('/login', ['next' => $next]);
    }
}
