<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Accesul la conturi: autentificare, administrare și soldul portofelului.
 * E-mailurile primite sunt deja normalizate (litere mici, fără spații) de serviciu.
 */
interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function emailExists(string $email): bool;

    public function usernameExists(string $username): bool;

    /** Creează un cont cu rolul user, sold 0, activ; întoarce id-ul. */
    public function create(string $username, string $email, string $passwordHash): int;

    public function updatePasswordHash(int $userId, string $passwordHash): void;

    /** @return list<User> cele mai noi conturi primele */
    public function findAll(): array;

    public function updateRole(int $userId, UserRole $role): void;

    public function setActive(int $userId, bool $isActive): void;

    public function countActiveAdmins(): int;

    public function count(): int;

    public function addToBalance(int $userId, int $amountCents): void;

    /** Adaugă suma doar dacă soldul rezultat nu depășește plafonul; false = refuzat. */
    public function addToBalanceWithinLimit(int $userId, int $amountCents, int $maxBalanceCents): bool;

    /** Scade suma doar dacă soldul ajunge (verificare atomică); false = fonduri insuficiente. */
    public function deductFromBalance(int $userId, int $amountCents): bool;

    /** Blochează rândul utilizatorului până la sfârșitul tranzacției curente. */
    public function lockForUpdate(int $userId): void;
}
