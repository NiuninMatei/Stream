<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Verifică adresele de întoarcere (parametrul next, antetul Referer), ca un redirect
 * să nu poată trimite utilizatorul în afara aplicației.
 */
final class RedirectGuard
{
    private const SAFE_PATH_PATTERN = '#^/[A-Za-z0-9/_.~%?=&-]*$#';

    public static function safePath(?string $candidate, string $fallback = '/'): string
    {
        if ($candidate === null || !str_starts_with($candidate, '/')) {
            return $fallback;
        }

        // "//site" și "/\site" sunt interpretate de browser ca adrese către alt site.
        if (str_starts_with($candidate, '//') || str_starts_with($candidate, '/\\')) {
            return $fallback;
        }

        if (strpbrk($candidate, "\\\r\n") !== false || preg_match(self::SAFE_PATH_PATTERN, $candidate) !== 1) {
            return $fallback;
        }

        return $candidate;
    }
}
