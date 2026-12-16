<?php

declare(strict_types=1);

namespace App\Core;

use LogicException;

/**
 * Starea cererii curente de care au nevoie funcțiile globale din helpers.php
 * (calea de bază, calea curentă, sesiunea, tokenul CSRF). Se inițializează la fiecare cerere.
 */
final class ViewState
{
    private static string $basePath = '';
    private static string $currentPath = '/';
    private static ?Session $session = null;
    private static ?Csrf $csrf = null;

    public static function init(string $basePath, string $currentPath, Session $session, Csrf $csrf): void
    {
        self::$basePath = $basePath;
        self::$currentPath = $currentPath;
        self::$session = $session;
        self::$csrf = $csrf;
    }

    public static function basePath(): string
    {
        return self::$basePath;
    }

    public static function currentPath(): string
    {
        return self::$currentPath;
    }

    public static function session(): Session
    {
        return self::$session ?? throw new LogicException('ViewState nu a fost inițializat.');
    }

    public static function csrf(): Csrf
    {
        return self::$csrf ?? throw new LogicException('ViewState nu a fost inițializat.');
    }
}
