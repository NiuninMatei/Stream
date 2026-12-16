<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\UserRepositoryInterface;
use App\Enums\UserRole;
use App\Models\User;

/**
 * Accesul la tabela users: conturi, roluri și soldul portofelului.
 */
final class PdoUserRepository extends PdoRepository implements UserRepositoryInterface
{
    private const USER_COLUMNS = 'id, username, email, password_hash, role, wallet_balance_cents, '
        . 'is_active, created_at';

    public function findById(int $id): ?User
    {
        $row = $this->fetchOne(
            'SELECT ' . self::USER_COLUMNS . ' FROM users WHERE id = ?',
            [$id],
        );

        return $row === null ? null : User::fromRow($row);
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->fetchOne(
            'SELECT ' . self::USER_COLUMNS . ' FROM users WHERE email = ?',
            [$email],
        );

        return $row === null ? null : User::fromRow($row);
    }

    public function emailExists(string $email): bool
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0;
    }

    public function usernameExists(string $username): bool
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM users WHERE username = ?', [$username]) > 0;
    }

    public function create(string $username, string $email, string $passwordHash): int
    {
        // Rolul, soldul și starea vin din valorile implicite ale tabelei: user, 0, activ.
        return $this->insert(
            'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)',
            [$username, $email, $passwordHash],
        );
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $this->execute('UPDATE users SET password_hash = ? WHERE id = ?', [$passwordHash, $userId]);
    }

    public function findAll(): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::USER_COLUMNS . ' FROM users ORDER BY created_at DESC, id DESC',
        );

        return array_map(User::fromRow(...), $rows);
    }

    public function updateRole(int $userId, UserRole $role): void
    {
        $this->execute('UPDATE users SET role = ? WHERE id = ?', [$role->value, $userId]);
    }

    public function setActive(int $userId, bool $isActive): void
    {
        $this->execute('UPDATE users SET is_active = ? WHERE id = ?', [$isActive, $userId]);
    }

    public function countActiveAdmins(): int
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM users WHERE role = ? AND is_active = 1',
            [UserRole::Admin->value],
        );
    }

    public function count(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM users');
    }

    public function addToBalance(int $userId, int $amountCents): void
    {
        $this->execute(
            'UPDATE users SET wallet_balance_cents = wallet_balance_cents + ? WHERE id = ?',
            [$amountCents, $userId],
        );
    }

    public function addToBalanceWithinLimit(int $userId, int $amountCents, int $maxBalanceCents): bool
    {
        // Verificarea plafonului și adăugarea sunt o singură instrucțiune, deci atomice.
        $affected = $this->execute(
            'UPDATE users SET wallet_balance_cents = wallet_balance_cents + ?
              WHERE id = ? AND wallet_balance_cents + ? <= ?',
            [$amountCents, $userId, $amountCents, $maxBalanceCents],
        );

        return $affected === 1;
    }

    public function deductFromBalance(int $userId, int $amountCents): bool
    {
        // Condiția din WHERE împiedică două cumpărări simultane să cheltuiască aceiași bani.
        $affected = $this->execute(
            'UPDATE users SET wallet_balance_cents = wallet_balance_cents - ?
              WHERE id = ? AND wallet_balance_cents >= ?',
            [$amountCents, $userId, $amountCents],
        );

        return $affected === 1;
    }

    public function lockForUpdate(int $userId): void
    {
        // Rândul rămâne blocat până la commit sau rollBack: operațiile cu bani ale aceluiași utilizator se fac pe rând.
        $this->fetchValue('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
    }
}
