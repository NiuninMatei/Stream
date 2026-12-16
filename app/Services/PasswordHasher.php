<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Unealta pentru parole: hash bcrypt, verificare și detectarea hash-urilor de refăcut.
 */
final class PasswordHasher
{
    public const DEFAULT_COST = 12;

    /** Testele folosesc costul 4, minimul bcrypt, ca să ruleze repede. */
    public function __construct(private readonly int $cost = self::DEFAULT_COST)
    {
    }

    public function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => $this->cost]);
    }

    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => $this->cost]);
    }
}
