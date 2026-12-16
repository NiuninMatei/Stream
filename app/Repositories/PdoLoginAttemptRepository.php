<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\LoginAttemptRepositoryInterface;
use DateTimeImmutable;

/**
 * Accesul la tabela login_attempts: eșecurile de autentificare pe perechea e-mail + IP.
 */
final class PdoLoginAttemptRepository extends PdoRepository implements LoginAttemptRepositoryInterface
{
    public function recordFailure(string $email, string $ipAddress): void
    {
        $this->execute('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)', [$email, $ipAddress]);
    }

    public function countFailuresSince(string $email, string $ipAddress, DateTimeImmutable $since): int
    {
        // Interogarea folosește exact indexul idx_login_attempts_lookup (email, ip_address, attempted_at).
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_address = ? AND attempted_at >= ?',
            [$email, $ipAddress, $since],
        );
    }

    public function clear(string $email, string $ipAddress): void
    {
        $this->execute('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?', [$email, $ipAddress]);
    }
}
