<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\CsrfTokenException;

/**
 * Protecția CSRF: un token aleator pe sesiune, pus în fiecare formular și verificat la orice POST.
 */
final class Csrf
{
    public const FIELD = '_token';

    private const SESSION_KEY = '_csrf_token';
    private const TOKEN_BYTES = 32;

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        if (!$this->session->has(self::SESSION_KEY)) {
            $this->regenerate();
        }

        return (string) $this->session->get(self::SESSION_KEY);
    }

    public function isValid(string $token): bool
    {
        $stored = $this->session->get(self::SESSION_KEY);
        if (!is_string($stored) || $token === '') {
            return false;
        }

        // Comparația în timp constant nu dezvăluie cât din token este corect.
        return hash_equals($stored, $token);
    }

    /**
     * @throws CsrfTokenException tokenul lipsește sau nu corespunde
     */
    public function validate(string $token): void
    {
        if (!$this->isValid($token)) {
            throw new CsrfTokenException();
        }
    }

    public function regenerate(): void
    {
        $this->session->set(self::SESSION_KEY, bin2hex(random_bytes(self::TOKEN_BYTES)));
    }
}
