<?php

declare(strict_types=1);

namespace App\Validation\Rules;

use App\Contracts\RuleInterface;

/**
 * Parola trebuie să aibă cel puțin 8 caractere, cel mult 72 de octeți, o literă și o cifră.
 * Limita bcrypt este în octeți: ce depășește 72 de octeți ar fi ignorat în tăcere de password_hash.
 */
final class StrongPassword implements RuleInterface
{
    public const MIN_LENGTH = 8;
    public const MAX_BYTES = 72;

    public function passes(mixed $value): bool
    {
        $password = (string) $value;

        return mb_strlen($password) >= self::MIN_LENGTH
            && strlen($password) <= self::MAX_BYTES
            && preg_match('/\p{L}/u', $password) === 1
            && preg_match('/\d/', $password) === 1;
    }

    public function message(string $label): string
    {
        // Limita reală este de MAX_BYTES octeți; utilizatorului îi spunem doar numărul, fără jargon.
        return sprintf(
            '„%s” trebuie să aibă cel puțin %d caractere (cel mult %d), dintre care cel puțin o literă și o cifră.',
            $label,
            self::MIN_LENGTH,
            self::MAX_BYTES,
        );
    }
}
