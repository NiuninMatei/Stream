<?php

declare(strict_types=1);

namespace App\Core;

use App\Contracts\UserRepositoryInterface;
use App\Models\User;

/**
 * Utilizatorul autentificat al cererii curente, păstrat în sesiune prin id.
 */
final class Auth
{
    private const SESSION_KEY = 'user_id';

    private ?User $user = null;
    private bool $isLoaded = false;

    public function __construct(
        private readonly Session $session,
        private readonly Csrf $csrf,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    public function user(): ?User
    {
        // Utilizatorul se citește din bază o singură dată pe cerere.
        if (!$this->isLoaded) {
            $this->user = $this->loadUser();
            $this->isLoaded = true;
        }

        return $this->user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function login(User $user): void
    {
        // Identificator nou de sesiune, împotriva fixării sesiunii.
        $this->session->regenerate();
        $this->session->set(self::SESSION_KEY, $user->id);
        $this->csrf->regenerate();
        $this->user = $user;
        $this->isLoaded = true;
    }

    public function logout(): void
    {
        $this->session->clear();
        $this->session->regenerate();
        $this->csrf->regenerate();
        $this->user = null;
        $this->isLoaded = true;
    }

    private function loadUser(): ?User
    {
        $userId = $this->session->get(self::SESSION_KEY);
        if (!is_int($userId)) {
            return null;
        }

        $user = $this->users->findById($userId);
        if ($user !== null && $user->isActive) {
            return $user;
        }

        // Un cont șters sau dezactivat de administrator iese la următoarea cerere.
        // Tokenul CSRF rămâne același: un POST trimis între timp ajunge la verificarea accesului.
        $this->session->remove(self::SESSION_KEY);
        $this->session->regenerate();

        return null;
    }
}
