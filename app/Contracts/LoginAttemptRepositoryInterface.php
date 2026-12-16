<?php

declare(strict_types=1);

namespace App\Contracts;

use DateTimeImmutable;

/**
 * Încercările eșuate de autentificare, pe perechea e-mail + IP, pentru limitarea lor.
 */
interface LoginAttemptRepositoryInterface
{
    public function recordFailure(string $email, string $ipAddress): void;

    public function countFailuresSince(string $email, string $ipAddress, DateTimeImmutable $since): int;

    public function clear(string $email, string $ipAddress): void;
}
