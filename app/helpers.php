<?php

declare(strict_types=1);

/*
 * Funcțiile globale folosite în vederi: escaparea, adresele, formularele și formatarea.
 * Obiectele de care au nevoie (calea de bază, sesiunea, tokenul CSRF) vin din ViewState.
 */

use App\Core\Csrf;
use App\Core\ViewState;
use App\Support\Money;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * @param array<string, int|string> $query
 */
function url(string $path = '/', array $query = []): string
{
    $url = ViewState::basePath() . $path;

    if ($query === []) {
        return $url;
    }

    return $url . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function asset(string $path): string
{
    return ViewState::basePath() . '/' . ltrim($path, '/');
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . Csrf::FIELD . '" value="' . e(ViewState::csrf()->token()) . '">';
}

function old(string $field, string $default = ''): string
{
    $value = ViewState::session()->old()[$field] ?? null;

    return is_string($value) ? $value : $default;
}

/**
 * @param list<string> $default
 * @return list<string>
 */
function old_list(string $field, array $default = []): array
{
    $old = ViewState::session()->old();

    // Fără valori vechi formularul nu a fost retrimis, deci se afișează valorile inițiale.
    // Altfel o listă lipsă înseamnă că nicio bifă nu a fost aleasă.
    if ($old === []) {
        return $default;
    }

    $values = $old[$field] ?? [];

    return is_array($values) ? array_values(array_filter($values, 'is_string')) : [];
}

function field_error(string $field): ?string
{
    return ViewState::session()->errors()[$field] ?? null;
}

/**
 * @return list<array{type: string, message: string}>
 */
function flash_messages(): array
{
    return ViewState::session()->pullFlashes();
}

function format_price(int $cents): string
{
    return Money::formatPrice($cents);
}

function format_money(int $cents): string
{
    return Money::format($cents);
}

function format_amount(int $cents): string
{
    return Money::formatAmount($cents);
}

function format_whole_amount(int $cents): string
{
    return Money::formatWholeUnits($cents);
}

function format_date(DateTimeInterface $date, bool $withTime = false): string
{
    return $date->format($withTime ? 'd.m.Y, H:i' : 'd.m.Y');
}

function is_current(string $prefix): bool
{
    $path = ViewState::currentPath();

    if ($prefix === '/') {
        return $path === '/';
    }

    return $path === $prefix || str_starts_with($path, $prefix . '/');
}
