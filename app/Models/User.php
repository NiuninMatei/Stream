<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use DateTimeImmutable;

/**
 * Un cont din tabela users: datele de autentificare, rolul și soldul portofelului.
 */
final readonly class User
{
    public function __construct(
        public int $id,
        public string $username,
        public string $email,
        public string $passwordHash,
        public UserRole $role,
        public int $walletBalanceCents,
        public bool $isActive,
        public DateTimeImmutable $createdAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['username'],
            (string) $row['email'],
            (string) $row['password_hash'],
            UserRole::from((string) $row['role']),
            (int) $row['wallet_balance_cents'],
            (bool) (int) $row['is_active'],
            new DateTimeImmutable((string) $row['created_at']),
        );
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }
}
