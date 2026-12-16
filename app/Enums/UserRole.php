<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Rolul unui cont; valorile sunt cele din coloana users.role.
 */
enum UserRole: string
{
    case User = 'user';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Utilizator',
            self::Admin => 'Administrator',
        };
    }
}
